<?php
require_once "config/database.php";
require_once "config/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "patient") {
    header("Location: login.php");
    exit();
}

$patientId = $_SESSION["user_id"];
$message = "";
$messageType = "";

// Retrieve patient information
$sql = "SELECT * FROM patients WHERE patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $patientId);
$stmt->execute();

$result = $stmt->get_result();
$patient = $result->fetch_assoc();
$stmt->close();

if (!$patient) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

// Change temporary password
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"])) {

    $currentPassword = $_POST["current_password"];
    $newPassword = $_POST["new_password"];
    $confirmPassword = $_POST["confirm_password"];

    if (!password_verify($currentPassword, $patient["password_hash"])) {
        $message = "Your current password is incorrect.";
        $messageType = "error";

    } elseif (strlen($newPassword) < 8) {
        $message = "Your new password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($newPassword !== $confirmPassword) {
        $message = "Your new passwords do not match.";
        $messageType = "error";

    } elseif ($currentPassword === $newPassword) {
        $message = "Your new password must be different from your temporary password.";
        $messageType = "error";

    } else {

        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $updateSql = "UPDATE patients
                      SET password_hash = ?, must_change_password = 0
                      WHERE patient_id = ?";

        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("ss", $newPasswordHash, $patientId);

        if ($updateStmt->execute()) {
            $message = "Your password has been changed successfully.";
            $messageType = "success";

            $patient["password_hash"] = $newPasswordHash;
            $patient["must_change_password"] = 0;

        } else {
            $message = "Unable to change your password. Please try again.";
            $messageType = "error";
        }

        $updateStmt->close();
    }
}

// Check whether the patient must change their password
$mustChangePassword = (int)$patient["must_change_password"] === 1;

// Retrieve appointments only after the password requirement is completed
$appointments = [];

if (!$mustChangePassword) {

    $appointmentSql = "SELECT *
                       FROM appointments
                       WHERE patient_id = ?
                       ORDER BY appointment_date ASC";

    $appointmentStmt = $conn->prepare($appointmentSql);
    $appointmentStmt->bind_param("s", $patientId);
    $appointmentStmt->execute();

    $appointmentResult = $appointmentStmt->get_result();

    while ($appointment = $appointmentResult->fetch_assoc()) {
        $appointments[] = $appointment;
    }

    $appointmentStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Patient Dashboard</h2>

    <nav>
        <a href="patient-dashboard.php">Dashboard</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Welcome, <?php echo htmlspecialchars($patient["full_name"]); ?></h2>
        <p>Welcome to your personal patient portal.</p>
    </section>

    <?php if ($message !== ""): ?>
        <section>
            <p><?php echo htmlspecialchars($message); ?></p>
        </section>
    <?php endif; ?>

    <?php if ($mustChangePassword): ?>

        <section>
            <h2>Change Your Temporary Password</h2>

            <p>
                For your account security, you must change your temporary
                password before accessing your patient dashboard.
            </p>

            <form method="POST" action="patient-dashboard.php">

                <div>
                    <label for="current_password">Current Temporary Password</label>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        required
                    >
                </div>

                <div>
                    <label for="new_password">New Password</label>
                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        minlength="8"
                        required
                    >
                </div>

                <div>
                    <label for="confirm_password">Confirm New Password</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" name="change_password">
                    Change Password
                </button>

            </form>
        </section>

    <?php else: ?>

        <section>
            <h2>My Personal Information</h2>

            <p><strong>Patient ID:</strong>
                <?php echo htmlspecialchars($patient["patient_id"]); ?>
            </p>

            <p><strong>Full Name:</strong>
                <?php echo htmlspecialchars($patient["full_name"]); ?>
            </p>

            <p><strong>Date of Birth:</strong>
                <?php echo htmlspecialchars($patient["date_of_birth"] ?? "Not provided"); ?>
            </p>

            <p><strong>Gender:</strong>
                <?php echo htmlspecialchars($patient["gender"] ?? "Not provided"); ?>
            </p>

            <p><strong>Email:</strong>
                <?php echo htmlspecialchars($patient["email"] ?? "Not provided"); ?>
            </p>

            <p><strong>Phone:</strong>
                <?php echo htmlspecialchars($patient["phone"] ?? "Not provided"); ?>
            </p>
        </section>

        <section>
            <h2>My Appointments</h2>

            <?php if (!empty($appointments)): ?>

                <table>
                    <thead>
                        <tr>
                            <th>Appointment Date</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($appointment["appointment_date"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment["appointment_status"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment["notes"] ?? "No notes"); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php else: ?>

                <p>You currently have no appointments scheduled.</p>

            <?php endif; ?>
        </section>

        <section>
            <h2>My Treatment Information</h2>

            <h3>Medical History</h3>
            <p>
                <?php echo nl2br(htmlspecialchars($patient["medical_history"] ?? "No information available.")); ?>
            </p>

            <h3>Assessment</h3>
            <p>
                <?php echo nl2br(htmlspecialchars($patient["assessment"] ?? "No assessment available.")); ?>
            </p>

            <h3>Treatment Plan</h3>
            <p>
                <?php echo nl2br(htmlspecialchars($patient["treatment_plan"] ?? "No treatment plan available.")); ?>
            </p>

            <h3>Patient Status</h3>
            <p><?php echo htmlspecialchars($patient["status"] ?? "Not specified"); ?></p>
        </section>

        <section>
            <h2>Change Password</h2>

            <form method="POST" action="patient-dashboard.php">

                <div>
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password"
                           name="current_password" required>
                </div>

                <div>
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password"
                           name="new_password" minlength="8" required>
                </div>

                <div>
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password"
                           name="confirm_password" minlength="8" required>
                </div>

                <button type="submit" name="change_password">
                    Update Password
                </button>

            </form>
        </section>

    <?php endif; ?>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>