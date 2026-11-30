<?php
require_once "config/database.php";
require_once "config/session.php";

// Allow administrators only
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Update patient status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $patientId = trim($_POST["patient_id"] ?? "");
    $newStatus = $_POST["status"] ?? "";

    if ($patientId !== "" && in_array($newStatus, ["Active", "Inactive"], true)) {

        // Check whether the patient exists
        $checkStmt = $conn->prepare(
            "SELECT patient_id FROM patients WHERE patient_id = ?"
        );

        $checkStmt->bind_param("s", $patientId);
        $checkStmt->execute();
        $patientExists = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if ($patientExists) {

            $stmt = $conn->prepare(
                "UPDATE patients SET status = ? WHERE patient_id = ?"
            );

            $stmt->bind_param("ss", $newStatus, $patientId);

            if ($stmt->execute()) {
                $message = "Patient account status updated successfully.";
            } else {
                $message = "Unable to update patient account status.";
            }

            $stmt->close();

        } else {
            $message = "Patient not found.";
        }

    } else {
        $message = "Invalid patient information.";
    }
}

// Search patients
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT patient_id, full_name, email, phone, status, created_at
         FROM patients
         WHERE patient_id LIKE ? OR full_name LIKE ?
         ORDER BY created_at DESC"
    );

    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $patients = $stmt->get_result();

} else {

    $patients = $conn->query(
        "SELECT patient_id, full_name, email, phone, status, created_at
         FROM patients
         ORDER BY created_at DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Patient Account Management</h2>

    <nav>
        <a href="admin-dashboard.php">Dashboard</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Manage Patient Accounts</h2>

        <p>
            Search for registered patients and manage their account status.
        </p>

        <?php if ($message !== ""): ?>
            <p><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <form method="GET" action="manage-patients.php">

            <label for="search">Search by Patient ID or Full Name:</label>
            <br>

            <input
                type="text"
                id="search"
                name="search"
                placeholder="Enter patient ID or name"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>
            <a href="manage-patients.php">Show All Patients</a>

        </form>
    </section>

    <hr>

    <section>
        <h2>Registered Patients</h2>

        <table>
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Date Registered</th>
                    <th>Update Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($patients && $patients->num_rows > 0): ?>

                    <?php while ($patient = $patients->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($patient["patient_id"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["email"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["phone"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["status"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["created_at"] ?? ""); ?>
                            </td>

                            <td>
                                <form method="POST" action="manage-patients.php">

                                    <input
                                        type="hidden"
                                        name="patient_id"
                                        value="<?php echo htmlspecialchars($patient["patient_id"]); ?>"
                                    >

                                    <select name="status" required>
                                        <option value="Active"
                                            <?php echo ($patient["status"] === "Active") ? "selected" : ""; ?>>
                                            Active
                                        </option>

                                        <option value="Inactive"
                                            <?php echo ($patient["status"] === "Inactive") ? "selected" : ""; ?>>
                                            Inactive
                                        </option>
                                    </select>

                                    <button type="submit" name="update_status">
                                        Update
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No patients found.</td>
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