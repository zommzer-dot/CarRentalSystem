<?php
session_start();
require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "error";

$customer_id = (int)$_SESSION["customer_id"];

// Preserve selected values
$selected_car = (int)($_POST["car_id"] ?? $_GET["car_id"] ?? 0);
$selected_pickup = (int)($_POST["pickup_office"] ?? 0);
$selected_return = (int)($_POST["return_office"] ?? 0);
$pickup_date = $_POST["pickup_date"] ?? "";
$return_date = $_POST["return_date"] ?? "";

// Get available cars
$cars = $conn->query("
    SELECT car_id, model, brand, daily_price
    FROM cars
    WHERE status = 'Active'
    ORDER BY car_id DESC
");

// Get offices
$offices = $conn->query("
    SELECT office_id, office_name
    FROM offices
    ORDER BY office_name
");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $car_id = $selected_car;
    $pickup_office = $selected_pickup;
    $return_office = $selected_return;

    if (
        !$car_id || !$pickup_office || !$return_office ||
        !$pickup_date || !$return_date
    ) {

        $message = "Please fill in all fields.";

    } elseif ($return_date <= $pickup_date) {

        $message = "Return date must be after pickup date.";

    } elseif ($pickup_date < date("Y-m-d")) {

        $message = "Pickup date cannot be in the past.";

    } else {

        // Verify selected offices
        $stmt = $conn->prepare("
            SELECT office_id
            FROM offices
            WHERE office_id IN (?, ?)
        ");

        $stmt->bind_param("ii", $pickup_office, $return_office);
        $stmt->execute();

        $office_result = $stmt->get_result();

        if ($office_result->num_rows != ($pickup_office == $return_office ? 1 : 2)) {

            $message = "Please select valid offices.";

        }

        $stmt->close();

        if (empty($message)) {

            // Get car price and check car status
            $stmt = $conn->prepare("
                SELECT daily_price
                FROM cars
                WHERE car_id = ?
                AND status = 'Active'
            ");

            $stmt->bind_param("i", $car_id);
            $stmt->execute();

            $car = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$car) {

                $message = "This car is not available.";

            } else {

                // Check overlapping reservations
                $stmt = $conn->prepare("
                    SELECT reservation_id
                    FROM reservations
                    WHERE car_id = ?
                    AND status IN ('Pending', 'Confirmed', 'Picked Up')
                    AND pickup_date < ?
                    AND return_date > ?
                    LIMIT 1
                ");

                $stmt->bind_param(
                    "iss",
                    $car_id,
                    $return_date,
                    $pickup_date
                );

                $stmt->execute();

                $conflict = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($conflict) {

                    $message = "This car is already reserved during these dates.";

                } else {

                    // Calculate reservation amount
                    $days = (int)(
                        (strtotime($return_date) - strtotime($pickup_date))
                        / 86400
                    );

                    $total_amount = $days * (float)$car["daily_price"];

                    // Insert reservation
                    $stmt = $conn->prepare("
                        INSERT INTO reservations
                        (
                            customer_id,
                            car_id,
                            pickup_office,
                            return_office,
                            pickup_date,
                            return_date,
                            total_amount
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "iiiissd",
                        $customer_id,
                        $car_id,
                        $pickup_office,
                        $return_office,
                        $pickup_date,
                        $return_date,
                        $total_amount
                    );

                    if ($stmt->execute()) {

                        $message = "Reservation created successfully. Total: "
                            . number_format($total_amount, 2) . " EGP";

                        $message_type = "success";

                        // Reset form selections
                        $selected_car = 0;
                        $selected_pickup = 0;
                        $selected_return = 0;
                        $pickup_date = "";
                        $return_date = "";

                    } else {

                        $message = "Could not create reservation.";

                    }

                    $stmt->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Reservation | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <!-- Navbar -->
    <header>

        <nav class="navbar">

            <a href="../index.php" class="logo">
                Car<span>Rental</span>
            </a>

            <div class="nav-links">

                <a href="../index.php">Home</a>
                <a href="../cars.php">Cars</a>
                <a href="../customer_dashboard.php">Dashboard</a>
                <a href="my_reservations.php">My Reservations</a>
                <a href="../payments.php">Payments</a>
                <a href="../logout.php">Logout</a>

            </div>

        </nav>

    </header>


    <!-- Page Header -->
    <section class="page-header">

        <div class="container">

            <h1>Create Reservation</h1>

            <p>Choose your car, offices and reservation dates.</p>

        </div>

    </section>


    <!-- Reservation Form -->
    <main class="container">

        <div class="form-container card reservation-form">

            <h2>Create Your Booking</h2>

            <?php if (!empty($message)): ?>

                <p class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>


            <form method="POST" action="">

                <label for="car_id">Select Car</label>

                <select name="car_id" id="car_id" required>

                    <option value="">Choose a car</option>

                    <?php while ($car = $cars->fetch_assoc()): ?>

                        <option
                            value="<?php echo (int)$car["car_id"]; ?>"
                            <?php echo $selected_car == $car["car_id"] ? "selected" : ""; ?>
                        >

                            <?php
                            echo htmlspecialchars(
                                $car["brand"] . " " .
                                $car["model"] . " - " .
                                $car["daily_price"] . " EGP/day"
                            );
                            ?>

                        </option>

                    <?php endwhile; ?>

                </select>


                <label for="pickup_office">Pickup Office</label>

                <select name="pickup_office" id="pickup_office" required>

                    <option value="">Choose pickup office</option>

                    <?php
                    $offices->data_seek(0);

                    while ($office = $offices->fetch_assoc()):
                    ?>

                        <option
                            value="<?php echo (int)$office["office_id"]; ?>"
                            <?php echo $selected_pickup == $office["office_id"] ? "selected" : ""; ?>
                        >

                            <?php echo htmlspecialchars($office["office_name"]); ?>

                        </option>

                    <?php endwhile; ?>

                </select>


                <label for="return_office">Return Office</label>

                <select name="return_office" id="return_office" required>

                    <option value="">Choose return office</option>

                    <?php
                    $offices->data_seek(0);

                    while ($office = $offices->fetch_assoc()):
                    ?>

                        <option
                            value="<?php echo (int)$office["office_id"]; ?>"
                            <?php echo $selected_return == $office["office_id"] ? "selected" : ""; ?>
                        >

                            <?php echo htmlspecialchars($office["office_name"]); ?>

                        </option>

                    <?php endwhile; ?>

                </select>


                <label for="pickup_date">Pickup Date</label>

                <input
                    type="date"
                    name="pickup_date"
                    id="pickup_date"
                    min="<?php echo date("Y-m-d"); ?>"
                    value="<?php echo htmlspecialchars($pickup_date); ?>"
                    required
                >


                <label for="return_date">Return Date</label>

                <input
                    type="date"
                    name="return_date"
                    id="return_date"
                    min="<?php echo date("Y-m-d"); ?>"
                    value="<?php echo htmlspecialchars($return_date); ?>"
                    required
                >


                <button type="submit">
                    Create Reservation
                </button>

            </form>


            <p class="form-link">
                <a href="../cars.php">Back to Cars</a>
            </p>

        </div>

    </main>


    <!-- Footer -->
    <footer class="footer">

        <p>
            © 2026 Car Rental System. All Rights Reserved.
        </p>

    </footer>

</body>
</html>