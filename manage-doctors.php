<?php
require_once "config/database.php";
require_once "config/session.php";

// Allow administrators only
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($fullName === "" || $email === "" || $password === "") {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT doctor_id FROM doctors WHERE email = ?"
        );

        if ($check) {

            $check->bind_param("s", $email);
            $check->execute();
            $existingDoctor = $check->get_result();

            if ($existingDoctor->num_rows > 0) {

                $message = "A doctor with this email already exists.";
                $messageType = "error";

            } else {

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO doctors (full_name, email, password_hash)
                     VALUES (?, ?, ?)"
                );

                if ($stmt) {

                    $stmt->bind_param(
                        "sss",
                        $fullName,
                        $email,
                        $passwordHash
                    );

                    if ($stmt->execute()) {

                        $message = "Doctor account created successfully.";
                        $messageType = "success";

                        $_POST["full_name"] = "";
                        $_POST["email"] = "";

                    } else {

                        $message = "Unable to create doctor account.";
                        $messageType = "error";
                    }

                    $stmt->close();

                } else {

                    $message = "The doctor registration query could not be prepared.";
                    $messageType = "error";
                }
            }

            $check->close();

        } else {

            $message = "The doctor verification query could not be prepared.";
            $messageType = "error";
        }
    }
}

// Retrieve registered doctors
$doctors = $conn->query(
    "SELECT doctor_id, full_name, email, created_at
     FROM doctors
     ORDER BY created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Doctor Account Management</h2>

    <nav>
        <a href="admin-dashboard.php">Dashboard</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Create Doctor Account</h2>

        <?php if ($message !== ""): ?>
            <p class="<?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="manage-doctors.php">

            <label for="full_name">Doctor's Full Name:</label>
            <br>

            <input type="text" id="full_name" name="full_name"
                required
                value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>">

            <br><br>

            <label for="email">Email Address:</label>
            <br>

            <input type="email" id="email" name="email"
                required
                value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>">

            <br><br>

            <label for="password">Temporary Password:</label>
            <br>

            <input type="password" id="password" name="password"
                minlength="8" required>

            <br><br>

            <button type="submit">Create Doctor Account</button>

        </form>
    </section>

    <hr>

    <section>
        <h2>Registered Doctors</h2>

        <table>
            <thead>
                <tr>
                    <th>Doctor ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Date Registered</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($doctors && $doctors->num_rows > 0): ?>

                    <?php while ($doctor = $doctors->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars((string)$doctor["doctor_id"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($doctor["created_at"]); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">No doctors registered.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </section>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>