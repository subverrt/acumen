<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}
if (($_SESSION['role'] ?? '') != 'admin') {
    http_response_code(403);
    exit("Access Denied!");
}

$conn = get_connection();
$students = $conn->query(
    "SELECT users.id, users.name, users.email,
     COUNT(results.id) AS total_attempts,
     ROUND(AVG(results.score * 100.0 / NULLIF(results.total_marks, 0)), 1) AS average_score
     FROM users
     LEFT JOIN results ON users.id = results.student_id
     WHERE users.role = 'student'
     GROUP BY users.id, users.name, users.email
     ORDER BY users.id DESC"
);
$total_students = $students->num_rows;
$selected_student = null;
$student_results = [];

if (isset($_GET['id'])) {
    $student_id = (int) $_GET['id'];
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ? AND role = 'student'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($selected_student) {
        $stmt = $conn->prepare(
            "SELECT results.score, results.total_marks, assessments.title, skills.skill_name
             FROM results
             JOIN assessments ON results.assessment_id = assessments.id
             LEFT JOIN skills ON assessments.skill_id = skills.id
             WHERE results.student_id = ?
             ORDER BY results.id DESC"
        );
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $student_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$page_title = "Student Results";
require_once __DIR__ . "/../includes/navbar.php";
?>
<section class="bg-light py-5" style="min-height: 75vh;">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">ADMIN PANEL</span>
                <h2 class="fw-bold">Student Results<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">View registered students and their assessment performance.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">
                <i class="bi bi-arrow-left me-2"></i>Dashboard
            </a>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Registered Students</h5>
                    <span class="badge bg-primary-subtle text-primary"><?= $total_students ?> Students</span>
                </div>
                <?php if ($total_students > 0) { ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Email Address</th>
                                    <th>Attempts</th>
                                    <th>Average Score</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $students->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?= (int) $student['id'] ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($student['name']) ?></td>
                                        <td class="text-secondary"><?= htmlspecialchars($student['email']) ?></td>
                                        <td><?= (int) $student['total_attempts'] ?></td>
                                        <td>
                                            <?php if ($student['average_score'] !== null) { ?>
                                                <span class="badge bg-primary-subtle text-primary"><?= $student['average_score'] ?>%</span>
                                            <?php } else { ?>
                                                <span class="text-secondary">Not Assessed</span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <a href="students.php?id=<?= (int) $student['id'] ?>#student-results" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1"></i>View Results
                                            </a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people fs-1 text-secondary"></i>
                        <h5 class="fw-bold mt-3">No Students Registered</h5>
                        <p class="text-secondary mb-0">Registered students will appear here.</p>
                    </div>
                <?php } ?>
            </div>
        </div>

        <?php if (isset($_GET['id'])) { ?>
            <div class="card border-0 shadow-sm" id="student-results">
                <div class="card-body p-4">
                    <?php if ($selected_student) { ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                            <div>
                                <h4 class="fw-bold mb-1"><?= htmlspecialchars($selected_student['name']) ?></h4>
                                <p class="text-secondary mb-0"><?= htmlspecialchars($selected_student['email']) ?></p>
                            </div>
                            <a href="students.php" class="btn btn-outline-dark btn-sm">Close</a>
                        </div>
                        <h5 class="fw-bold mb-3">Assessment History</h5>
                        <?php if (count($student_results) > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Assessment</th>
                                            <th>Skill</th>
                                            <th>Score</th>
                                            <th>Percentage</th>
                                            <th>Performance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($student_results as $result) { ?>
                                            <?php
                                            $percentage = $result['total_marks'] > 0
                                                ? round($result['score'] / $result['total_marks'] * 100, 1)
                                                : null;
                                            if ($percentage === null) {
                                                $level = "Not Assessed";
                                                $color = "secondary";
                                            } elseif ($percentage >= 80) {
                                                $level = "Excellent";
                                                $color = "success";
                                            } elseif ($percentage >= 50) {
                                                $level = "Developing";
                                                $color = "warning";
                                            } else {
                                                $level = "Needs Improvement";
                                                $color = "danger";
                                            }
                                            ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars($result['title']) ?></td>
                                                <td><?= htmlspecialchars($result['skill_name'] ?? 'Unassigned') ?></td>
                                                <td><?= (int) $result['score'] ?>/<?= (int) $result['total_marks'] ?></td>
                                                <td><?= $percentage !== null ? $percentage . '%' : 'N/A' ?></td>
                                                <td><span class="badge bg-<?= $color ?>-subtle text-<?= $color ?>"><?= $level ?></span></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } else { ?>
                            <div class="text-center py-5">
                                <i class="bi bi-clipboard-x fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Results Yet</h5>
                                <p class="text-secondary mb-0">This student has not completed any assessments.</p>
                            </div>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="alert alert-warning mb-0">Student not found.</div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </div>
</section>
<?php
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>
