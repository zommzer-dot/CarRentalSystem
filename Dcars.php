<?php
session_start();

require_once __DIR__ . "/../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$message_type = "message";

// Delete car
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $car_id = (int)$_POST["delete_id"];

    $check = $conn->prepare(
        "SELECT COUNT(*) AS total FROM reservations WHERE car_id = ?"
    );

    $check->bind_param("i", $car_id);
    $check->execute();

    $total = $check->get_result()->fetch_assoc()["total"];
    $check->close();

    if ($total > 0) {

        $message = "Cannot delete a car that has reservations.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "DELETE FROM cars WHERE car_id = ?"
        );

        $stmt->bind_param("i", $car_id);
        $stmt->execute();
        $stmt->close();

        header("Location: cars.php?deleted=1");
        exit();
    }
}

// Add or update car
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_car"])) {

    $car_id = (int)($_POST["car_id"] ?? 0);

    $model = trim($_POST["model"] ?? "");
    $brand = trim($_POST["brand"] ?? "");
    $car_year = (int)($_POST["car_year"] ?? 0);
    $plate_id = trim($_POST["plate_id"] ?? "");
    $color = trim($_POST["color"] ?? "");
    $transmission = trim($_POST["transmission"] ?? "");
    $fuel_type = trim($_POST["fuel_type"] ?? "");
    $daily_price = (float)($_POST["daily_price"] ?? 0);

    $status = $_POST["status"] ?? "";

    $office_id = ($_POST["office_id"] ?? "") === ""
        ? null
        : (int)$_POST["office_id"];

    $allowed_statuses = [
        "Active",
        "Rented",
        "Out of Service"
    ];

    $allowed_transmissions = ["Automatic", "Manual"];
    $allowed_fuels = ["Petrol", "Diesel", "Electric", "Hybrid"];

    if (
        $model === "" ||
        $plate_id === "" ||
        $car_year < 1900 ||
        $car_year > 2100 ||
        $daily_price < 0 ||
        !in_array($status, $allowed_statuses, true) ||
        !in_array($transmission, $allowed_transmissions, true) ||
        !in_array($fuel_type, $allowed_fuels, true)
    ) {

        $message = "Please enter valid car information.";
        $message_type = "error";

    } else {

        try {

            if ($car_id > 0) {

                $stmt = $conn->prepare(
                    "UPDATE cars SET
                        model = ?,
                        brand = ?,
                        car_year = ?,
                        plate_id = ?,
                        color = ?,
                        transmission = ?,
                        fuel_type = ?,
                        daily_price = ?,
                        status = ?,
                        office_id = ?
                    WHERE car_id = ?"
                );

                $stmt->bind_param(
                    "ssissssdsii",
                    $model,
                    $brand,
                    $car_year,
                    $plate_id,
                    $color,
                    $transmission,
                    $fuel_type,
                    $daily_price,
                    $status,
                    $office_id,
                    $car_id
                );

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO cars
                    (
                        model,
                        brand,
                        car_year,
                        plate_id,
                        color,
                        transmission,
                        fuel_type,
                        daily_price,
                        status,
                        office_id
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssissssdsi",
                    $model,
                    $brand,
                    $car_year,
                    $plate_id,
                    $color,
                    $transmission,
                    $fuel_type,
                    $daily_price,
                    $status,
                    $office_id
                );
            }

            $stmt->execute();
            $stmt->close();

            header("Location: cars.php?saved=1");
            exit();

        } catch (mysqli_sql_exception $e) {

            $message = "Error: Plate number may already exist, or the data is invalid.";
            $message_type = "error";

        }
    }
}

// Messages
if (isset($_GET["saved"])) {
    $message = "Car saved successfully.";
}

if (isset($_GET["deleted"])) {
    $message = "Car deleted successfully.";
}

// Get car for editing
$edit_car = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM cars WHERE car_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_car = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Get offices
$offices = $conn->query(
    "SELECT office_id, office_name
     FROM offices
     ORDER BY office_name"
);

