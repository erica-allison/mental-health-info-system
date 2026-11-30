<?php
require_once "config/database.php";
require_once "config/session.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit();
}

$totalDoctors = $conn->query(
    "SELECT COUNT(*) AS total FROM doctors"
)->fetch_assoc()["total"];

$totalPatients = $conn->query(
    "SELECT COUNT(*) AS total FROM patients"
)->fetch_assoc()["total"];

$doctors = $conn->query(
    "SELECT doctor_id, full_name, email, created_at
     FROM doctors
     ORDER BY created_at DESC
     LIMIT 10"
);

$patients = $conn->query(
    "SELECT patient_id, full_name, email, phone, status, created_at
     FROM patients
     ORDER BY created_at DESC
     LIMIT 10"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Administrator Dashboard</h2>

    <nav>
        <a href="admin-dashboard.php">Dashboard</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?></h2>

        <p>
            Manage system users and oversee the operation of the
            Mental Health Information System.
        </p>
    </section>

    <section>
        <h2>System Overview</h2>

        <div>
            <h3>Total Doctors</h3>
            <p><?php echo $totalDoctors; ?></p>
        </div>

        <div>
            <h3>Total Patients</h3>
            <p><?php echo $totalPatients; ?></p>
        </div>
    </section>

    <section>
        <h2>Manage Doctors</h2>

        <p>View registered doctors and their account information.</p>

        <p>
            <a href="manage-doctors.php">Create and Manage Doctor Accounts</a>
        </p>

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
                            <td><?php echo htmlspecialchars((string)$doctor["doctor_id"]); ?></td>
                            <td><?php echo htmlspecialchars($doctor["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($doctor["email"]); ?></td>
                            <td><?php echo htmlspecialchars($doctor["created_at"]); ?></td>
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

    <section>
        <h2>Manage Patients</h2>

        <p>View registered patients and their account information.</p>

        <p>
            <a href="manage-patients.php">Manage Patient Accounts</a>
        </p>

        <table>
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Date Registered</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($patients && $patients->num_rows > 0): ?>
                    <?php while ($patient = $patients->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($patient["patient_id"]); ?></td>
                            <td><?php echo htmlspecialchars($patient["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($patient["email"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($patient["phone"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($patient["status"] ?? ""); ?></td>
                            <td><?php echo htmlspecialchars($patient["created_at"]); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No patients registered.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Contact Messages</h2>

        <p>
            View enquiries, questions and feedback submitted
            through the contact form.
        </p>

        <a href="manage-messages.php">View Contact Messages</a>
    </section>

    <section>
        <h2>Administrator Responsibilities</h2>

        <ul>
            <li>Manage doctor accounts.</li>
            <li>Oversee patient accounts.</li>
            <li>View contact messages and enquiries.</li>
            <li>Maintain system security.</li>
            <li>Ensure patient information remains confidential.</li>
        </ul>
    </section>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>