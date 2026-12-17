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

// Delete office
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $office_id = (int)$_POST["delete_id"];

    $stmt = $conn->prepare(
        "SELECT
            (SELECT COUNT(*) FROM cars WHERE office_id = ?) +
            (SELECT COUNT(*) FROM reservations WHERE pickup_office = ?) +
            (SELECT COUNT(*) FROM reservations WHERE return_office = ?)
            AS total"
    );

    $stmt->bind_param("iii", $office_id, $office_id, $office_id);
    $stmt->execute();

    $total = $stmt->get_result()->fetch_assoc()["total"];
    $stmt->close();

    if ($total > 0) {
        $message = "This office is being used and cannot be deleted.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare(
            "DELETE FROM offices WHERE office_id = ?"
        );

        $stmt->bind_param("i", $office_id);
        $stmt->execute();
        $stmt->close();

        header("Location: offices.php?deleted=1");
        exit();
    }
}

// Add or update office
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_office"])) {

    $office_id = (int)($_POST["office_id"] ?? 0);
    $office_name = trim($_POST["office_name"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($office_name === "") {
        $message = "Office name is required.";
        $message_type = "error";

    } elseif ($office_id > 0) {

        $stmt = $conn->prepare(
            "UPDATE offices
             SET office_name = ?, address = ?, phone = ?
             WHERE office_id = ?"
        );

        $stmt->bind_param(
            "sssi",
            $office_name,
            $address,
            $phone,
            $office_id
        );

        $stmt->execute();
        $stmt->close();

        header("Location: offices.php?saved=1");
        exit();

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO offices (office_name, address, phone)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "sss",
            $office_name,
            $address,
            $phone
        );

        $stmt->execute();
        $stmt->close();

        header("Location: offices.php?saved=1");
        exit();
    }
}

if (isset($_GET["saved"])) {
    $message = "Office saved successfully.";
}

if (isset($_GET["deleted"])) {
    $message = "Office deleted successfully.";
}

// Get office for editing
$edit_office = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM offices WHERE office_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_office = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Get all offices
$offices = $conn->query(
    "SELECT * FROM offices ORDER BY office_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Offices | Car Rental</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>Car<span style="color:var(--accent);">Rental</span></h2>

        <p class="admin-sidebar-label">ADMIN PANEL</p>

        <a href="dashboard.php">Dashboard</a>
        <a href="cars.php">Manage Cars</a>
        <a href="offices.php" class="active-link">Manage Offices</a>
        <a href="reservations.php">Reservations</a>
        <a href="payments.php">Payments</a>
        <a href="reports.php">System Reports</a>

        <a href="logout.php" class="sidebar-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-content">

        <header class="admin-page-header">
            <div>
                <h1>Manage Offices</h1>
                <p>Add, edit and manage rental office locations.</p>
            </div>
        </header>

        <?php if (!empty($message)): ?>
            <div class="<?php echo h($message_type); ?>">
                <?php echo h($message); ?>
            </div>
        <?php endif; ?>

        <!-- Add / Edit Form -->
        <section class="office-form-card">

            <h2>
                <?php echo $edit_office ? "Edit Office" : "Add New Office"; ?>
            </h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="office_id"
                    value="<?php echo h($edit_office["office_id"] ?? 0); ?>"
                >

                <label for="office_name">Office Name</label>

                <input
                    type="text"
                    id="office_name"
                    name="office_name"
                    placeholder="Enter office name"
                    required
                    value="<?php echo h($edit_office["office_name"] ?? ""); ?>"
                >

                <label for="address">Address</label>

                <input
                    type="text"
                    id="address"
                    name="address"
                    placeholder="Enter office address"
                    value="<?php echo h($edit_office["address"] ?? ""); ?>"
                >

                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    placeholder="Enter phone number"
                    value="<?php echo h($edit_office["phone"] ?? ""); ?>"
                >

                <div class="office-form-actions">

                    <button type="submit" name="save_office">
                        <?php echo $edit_office ? "Update Office" : "Save Office"; ?>
                    </button>

                    <a href="offices.php" class="btn btn-secondary">
                        Clear Form
                    </a>

                </div>

            </form>

        </section>

        <!-- Offices Table -->
        <section class="office-list-section">

            <h2>Offices List</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Office Name</th>
                            <th>Address</th>
                            <th>Phone</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($offices->num_rows > 0): ?>

                            <?php while ($office = $offices->fetch_assoc()): ?>

                                <tr>

                                    <td><?php echo h($office["office_id"]); ?></td>

                                    <td><?php echo h($office["office_name"]); ?></td>

                                    <td><?php echo h($office["address"]); ?></td>

                                    <td><?php echo h($office["phone"]); ?></td>

                                    <td class="office-actions">

                                        <a
                                            href="offices.php?edit=<?php echo h($office["office_id"]); ?>"
                                            class="btn btn-secondary"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" class="delete-office-form"
                                              onsubmit="return confirm('Are you sure you want to delete this office?');">

                                            <input
                                                type="hidden"
                                                name="delete_id"
                                                value="<?php echo h($office["office_id"]); ?>"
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
                                <td colspan="5" class="empty-message">
                                    No offices found. Add your first office above.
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