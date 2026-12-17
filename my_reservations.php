<?php
session_start();
require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: ../login.php");
    exit();
}

$customer_id = (int)$_SESSION["customer_id"];
$message = "";
$message_type = "";

// Cancel reservation
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_reservation"])) {

    $reservation_id = (int)($_POST["reservation_id"] ?? 0);

    $stmt = $conn->prepare("
        UPDATE reservations
        SET status = 'Cancelled'
        WHERE reservation_id = ?
        AND customer_id = ?
        AND status IN ('Pending', 'Confirmed')
    ");

    $stmt->bind_param("ii", $reservation_id, $customer_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Reservation cancelled successfully.";
        $message_type = "message";
    } else {
        $message = "Cannot cancel this reservation.";
        $message_type = "error";
    }

    $stmt->close();
}

// Get customer reservations
$stmt = $conn->prepare("
    SELECT r.*, c.brand, c.model,
           p.office_name AS pickup_name,
           ret.office_name AS return_name
    FROM reservations r
    JOIN cars c ON r.car_id = c.car_id
    JOIN offices p ON r.pickup_office = p.office_id
    JOIN offices ret ON r.return_office = ret.office_id
    WHERE r.customer_id = ?
    ORDER BY r.reservation_date DESC
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();
$reservations = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar">
    <a href="../index.php" class="logo">Car<span>Rental</span></a>

    <div class="nav-links">
        <a href="../index.php">Home</a>
        <a href="../cars.php">Cars</a>
        <a href="../customer_dashboard.php">Dashboard</a>
        <a href="create.php">Book a Car</a>
        <a href="../payments.php">Payments</a>
        <a href="../logout.php">Logout</a>
    </div>
</nav>

<header class="page-header">
    <h1>My Reservations</h1>
    <p>View and manage all your car reservations.</p>
</header>

<main class="container">

    <?php if (!empty($message)): ?>
        <div class="<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="section-heading">
        <h2 class="section-title">Reservation History</h2>
        <a href="create.php" class="btn">Book a New Car</a>
    </div>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Car</th>
                    <th>Pickup Date</th>
                    <th>Return Date</th>
                    <th>Pickup Office</th>
                    <th>Return Office</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($reservations->num_rows > 0): ?>

                    <?php while ($row = $reservations->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo (int)$row["reservation_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["brand"] . " " . $row["model"]); ?>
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

                            <td>
                                <?php echo number_format((float)$row["total_amount"], 2); ?> EGP
                            </td>

                            <td>
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $row["status"])); ?>">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>

                            <td>
                                <?php if (in_array($row["status"], ["Pending", "Confirmed"], true)): ?>

                                    <form method="POST" class="cancel-form"
                                          onsubmit="return confirm('Are you sure you want to cancel this reservation?');">

                                        <input type="hidden"
                                               name="reservation_id"
                                               value="<?php echo (int)$row["reservation_id"]; ?>">

                                        <button type="submit"
                                                name="cancel_reservation"
                                                class="btn-danger">
                                            Cancel
                                        </button>
                                    </form>

                                <?php else: ?>
                                    <span class="muted-text">No Action</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty-message">
                            You don't have any reservations yet.
                            <br><br>
                            <a href="create.php" class="btn">Book Your First Car</a>
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

    <div class="back-link">
        <a href="../customer_dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>
    </div>

</main>

<footer class="footer">
    <p>© 2026 Car Rental System. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
$stmt->close();
?>