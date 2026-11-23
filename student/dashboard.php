<?php
session_start();
require_once __DIR__ . "/../config/db.php";
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}
if (($_SESSION['role'] ?? '') != 'student') {
    http_response_code(403);
    exit("Access Denied!");
}
$conn = get_connection();
$student_id = (int) $_SESSION['id'];
$student_name = $_SESSION['name'] ?? 'Student';

$result = $conn->query("SELECT COUNT(*) AS total FROM assessments");
$total_assessments = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) AS total FROM skills");
$total_skills = $result->fetch_assoc()['total'];

$stmt = $conn->prepare(
    "SELECT score, total_marks FROM results WHERE student_id = ?"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$results = $stmt->get_result();

$total_attempts = 0;
$total_percentage = 0;

while ($row = $results->fetch_assoc()) {
    $total_attempts++;

    if ($row['total_marks'] > 0) {
        $total_percentage += ($row['score'] / $row['total_marks']) * 100;
    }
}

$average_score = $total_attempts > 0 ? round($total_percentage / $total_attempts, 1) : 0;

$stmt->close();

$assessments = $conn->query(
    "SELECT assessments.*, skills.skill_name,
    (SELECT COUNT(*) FROM questions
     WHERE questions.assessment_id = assessments.id) AS question_count
     FROM assessments
     LEFT JOIN skills ON assessments.skill_id = skills.id
     ORDER BY assessments.id DESC"
);

$stmt = $conn->prepare(
    "SELECT results.*, assessments.title
     FROM results
     JOIN assessments ON results.assessment_id = assessments.id
     WHERE results.student_id = ?
     ORDER BY results.id DESC
     LIMIT 5"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$recent_results = $stmt->get_result();

$page_title = "Student Dashboard";
require_once __DIR__ . "/../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">STUDENT DASHBOARD</span>
                <h2 class="fw-bold">
                    Welcome back, <?php echo htmlspecialchars($student_name); ?><span class="text-primary">.</span>
                </h2>
                <p class="text-secondary mb-0">Track your progress and discover your potential.</p>
            </div>
            <a href="#assessments" class="btn btn-primary">
                <i class="bi bi-arrow-right-circle me-2"></i>Explore Assessments
            </a>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Assessments</span>
                            <i class="bi bi-journal-text fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $total_assessments; ?></h2>
                        <small class="text-secondary">Available assessments</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Skills</span>
                            <i class="bi bi-stars fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $total_skills; ?></h2>
                        <small class="text-secondary">Skill categories</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Attempts</span>
                            <i class="bi bi-clipboard-check fs-4 text-success"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $total_attempts; ?></h2>
                        <small class="text-secondary">Completed attempts</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Average Score</span>
                            <i class="bi bi-graph-up fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $average_score; ?>%</h2>
                        <small class="text-secondary">Overall performance</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <h3 class="fw-bold mb-2">Quick Access</h3>
            <p class="text-secondary mb-4">Explore your learning and performance tools.</p>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-clipboard-check fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">Take Assessment</h5>
                            <p class="text-secondary">Test your knowledge with skill-based assessments.</p>
                            <a href="#assessments" class="btn btn-outline-primary">Explore Assessments</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-bar-chart fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">My Results</h5>
                            <p class="text-secondary">View your assessment history and scores.</p>
                            <a href="results.php" class="btn btn-outline-primary">View Results</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-graph-up-arrow fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">Skill Analytics</h5>
                            <p class="text-secondary">Discover your strengths and improvement areas.</p>
                            <a href="analytics.php" class="btn btn-outline-primary">View Analytics</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="assessments" class="mb-5">
            <h3 class="fw-bold mb-2">Available Assessments</h3>
            <p class="text-secondary mb-4">Choose an assessment to evaluate your skills.</p>

            <div class="row g-4">
                <?php if ($assessments->num_rows > 0) { ?>
                    <?php while ($assessment = $assessments->fetch_assoc()) { ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="mb-3">
                                        <span class="badge bg-primary-subtle text-primary">
                                            <?php echo htmlspecialchars($assessment['skill_name'] ?? 'General'); ?>
                                        </span>
                                    </div>

                                    <h5 class="fw-bold">
                                        <?php echo htmlspecialchars($assessment['title']); ?>
                                    </h5>

                                    <p class="text-secondary">
                                        <?php echo htmlspecialchars($assessment['description'] ?? ''); ?>
                                    </p>

                                    <div class="d-flex flex-wrap gap-3 text-secondary small mb-4">
                                        <span>
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo (int) $assessment['duration']; ?> min
                                        </span>
                                        <span>
                                            <i class="bi bi-list-check me-1"></i>
                                            <?php echo (int) $assessment['question_count']; ?> Questions
                                        </span>
                                        <span>
                                            <i class="bi bi-award me-1"></i>
                                            <?php echo (int) $assessment['total_marks']; ?> Marks
                                        </span>
                                    </div>

                                    <div class="mt-auto">
                                        <?php if ($assessment['question_count'] > 0) { ?>
                                            <a href="take-assessment.php?id=<?php echo (int) $assessment['id']; ?>" class="btn btn-primary w-100">
                                                Start Assessment
                                                <i class="bi bi-arrow-right ms-2"></i>
                                            </a>
                                        <?php } else { ?>
                                            <button class="btn btn-secondary w-100" disabled>
                                                Not Available Yet
                                            </button>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-journal-x fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Assessments Available</h5>
                                <p class="text-secondary mb-0">New assessments will appear here once added.</p>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <h4 class="fw-bold mb-0">Recent Results</h4>
                    <a href="results.php" class="btn btn-sm btn-outline-primary">View All Results</a>
                </div>

                <?php if ($recent_results->num_rows > 0) { ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Assessment</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $recent_results->fetch_assoc()) { ?>
                                    <?php
                                    $percentage = $row['total_marks'] > 0
                                        ? round(($row['score'] / $row['total_marks']) * 100, 1)
                                        : 0;

                                    if ($percentage >= 80) {
                                        $level = "Excellent";
                                        $badge = "bg-success-subtle text-success";
                                    } elseif ($percentage >= 50) {
                                        $level = "Developing";
                                        $badge = "bg-warning-subtle text-warning";
                                    } else {
                                        $level = "Needs Improvement";
                                        $badge = "bg-danger-subtle text-danger";
                                    }
                                    ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </td>
                                        <td>
                                            <?php echo (int) $row['score']; ?>/<?php echo (int) $row['total_marks']; ?>
                                        </td>
                                        <td><?php echo $percentage; ?>%</td>
                                        <td>
                                            <span class="badge <?php echo $badge; ?>">
                                                <?php echo $level; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-x fs-1 text-secondary"></i>
                        <h5 class="fw-bold mt-3">No Results Yet</h5>
                        <p class="text-secondary mb-0">Complete your first assessment to see your results here.</p>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

<?php
$stmt->close();
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>