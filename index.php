و
<?php
session_start();
require_once __DIR__ . "/database.php";

$is_logged_in = isset($_SESSION["customer_id"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Car Rental System | Home</title>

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

                <?php if ($is_logged_in): ?>

                    <a href="customer_dashboard.php">Dashboard</a>

                    <a href="reservations/my_reservations.php">
                        My Reservations
                    </a>

                    <a href="payments.php">My Payments</a>

                    <a href="logout.php">Logout</a>

                <?php else: ?>

                    <a href="register.php">Register</a>

                    <a href="login.php">Login</a>

                <?php endif; ?>

            </div>

        </nav>
    </header>


    <!-- Hero Section -->
    <section class="hero">

        <div class="hero-content">

            <h1>
                Find Your Perfect Rental Car
            </h1>

            <p>
                Rent your favorite car easily and enjoy your journey.
                Choose from different models and book your car in minutes.
            </p>

            <a href="cars.php" class="btn">
                Explore Cars
            </a>

            <?php if ($is_logged_in): ?>

                <a href="customer_dashboard.php" class="btn btn-secondary">
                    My Dashboard
                </a>

            <?php else: ?>

                <a href="register.php" class="btn btn-secondary">
                    Get Started
                </a>

            <?php endif; ?>

        </div>

    </section>


    <!-- Search Section -->
    <section class="container">

        <div class="card">

            <h2 class="section-title">
                Find Your Car
            </h2>

            <form action="cars.php" method="GET">

                <div class="search-grid">

                    <div>
                        <label for="model">Car Model</label>

                        <input
                            type="text"
                            id="model"
                            name="model"
                            placeholder="Enter car model"
                        >
                    </div>

                    <div>
                        <label for="year">Car Year</label>

                        <input
                            type="number"
                            id="year"
                            name="year"
                            placeholder="Enter car year"
                            min="1900"
                            max="2100"
                        >
                    </div>

                </div>

                <button type="submit">
                    Search Cars
                </button>

            </form>

        </div>

    </section>


    <!-- Features Section -->
    <section class="container">

        <h2 class="section-title">
            Why Choose Us?
        </h2>

        <div class="feature-container">

            <div class="card feature">
                <h3>Easy Booking</h3>

                <p>
                    Book your favorite car in a few simple steps.
                </p>
            </div>

            <div class="card feature">
                <h3>Many Cars</h3>

                <p>
                    Choose from different car models and brands.
                </p>
            </div>

            <div class="card feature">
                <h3>Easy Payment</h3>

                <p>
                    Manage your payment records easily.
                </p>
            </div>

        </div>

    </section>


    <!-- Footer -->
    <footer class="footer">

        <p>
            © 2026 Car Rental System. All Rights Reserved.
        </p>

    </footer>


    <script src="assets/js/script.js"></script>

</body>
</html>