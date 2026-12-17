<?php
session_start();
require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "success";

$allowed_statuses = [
    "Pending",
    "Confirmed",
    "Picked Up",
    "Completed",
    "Cancelled"
];

// Update reservation status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $reservation_id = (int)($_POST["reservation_id"] ?? 0);
    $new_status = $_POST["status"] ?? "";

    if (!in_array($new_status, $allowed_statuses, true)) {

        $message = "Invalid reservation status.";
        $message_type = "error";

    } else {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare("
                SELECT car_id, pickup_date, return_date, status
                FROM reservations
                WHERE reservation_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $reservation_id);
            $stmt->execute();
            $reservation = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$reservation) {
                throw new Exception("Reservation not found.");
            }

            if (
                $reservation["status"] === "Cancelled" &&
                $new_status !== "Cancelled"
            ) {
                throw new Exception("Cancelled reservations cannot be reopened.");
            }

            // Check date conflicts
            if (in_array($new_status, ["Pending", "Confirmed", "Picked Up"], true)) {

                $stmt = $conn->prepare("
                    SELECT reservation_id
                    FROM reservations
                    WHERE car_id = ?
                    AND reservation_id <> ?
                    AND status IN ('Pending', 'Confirmed', 'Picked Up')
                    AND pickup_date < ?
                    AND return_date > ?
                    LIMIT 1
                ");

                $stmt->bind_param(
                    "iiss",
                    $reservation["car_id"],
                    $reservation_id,
                    $reservation["return_date"],
                    $reservation["pickup_date"]
                );

                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

            } else {
                $conflict = false;
            }

            if ($conflict) {
                throw new Exception(
                    "Cannot update: another active reservation conflicts with these dates."
                );
            }

            $stmt = $conn->prepare("
                UPDATE reservations
                SET status = ?
                WHERE reservation_id = ?
            ");

            $stmt->bind_param("si", $new_status, $reservation_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            $message = "Reservation status updated successfully.";

        } catch (Exception $e) {

            $conn->rollback();
            $message = $e->getMessage();
            $message_type = "error";
        }
    }
}

// Get reservations
$result = $conn->query("
    SELECT r.*,
           c.brand,
           c.model,
           cu.full_name,
           cu.email,
           p.office_name AS pickup_name,
           ret.office_name AS return_name
    FROM reservations r
    JOIN cars c ON r.car_id = c.car_id
    JOIN customers cu ON r.customer_id = cu.customer_id
    JOIN offices p ON r.pickup_office = p.office_id
    JOIN offices ret ON r.return_office = ret.office_id
    ORDER BY r.reservation_date DESC
");

if (!$result) {
    die("Database Error: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Reservations | Admin</title>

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
        <a href="reservations.php" class="active-link">Manage Reservations</a>
        <a href="payments.php">Manage Payments</a>
        <a href="reports.php">Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <div class="admin-topbar">

            <div>
                <h1>Manage Reservations</h1>
                <p>View and manage customer reservations.</p>
            </div>

            <div class="admin-welcome">
                Welcome, Administrator
            </div>

        </div>

        <?php if ($message !== ""): ?>

            <div class="message <?php echo $message_type === "error" ? "error" : ""; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <!-- Reservations Table -->
        <section class="payment-list-section">

            <h2>Reservation Records</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Reservation ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Car</th>
                            <th>Pickup Date</th>
                            <th>Return Date</th>
                            <th>Pickup Office</th>
                            <th>Return Office</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($row = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        #<?php echo (int)$row["reservation_id"]; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["full_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["email"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            ($row["brand"] ?? "") . " " . $row["model"]
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["pickup_date"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["return_date"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["pickup_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["return_name"]); ?>
                                    </td>

                                    <td class="payment-amount">
                                        <?php echo number_format((float)$row["total_amount"], 2); ?> EGP
                                    </td>

                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(" ", "-", $row["status"])); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>

                                    <td class="payment-actions">

                                        <?php if ($row["status"] !== "Cancelled"): ?>

                                            <form method="POST" class="payment-update-form">

                                                <input
                                                    type="hidden"
                                                    name="reservation_id"
                                                    value="<?php echo (int)$row["reservation_id"]; ?>"
                                                >

                                                <select name="status" required>

                                                    <?php foreach ($allowed_statuses as $status): ?>

                                                        <option
                                                            value="<?php echo htmlspecialchars($status); ?>"
                                                            <?php echo $row["status"] === $status ? "selected" : ""; ?>
                                                        >
                                                            <?php echo htmlspecialchars($status); ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button type="submit" name="update_status">
                                                    Update
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="refund-completed">
                                                Cancelled
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="11" class="empty-message">
                                    No reservation records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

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