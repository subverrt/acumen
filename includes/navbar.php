<?php
$page_title = $page_title ?? "ACUMEN";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | ACUMEN</title>
    <link rel="stylesheet" href="/acumen/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/acumen/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white py-3">
        <div class="container">
            <a class="navbar-brand fw-bold fs-3" href="/acumen/index.php">
                ACUMEN<span class="text-primary">.</span>
            </a>
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav mx-auto gap-lg-3">
                    <li class="nav-item">
                        <a class="nav-link" href="/acumen/index.php#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/acumen/index.php#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/acumen/index.php#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/acumen/index.php#how-it-works">How It Works</a>
                    </li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if (isset($_SESSION['id'])) { ?>
                        <?php if (($_SESSION['role'] ?? '') == 'admin') { ?>
                            <a href="/acumen/admin/dashboard.php" class="btn btn-primary">Dashboard</a>
                        <?php } else { ?>
                            <a href="/acumen/student/dashboard.php" class="btn btn-primary">Dashboard</a>
                        <?php } ?>
                        <a href="/acumen/logout.php" class="btn btn-outline-dark">Logout</a>
                    <?php } else { ?>
                        <a href="/acumen/login.php" class="btn btn-outline-dark">Login</a>
                        <a href="/acumen/register.php" class="btn btn-primary">Get Started</a>
                    <?php } ?>
                </div>
            </div>
        </div>
    </nav>
