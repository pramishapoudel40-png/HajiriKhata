<?php
/**
 * Admin review queue for attendance corrections.
 */

$page_title = "Attendance Change Requests";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_request'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash("Invalid security token.", "danger");
        header("Location: attendance_changes.php");
        exit;
    }

    $request_id = (int)($_POST['request_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $feedback = clean_input($_POST['admin_feedback'] ?? '');

    if ($request_id <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
        set_flash("Invalid attendance change review.", "danger");
        header("Location: attendance_changes.php");
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM attendance_change_requests WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $request_id]);
        $request = $stmt->fetch();

        if (!$request || $request['status'] !== 'pending') {
            $pdo->rollBack();
            set_flash("This request is no longer pending review.", "warning");
            header("Location: attendance_changes.php");
            exit;
        }

        if ($decision === 'approved') {
            $changes = json_decode($request['requested_changes'], true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($changes) || !$changes) {
                throw new UnexpectedValueException("The requested attendance changes are invalid.");
            }

            $stmt = $pdo->prepare("
                SELECT student_id
                FROM attendance
                WHERE subject_id = :subject_id AND attendance_date = :attendance_date
                    AND time_slot = :time_slot AND teacher_id = :teacher_id
                ORDER BY student_id
                FOR UPDATE
            ");
            $stmt->execute([
                ':subject_id' => $request['subject_id'],
                ':attendance_date' => $request['attendance_date'],
                ':time_slot' => $request['time_slot'],
                ':teacher_id' => $request['teacher_id'],
            ]);
            $current_student_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $requested_student_ids = array_map('intval', array_keys($changes));
            sort($requested_student_ids);
            if ($current_student_ids !== $requested_student_ids) {
                throw new UnexpectedValueException("The attendance session changed after this request was submitted. Review it manually.");
            }

            $update = $pdo->prepare("
                UPDATE attendance
                SET status = :status, remarks = :remarks
                WHERE student_id = :student_id AND subject_id = :subject_id
                    AND attendance_date = :attendance_date AND time_slot = :time_slot
                    AND teacher_id = :teacher_id
            ");
            foreach ($changes as $student_id => $change) {
                if (!is_array($change) || !in_array($change['status'] ?? '', ['Present', 'Absent', 'Late'], true)) {
                    throw new UnexpectedValueException("The requested attendance changes contain an invalid status.");
                }
                $update->execute([
                    ':status' => $change['status'],
                    ':remarks' => clean_input($change['remarks'] ?? ''),
                    ':student_id' => (int)$student_id,
                    ':subject_id' => $request['subject_id'],
                    ':attendance_date' => $request['attendance_date'],
                    ':time_slot' => $request['time_slot'],
                    ':teacher_id' => $request['teacher_id'],
                ]);
            }
        }

        $stmt = $pdo->prepare("
            UPDATE attendance_change_requests
            SET status = :status, admin_feedback = :feedback,
                reviewed_by = :admin_id, reviewed_at = CURRENT_TIMESTAMP
            WHERE id = :id AND status = 'pending'
        ");
        $stmt->execute([
            ':status' => $decision,
            ':feedback' => $feedback !== '' ? $feedback : null,
            ':admin_id' => current_user()['id'],
            ':id' => $request_id,
        ]);
        $pdo->commit();
        set_flash($decision === 'approved' ? "Attendance changes approved and applied." : "Attendance change request rejected.", "success");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash("Could not review the attendance request: " . $e->getMessage(), "danger");
    } catch (JsonException | UnexpectedValueException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash("Could not review the attendance request: " . $e->getMessage(), "danger");
    }

    header("Location: attendance_changes.php");
    exit;
}

$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$sql = "
    SELECT r.*, u.full_name AS teacher_name, s.subject_code, s.subject_name
    FROM attendance_change_requests r
    JOIN users u ON u.id = r.teacher_id
    JOIN subjects s ON s.id = r.subject_id
";
if ($filter !== 'all') {
    $sql .= " WHERE r.status = :status";
}
$sql .= " ORDER BY (r.status = 'pending') DESC, r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($filter === 'all' ? [] : [':status' => $filter]);
$requests = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="mb-4">
        <h3 class="fw-bold text-slate-900 mb-1">Attendance Change Requests</h3>
        <p class="text-muted mb-0">Review the teacher's reason and proposed corrections. Attendance changes take effect only after approval.</p>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap gap-2">
            <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All Requests'] as $value => $label): ?>
                <a class="btn btn-sm <?= $filter === $value ? 'btn-primary' : 'btn-outline-secondary' ?>" href="?status=<?= e($value) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$requests): ?>
        <div class="alert alert-info">No <?= e($filter === 'all' ? '' : $filter . ' ') ?>attendance change requests found.</div>
    <?php endif; ?>

    <?php foreach ($requests as $request):
        $changes = json_decode($request['requested_changes'], true);
        $changes = is_array($changes) ? $changes : [];
        $student_ids = array_map('intval', array_keys($changes));
        $current_by_student = [];
        if ($student_ids) {
            $stmt = $pdo->prepare("
                SELECT a.student_id, a.status, a.remarks, u.roll_no, u.full_name
                FROM attendance a
                JOIN users u ON u.id = a.student_id
                WHERE a.subject_id = :subject_id AND a.attendance_date = :attendance_date
                    AND a.time_slot = :time_slot
            ");
            $stmt->execute([
                ':subject_id' => $request['subject_id'],
                ':attendance_date' => $request['attendance_date'],
                ':time_slot' => $request['time_slot'],
            ]);
            foreach ($stmt->fetchAll() as $row) {
                $current_by_student[(int)$row['student_id']] = $row;
            }
        }
    ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong><?= e($request['subject_code']) ?> - <?= e($request['subject_name']) ?> · <?= format_date($request['attendance_date']) ?> · <?= e($request['time_slot']) ?></strong>
                <span class="badge <?= $request['status'] === 'pending' ? 'bg-warning text-dark' : ($request['status'] === 'approved' ? 'bg-success' : 'bg-secondary') ?>"><?= e(ucfirst($request['status'])) ?></span>
            </div>
            <div class="card-body">
                <div class="small text-muted mb-2">Requested by <?= e($request['teacher_name']) ?> on <?= e($request['created_at']) ?></div>
                <p class="mb-3"><strong>Reason:</strong> <?= nl2br(e($request['reason'])) ?></p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead><tr><th>Roll No</th><th>Student</th><th>Current Status</th><th>Requested Status</th><th>Requested Remarks</th></tr></thead>
                        <tbody>
                            <?php foreach ($changes as $student_id => $change):
                                $current = $current_by_student[(int)$student_id] ?? null;
                            ?>
                                <tr>
                                    <td><?= e($current['roll_no'] ?? 'N/A') ?></td>
                                    <td><?= e($current['full_name'] ?? 'Student no longer enrolled') ?></td>
                                    <td><?= e($current['status'] ?? 'Record missing') ?></td>
                                    <td><?= e($change['status'] ?? 'Invalid') ?></td>
                                    <td><?= e($change['remarks'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($request['status'] === 'pending'): ?>
                    <form method="POST" class="row g-2 align-items-end mt-2">
                        <?= csrf_input() ?>
                        <input type="hidden" name="review_request" value="1">
                        <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Admin feedback (optional)</label>
                            <input type="text" name="admin_feedback" class="form-control" maxlength="1000">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" name="decision" value="approved" class="btn btn-success flex-fill" onclick="return confirm('Approve and apply these attendance changes?')">
                                <i class="bi bi-check-lg me-1"></i>Approve
                            </button>
                            <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger flex-fill" onclick="return confirm('Reject this attendance change request?')">
                                <i class="bi bi-x-lg me-1"></i>Reject
                            </button>
                        </div>
                    </form>
                <?php elseif (!empty($request['admin_feedback'])): ?>
                    <p class="small mb-0"><strong>Admin feedback:</strong> <?= e($request['admin_feedback']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
