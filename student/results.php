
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

$stmt = $conn->prepare(
    "SELECT results.*, assessments.title, skills.skill_name
     FROM results
     JOIN assessments ON results.assessment_id = assessments.id
     LEFT JOIN skills ON assessments.skill_id = skills.id
     WHERE results.student_id = ?
     ORDER BY results.id DESC"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_attempts = count($results);
$total_percentage = 0;
$highest_score = 0;
$skill_performance = [];

foreach ($results as $result) {
    $percentage = 0;

    if ($result['total_marks'] > 0) {
        $percentage = ($result['score'] / $result['total_marks']) * 100;
    }

    $total_percentage += $percentage;

    if ($percentage > $highest_score) {
        $highest_score = $percentage;
    }

    $skill = $result['skill_name'] ?? 'Unassigned';

    if (!isset($skill_performance[$skill])) {
        $skill_performance[$skill] = [
            'attempts' => 0,
            'total_percentage' => 0
        ];
    }

    $skill_performance[$skill]['attempts']++;
    $skill_performance[$skill]['total_percentage'] += $percentage;
}

$average_score = 0;

if ($total_attempts > 0) {
    $average_score = round($total_percentage / $total_attempts, 1);
}

$highest_score = round($highest_score, 1);

$page_title = "My Results";
require_once __DIR__ . "/../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">STUDENT PERFORMANCE</span>
                <h2 class="fw-bold">My Results<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">Track your assessment scores and skill development.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">
                <i class="bi bi-arrow-left me-2"></i>Dashboard
            </a>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Total Attempts</span>
                            <i class="bi bi-clipboard-check fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $total_attempts; ?></h2>
                        <small class="text-secondary">Assessments attempted</small>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Average Score</span>
                            <i class="bi bi-graph-up fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $average_score; ?>%</h2>
                        <small class="text-secondary">Across all attempts</small>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Highest Score</span>
                            <i class="bi bi-trophy fs-4 text-warning"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $highest_score; ?>%</h2>
                        <small class="text-secondary">Best assessment performance</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Assessment History</h5>

                        <?php if ($total_attempts > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Assessment</th>
                                            <th>Skill</th>
                                            <th>Marks</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $result) { ?>
                                            <?php
                                            $percentage = 0;

                                            if ($result['total_marks'] > 0) {
                                                $percentage = round(($result['score'] / $result['total_marks']) * 100, 1);
                                            }

                                            if ($percentage >= 80) {
                                                $badge = "bg-success-subtle text-success";
                                            } elseif ($percentage >= 50) {
                                                $badge = "bg-warning-subtle text-warning";
                                            } else {
                                                $badge = "bg-danger-subtle text-danger";
                                            }
                                            ?>
                                            <tr>
                                                <td class="fw-semibold">
                                                    <?php echo htmlspecialchars($result['title']); ?>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($result['skill_name'] ?? 'Unassigned'); ?>
                                                </td>
                                                <td>
                                                    <?php echo (int) $result['score']; ?>/<?php echo (int) $result['total_marks']; ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo $badge; ?>">
                                                        <?php echo $percentage; ?>%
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
                                <p class="text-secondary">Complete an assessment to view your results.</p>
                                <a href="dashboard.php" class="btn btn-primary">Explore Assessments</a>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Skill Performance</h5>

                        <?php if (!empty($skill_performance)) { ?>
                            <?php foreach ($skill_performance as $skill => $data) { ?>
                                <?php
                                $skill_average = round($data['total_percentage'] / $data['attempts'], 1);
                                $bar_width = max(0, min(100, $skill_average));
                                ?>
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="fw-semibold">
                                            <?php echo htmlspecialchars($skill); ?>
                                        </span>
                                        <span class="text-secondary">
                                            <?php echo $skill_average; ?>%
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 9px;">
                                        <div class="progress-bar bg-primary"
                                             style="width: <?php echo $bar_width; ?>%;">
                                        </div>
                                    </div>
                                    <small class="text-secondary">
                                        <?php echo $data['attempts']; ?> attempt(s)
                                    </small>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="text-center py-5">
                                <i class="bi bi-bar-chart fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Skill Data</h5>
                                <p class="text-secondary mb-0">Your skill performance will appear here.</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Performance Guide</h5>
                <div class="row g-3">
                    <div class="col-md-4">
                        <span class="badge bg-success-subtle text-success mb-2">80% - 100%</span>
                        <h6 class="fw-bold">Excellent</h6>
                        <p class="text-secondary small mb-0">Strong understanding of the assessed skill.</p>
                    </div>
                    <div class="col-md-4">
                        <span class="badge bg-warning-subtle text-warning mb-2">50% - 79%</span>
                        <h6 class="fw-bold">Developing</h6>
                        <p class="text-secondary small mb-0">Good progress with room for improvement.</p>
                    </div>
                    <div class="col-md-4">
                        <span class="badge bg-danger-subtle text-danger mb-2">Below 50%</span>
                        <h6 class="fw-bold">Needs Improvement</h6>
                        <p class="text-secondary small mb-0">Additional practice is recommended.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>
