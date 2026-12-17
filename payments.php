<?php
session_start();
require_once __DIR__ . "/database.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int)$_SESSION["customer_id"];
$message = "";
$message_type = "error";

$methods = ["Cash", "Card", "Bank Transfer"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $reservation_id = (int)($_POST["reservation_id"] ?? 0);
    $method = $_POST["payment_method"] ?? "";

    if (!in_array($method, $methods, true)) {

        $message = "Please select a valid payment method.";

    } else {

        // Check reservation ownership
        $stmt = $conn->prepare("
            SELECT reservation_id, total_amount, status
            FROM reservations
            WHERE reservation_id = ?
            AND customer_id = ?
        ");

        $stmt->bind_param("ii", $reservation_id, $customer_id);
        $stmt->execute();

        $reservation = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reservation) {

            $message = "Reservation not found.";

        } elseif (!in_array($reservation["status"], ["Pending", "Confirmed"], true)) {

            $message = "Payment cannot be registered for this reservation.";

        } else {

            // Prevent duplicate payment records
            $stmt = $conn->prepare("
                SELECT payment_id
                FROM payments
                WHERE reservation_id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $reservation_id);
            $stmt->execute();

            $existing_payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing_payment) {

                $message = "A payment record already exists for this reservation.";

            } else {

                $amount = (float)$reservation["total_amount"];

                // Create pending payment
                $stmt = $conn->prepare("
                    INSERT INTO payments
                    (reservation_id, amount, payment_method, payment_status)
                    VALUES (?, ?, ?, 'Pending')
                ");

                $stmt->bind_param("ids", $reservation_id, $amount, $method);

                if ($stmt->execute()) {

                    $message = "Payment record created successfully. Waiting for admin confirmation.";
                    $message_type = "success";

                } else {

                    $message = "Could not create payment record.";

                }

                $stmt->close();
            }
        }
    }
}


// Get eligible reservations
$stmt = $conn->prepare("
    SELECT r.reservation_id, r.total_amount
    FROM reservations r
    WHERE r.customer_id = ?
    AND r.status IN ('Pending', 'Confirmed')
    AND NOT EXISTS (
        SELECT 1
        FROM payments p
        WHERE p.reservation_id = r.reservation_id
    )
    ORDER BY r.reservation_id DESC
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$eligible_reservations = $stmt->get_result();


// Get payment history
$stmt = $conn->prepare("
    SELECT p.*, r.pickup_date, r.return_date
    FROM payments p
    JOIN reservations r
    ON p.reservation_id = r.reservation_id
    WHERE r.customer_id = ?
    ORDER BY p.payment_date DESC
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$payment_history = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Payments | Car Rental</title>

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


    <!-- Page Heading -->
    <section class="page-header">

        <div class="container">

            <h1>My Payments</h1>

            <p>Register and manage your payment records.</p>

        </div>

    </section>


    <main class="container">

        <!-- Make Payment -->
        <div class="card payment-form">

            <h2 class="section-title">
                Make a Payment Record
            </h2>

            <?php if (!empty($message)): ?>

                <p class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>


            <?php if ($eligible_reservations->num_rows > 0): ?>

                <form method="POST" action="payments.php">

                    <label for="reservation_id">
                        Select Reservation
                    </label>

                    <select
                        name="reservation_id"
                        id="reservation_id"
                        required
                    >

                        <option value="">Choose reservation</option>

                        <?php while ($reservation = $eligible_reservations->fetch_assoc()): ?>

                            <option value="<?php echo (int)$reservation["reservation_id"]; ?>">

                                Reservation #
                                <?php echo (int)$reservation["reservation_id"]; ?>

                                -
                                <?php echo number_format($reservation["total_amount"], 2); ?>
                                EGP

                            </option>

                        <?php endwhile; ?>

                    </select>


                    <label for="payment_method">
                        Payment Method
                    </label>

                    <select
                        name="payment_method"
                        id="payment_method"
                        required
                    >

                        <option value="">Choose method</option>

                        <?php foreach ($methods as $method): ?>

                            <option value="<?php echo htmlspecialchars($method); ?>">

                                <?php echo htmlspecialchars($method); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>


                    <button type="submit">
                        Register Payment
                    </button>

                </form>

            <?php else: ?>

                <p class="empty-message">
                    No reservations are currently available for payment.
                </p>

            <?php endif; ?>

        </div>


        <!-- Payment History -->
        <h2 class="section-title">
            My Payment History
        </h2>

        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>Payment ID</th>
                        <th>Reservation ID</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($payment_history->num_rows > 0): ?>

                        <?php while ($payment = $payment_history->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$payment["payment_id"]; ?>
                                </td>

                                <td>
                                    <?php echo (int)$payment["reservation_id"]; ?>
                                </td>

                                <td>
                                    <?php echo number_format($payment["amount"], 2); ?>
                                    EGP
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($payment["payment_method"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($payment["payment_date"]); ?>
                                </td>

                                <td>
                                    <span class="status-badge">
                                        <?php echo htmlspecialchars($payment["payment_status"]); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                No payment records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Home
        </a>

    </main>


    <!-- Footer -->
    <footer class="footer">

        <p>
            © 2026 Car Rental System. All Rights Reserved.
        </p>

    </footer>

</body>
</html>

<?php
$eligible_reservations->free();
$payment_history->free();
?>