// Get cars
$cars = $conn->query(
    "SELECT cars.*, offices.office_name
     FROM cars
     LEFT JOIN offices
     ON cars.office_id = offices.office_id
     ORDER BY cars.car_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Cars | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>Car<span style="color:var(--accent);">Rental</span></h2>

        <p class="admin-sidebar-label">ADMIN PANEL</p>

        <a href="dashboard.php">Dashboard</a>
        <a href="cars.php" class="active-link">Manage Cars</a>
        <a href="offices.php">Manage Offices</a>
        <a href="reservations.php">Reservations</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">System Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <header class="admin-page-header">
            <div>
                <h1>Manage Cars</h1>
                <p>Add, edit and manage rental cars.</p>
            </div>
        </header>

        <?php if (!empty($message)): ?>
            <div class="<?php echo h($message_type); ?>">
                <?php echo h($message); ?>
            </div>
        <?php endif; ?>

        <!-- Add / Edit Car Form -->
        <section class="car-form-card">

            <h2>
                <?php echo $edit_car ? "Edit Car" : "Add New Car"; ?>
            </h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="car_id"
                    value="<?php echo h($edit_car["car_id"] ?? 0); ?>"
                >

                <div class="car-form-grid">

                    <div>
                        <label for="brand">Brand</label>
                        <input
                            type="text"
                            id="brand"
                            name="brand"
                            placeholder="e.g. Toyota"
                            value="<?php echo h($edit_car["brand"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="model">Model</label>
                        <input
                            type="text"
                            id="model"
                            name="model"
                            placeholder="e.g. Corolla"
                            required
                            value="<?php echo h($edit_car["model"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="car_year">Year</label>
                        <input
                            type="number"
                            id="car_year"
                            name="car_year"
                            min="1900"
                            max="2100"
                            required
                            value="<?php echo h($edit_car["car_year"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="plate_id">Plate Number</label>
                        <input
                            type="text"
                            id="plate_id"
                            name="plate_id"
                            placeholder="Enter plate number"
                            required
                            value="<?php echo h($edit_car["plate_id"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="color">Color</label>
                        <input
                            type="text"
                            id="color"
                            name="color"
                            placeholder="Enter car color"
                            value="<?php echo h($edit_car["color"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="transmission">Transmission</label>

                        <select name="transmission" id="transmission">

                            <?php
                            $transmissions = ["Automatic", "Manual"];

                            foreach ($transmissions as $option):
                            ?>

                                <option
                                    value="<?php echo h($option); ?>"
                                    <?php
                                    if (($edit_car["transmission"] ?? "Automatic") === $option) {
                                        echo "selected";
                                    }
                                    ?>
                                >
                                    <?php echo h($option); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="fuel_type">Fuel Type</label>

                        <select name="fuel_type" id="fuel_type">

                            <?php
                            $fuels = ["Petrol", "Diesel", "Electric", "Hybrid"];

                            foreach ($fuels as $option):
                            ?>

                                <option
                                    value="<?php echo h($option); ?>"
                                    <?php
                                    if (($edit_car["fuel_type"] ?? "Petrol") === $option) {
                                        echo "selected";
                                    }
                                    ?>
                                >
                                    <?php echo h($option); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="daily_price">Daily Price (EGP)</label>
                        <input
                            type="number"
                            id="daily_price"
                            name="daily_price"
                            min="0"
                            step="0.01"
                            required
                            value="<?php echo h($edit_car["daily_price"] ?? ""); ?>"
                        >
                    </div>

                    <div>
                        <label for="status">Status</label>

                        <select name="status" id="status">

                            <?php
                            $statuses = ["Active", "Rented", "Out of Service"];

                            foreach ($statuses as $option):
                            ?>

                                <option
                                    value="<?php echo h($option); ?>"
                                    <?php
                                    if (($edit_car["status"] ?? "Active") === $option) {
                                        echo "selected";
                                    }
                                    ?>
                                >
                                    <?php echo h($option); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="office_id">Office</label>

                        <select name="office_id" id="office_id">

                            <option value="">No Office</option>

                            <?php while ($office = $offices->fetch_assoc()): ?>

                                <option
                                    value="<?php echo h($office["office_id"]); ?>"
                                    <?php
                                    if (($edit_car["office_id"] ?? "") == $office["office_id"]) {
                                        echo "selected";
                                    }
                                    ?>
                                >
                                    <?php echo h($office["office_name"]); ?>
                                </option>

                            <?php endwhile; ?>

                        </select>
                    </div>

                </div>

                <div class="car-form-actions">

                    <button type="submit" name="save_car">
                        <?php echo $edit_car ? "Update Car" : "Save Car"; ?>
                    </button>

                    <a href="cars.php" class="btn btn-secondary">
                        Clear Form
                    </a>

                </div>

            </form>

        </section>

        <!-- Cars List -->
        <section class="car-list-section">

            <h2>Cars List</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Year</th>
                            <th>Plate</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Office</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($cars->num_rows > 0): ?>

                            <?php while ($car = $cars->fetch_assoc()): ?>

                                <tr>

                                    <td><?php echo h($car["car_id"]); ?></td>
                                    <td><?php echo h($car["brand"]); ?></td>
                                    <td><?php echo h($car["model"]); ?></td>
                                    <td><?php echo h($car["car_year"]); ?></td>
                                    <td><?php echo h($car["plate_id"]); ?></td>
                                    <td><?php echo number_format((float)$car["daily_price"], 2); ?> EGP</td>

                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace(" ", "-", $car["status"])); ?>">
                                            <?php echo h($car["status"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo h($car["office_name"] ?? "None"); ?>
                                    </td>

                                    <td class="car-actions">

                                        <a
                                            href="cars.php?edit=<?php echo h($car["car_id"]); ?>"
                                            class="btn btn-secondary"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            class="delete-car-form"
                                            onsubmit="return confirm('Are you sure you want to delete this car?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="delete_id"
                                                value="<?php echo h($car["car_id"]); ?>"
                                            >

                                            <button type="submit" class="btn-danger">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="empty-message">
                                    No cars found. Add your first car above.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="admin-footer">
            <p>© 2026 Car Rental System. All Rights Reserved.</p>
        </footer>

    </main>

</div>

</body>
</html>