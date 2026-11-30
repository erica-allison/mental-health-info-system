<?php
require_once "config/database.php";

// Only process submitted contact forms
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["fullname"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    // Validate required information
    if (
        $fullName === "" ||
        $email === "" ||
        $subject === "" ||
        $message === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        echo "<script>
                alert('Please provide valid information in all required fields.');
                window.location.href = 'contactt.php';
              </script>";
        exit();
    }

    // Save the contact message
    $sql = "INSERT INTO contact_messages
            (full_name, email, phone, subject, message)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        echo "<script>
                alert('Unable to process your message. Please try again.');
                window.location.href = 'contactt.php';
              </script>";
        exit();
    }

    $stmt->bind_param(
        "sssss",
        $fullName,
        $email,
        $phone,
        $subject,
        $message
    );

    if ($stmt->execute()) {

        $stmt->close();
        $conn->close();

        echo "<script>
                alert('Your message has been sent successfully.');
                window.location.href = 'contactt.php';
              </script>";
        exit();

    } else {

        $stmt->close();
        $conn->close();

        echo "<script>
                alert('Unable to send your message. Please try again.');
                window.location.href = 'contactt.php';
              </script>";
        exit();
    }

} else {

    header("Location: contactt.php");
    exit();
}
?>