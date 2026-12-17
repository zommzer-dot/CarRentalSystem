<?php
session_start();

require_once __DIR__ . "/../database.php";

// Redirect if admin is already logged in
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT admin_id, full_name, email, password_hash
         FROM admins
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["admin_id"];
            $_SESSION["admin_name"] = $admin["full_name"];

            header("Location: dashboard.php");
            exit();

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

    <title>Admin Login | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <nav class="navbar">
        <a href="../index.php" class="logo">
            Car<span>Rental</span>
        </a>

        <div class="nav-links">
            <a href="../index.php">Home</a>
            <a href="../cars.php">Cars</a>
            <a href="../login.php">Customer Login</a>
        </div>
    </nav>

    <main class="admin-login-section">

        <div class="admin-login-card">

            <div class="admin-login-icon">
                <span>Admin</span>
            </div>

            <h1>Admin Login</h1>

            <p class="admin-login-description">
                Sign in to access the administration dashboard.
            </p>

            <?php if (!empty($message)): ?>
                <div class="error">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter admin email"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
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

                <button type="submit" class="admin-login-btn">
                    Login to Dashboard
                </button>

            </form>

            <a href="../index.php" class="admin-back-link">
                Back to Home
            </a>

        </div>

    </main>

    <footer class="footer">
        <p>© 2026 Car Rental System. All Rights Reserved.</p>
    </footer>

</body>
</html>