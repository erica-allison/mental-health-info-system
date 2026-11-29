
<?php
require_once "config/database.php";

$message = "";

$result = $conn->query("SELECT COUNT(*) AS total FROM admins");
$row = $result->fetch_assoc();

if ($row["total"] > 0) {
    $message = "An administrator account already exists.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $message = "Enter a valid name, email and password of at least 8 characters.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO admins (full_name, email, password_hash)
                VALUES (?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $passwordHash);

        if ($stmt->execute()) {
            $message = "Administrator account created successfully!";
        } else {
            $message = "Error creating administrator: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Administrator | MHIS</title>
</head>
<body>

<h2>Create First Administrator Account</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<?php if ($row["total"] == 0 && strpos($message, "successfully") === false): ?>

<form method="POST">
    <label>Full Name</label><br>
    <input type="text" name="full_name" required><br><br>

    <label>Email Address</label><br>
    <input type="email" name="email" required><br><br>

    <label>Password (minimum 8 characters)</label><br>
    <input type="password" name="password" minlength="8" required><br><br>

    <button type="submit">Create Administrator</button>
</form>

<?php endif; ?>

</body>
</html>
