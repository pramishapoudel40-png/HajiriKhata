<?php
/**
 * Students assigned to a semester and their subject enrollments.
 */

$page_title = "Semester Details";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role('admin');

$semester_id = (int)($_GET['id'] ?? 0);

try {
    $stmt = $pdo->prepare("SELECT id, name, code FROM semesters WHERE id = :id");
    $stmt->execute([':id' => $semester_id]);
    $semester = $stmt->fetch();

    if (!$semester) {
        set_flash("The selected semester could not be found.", "danger");
        header("Location: semesters.php");
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.roll_no,
            u.full_name,
            u.email,
            u.phone,
            d.name AS department_name,
            GROUP_CONCAT(
                DISTINCT CONCAT(sub.subject_code, ' - ', sub.subject_name)
                ORDER BY sub.subject_code
                SEPARATOR ', '
            ) AS subject_names
        FROM users u
        LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN subject_student ss ON ss.student_id = u.id
        LEFT JOIN subjects sub ON sub.id = ss.subject_id AND sub.semester_id = :subject_semester_id
        WHERE u.role = 'student'
          AND (
              u.semester_id = :assigned_semester_id
              OR (u.semester_id IS NULL AND sub.id IS NOT NULL)
          )
        GROUP BY u.id, u.roll_no, u.full_name, u.email, u.phone, d.name
        ORDER BY u.roll_no ASC, u.full_name ASC
    ");
    $stmt->execute([
        ':subject_semester_id' => $semester_id,
        ':assigned_semester_id' => $semester_id
    ]);
    $students = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT sub.id, sub.subject_code, sub.subject_name, sub.credit_hours, d.name AS department_name
        FROM subjects sub
        LEFT JOIN departments d ON d.id = sub.department_id
        WHERE sub.semester_id = :semester_id
        ORDER BY sub.subject_code ASC
    ");
    $stmt->execute([':semester_id' => $semester_id]);
    $subjects = $stmt->fetchAll();
} catch (PDOException $e) {
    set_flash("Error fetching semester students: " . $e->getMessage(), "danger");
    $semester = $semester ?? null;
    $students = [];
    $subjects = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold text-slate-900 mb-1"><?= e($semester['name'] ?? 'Semester') ?> Overview</h3>
            <p class="text-muted mb-0">Semester code: <?= e($semester['code'] ?? '') ?>. View its subjects and student roster below.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="subjects.php?semester_id=<?= (int)$semester_id ?>&amp;open_add=1" class="btn btn-primary">
                <i class="bi bi-book-half me-1"></i> Add Subject
            </a>
            <a href="students.php?semester_id=<?= (int)$semester_id ?>" class="btn btn-outline-primary">
                <i class="bi bi-person-plus me-1"></i> Add Student
            </a>
            <a href="semesters.php" class="btn btn-light">Back to Semesters</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="card card-stat p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Subjects</span>
                        <h3 class="fw-bold my-1 text-slate-800"><?= count($subjects) ?></h3>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="bi bi-book-half"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="card card-stat p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Students</span>
                        <h3 class="fw-bold my-1 text-slate-800"><?= count($students) ?></h3>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-book text-info me-2"></i>Subjects in this Semester</span>
            <span class="badge bg-info"><?= count($subjects) ?> Subjects</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Department</th>
                            <th>Credits</th>
                            <th class="text-end">Enrollment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No subjects have been added to this semester yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><span class="badge bg-light text-primary border"><?= e($subject['subject_code']) ?></span></td>
                                    <td class="fw-semibold"><?= e($subject['subject_name']) ?></td>
                                    <td><?= e($subject['department_name'] ?? 'Unassigned') ?></td>
                                    <td><?= (int)$subject['credit_hours'] ?></td>
                                    <td class="text-end">
                                        <a href="assign_students.php?subject_id=<?= (int)$subject['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-person-plus me-1"></i> Manage Students
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-people text-primary me-2"></i>Student Roster</span>
            <span class="badge bg-primary"><?= count($students) ?> Students</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Roll Number</th>
                            <th>Student Name</th>
                            <th>Department</th>
                            <th>Email / Phone</th>
                            <th>Enrolled Subjects</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No students are assigned to this semester yet.
                                    Use Add Student to create one or update an existing student's semester.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?= e($student['roll_no'] ?? 'N/A') ?></span></td>
                                    <td class="fw-semibold"><?= e($student['full_name']) ?></td>
                                    <td><?= e($student['department_name'] ?? 'Unassigned') ?></td>
                                    <td>
                                        <div><?= e($student['email']) ?></div>
                                        <small class="text-muted"><?= e($student['phone'] ?? 'No phone') ?></small>
                                    </td>
                                    <td><?= e($student['subject_names'] ?: 'Not enrolled in subjects') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
