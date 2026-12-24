<?php
/**
 *  Logbook
 */

$page_title = 'Logbook';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

require_role(['admin', 'teacher', 'student']);
$user = current_user();
$user_id = (int)$user['id'];
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? null;

    if (!is_string($csrf_token) || !verify_csrf_token($csrf_token)) {
        set_flash('Invalid security token. Please refresh and try again.', 'danger');
        header('Location: ' . BASE_URL . 'work_plans.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($role === 'teacher' && $action === 'create_plan') {
            $academic_year = clean_input($_POST['academic_year'] ?? '');
            $title = clean_input($_POST['title'] ?? '');
            $objectives = clean_input($_POST['objectives'] ?? '');
            $planned_activities = clean_input($_POST['planned_activities'] ?? '');

            if (
                !preg_match('/^\d{4}(-\d{4})?$/', $academic_year) ||
                mb_strlen($title) > 150 ||
                $title === '' ||
                $objectives === '' ||
                $planned_activities === ''
            ) {
                set_flash('Enter a valid academic year and complete all work plan fields.', 'danger');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO annual_work_plans
                        (teacher_id, academic_year, title, objectives, planned_activities)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$user_id, $academic_year, $title, $objectives, $planned_activities]);
                set_flash('Annual workplan submitted for approval.');
            }
        } elseif ($role === 'teacher' && $action === 'add_entry') {
            $plan_id = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
            $activity_date = clean_input($_POST['activity_date'] ?? '');
            $activity_title = clean_input($_POST['activity_title'] ?? '');
            $description = clean_input($_POST['description'] ?? '');
            $outcome = clean_input($_POST['outcome'] ?? '');
            $date_object = DateTimeImmutable::createFromFormat('!Y-m-d', $activity_date);

            if (
                !$plan_id ||
                !$date_object ||
                $date_object->format('Y-m-d') !== $activity_date ||
                $activity_date > date('Y-m-d') ||
                $activity_title === '' ||
                mb_strlen($activity_title) > 150 ||
                $description === ''
            ) {
                set_flash('Enter a valid activity date, title, and description.', 'danger');
            } else {
                $stmt = $pdo->prepare(
                    "SELECT id FROM annual_work_plans
                     WHERE id = ? AND teacher_id = ? AND status = 'approved'"
                );
                $stmt->execute([$plan_id, $user_id]);

                if (!$stmt->fetch()) {
                    set_flash('You can only add entries to your own approved work plans.', 'danger');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO logbook_entries
                            (plan_id, teacher_id, activity_date, activity_title, description, outcome)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $plan_id,
                        $user_id,
                        $activity_date,
                        $activity_title,
                        $description,
                        $outcome !== '' ? $outcome : null
                    ]);
                    set_flash('Logbook entry submitted for approval.');
                }
            }
        } elseif ($role === 'admin' && $action === 'review') {
            $type = $_POST['type'] ?? '';
            $record_id = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT);
            $status = $_POST['status'] ?? '';
            $feedback = clean_input($_POST['feedback'] ?? '');

            if (
                !in_array($type, ['plan', 'entry'], true) ||
                !$record_id ||
                !in_array($status, ['approved', 'rejected'], true)
            ) {
                set_flash('Invalid review request.', 'danger');
            } else {
                $table = $type === 'plan' ? 'annual_work_plans' : 'logbook_entries';
                $stmt = $pdo->prepare(
                    "UPDATE $table
                     SET status = ?, admin_feedback = ?, reviewed_by = ?, reviewed_at = NOW()
                     WHERE id = ? AND status = 'pending'"
                );
                $stmt->execute([$status, $feedback !== '' ? $feedback : null, $user_id, $record_id]);

                if ($stmt->rowCount() !== 1) {
                    set_flash('Record not found or already reviewed.', 'warning');
                } else {
                    set_flash(ucfirst($type === 'plan' ? 'work plan' : 'logbook entry') . ' ' . $status . '.');
                }
            }
        } else {
            set_flash('You are not allowed to perform that action.', 'danger');
        }
    } catch (PDOException $exception) {
        error_log('Work plan or logbook operation failed: ' . $exception->getMessage());
        set_flash('The request could not be completed because of a database error.', 'danger');
    }

    header('Location: ' . BASE_URL . 'work_plans.php');
    exit;
}

$plans = [];
$entries = [];

