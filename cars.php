
<?php
require_once __DIR__ . "/database.php";

// Get search values
$model = trim($_GET["model"] ?? "");
$year = trim($_GET["year"] ?? "");

// Prepare search query
$sql = "SELECT cars.*, offices.office_name
        FROM cars
        LEFT JOIN offices
        ON cars.office_id = offices.office_id
        WHERE cars.status = 'Active'
        AND (? = '' OR cars.model LIKE ?)
        AND (? = '' OR cars.car_year = ?)
        ORDER BY cars.car_id DESC";

$stmt = $conn->prepare($sql);

$search_model = "%" . $model . "%";
$search_year = $year;

$stmt->bind_param(
    "ssss",
    $model,
    $search_model,
    $search_year,
    $year
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Available Cars | Car Rental</title>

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
                <a href="register.php">Register</a>
                <a href="login.php">Login</a>

            </div>

        </nav>
    </header>


    <!-- Page Heading -->
    <section class="page-header">

        <div class="container">

            <h1>Available Cars</h1>

            <p>Find the perfect car for your next journey.</p>

        </div>

    </section>


    <!-- Search Section -->
    <section class="container">

        <div class="card">

            <h2 class="section-title">Search Cars</h2>

            <form method="GET" action="cars.php">

                <div class="search-grid">

                    <div>

                        <label for="model">Car Model</label>

                        <input
                            type="text"
                            id="model"
                            name="model"
                            placeholder="Enter Car Model"
                            value="<?php echo htmlspecialchars($model); ?>"
                        >

                    </div>

                    <div>

                        <label for="year">Car Year</label>

                        <input
                            type="number"
                            id="year"
                            name="year"
                            placeholder="Enter Year"
                            value="<?php echo htmlspecialchars($year); ?>"
                        >

                    </div>

                </div>

                <button type="submit">Search</button>

                <a href="cars.php" class="btn btn-secondary">
                    Show All Cars
                </a>

            </form>

        </div>

    </section>


    <!-- Cars List -->
    <section class="container">

        <h2 class="section-title">Our Cars</h2>

        <?php if ($result->num_rows > 0): ?>

            <div class="car-grid">

                <?php while ($car = $result->fetch_assoc()): ?>

                    <div class="car-card">

                        <h3>
                            <?php
                            echo htmlspecialchars($car["brand"] ?? "");
                            echo " ";
                            echo htmlspecialchars($car["model"]);
                            ?>
                        </h3>

                        <p>
                            <strong>Year:</strong>
                            <?php echo htmlspecialchars($car["car_year"] ?? ""); ?>
                        </p>

                        <p>
                            <strong>Color:</strong>
                            <?php echo htmlspecialchars($car["color"] ?? "Not Specified"); ?>
                        </p>

                        <p>
                            <strong>Transmission:</strong>
                            <?php echo htmlspecialchars($car["transmission"] ?? "Not Specified"); ?>
                        </p>

                        <p>
                            <strong>Fuel Type:</strong>
                            <?php echo htmlspecialchars($car["fuel_type"] ?? "Not Specified"); ?>
                        </p>

                        <p>
                            <strong>Office:</strong>
                            <?php echo htmlspecialchars($car["office_name"] ?? "Not Assigned"); ?>
                        </p>

                        <p class="car-price">
                            $<?php echo htmlspecialchars($car["daily_price"] ?? "0"); ?>
                            <span style="font-size:13px;">/ Day</span>
                        </p>

                        <a href="reservations/create.php?car_id=<?php echo (int)$car["car_id"]; ?>"
                           class="btn">
                            Book This Car
                        </a>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="card">
                <p>No available cars found.</p>
            </div>

        <?php endif; ?>

    </section>


    <!-- Footer -->
    <footer class="footer">

        <p>© 2026 Car Rental System. All Rights Reserved.</p>

    </footer>


</body>
</html>

<?php
$stmt->close();
?>
