<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}
if (($_SESSION['role'] ?? '') != 'admin') {
    http_response_code(403);
    exit("Access Denied!");
}

$conn = get_connection();
$msg = "";
$error = "";
$edit_question = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $assessment_id = (int) ($_POST['assessment_id'] ?? 0);
    $question_text = trim($_POST['question_text'] ?? '');
    $option_a = trim($_POST['option_a'] ?? '');
    $option_b = trim($_POST['option_b'] ?? '');
    $option_c = trim($_POST['option_c'] ?? '');
    $option_d = trim($_POST['option_d'] ?? '');
    $correct_answer = $_POST['correct_answer'] ?? '';
    $marks = (int) ($_POST['marks'] ?? 0);

    try {
        if ($action == 'add' || $action == 'update') {
            if ($assessment_id <= 0 || $question_text == '' ||
                $option_a == '' || $option_b == '' ||
                $option_c == '' || $option_d == '') {
                $error = "Please fill in all required fields.";
            } elseif (!in_array($correct_answer, ['A', 'B', 'C', 'D'], true)) {
                $error = "Please select a valid correct answer.";
            } elseif ($marks <= 0) {
                $error = "Marks must be greater than zero.";
            } elseif ($action == 'update' && $id <= 0) {
                $error = "Invalid question.";
            } else {
                $stmt = $conn->prepare("SELECT id FROM assessments WHERE id = ?");
                $stmt->bind_param("i", $assessment_id);
                $stmt->execute();
                $exists = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if (!$exists) {
                    $error = "Selected assessment does not exist.";
                } elseif ($action == 'add') {
                    $stmt = $conn->prepare(
                        "INSERT INTO questions
                        (assessment_id, question_text, option_a, option_b,
                         option_c, option_d, correct_answer, marks)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "issssssi",
                        $assessment_id, $question_text, $option_a, $option_b,
                        $option_c, $option_d, $correct_answer, $marks
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: questions.php?msg=added");
                    exit();
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE questions
                         SET assessment_id = ?, question_text = ?,
                         option_a = ?, option_b = ?, option_c = ?,
                         option_d = ?, correct_answer = ?, marks = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param(
                        "issssssii",
                        $assessment_id, $question_text, $option_a, $option_b,
                        $option_c, $option_d, $correct_answer, $marks, $id
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: questions.php?msg=updated");
                    exit();
                }
            }
        } elseif ($action == 'delete' && $id > 0) {
            $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            header("Location: questions.php?msg=deleted");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        $error = "Database error. Please try again.";
        error_log($e->getMessage());
    }
}

if (isset($_GET['msg'])) {
    $messages = [
        'added' => 'Question added successfully!',
        'updated' => 'Question updated successfully!',
        'deleted' => 'Question deleted successfully!'
    ];
    $msg = $messages[$_GET['msg']] ?? '';
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $edit_question = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$assessments = $conn->query(
    "SELECT id, title FROM assessments ORDER BY title ASC"
);

$questions = $conn->query(
    "SELECT questions.*, assessments.title
     FROM questions
     JOIN assessments ON questions.assessment_id = assessments.id
     ORDER BY questions.id DESC"
);

$total_questions = $questions->num_rows;

$page_title = "Manage Questions";
require_once "../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">ADMIN PANEL</span>
                <h2 class="fw-bold">Manage Questions<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">Create and manage MCQ questions for assessments.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">
                <i class="bi bi-arrow-left me-2"></i>Dashboard
            </a>
        </div>

        <?php if ($msg != '') { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
        <?php } ?>

        <?php if ($error != '') { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">
                            <?php echo $edit_question ? 'Edit Question' : 'Add New Question'; ?>
                        </h5>
                        <form method="POST" action="questions.php">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="action" value="<?php echo $edit_question ? 'update' : 'add'; ?>">

                            <?php if ($edit_question) { ?>
                                <input type="hidden" name="id" value="<?php echo (int) $edit_question['id']; ?>">
                            <?php } ?>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Select Assessment</label>
                                <select name="assessment_id" class="form-select" required>
                                    <option value="">Choose an assessment</option>
                                    <?php while ($assessment = $assessments->fetch_assoc()) { ?>
                                        <option value="<?php echo (int) $assessment['id']; ?>"
                                            <?php echo (int) ($edit_question['assessment_id'] ?? 0) == (int) $assessment['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($assessment['title']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Question</label>
                                <textarea name="question_text" class="form-control" rows="3" placeholder="Enter your question" required><?php echo htmlspecialchars($edit_question['question_text'] ?? ''); ?></textarea>
                            </div>

                            <?php foreach (['a', 'b', 'c', 'd'] as $letter) { ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">
                                        Option <?php echo strtoupper($letter); ?>
                                    </label>
                                    <input type="text"
                                           name="option_<?php echo $letter; ?>"
                                           class="form-control"
                                           maxlength="255"
                                           placeholder="Enter option <?php echo strtoupper($letter); ?>"
                                           value="<?php echo htmlspecialchars($edit_question['option_' . $letter] ?? ''); ?>"
                                           required>
                                </div>
                            <?php } ?>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Correct Answer</label>
                                <select name="correct_answer" class="form-select" required>
                                    <option value="">Choose correct option</option>
                                    <?php foreach (['A', 'B', 'C', 'D'] as $letter) { ?>
                                        <option value="<?php echo $letter; ?>"
                                            <?php echo ($edit_question['correct_answer'] ?? '') == $letter ? 'selected' : ''; ?>>
                                            Option <?php echo $letter; ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Marks</label>
                                <input type="number" name="marks" class="form-control" min="1" placeholder="e.g. 2" value="<?php echo htmlspecialchars($edit_question['marks'] ?? '1'); ?>" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle me-2"></i>
                                <?php echo $edit_question ? 'Update Question' : 'Add Question'; ?>
                            </button>

                            <?php if ($edit_question) { ?>
                                <a href="questions.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">Question Bank</h5>
                            <span class="badge bg-primary-subtle text-primary">
                                <?php echo $total_questions; ?> Questions
                            </span>
                        </div>

                        <?php if ($total_questions > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Question</th>
                                            <th>Assessment</th>
                                            <th>Answer</th>
                                            <th>Marks</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($question = $questions->fetch_assoc()) { ?>
                                            <tr>
                                                <td><?php echo (int) $question['id']; ?></td>
                                                <td><?php echo htmlspecialchars($question['question_text']); ?></td>
                                                <td><?php echo htmlspecialchars($question['title']); ?></td>
                                                <td>
                                                    <span class="badge bg-success-subtle text-success">
                                                        <?php echo htmlspecialchars($question['correct_answer']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo (int) $question['marks']; ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a href="questions.php?edit=<?php echo (int) $question['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <form method="POST" action="questions.php" onsubmit="return confirm('Are you sure you want to delete this question?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo (int) $question['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } else { ?>
                            <div class="text-center py-5">
                                <i class="bi bi-question-square fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Questions Added</h5>
                                <p class="text-secondary mb-0">Add your first question using the form.</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$conn->close();
require_once "../includes/footer.php";
?>
