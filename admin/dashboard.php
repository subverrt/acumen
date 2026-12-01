<?php
session_start();
require_once __DIR__ . "/../config/db.php";

if(!isset($_SESSION['id'])){
    header("Location: ../login.php");
    exit();
}
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    http_response_code(403);
    exit("Access Denied! Admins only.");
}
$conn = get_connection();
$admin_name = $_SESSION['name'] ?? 'Admin';

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'student'"
);
$row = $result->fetch_assoc();
$total_students = $row['total'];

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM assessments"
);
$row = $result->fetch_assoc();
$total_assessments = $row['total'];

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM questions"
);
$row = $result->fetch_assoc();
$total_questions = $row['total'];

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM skills"
);
$row = $result->fetch_assoc();
$total_skills = $row['total'];

$students = $conn->query("SELECT id, name, email FROM users WHERE role = 'student' ORDER BY id DESC LIMIT 5");
$page_title = "Admin Dashboard";

require_once __DIR__ . "/../includes/navbar.php";
?>
<!-- ADMIN DASHBOARD -->

<section class="bg-light py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-5">
            <div>
                <span class="badge bg-primary-subtle text-primary mb-3">
                    ADMIN DASHBOARD
                </span>
                <h2 class="fw-bold">
                    Welcome,
                    <?php echo htmlspecialchars($admin_name); ?>
                    <span class="text-primary">.</span>
                </h2>
                <p class="text-secondary mb-0">
                    Manage assessments, students and skills from one place.
                </p>
            </div>
            <a href="assessments.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-2"></i>
                Create Assessment
            </a>
        </div>
        
        <!-- Statistics Cards -->

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">
                                Total Students
                            </span>
                            <i class="bi bi-people fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold">
                            <?php echo $total_students; ?>
                        </h2>
                        <small class="text-secondary">
                            Registered students
                        </small>
                    </div>
                </div>
            </div>


            <!-- Assessments -->

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">
                                Assessments
                            </span>
                            <i class="bi bi-journal-text fs-4 text-primary"></i>
                        </div>
                        <h2 class="fw-bold">
                            <?php echo $total_assessments; ?>
                        </h2>
                        <small class="text-secondary">
                            Available assessments
                        </small>
                    </div>
                </div>
            </div>
            <!-- Questions -->
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">
                                Total Questions
                            </span>
                            <i class="bi bi-question-circle fs-4 text-success"></i>
                        </div>
                        <h2 class="fw-bold">
                            <?php echo $total_questions; ?>
                        </h2>
                        <small class="text-secondary">
                            Questions in database
                        </small>
                    </div>
                </div>
            </div>

            <!-- Skills -->

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-secondary">
                                Skills
                            </span>
                            <i class="bi bi-stars fs-4 text-warning"></i>
                        </div>
                        <h2 class="fw-bold">
                            <?php echo $total_skills; ?>
                        </h2>
                        <small class="text-secondary">
                            Skill categories
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Management -->

        <div class="mb-5">
            <h3 class="fw-bold mb-2">
                Quick Management
            </h3>
            <p class="text-secondary mb-4">
                Access the main administrative features.
            </p>
            <div class="row g-4">
                <!-- Manage Skills -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-layers fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">
                                Manage Skills
                            </h5>
                            <p class="text-secondary">
                                Add and manage technical skill categories.
                            </p>
                            <a href="skills.php" class="btn btn-outline-primary">
                                Manage Skills
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Manage Assessments -->

                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-clipboard-check fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">
                                Manage Assessments
                            </h5>
                            <p class="text-secondary">
                                Create and manage student assessments.
                            </p>
                            <a href="assessments.php" class="btn btn-outline-primary">
                                Manage Assessments
                            </a>
                        </div>
                    </div>
                </div>
                <!-- Manage Questions -->

                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-question-square fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">
                                Question Bank
                            </h5>
                            <p class="text-secondary">
                                Add MCQ questions and correct answers.
                            </p>
                            <a href="questions.php" class="btn btn-outline-primary">
                                Manage Questions
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-bar-chart fs-2 text-primary"></i>
                            <h5 class="fw-bold mt-3">Student Results</h5>
                            <p class="text-secondary">View student assessment scores and performance.</p>
                            <a href="students.php" class="btn btn-outline-primary">View Results</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Students -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0">
                        Recently Registered Students
                    </h4>
                    <span class="badge bg-primary-subtle text-primary">
                        Latest 5
                    </span>
                </div>
                <?php if ($students->num_rows > 0) { ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Email Address</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $students->fetch_assoc()) { ?>
                                    <tr>
                                        <td>
                                            <?php echo $student['id']; ?>
                                        </td>
                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($student['name']); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($student['email']); ?>
                                        </td>
                                        <td>
                                            <a href="students.php?id=<?php echo (int) $student['id']; ?>#student-results" class="btn btn-sm btn-outline-primary">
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
                        <h5 class="fw-bold mt-3">
                            No Students Registered
                        </h5>
                        <p class="text-secondary mb-0">
                            Registered students will appear here.
                        </p>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>
</section>


<?php
$conn->close();
require_once __DIR__ . "/../includes/footer.php";
?>
