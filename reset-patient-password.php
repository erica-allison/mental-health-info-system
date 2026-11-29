
<?php
require_once "config/database.php";

$patientId = "MHIS007";

// Generate a new temporary password
$temporaryPassword = bin2hex(random_bytes(6));

// Hash the password before saving it
$passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);

// Update only the password-related fields
$sql = "UPDATE patients
        SET password_hash = ?, must_change_password = 1
        WHERE patient_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $passwordHash, $patientId);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo "Password reset successfully!<br>";
    echo "Patient ID: " . htmlspecialchars($patientId) . "<br>";
    echo "New temporary password: " . htmlspecialchars($temporaryPassword);
} else {
    echo "Password reset failed. Please check the Patient ID.";
}

$stmt->close();
?>
