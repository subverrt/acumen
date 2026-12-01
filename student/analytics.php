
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

$skills = $conn->query("SELECT * FROM skills ORDER BY skill_name ASC");

$stmt = $conn->prepare(
    "SELECT results.score, results.total_marks, assessments.skill_id
     FROM results
     JOIN assessments ON results.assessment_id = assessments.id
     WHERE results.student_id = ?"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$results = $stmt->get_result();

$skill_data = [];
$total_attempts = 0;
$total_percentage = 0;

while ($row = $results->fetch_assoc()) {
    $skill_id = (int) $row['skill_id'];
    $percentage = 0;

    if ($row['total_marks'] > 0) {
        $percentage = ($row['score'] / $row['total_marks']) * 100;
    }

    $total_attempts++;
    $total_percentage += $percentage;

    if (!isset($skill_data[$skill_id])) {
        $skill_data[$skill_id] = [
            'attempts' => 0,
            'total_percentage' => 0
        ];
    }

    $skill_data[$skill_id]['attempts']++;
    $skill_data[$skill_id]['total_percentage'] += $percentage;
}

$stmt->close();

$average_score = 0;

if ($total_attempts > 0) {
    $average_score = round($total_percentage / $total_attempts, 1);
}

$skill_analysis = [];
$strong_skills = 0;
$developing_skills = 0;
$weak_skills = 0;
$assessed_skills = 0;

while ($skill = $skills->fetch_assoc()) {
    $id = (int) $skill['id'];
    $attempts = $skill_data[$id]['attempts'] ?? 0;
    $average = 0;
    $level = "Not Assessed";
    $color = "secondary";
    $recommendation = "Take an assessment to evaluate this skill.";

    if ($attempts > 0) {
        $assessed_skills++;

        $average = round(
            $skill_data[$id]['total_percentage'] / $attempts,
            1
        );

        if ($average >= 80) {
            $level = "Excellent";
            $color = "success";
            $recommendation = "Excellent performance! Continue practicing advanced concepts.";
            $strong_skills++;
        } elseif ($average >= 50) {
            $level = "Developing";
            $color = "warning";
            $recommendation = "Review important concepts and practice more questions.";
            $developing_skills++;
        } else {
            $level = "Needs Improvement";
            $color = "danger";
            $recommendation = "Focus on fundamentals and attempt more assessments.";
            $weak_skills++;
        }
    }

    $skill_analysis[] = [
        'name' => $skill['skill_name'],
        'attempts' => $attempts,
        'average' => $average,
        'level' => $level,
        'color' => $color,
        'recommendation' => $recommendation
    ];
}

$total_skills = count($skill_analysis);
$unassessed_skills = $total_skills - $assessed_skills;

$page_title = "Skill Analytics";
require_once __DIR__ . "/../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">SKILL ANALYTICS</span>
                <h2 class="fw-bold">Competency Analysis<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">Discover your strengths and identify areas for improvement.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">
                <i class="bi bi-arrow-left me-2"></i>Dashboard
            </a>
        </div>

        <div class="row g-4 mb-5">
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

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Skills Assessed</span>
                            <i class="bi bi-check-circle fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $assessed_skills; ?></h2>
                        <small class="text-secondary">Out of <?php echo $total_skills; ?> skills</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Strong Skills</span>
                            <i class="bi bi-trophy fs-4 text-success"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $strong_skills; ?></h2>
                        <small class="text-secondary">Skills scoring 80% or above</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">Improvement Areas</span>
                            <i class="bi bi-bullseye fs-4 text-warning"></i>
                        </div>
                        <h2 class="fw-bold"><?php echo $developing_skills + $weak_skills; ?></h2>
                        <small class="text-secondary">Skills scoring below 80%</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Skill Competency Overview</h5>

                        <?php if ($total_skills > 0) { ?>
                            <?php foreach ($skill_analysis as $skill) { ?>
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <h6 class="fw-semibold mb-1">
                                                <?php echo htmlspecialchars($skill['name']); ?>
                                            </h6>
                                            <small class="text-secondary">
                                                <?php echo $skill['attempts']; ?> attempt(s)
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <span class="fw-bold">
                                                <?php echo $skill['attempts'] > 0 ? $skill['average'] . '%' : '—'; ?>
                                            </span>
                                            <div>
                                                <span class="badge bg-<?php echo $skill['color']; ?>-subtle text-<?php echo $skill['color']; ?>">
                                                    <?php echo $skill['level']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar bg-<?php echo $skill['color']; ?>"
                                             style="width: <?php echo max(0, min(100, $skill['average'])); ?>%;">
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="text-center py-5">
                                <i class="bi bi-bar-chart fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Skills Available</h5>
                                <p class="text-secondary mb-0">Skills will appear once added by the administrator.</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Competency Summary</h5>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">
                                <i class="bi bi-circle-fill text-success me-2"></i>Excellent
                            </span>
                            <span class="fw-bold"><?php echo $strong_skills; ?></span>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">
                                <i class="bi bi-circle-fill text-warning me-2"></i>Developing
                            </span>
                            <span class="fw-bold"><?php echo $developing_skills; ?></span>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">
                                <i class="bi bi-circle-fill text-danger me-2"></i>Needs Improvement
                            </span>
                            <span class="fw-bold"><?php echo $weak_skills; ?></span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span class="text-secondary">
                                <i class="bi bi-circle-fill text-secondary me-2"></i>Not Assessed
                            </span>
                            <span class="fw-bold"><?php echo $unassessed_skills; ?></span>
                        </div>

                        <hr class="my-4">

                        <h6 class="fw-bold mb-3">Performance Levels</h6>
                        <p class="small text-secondary mb-2">
                            <span class="text-success fw-semibold">80% - 100%:</span> Excellent
                        </p>
                        <p class="small text-secondary mb-2">
                            <span class="text-warning fw-semibold">50% - below 80%:</span> Developing
                        </p>
                        <p class="small text-secondary mb-0">
                            <span class="text-danger fw-semibold">Below 50%:</span> Needs Improvement
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-2">Personalized Recommendations</h5>
                <p class="text-secondary mb-4">Suggested actions based on your assessment performance.</p>

                <?php if ($total_skills > 0) { ?>
                    <div class="row g-3">
                        <?php foreach ($skill_analysis as $skill) { ?>
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <h6 class="fw-bold mb-0">
                                            <?php echo htmlspecialchars($skill['name']); ?>
                                        </h6>
                                        <span class="badge bg-<?php echo $skill['color']; ?>-subtle text-<?php echo $skill['color']; ?>">
                                            <?php echo $skill['level']; ?>
                                        </span>
                                    </div>
                                    <p class="small text-secondary mb-3">
                                        <?php echo htmlspecialchars($skill['recommendation']); ?>
                                    </p>
                                    <a href="dashboard.php#assessments" class="text-primary text-decoration-none fw-semibold small">
                                        Explore Assessments
                                        <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="text-secondary mb-0">No recommendations available yet.</p>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

<?php
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>
