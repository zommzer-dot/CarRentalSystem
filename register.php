<?php
require_once __DIR__ . "/database.php";

$message = "";

$full_name = "";
$email = "";
$phone = "";
$national_id = "";
$license_number = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $phone = trim($_POST["phone"] ?? "");
    $national_id = trim($_POST["national_id"] ?? "");
    $license_number = trim($_POST["license_number"] ?? "");

    if (
        empty($full_name) ||
        empty($email) ||
        empty($password)
    ) {

        $message = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email.";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";

    } else {

        $check = $conn->prepare(
            "SELECT customer_id FROM customers WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered.";

        } else {

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO customers
                (full_name, email, password_hash, phone,
                 national_id, license_number)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $full_name,
                $email,
                $password_hash,
                $phone,
                $national_id,
                $license_number
            );

            if ($stmt->execute()) {

                $stmt->close();
                $check->close();

                header("Location: login.php?registered=1");
                exit;

            } else {

                $message = "Registration failed.";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Car Rental</title>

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


    <!-- Registration Form -->
    <section class="auth-section">

        <div class="form-container card">

            <h2>Create Account</h2>

            <p class="form-description">
                Create your account and start booking your favorite car.
            </p>

            <?php if (!empty($message)): ?>

                <p class="message error">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>


            <form method="POST" action="">

                <label for="full_name">Full Name *</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($full_name); ?>"
                    required
                >


                <label for="email">Email Address *</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >


                <label for="password">Password *</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimum 8 characters"
                    minlength="8"
                    required
                >


                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    placeholder="Enter your phone number"
                    value="<?php echo htmlspecialchars($phone); ?>"
                >


                <label for="national_id">National ID</label>

                <input
                    type="text"
                    id="national_id"
                    name="national_id"
                    placeholder="Enter your national ID"
                    value="<?php echo htmlspecialchars($national_id); ?>"
                >


                <label for="license_number">License Number</label>

                <input
                    type="text"
                    id="license_number"
                    name="license_number"
                    placeholder="Enter your license number"
                    value="<?php echo htmlspecialchars($license_number); ?>"
                >


                <button type="submit" class="register-btn">
                    Create Account
                </button>

            </form>


            <p class="form-link">

                Already have an account?

                <a href="login.php">Login</a>

            </p>

        </div>

    </section>
s

    <!-- Footer -->
    <footer class="footer">

        <p>
            © 2026 Car Rental System. All Rights Reserved.
        </p>

    </footer>

</body>
</html>