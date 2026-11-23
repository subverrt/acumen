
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
$assessment_id = (int) ($_GET['id'] ?? 0);

if ($assessment_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM assessments WHERE id = ?");
$stmt->bind_param("i", $assessment_id);
$stmt->execute();
$assessment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assessment) {
    exit("Assessment not found.");
}

$stmt = $conn->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id ASC");
$stmt->bind_param("i", $assessment_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_questions = count($questions);
$total_marks = 0;

foreach ($questions as $question) {
    $total_marks += (int) $question['marks'];
}

$timer_key = "assessment_start_" . $assessment_id;
$error = "";
$completed_result = null;

if (isset($_GET['result'])) {
    $result_id = (int) $_GET['result'];
    $stmt = $conn->prepare(
        "SELECT score, total_marks FROM results
         WHERE id = ? AND student_id = ? AND assessment_id = ?"
    );
    $stmt->bind_param("iii", $result_id, $student_id, $assessment_id);
    $stmt->execute();
    $completed_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$completed_result) {
    if (!isset($_SESSION[$timer_key])) {
        header("Location: dashboard.php");
        exit();
    }

    $duration_seconds = (int) $assessment['duration'] * 60;
    $time_expired = time() > $_SESSION[$timer_key] + $duration_seconds + 5;
    $answers = $_POST['answers'] ?? [];
    $score = 0;

    if (!$time_expired && is_array($answers)) {
        foreach ($questions as $question) {
            $question_id = (int) $question['id'];
            $given_answer = $answers[$question_id] ?? '';

            if ($given_answer === $question['correct_answer']) {
                $score += (int) $question['marks'];
            }
        }
    }

    $stmt = $conn->prepare(
        "INSERT INTO results (student_id, assessment_id, score, total_marks)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("iiii", $student_id, $assessment_id, $score, $total_marks);
    $stmt->execute();
    $result_id = $conn->insert_id;
    $stmt->close();

    unset($_SESSION[$timer_key]);

    header("Location: take-assessment.php?id=$assessment_id&result=$result_id");
    exit();
}

if (!$completed_result && $total_questions > 0) {
    if (!isset($_SESSION[$timer_key])) {
        $_SESSION[$timer_key] = time();
    }

    $remaining_seconds = max(
        0,
        (int) $assessment['duration'] * 60 - (time() - $_SESSION[$timer_key])
    );
}

$page_title = "Take Assessment";
require_once __DIR__ . "/../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container" style="max-width: 950px;">
        <?php if ($completed_result) { ?>
            <?php
            $percentage = $completed_result['total_marks'] > 0
                ? round(($completed_result['score'] / $completed_result['total_marks']) * 100, 1)
                : 0;
            ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5 text-center">
                    <i class="bi bi-check-circle-fill text-success display-3"></i>
                    <h2 class="fw-bold mt-4">Assessment Completed!</h2>
                    <p class="text-secondary">
                        Your answers have been submitted successfully.
                    </p>
                    <h1 class="display-4 fw-bold text-primary mt-4">
                        <?php echo $completed_result['score']; ?>/<?php echo $completed_result['total_marks']; ?>
                    </h1>
                    <h5 class="text-secondary">Your Score</h5>
                    <span class="badge bg-primary-subtle text-primary fs-6 mt-3">
                        <?php echo $percentage; ?>%
                    </span>
                    <div class="mt-4">
                        <a href="dashboard.php" class="btn btn-primary">
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        <?php } elseif ($total_questions == 0) { ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center p-5">
                    <i class="bi bi-exclamation-circle fs-1 text-warning"></i>
                    <h4 class="fw-bold mt-3">No Questions Available</h4>
                    <p class="text-secondary">
                        Questions have not been added to this assessment yet.
                    </p>
                    <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                </div>
            </div>
        <?php } else { ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <span class="badge bg-primary-subtle text-primary mb-3">
                        SKILL ASSESSMENT
                    </span>
                    <h2 class="fw-bold">
                        <?php echo htmlspecialchars($assessment['title']); ?>
                        <span class="text-primary">.</span>
                    </h2>
                    <p class="text-secondary mb-0">
                        <?php echo htmlspecialchars($assessment['description'] ?? ''); ?>
                    </p>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-3 px-4 text-center">
                        <small class="text-secondary">Time Remaining</small>
                        <h4 class="fw-bold text-primary mb-0" id="timer">00:00</h4>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-4 flex-wrap mb-4 text-secondary">
                <span><i class="bi bi-list-check me-2"></i><?php echo $total_questions; ?> Questions</span>
                <span><i class="bi bi-clock me-2"></i><?php echo (int) $assessment['duration']; ?> Minutes</span>
                <span><i class="bi bi-award me-2"></i><?php echo $total_marks; ?> Marks</span>
            </div>

            <form method="POST" id="assessmentForm">
                <?php foreach ($questions as $index => $question) { ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between gap-3 mb-3">
                                <h5 class="fw-bold mb-0">
                                    Q<?php echo $index + 1; ?>.
                                    <?php echo htmlspecialchars($question['question_text']); ?>
                                </h5>
                                <span class="badge bg-primary-subtle text-primary">
                                    <?php echo (int) $question['marks']; ?> Marks
                                </span>
                            </div>
                            <?php foreach (['A', 'B', 'C', 'D'] as $option) { ?>
                                <?php $field = 'option_' . strtolower($option); ?>
                                <div class="form-check border rounded p-3 ps-5 mb-2">
                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="answers[<?php echo (int) $question['id']; ?>]"
                                        id="q<?php echo (int) $question['id'] . $option; ?>"
                                        value="<?php echo $option; ?>"
                                    >
                                    <label class="form-check-label w-100" for="q<?php echo (int) $question['id'] . $option; ?>">
                                        <strong><?php echo $option; ?>.</strong>
                                        <?php echo htmlspecialchars($question[$field]); ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>

                <div class="d-flex justify-content-between align-items-center gap-3">
                    <a href="dashboard.php" class="btn btn-outline-dark">Dashboard</a>
                    <button type="submit" class="btn btn-primary px-4" id="submitBtn">
                        <i class="bi bi-send me-2"></i>Submit Assessment
                    </button>
                </div>
            </form>
        <?php } ?>
    </div>
</section>

<?php if (!$completed_result && $total_questions > 0) { ?>
<script>
let remainingSeconds = <?php echo (int) $remaining_seconds; ?>;
const timer = document.getElementById("timer");
const form = document.getElementById("assessmentForm");
const submitBtn = document.getElementById("submitBtn");
let submitting = false;

function updateTimer() {
    const minutes = Math.floor(remainingSeconds / 60);
    const seconds = remainingSeconds % 60;

    timer.textContent =
        String(minutes).padStart(2, "0") + ":" +
        String(seconds).padStart(2, "0");

    if (remainingSeconds <= 0) {
        submitting = true;
        submitBtn.disabled = true;
        form.submit();
        return;
    }

    remainingSeconds--;
}

form.addEventListener("submit", function(event) {
    if (submitting) {
        event.preventDefault();
        return;
    }

    if (!confirm("Are you sure you want to submit your assessment?")) {
        event.preventDefault();
        return;
    }

    submitting = true;
    submitBtn.disabled = true;
});

updateTimer();
setInterval(updateTimer, 1000);
</script>
<?php } ?>

<?php
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>
