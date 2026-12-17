<?php
session_start();
require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_payment"])) {

    $payment_id = (int)($_POST["payment_id"] ?? 0);
    $new_status = $_POST["payment_status"] ?? "";

    if (!in_array($new_status, ["Pending", "Paid", "Refunded"], true)) {
        $message = "Invalid payment status.";
        $message_type = "error";

    } else {

        try {
            $conn->begin_transaction();

            // Lock payment record
            $stmt = $conn->prepare("
                SELECT reservation_id, payment_status
                FROM payments
                WHERE payment_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $payment_id);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new Exception("Payment not found.");
            }

            $reservation_id = (int)$payment["reservation_id"];
            $current_status = $payment["payment_status"];

            // Refunded payments cannot be reopened
            if ($current_status === "Refunded" && $new_status !== "Refunded") {
                throw new Exception("Refunded payments cannot be reopened.");
            }

            // Lock reservation record
            $stmt = $conn->prepare("
                SELECT status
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

            // Paid payment requires an active reservation
            if (
                $new_status === "Paid" &&
                !in_array($reservation["status"], ["Pending", "Confirmed"], true)
            ) {
                throw new Exception("This reservation cannot be marked as paid.");
            }

            // Update payment status
            $stmt = $conn->prepare("
                UPDATE payments
                SET payment_status = ?
                WHERE payment_id = ?
            ");

            $stmt->bind_param("si", $new_status, $payment_id);
            $stmt->execute();
            $stmt->close();

            // Confirm reservation after payment
            if (
                $new_status === "Paid" &&
                $reservation["status"] === "Pending"
            ) {
                $stmt = $conn->prepare("
                    UPDATE reservations
                    SET status = 'Confirmed'
                    WHERE reservation_id = ?
                ");

                $stmt->bind_param("i", $reservation_id);
                $stmt->execute();
                $stmt->close();
            }

            // Cancel reservation if its payment is refunded
            if (
                $new_status === "Refunded" &&
                in_array($reservation["status"], ["Pending", "Confirmed"], true)
            ) {
                $stmt = $conn->prepare("
                    UPDATE reservations
                    SET status = 'Cancelled'
                    WHERE reservation_id = ?
                ");

                $stmt->bind_param("i", $reservation_id);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();

            $message = "Payment and reservation updated successfully.";

        } catch (Exception $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $message_type = "error";
        }
    }
}

// Display payments
$result = $conn->query("
    SELECT p.*, r.reservation_id,
           r.status AS reservation_status,
           c.full_name
    FROM payments p
    JOIN reservations r ON p.reservation_id = r.reservation_id
    JOIN customers c ON r.customer_id = c.customer_id
    ORDER BY p.payment_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments | Admin</title>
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
        <a href="payments.php" class="active-link">Manage Payments</a>
        <a href="reports.php">Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <div class="admin-topbar">
            <div>
                <h1>Manage Payments</h1>
                <p>View and manage customer payments.</p>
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

        <!-- Payments Table -->
        <section class="payment-list-section">

            <h2>Payment Records</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Customer</th>
                            <th>Reservation ID</th>
                            <th>Reservation Status</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Payment Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($row = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo (int)$row["payment_id"]; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["full_name"]); ?>
                                    </td>

                                    <td>
                                        #<?php echo (int)$row["reservation_id"]; ?>
                                    </td>

                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(" ", "-", $row["reservation_status"])); ?>">
                                            <?php echo htmlspecialchars($row["reservation_status"]); ?>
                                        </span>
                                    </td>

                                    <td class="payment-amount">
                                        <?php echo number_format((float)$row["amount"], 2); ?> EGP
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["payment_method"] ?? "N/A"); ?>
                                    </td>

                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($row["payment_status"]); ?>">
                                            <?php echo htmlspecialchars($row["payment_status"]); ?>
                                        </span>
                                    </td>

                                    <td class="payment-actions">

                                        <?php if ($row["payment_status"] !== "Refunded"): ?>

                                            <form method="POST" class="payment-update-form">

                                                <input
                                                    type="hidden"
                                                    name="payment_id"
                                                    value="<?php echo (int)$row["payment_id"]; ?>"
                                                >

                                                <select name="payment_status" required>

                                                    <?php if ($row["payment_status"] === "Pending"): ?>
                                                        <option value="Pending">Pending</option>
                                                        <option value="Paid">Paid</option>
                                                    <?php endif; ?>

                                                    <?php if ($row["payment_status"] === "Paid"): ?>
                                                        <option value="Paid">Paid</option>
                                                    <?php endif; ?>

                                                    <option value="Refunded">Refunded</option>

                                                </select>

                                                <button type="submit" name="update_payment">
                                                    Update
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="refund-completed">
                                                Refund Completed
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-message">
                                    No payment records found.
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