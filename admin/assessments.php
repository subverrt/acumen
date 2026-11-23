<?php
session_start();
require_once "../config/db.php";

if(!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit();
}
if(($_SESSION['role'] ?? '') != 'admin') {
    http_response_code(403);
    exit("Access Denied!");
}

$conn = get_connection();
$msg = "";
$error = "";
$edit_assessment = null;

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
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $skill_id = (int) ($_POST['skill_id'] ?? 0);
    $duration = (int) ($_POST['duration'] ?? 0);
    $total_marks = (int) ($_POST['total_marks'] ?? 0);

    try {
        if ($action == 'add' || $action == 'update') {
            if ($title == '' || strlen($title) > 150) {
                $error = "Enter a valid assessment title.";
            } elseif ($skill_id <= 0) {
                $error = "Please select a skill.";
            } elseif ($duration <= 0 || $total_marks <= 0) {
                $error = "Duration and total marks must be greater than zero.";
            } else {
                $stmt = $conn->prepare("SELECT id FROM skills WHERE id = ?");
                $stmt->bind_param("i", $skill_id);
                $stmt->execute();
                $skill_exists = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if (!$skill_exists) {
                    $error = "Selected skill does not exist.";
                } elseif ($action == 'add') {
                    $stmt = $conn->prepare(
                        "INSERT INTO assessments
                         (title, description, skill_id, duration, total_marks)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("ssiii", $title, $description, $skill_id, $duration, $total_marks);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: assessments.php?msg=added");
                    exit();
                } elseif ($id > 0) {
                    $stmt = $conn->prepare(
                        "UPDATE assessments
                         SET title = ?, description = ?, skill_id = ?, duration = ?, total_marks = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param("ssiiii", $title, $description, $skill_id, $duration, $total_marks, $id);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: assessments.php?msg=updated");
                    exit();
                }
            }
        } elseif ($action == 'delete' && $id > 0) {
            $stmt = $conn->prepare("DELETE FROM assessments WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            header("Location: assessments.php?msg=deleted");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($action == 'delete' && $e->getCode() == 1451) {
            $error = "This assessment has questions or results and cannot be deleted.";
        } else {
            $error = "Database error. Please try again.";
        }
        error_log($e->getMessage());
    }
}

if (isset($_GET['msg'])) {
    $messages = [
        'added' => 'Assessment added successfully!',
        'updated' => 'Assessment updated successfully!',
        'deleted' => 'Assessment deleted successfully!'
    ];
    $msg = $messages[$_GET['msg']] ?? '';
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM assessments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $edit_assessment = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$skills = $conn->query("SELECT id, skill_name FROM skills ORDER BY skill_name ASC");

$assessments = $conn->query(
    "SELECT assessments.*, skills.skill_name
     FROM assessments
     LEFT JOIN skills ON assessments.skill_id = skills.id
     ORDER BY assessments.id DESC"
);

$total_assessments = $assessments->num_rows;

$page_title = "Manage Assessments";
require_once "../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">ADMIN PANEL</span>
                <h2 class="fw-bold">Manage Assessments<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">Create and manage skill-based assessments.</p>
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
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">
                            <?php echo $edit_assessment ? 'Edit Assessment' : 'Create Assessment'; ?>
                        </h5>

                        <form method="POST" action="assessments.php">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="action" value="<?php echo $edit_assessment ? 'update' : 'add'; ?>">

                            <?php if ($edit_assessment) { ?>
                                <input type="hidden" name="id" value="<?php echo (int) $edit_assessment['id']; ?>">
                            <?php } ?>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Assessment Title</label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. PHP Fundamentals" maxlength="150" value="<?php echo htmlspecialchars($edit_assessment['title'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Enter assessment description"><?php echo htmlspecialchars($edit_assessment['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Select Skill</label>
                                <select name="skill_id" class="form-select" required>
                                    <option value="">Choose a skill</option>
                                    <?php while ($skill = $skills->fetch_assoc()) { ?>
                                        <option value="<?php echo (int) $skill['id']; ?>"
                                            <?php echo (int) ($edit_assessment['skill_id'] ?? 0) == (int) $skill['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Duration (Minutes)</label>
                                <input type="number" name="duration" class="form-control" min="1" placeholder="e.g. 30" value="<?php echo htmlspecialchars($edit_assessment['duration'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Total Marks</label>
                                <input type="number" name="total_marks" class="form-control" min="1" placeholder="e.g. 20" value="<?php echo htmlspecialchars($edit_assessment['total_marks'] ?? ''); ?>" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle me-2"></i>
                                <?php echo $edit_assessment ? 'Update Assessment' : 'Create Assessment'; ?>
                            </button>

                            <?php if ($edit_assessment) { ?>
                                <a href="assessments.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">All Assessments</h5>
                            <span class="badge bg-primary-subtle text-primary">
                                <?php echo $total_assessments; ?> Assessments
                            </span>
                        </div>

                        <?php if ($total_assessments > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Assessment</th>
                                            <th>Skill</th>
                                            <th>Duration</th>
                                            <th>Marks</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($assessment = $assessments->fetch_assoc()) { ?>
                                            <tr>
                                                <td><?php echo (int) $assessment['id']; ?></td>
                                                <td>
                                                    <span class="fw-semibold">
                                                        <?php echo htmlspecialchars($assessment['title']); ?>
                                                    </span>
                                                    <div class="small text-secondary">
                                                        <?php echo htmlspecialchars($assessment['description'] ?? ''); ?>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($assessment['skill_name'] ?? 'Not Assigned'); ?></td>
                                                <td><?php echo (int) $assessment['duration']; ?> min</td>
                                                <td><?php echo (int) $assessment['total_marks']; ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a href="assessments.php?edit=<?php echo (int) $assessment['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <form method="POST" action="assessments.php" onsubmit="return confirm('Are you sure you want to delete this assessment?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo (int) $assessment['id']; ?>">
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
                                <i class="bi bi-clipboard-check fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Assessments Available</h5>
                                <p class="text-secondary mb-0">Create your first assessment using the form.</p>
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
require_once  "../includes/footer.php";
?>
