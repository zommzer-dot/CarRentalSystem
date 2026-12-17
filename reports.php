<?php
session_start();
require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$report_type = $_GET["type"] ?? "";
$from = $_GET["from"] ?? "";
$to = $_GET["to"] ?? "";
$customer_id = (int)($_GET["customer_id"] ?? 0);
$selected_date = $_GET["date"] ?? "";

$result = null;
$message = "";

function validDate($date) {
    $d = DateTime::createFromFormat("Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

// Report 1: Reservations between two dates
if ($report_type === "reservations") {

    if (!validDate($from) || !validDate($to) || $from > $to) {
        $message = "Please enter a valid date range.";

    } else {
        $stmt = $conn->prepare("
            SELECT r.reservation_id,
                   cu.full_name,
                   c.brand,
                   c.model,
                   r.pickup_date,
                   r.return_date,
                   r.total_amount,
                   r.status
            FROM reservations r
            JOIN customers cu ON r.customer_id = cu.customer_id
            JOIN cars c ON r.car_id = c.car_id
            WHERE r.pickup_date <= ?
            AND r.return_date >= ?
            ORDER BY r.pickup_date
        ");

        $stmt->bind_param("ss", $to, $from);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}

// Report 2: All reservations for one customer
elseif ($report_type === "customer") {

    if ($customer_id <= 0) {
        $message = "Please select a customer.";

    } else {
        $stmt = $conn->prepare("
            SELECT r.reservation_id,
                   cu.full_name,
                   c.brand,
                   c.model,
                   r.pickup_date,
                   r.return_date,
                   r.total_amount,
                   r.status
            FROM reservations r
            JOIN customers cu ON r.customer_id = cu.customer_id
            JOIN cars c ON r.car_id = c.car_id
            WHERE r.customer_id = ?
            ORDER BY r.reservation_date DESC
        ");

        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}

// Report 3: Car reservations on a selected day
elseif ($report_type === "cars") {

    if (!validDate($selected_date)) {
        $message = "Please select a valid date.";

    } else {
        $stmt = $conn->prepare("
            SELECT c.car_id,
                   c.brand,
                   c.model,
                   c.plate_id,
                   c.status AS car_status,
                   r.reservation_id,
                   cu.full_name,
                   r.pickup_date,
                   r.return_date,
                   r.status AS reservation_status
            FROM cars c
            LEFT JOIN reservations r
                ON c.car_id = r.car_id
                AND r.pickup_date <= ?
                AND r.return_date > ?
                AND r.status IN ('Pending', 'Confirmed', 'Picked Up')
            LEFT JOIN customers cu
                ON r.customer_id = cu.customer_id
            ORDER BY c.car_id
        ");

        $stmt->bind_param("ss", $selected_date, $selected_date);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}

// Report 4: Payments between two dates
elseif ($report_type === "payments") {

    if (!validDate($from) || !validDate($to) || $from > $to) {
        $message = "Please enter a valid date range.";

    } else {
        $stmt = $conn->prepare("
            SELECT DATE(p.payment_date) AS payment_day,
                   COUNT(p.payment_id) AS payment_count,
                   SUM(CASE WHEN p.payment_status = 'Paid'
                       THEN p.amount ELSE 0 END) AS paid_total,
                   SUM(CASE WHEN p.payment_status = 'Pending'
                       THEN p.amount ELSE 0 END) AS pending_total,
                   SUM(CASE WHEN p.payment_status = 'Refunded'
                       THEN p.amount ELSE 0 END) AS refunded_total
            FROM payments p
            WHERE p.payment_date >= ?
            AND p.payment_date < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY DATE(p.payment_date)
            ORDER BY payment_day
        ");

        $stmt->bind_param("ss", $from, $to);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}

// Get customers for dropdown
$customers = $conn->query("
    SELECT customer_id, full_name, email
    FROM customers
    ORDER BY full_name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>Car Rental</h2>

        <p class="admin-sidebar-label">ADMIN MENU</p>

        <a href="dashboard.php">Dashboard</a>
        <a href="offices.php">Manage Offices</a>
        <a href="cars.php">Manage Cars</a>
        <a href="reservations.php">Manage Reservations</a>
        <a href="payments.php">Manage Payments</a>
        <a href="reports.php" class="active-link">Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <div class="admin-topbar">
            <div>
                <h1>System Reports</h1>
                <p>Generate and review system reports.</p>
            </div>

            <div class="admin-welcome">
                Welcome, Administrator
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Report Forms -->
        <section class="reports-grid">

            <!-- Report 1 -->
            <div class="report-card">

                <div class="report-card-header">
                    <span class="report-number">01</span>
                    <h2>Reservations Between Dates</h2>
                </div>

                <p>View reservations within a selected date range.</p>

                <form method="GET">

                    <input type="hidden" name="type" value="reservations">

                    <label>From:</label>
                    <input
                        type="date"
                        name="from"
                        value="<?php echo htmlspecialchars($report_type === "reservations" ? $from : ""); ?>"
                        required
                    >

                    <label>To:</label>
                    <input
                        type="date"
                        name="to"
                        value="<?php echo htmlspecialchars($report_type === "reservations" ? $to : ""); ?>"
                        required
                    >

                    <button type="submit">Generate Report</button>

                </form>

            </div>

            <!-- Report 2 -->
            <div class="report-card">

                <div class="report-card-header">
                    <span class="report-number">02</span>
                    <h2>Customer Reservations</h2>
                </div>

                <p>View all reservations belonging to a customer.</p>

                <form method="GET">

                    <input type="hidden" name="type" value="customer">

                    <label>Select Customer:</label>

                    <select name="customer_id" required>

                        <option value="">Select Customer</option>

                        <?php while ($customer = $customers->fetch_assoc()): ?>

                            <option
                                value="<?php echo (int)$customer["customer_id"]; ?>"
                                <?php echo $customer_id === (int)$customer["customer_id"] && $report_type === "customer" ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($customer["full_name"] . " - " . $customer["email"]); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                    <button type="submit">Generate Report</button>

                </form>

            </div>

            <!-- Report 3 -->
            <div class="report-card">

                <div class="report-card-header">
                    <span class="report-number">03</span>
                    <h2>Car Status on a Specific Day</h2>
                </div>

                <p>Check car reservations on a selected date.</p>

                <form method="GET">

                    <input type="hidden" name="type" value="cars">

                    <label>Select Date:</label>

                    <input
                        type="date"
                        name="date"
                        value="<?php echo htmlspecialchars($report_type === "cars" ? $selected_date : ""); ?>"
                        required
                    >

                    <button type="submit">Generate Report</button>

                </form>

            </div>

            <!-- Report 4 -->
            <div class="report-card">

                <div class="report-card-header">
                    <span class="report-number">04</span>
                    <h2>Daily Payments Report</h2>
                </div>

                <p>View daily paid, pending and refunded amounts.</p>

                <form method="GET">

                    <input type="hidden" name="type" value="payments">

                    <label>From:</label>

                    <input
                        type="date"
                        name="from"
                        value="<?php echo htmlspecialchars($report_type === "payments" ? $from : ""); ?>"
                        required
                    >

                    <label>To:</label>

                    <input
                        type="date"
                        name="to"
                        value="<?php echo htmlspecialchars($report_type === "payments" ? $to : ""); ?>"
                        required
                    >

                    <button type="submit">Generate Report</button>

                </form>

            </div>

        </section>

        <!-- Report Results -->
        <?php if ($result !== null): ?>

            <section class="report-results">

                <div class="report-results-header">
                    <div>
                        <h2>Report Results</h2>
                        <p>Generated report data from the database.</p>
                    </div>
                </div>

                <div class="table-container">

                    <?php if ($report_type === "payments"): ?>

                        <table>

                            <thead>
                                <tr>
                                    <th>Day</th>
                                    <th>Number of Payments</th>
                                    <th>Paid Total</th>
                                    <th>Pending Total</th>
                                    <th>Refunded Total</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($result->num_rows > 0): ?>

                                    <?php while ($row = $result->fetch_assoc()): ?>

                                        <tr>
                                            <td><?php echo htmlspecialchars($row["payment_day"]); ?></td>
                                            <td><?php echo (int)$row["payment_count"]; ?></td>
                                            <td><?php echo number_format((float)$row["paid_total"], 2); ?> EGP</td>
                                            <td><?php echo number_format((float)$row["pending_total"], 2); ?> EGP</td>
                                            <td><?php echo number_format((float)$row["refunded_total"], 2); ?> EGP</td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" class="empty-message">
                                            No payment records found for this period.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    <?php elseif ($report_type === "cars"): ?>

                        <table>

                            <thead>
                                <tr>
                                    <th>Car ID</th>
                                    <th>Car</th>
                                    <th>Plate</th>
                                    <th>Car Status</th>
                                    <th>Reservation ID</th>
                                    <th>Customer</th>
                                    <th>Reservation Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($result->num_rows > 0): ?>

                                    <?php while ($row = $result->fetch_assoc()): ?>

                                        <tr>
                                            <td><?php echo (int)$row["car_id"]; ?></td>

                                            <td>
                                                <?php echo htmlspecialchars($row["brand"] . " " . $row["model"]); ?>
                                            </td>

                                            <td><?php echo htmlspecialchars($row["plate_id"]); ?></td>

                                            <td><?php echo htmlspecialchars($row["car_status"]); ?></td>

                                            <td>
                                                <?php echo $row["reservation_id"] !== null
                                                    ? (int)$row["reservation_id"]
                                                    : "No Reservation"; ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["full_name"] ?? "-"); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["reservation_status"] ?? "-"); ?>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="empty-message">
                                            No cars found.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    <?php else: ?>

                        <table>

                            <thead>
                                <tr>
                                    <th>Reservation ID</th>
                                    <th>Customer</th>
                                    <th>Car</th>
                                    <th>Pickup</th>
                                    <th>Return</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($result->num_rows > 0): ?>

                                    <?php while ($row = $result->fetch_assoc()): ?>

                                        <tr>
                                            <td><?php echo (int)$row["reservation_id"]; ?></td>

                                            <td>
                                                <?php echo htmlspecialchars($row["full_name"]); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row["brand"] . " " . $row["model"]); ?>
                                            </td>

                                            <td><?php echo htmlspecialchars($row["pickup_date"]); ?></td>

                                            <td><?php echo htmlspecialchars($row["return_date"]); ?></td>

                                            <td>
                                                <?php echo number_format((float)$row["total_amount"], 2); ?> EGP
                                            </td>

                                            <td>
                                                <span class="status-badge status-<?php echo strtolower(str_replace(" ", "-", $row["status"])); ?>">
                                                    <?php echo htmlspecialchars($row["status"]); ?>
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="empty-message">
                                            No reservations found.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    <?php endif; ?>

                </div>

            </section>

        <?php endif; ?>

        <div class="admin-back-link">
            <a href="dashboard.php" class="btn btn-secondary">
                Back to Dashboard
            </a>
        </div>

        <footer class="admin-footer">
            Car Rental System - Admin Panel
        </footer>

    </main>

</div>

</body>
</html>