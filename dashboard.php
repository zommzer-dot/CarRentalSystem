<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION["admin_name"] ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>Car<span style="color:var(--accent);">Rental</span></h2>

        <p class="admin-sidebar-label">ADMIN PANEL</p>

        <a href="dashboard.php" class="active-link">Dashboard</a>
        <a href="cars.php">Manage Cars</a>
        <a href="offices.php">Manage Offices</a>
        <a href="reservations.php">Reservations</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">System Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <header class="admin-topbar">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Manage your car rental system from one place.</p>
            </div>

            <div class="admin-welcome">
                Welcome, <strong>
                    <?php echo htmlspecialchars($admin_name); ?>
                </strong>
            </div>
        </header>

        <section class="admin-welcome-card">
            <h2>Welcome Back, <?php echo htmlspecialchars($admin_name); ?>!</h2>
            <p>
                Choose one of the management sections below to manage
                your car rental system.
            </p>
        </section>

        <h2 class="admin-section-title">Management</h2>

        <div class="admin-management-grid">

            <a href="cars.php" class="admin-management-card">
                <div class="management-icon">01</div>
                <h3>Manage Cars</h3>
                <p>Add, edit and manage available rental cars.</p>
                <span>Open Section →</span>
            </a>

            <a href="offices.php" class="admin-management-card">
                <div class="management-icon">02</div>
                <h3>Manage Offices</h3>
                <p>Manage rental offices and their information.</p>
                <span>Open Section →</span>
            </a>

            <a href="reservations.php" class="admin-management-card">
                <div class="management-icon">03</div>
                <h3>Reservations</h3>
                <p>View and manage customer reservations.</p>
                <span>Open Section →</span>
            </a>

            <a href="payments.php" class="admin-management-card">
                <div class="management-icon">04</div>
                <h3>Payments</h3>
                <p>Review and manage customer payments.</p>
                <span>Open Section →</span>
            </a>

            <a href="reports.php" class="admin-management-card">
                <div class="management-icon">05</div>
                <h3>System Reports</h3>
                <p>View reports and system activity.</p>
                <span>Open Section →</span>
            </a>

        </div>

        <footer class="admin-footer">
            <p>© 2026 Car Rental System. All Rights Reserved.</p>
        </footer>

    </main>

</div>

</body>
</html>