try {
    if ($role === 'teacher') {
        $stmt = $pdo->prepare(
            'SELECT * FROM annual_work_plans WHERE teacher_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$user_id]);
        $plans = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            'SELECT l.*, p.title AS plan_title
             FROM logbook_entries l
             JOIN annual_work_plans p ON p.id = l.plan_id
             WHERE l.teacher_id = ?
             ORDER BY l.activity_date DESC, l.created_at DESC'
        );
        $stmt->execute([$user_id]);
        $entries = $stmt->fetchAll();
    } elseif ($role === 'admin') {
        $plans = $pdo->query(
            "SELECT p.*, u.full_name AS teacher_name
             FROM annual_work_plans p
             JOIN users u ON u.id = p.teacher_id
             WHERE p.status = 'pending'
             ORDER BY p.created_at ASC"
        )->fetchAll();

        $entries = $pdo->query(
            "SELECT l.*, p.title AS plan_title, u.full_name AS teacher_name
             FROM logbook_entries l
             JOIN annual_work_plans p ON p.id = l.plan_id
             JOIN users u ON u.id = l.teacher_id
             WHERE l.status = 'pending' AND p.status = 'approved'
             ORDER BY l.activity_date ASC"
        )->fetchAll();
    } else {
        $plans = $pdo->query(
            "SELECT p.*, u.full_name AS teacher_name
             FROM annual_work_plans p
             JOIN users u ON u.id = p.teacher_id
             WHERE p.status = 'approved'
             ORDER BY p.academic_year DESC, p.title ASC"
        )->fetchAll();

        $entries = $pdo->query(
            "SELECT l.*, p.title AS plan_title, u.full_name AS teacher_name
             FROM logbook_entries l
             JOIN annual_work_plans p ON p.id = l.plan_id
             JOIN users u ON u.id = l.teacher_id
             WHERE l.status = 'approved' AND p.status = 'approved'
             ORDER BY l.activity_date DESC"
        )->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Work plan or logbook query failed: ' . $exception->getMessage());
    set_flash('Work plan data could not be loaded. Confirm the latest schema is installed.', 'danger');
}

$status_classes = [
    'pending' => 'bg-warning-subtle text-warning-emphasis',
    'approved' => 'bg-success-subtle text-success',
    'rejected' => 'bg-danger-subtle text-danger'
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-slate-900 mb-1">Logbook</h3>
            <p class="text-muted mb-0">
                <?php if ($role === 'teacher'): ?>Submit yearly plans and record completed activities.
                <?php elseif ($role === 'admin'): ?>Review submitted plans and logbook entries.
                <?php else: ?>Browse approved teacher plans and activity records.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($role === 'teacher'): ?>
        <div class="row g-3 mb-4">
            <div class="col-xl-6">
                <section class="card h-100">
                    <div class="card-header bg-white"><i class="bi bi-calendar2-plus me-2 text-primary"></i>Create Annual Work Plan</div>
                    <div class="card-body">
                        <form method="post">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="create_plan">
                            <div class="mb-3">
                                <label class="form-label" for="academic_year">Academic Year</label>
                                <input class="form-control" id="academic_year" name="academic_year" placeholder="2083-2084" pattern="[0-9]{4}(-[0-9]{4})?" maxlength="9" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="plan_title">Plan Title</label>
                                <input class="form-control" id="plan_title" name="title" maxlength="150" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="objectives">Objectives</label>
                                <textarea class="form-control" id="objectives" name="objectives" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="planned_activities">Planned Activities</label>
                                <textarea class="form-control" id="planned_activities" name="planned_activities" rows="3" required></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>Submit Work Plan</button>
                        </form>
                    </div>
                </section>
            </div>
            <div class="col-xl-6">
                <section class="card h-100">
                    <div class="card-header bg-white"><i class="bi bi-journal-plus me-2 text-success"></i>Add Logbook Entry</div>
                    <div class="card-body">
                        <form method="post">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="add_entry">
                            <div class="mb-3">
                                <label class="form-label" for="plan_id">Approved Work Plan</label>
                                <select class="form-select" id="plan_id" name="plan_id" required>
                                    <option value="">Select a work plan</option>
                                    <?php foreach ($plans as $plan): ?>
                                        <?php if ($plan['status'] === 'approved'): ?>
                                            <option value="<?= (int)$plan['id'] ?>"><?= e($plan['title']) ?> - <?= e($plan['academic_year']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="activity_date">Activity Date</label>
                                <input class="form-control" type="date" id="activity_date" name="activity_date" max="<?= e(date('Y-m-d')) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="activity_title">Activity Title</label>
                                <input class="form-control" id="activity_title" name="activity_title" maxlength="150" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="description">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="outcome">Remarks</label>
                                <textarea class="form-control" id="outcome" name="outcome" rows="2"></textarea>
                            </div>
                            <button class="btn btn-success" type="submit"><i class="bi bi-journal-check me-1"></i>Submit Entry</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    <?php endif; ?>

    <section class="card mb-4">
        <div class="card-header bg-white"><i class="bi bi-clipboard2-check me-2 text-primary"></i><?= $role === 'admin' ? 'Pending Work Plans' : ($role === 'student' ? 'Approved Work Plans' : 'My Work Plans') ?></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <?php if ($role !== 'teacher'): ?><th>Teacher</th><?php endif; ?>
                        <th>Plan</th>
                        <th>Academic Year</th>
                        <th>Objectives & Activities</th>
                        <th>Status</th>
                        <?php if ($role !== 'student'): ?><th>Feedback</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$plans): ?>
                        <tr><td class="text-center text-muted py-4" colspan="<?= $role === 'teacher' || $role === 'student' ? '5' : '6' ?>">No work plans to display.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($plans as $plan): ?>
                        <tr>
                            <?php if ($role !== 'teacher'): ?><td><?= e($plan['teacher_name']) ?></td><?php endif; ?>
                            <td class="fw-semibold"><?= e($plan['title']) ?></td>
                            <td><?= e($plan['academic_year']) ?></td>
                            <td class="text-wrap" style="min-width: 240px">
                                <div><?= nl2br(e($plan['objectives'])) ?></div>
                                <div class="small text-muted mt-2"><?= nl2br(e($plan['planned_activities'])) ?></div>
                            </td>
                            <td><span class="badge <?= e($status_classes[$plan['status']] ?? 'bg-secondary') ?>"><?= e($plan['status']) ?></span></td>
                            <?php if ($role !== 'student'): ?>
                                <td style="min-width: 230px">
                                    <?php if ($role === 'admin'): ?>
                                        <form method="post">
                                            <?= csrf_input() ?>
                                            <input type="hidden" name="action" value="review">
                                            <input type="hidden" name="type" value="plan">
                                            <input type="hidden" name="record_id" value="<?= (int)$plan['id'] ?>">
                                            <label class="form-label visually-hidden" for="plan_feedback_<?= (int)$plan['id'] ?>">Admin feedback</label>
                                            <textarea class="form-control form-control-sm mb-2" id="plan_feedback_<?= (int)$plan['id'] ?>" name="feedback" rows="2" placeholder="Feedback (optional)"></textarea>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-success" name="status" value="approved"><i class="bi bi-check-lg me-1"></i>Approve</button>
                                                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected"><i class="bi bi-x-lg me-1"></i>Reject</button>
                                            </div>
                                        </form>
                                    <?php elseif (!empty($plan['admin_feedback'])): ?>
                                        <span class="small"><?= nl2br(e($plan['admin_feedback'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">No feedback yet</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mb-4">
        <div class="card-header bg-white"><i class="bi bi-journal-text me-2 text-success"></i><?= $role === 'admin' ? 'Pending Logbook Entries' : ($role === 'student' ? 'Approved Logbook Entries' : 'My Logbook Entries') ?></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <?php if ($role !== 'teacher'): ?><th>Teacher</th><?php endif; ?>
                        <th>Date</th>
                        <th>Work Plan</th>
                        <th>Activity & Description</th>
                        <th>Outcome</th>
                        <th>Status</th>
                        <?php if ($role !== 'student'): ?><th>Feedback</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$entries): ?>
                        <tr><td class="text-center text-muted py-4" colspan="<?= $role === 'teacher' || $role === 'student' ? '6' : '7' ?>">No logbook entries to display.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <?php if ($role !== 'teacher'): ?><td><?= e($entry['teacher_name']) ?></td><?php endif; ?>
                            <td class="text-nowrap"><?= e(format_date($entry['activity_date'])) ?></td>
                            <td><?= e($entry['plan_title']) ?></td>
                            <td style="min-width: 220px"><strong><?= e($entry['activity_title']) ?></strong><div class="small text-muted mt-1"><?= nl2br(e($entry['description'])) ?></div></td>
                            <td><?= nl2br(e($entry['outcome'])) ?></td>
                            <td><span class="badge <?= e($status_classes[$entry['status']] ?? 'bg-secondary') ?>"><?= e($entry['status']) ?></span></td>
                            <?php if ($role !== 'student'): ?>
                                <td style="min-width: 230px">
                                    <?php if ($role === 'admin'): ?>
                                        <form method="post">
                                            <?= csrf_input() ?>
                                            <input type="hidden" name="action" value="review">
                                            <input type="hidden" name="type" value="entry">
                                            <input type="hidden" name="record_id" value="<?= (int)$entry['id'] ?>">
                                            <label class="form-label visually-hidden" for="entry_feedback_<?= (int)$entry['id'] ?>">Admin feedback</label>
                                            <textarea class="form-control form-control-sm mb-2" id="entry_feedback_<?= (int)$entry['id'] ?>" name="feedback" rows="2" placeholder="Feedback (optional)"></textarea>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-success" name="status" value="approved"><i class="bi bi-check-lg me-1"></i>Approve</button>
                                                <button class="btn btn-sm btn-outline-danger" name="status" value="rejected"><i class="bi bi-x-lg me-1"></i>Reject</button>
                                            </div>
                                        </form>
                                    <?php elseif (!empty($entry['admin_feedback'])): ?>
                                        <span class="small"><?= nl2br(e($entry['admin_feedback'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">No feedback yet</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>