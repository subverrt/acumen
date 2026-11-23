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
$edit_skill = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $action = $_POST['action'] ?? '';
    $skill_name = trim($_POST['skill_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action == 'add' || $action == 'update') {
            if ($skill_name == '' || strlen($skill_name) > 100) {
                $error = "Enter a valid skill name (maximum 100 characters).";
            } elseif ($action == 'add') {
                $stmt = $conn->prepare(
                    "INSERT INTO skills (skill_name, description) VALUES (?, ?)"
                );
                $stmt->bind_param("ss", $skill_name, $description);
                $stmt->execute();
                $stmt->close();
                header("Location: skills.php?msg=added");
                exit();
            } elseif ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE skills SET skill_name = ?, description = ? WHERE id = ?"
                );
                $stmt->bind_param("ssi", $skill_name, $description, $id);
                $stmt->execute();
                $stmt->close();
                header("Location: skills.php?msg=updated");
                exit();
            }
        } elseif ($action == 'delete' && $id > 0) {
            $stmt = $conn->prepare("DELETE FROM skills WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            header("Location: skills.php?msg=deleted");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($action == 'delete' && $e->getCode() == 1451) {
            $error = "This skill is used in an assessment and cannot be deleted.";
        } else {
            $error = "Database error. Please try again.";
        }
        error_log($e->getMessage());
    }
}

if (isset($_GET['msg'])) {
    $messages = [
        'added' => 'Skill added successfully!',
        'updated' => 'Skill updated successfully!',
        'deleted' => 'Skill deleted successfully!'
    ];
    $msg = $messages[$_GET['msg']] ?? '';
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    if ($id > 0) {
        $stmt = $conn->prepare("SELECT * FROM skills WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $edit_skill = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$skills = $conn->query("SELECT * FROM skills ORDER BY id DESC");
$total_skills = $skills->num_rows;

$page_title = "Manage Skills";
require_once "../includes/navbar.php";
?>

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">ADMIN PANEL</span>
                <h2 class="fw-bold">Manage Skills<span class="text-primary">.</span></h2>
                <p class="text-secondary mb-0">Add, update and manage skill categories.</p>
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
                        <h5 class="fw-bold mb-3">
                            <?php echo $edit_skill ? 'Edit Skill' : 'Add New Skill'; ?>
                        </h5>
                        <form method="POST" action="skills.php">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="action" value="<?php echo $edit_skill ? 'update' : 'add'; ?>">
                            <?php if ($edit_skill) { ?>
                                <input type="hidden" name="id" value="<?php echo (int) $edit_skill['id']; ?>">
                            <?php } ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Skill Name</label>
                                <input type="text" name="skill_name" class="form-control" placeholder="e.g. JavaScript" maxlength="100" value="<?php echo htmlspecialchars($edit_skill['skill_name'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="4" placeholder="Enter skill description"><?php echo htmlspecialchars($edit_skill['description'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle me-2"></i>
                                <?php echo $edit_skill ? 'Update Skill' : 'Add Skill'; ?>
                            </button>
                            <?php if ($edit_skill) { ?>
                                <a href="skills.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">All Skills</h5>
                            <span class="badge bg-primary-subtle text-primary">
                                <?php echo $total_skills; ?> Skills
                            </span>
                        </div>
                        <?php if ($total_skills > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Skill Name</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($skill = $skills->fetch_assoc()) { ?>
                                            <tr>
                                                <td><?php echo (int) $skill['id']; ?></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($skill['skill_name']); ?></td>
                                                <td class="text-secondary"><?php echo htmlspecialchars($skill['description'] ?? ''); ?></td>
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a href="skills.php?edit=<?php echo (int) $skill['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </a>
                                                        <form method="POST" action="skills.php" onsubmit="return confirm('Are you sure you want to delete this skill?');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo (int) $skill['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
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
                                <i class="bi bi-layers fs-1 text-secondary"></i>
                                <h5 class="fw-bold mt-3">No Skills Added</h5>
                                <p class="text-secondary mb-0">Add your first skill using the form.</p>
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
