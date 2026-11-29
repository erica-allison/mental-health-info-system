<?php
require_once "config/database.php";
require_once "config/session.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    $allowedRoles = ["doctor", "patient", "admin"];

    if (!in_array($role, $allowedRoles, true)) {

        $error = "Please select a valid role.";

    } else {

        if ($role === "doctor") {

            $sql = "SELECT doctor_id AS user_id, full_name,
                    email, password_hash
                    FROM doctors WHERE email = ?";

        } elseif ($role === "patient") {

            $sql = "SELECT patient_id AS user_id, full_name,
                    email, password_hash, must_change_password
                    FROM patients WHERE email = ?";

        } else {

            $sql = "SELECT admin_id AS user_id, full_name,
                    email, password_hash
                    FROM admins WHERE email = ?";
        }

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (
            $user &&
            !empty($user["password_hash"]) &&
            password_verify($password, $user["password_hash"])
        ) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $role;

            if ($role === "doctor") {

                header("Location: dashboard.php");

            } elseif ($role === "patient") {

                if ((int)$user["must_change_password"] === 1) {
                    header("Location: patient-dashboard.php");
                } else {
                    header("Location: patient-dashboard.php");
                }

            } else {

                header("Location: admin-dashboard.php");
            }

            exit();

        } else {

            $error = "Incorrect email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Mental Health Information System</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Secure Login</h2>
</header>

<main>

    <section>

        <h2>Welcome Back</h2>

        <p>Please enter your login details to continue.</p>

        <?php if ($error !== ""): ?>

            <p><?php echo htmlspecialchars($error); ?></p>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <label for="role">Select Your Role</label>

            <select name="role" id="role" required>

                <option value="">Choose your role</option>

                <option value="doctor"
                    <?php echo (($_POST["role"] ?? "") === "doctor") ? "selected" : ""; ?>>
                    Doctor
                </option>

                <option value="patient"
                    <?php echo (($_POST["role"] ?? "") === "patient") ? "selected" : ""; ?>>
                    Patient
                </option>

                <option value="admin"
                    <?php echo (($_POST["role"] ?? "") === "admin") ? "selected" : ""; ?>>
                    Administrator
                </option>

            </select>

            <br><br>

            <label for="email">Email Address</label>

            <input
                type="email"
                name="email"
                id="email"
                value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                required
            >

            <br><br>

            <label for="password">Password</label>

            <input
                type="password"
                name="password"
                id="password"
                required
            >

            <br><br>

            <button type="submit">Login</button>

        </form>

    </section>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>