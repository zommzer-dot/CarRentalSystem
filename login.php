<?php
session_start();

require_once __DIR__ . "/database.php";

$message = "";
$message_type = "error";

if (isset($_GET["registered"])) {
    $message = "Registration successful! Please login.";
    $message_type = "success";
}

$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT customer_id, full_name, email, password_hash
         FROM customers
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $customer = $result->fetch_assoc();

        if (password_verify($password, $customer["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["customer_id"] = $customer["customer_id"];
            $_SESSION["customer_name"] = $customer["full_name"];
            $_SESSION["customer_email"] = $customer["email"];

            $stmt->close();

            header("Location: index.php");
            exit;

        } else {

            $message = "Invalid email or password.";

        }

    } else {

        $message = "Invalid email or password.";

    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Login | Car Rental</title>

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


    <!-- Login Section -->
    <section class="auth-section">

        <div class="form-container card">

            <h2>Customer Login</h2>

            <p class="form-description">
                Welcome back! Login to manage your reservations.
            </p>


            <?php if (!empty($message)): ?>

                <p class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>


            <form method="POST" action="">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email address"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >


                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >


                <button type="submit" class="login-btn">
                    Login
                </button>

            </form>


            <p class="form-link">

                Don't have an account?

                <a href="register.php">Create Account</a>

            </p>

        </div>

    </section>


    <!-- Footer -->
    <footer class="footer">

        <p>
            © 2026 Car Rental System. All Rights Reserved.
        </p>

    </footer>

</body>
</html>