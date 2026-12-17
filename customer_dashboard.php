<?php
session_start();
require_once __DIR__ . "/database.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int)$_SESSION["customer_id"];

// Reservation statistics
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_reservations,
        SUM(status IN ('Pending', 'Confirmed', 'Picked Up')) AS active_reservations,
        SUM(status = 'Cancelled') AS cancelled_reservations
    FROM reservations
    WHERE customer_id = ?
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Total paid amount
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(p.amount), 0) AS total_paid
    FROM payments p
    JOIN reservations r ON p.reservation_id = r.reservation_id
    WHERE r.customer_id = ?
    AND p.payment_status = 'Paid'
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();
$payment_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Recent reservations
$stmt = $conn->prepare("
    SELECT r.reservation_id, r.pickup_date, r.return_date,
           r.total_amount, r.status, c.brand, c.model
    FROM reservations r
    JOIN cars c ON r.car_id = c.car_id
    WHERE r.customer_id = ?
    ORDER BY r.reservation_date DESC
    LIMIT 5
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();
$recent_reservations = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Dashboard | Car Rental</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

    <!-- Navbar -->
    <header>

        <nav class="navbar">

            <a href="index.php" class="logo">
                Car<span>Rental</span>
            </a>

            <div class="nav-links">

                <a href="index.php">Home</a>
                <a href="cars.php">Cars</a>
                <a href="customer_dashboard.php">Dashboard</a>
                <a href="reservations/my_reservations.php">Reservations</a>
                <a href="payments.php">Payments</a>
                <a href="logout.php">Logout</a>

            </div>

        </nav>

    </header>


    <!-- Dashboard Heading -->
    <section class="page-header">

        <div class="container">

            <h1>
                Welcome, <?php echo htmlspecialchars($_SESSION["customer_name"]); ?>
            </h1>

            <p>Manage your account and track your reservations.</p>

        </div>

    </section>


    <main class="container">

        <!-- Statistics -->
        <h2 class="section-title">My Dashboard</h2>

        <div class="dashboard-grid">

            <div class="stat-card">

                <h3>Total Reservations</h3>

                <p>
                    <?php echo $stats["total_reservations"] ?? 0; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>Active Reservations</h3>

                <p>
                    <?php echo $stats["active_reservations"] ?? 0; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>Cancelled Reservations</h3>

                <p>
                    <?php echo $stats["cancelled_reservations"] ?? 0; ?>
                </p>

            </div>


            <div class="stat-card">

                <h3>Total Paid</h3>

                <p>
                    <?php echo number_format($payment_stats["total_paid"], 2); ?>
                    <span style="font-size:14px;">EGP</span>
                </p>

            </div>

        </div>


        <!-- Recent Reservations -->
        <h2 class="section-title">Recent Reservations</h2>

        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Car</th>
                        <th>Pickup</th>
                        <th>Return</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($recent_reservations->num_rows > 0): ?>

                        <?php while ($row = $recent_reservations->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$row["reservation_id"]; ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        ($row["brand"] ?? "") . " " . $row["model"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["pickup_date"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["return_date"]); ?>
                                </td>

                                <td>
                                    <?php echo number_format($row["total_amount"], 2); ?>
                                    EGP
                                </td>

                                <td>
                                    <span class="status-badge">
                                        <?php echo htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                You don't have any reservations yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- Quick Links -->
        <h2 class="section-title">Quick Links</h2>

        <div class="quick-links">

            <a href="cars.php" class="card">
                <h3>Browse Cars</h3>
                <p>Explore available cars.</p>
            </a>

            <a href="reservations/create.php" class="card">
                <h3>Create Reservation</h3>
                <p>Book your next car.</p>
            </a>

            <a href="reservations/my_reservations.php" class="card">
                <h3>My Reservations</h3>
                <p>View and manage your bookings.</p>
            </a>

            <a href="payments.php" class="card">
                <h3>My Payments</h3>
                <p>Manage your payment records.</p>
            </a>

        </div>

    </main>


    <!-- Footer -->
    <footer class="footer">

        <p>© 2026 Car Rental System. All Rights Reserved.</p>

    </footer>

</body>
</html>

<?php
$recent_reservations->free();
?>