<?php
require_once "config/database.php";
require_once "config/session.php";

// Allow administrators only
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

// Retrieve contact messages
$sql = "SELECT message_id, full_name, email, phone, subject, message, created_at
        FROM contact_messages
        ORDER BY created_at DESC";

$result = $conn->query($sql);

$queryError = !$result;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Messages | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Contact Messages</h2>

    <nav>
        <a href="admin-dashboard.php">Admin Dashboard</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Submitted Enquiries</h2>

        <p>View messages submitted through the contact form.</p>

        <?php if ($queryError): ?>

            <p>Unable to retrieve contact messages. Please try again.</p>

        <?php elseif ($result->num_rows > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Date Received</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row["message_id"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["full_name"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["phone"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["subject"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?php echo nl2br(htmlspecialchars($row["message"], ENT_QUOTES, "UTF-8")); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["created_at"], ENT_QUOTES, "UTF-8"); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>
            </table>

        <?php else: ?>

            <p>No contact messages have been received yet.</p>

        <?php endif; ?>

    </section>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>