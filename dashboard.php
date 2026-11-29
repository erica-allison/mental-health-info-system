<?php
require_once "config/database.php";
require_once "config/session.php";

// Allow doctors only
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "doctor") {
    header("Location: login.php");
    exit();
}

// Total Patients
$totalPatients = $conn->query(
    "SELECT COUNT(*) AS total FROM patients"
)->fetch_assoc()["total"];

// Today's Appointments
$todayAppointments = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments
     WHERE appointment_date = CURDATE()"
)->fetch_assoc()["total"];

// Pending Follow-ups
$pendingFollowups = $conn->query(
    "SELECT COUNT(*) AS total FROM appointments
     WHERE appointment_status = 'Scheduled'
     AND appointment_date < CURDATE()"
)->fetch_assoc()["total"];

// New Patients Registered Today
$newPatients = $conn->query(
    "SELECT COUNT(*) AS total FROM patients
     WHERE DATE(created_at) = CURDATE()"
)->fetch_assoc()["total"];

// Recent Patient Records
$recentPatients = $conn->query(
    "SELECT
        p.patient_id,
        p.full_name,
        p.date_of_birth,
        p.status,
        MAX(a.appointment_date) AS last_visit
     FROM patients p
     LEFT JOIN appointments a
        ON p.patient_id = a.patient_id
     GROUP BY
        p.patient_id,
        p.full_name,
        p.date_of_birth,
        p.status
     ORDER BY p.created_at DESC
     LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Doctor Dashboard</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a> |
        <a href="patient.php">Patient Management</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?></h2>

        <p>
            Welcome to your dashboard. Here you can manage patient information,
            monitor treatment progress and keep track of patient appointments.
        </p>
    </section>

    <section>
        <h2>System Overview</h2>

        <div>
            <h3>Total Patients</h3>
            <p><?php echo $totalPatients; ?></p>
            <a href="patient.php">View Patient Records</a>
        </div>

        <div>
            <h3>Today's Appointments</h3>
            <p><?php echo $todayAppointments; ?></p>
        </div>

        <div>
            <h3>Pending Follow-ups</h3>
            <p><?php echo $pendingFollowups; ?></p>
        </div>

        <div>
            <h3>New Patients</h3>
            <p><?php echo $newPatients; ?></p>
        </div>
    </section>

    <section>
        <h2>Quick Actions</h2>

        <ul>
            <li><a href="patient.php">Register New Patient</a></li>
            <li><a href="patient.php">View Patient Records</a></li>
            <li><a href="patient.php">Update Patient Information</a></li>
            <li><a href="patient.php">Manage Patient Follow-ups</a></li>
        </ul>
    </section>

    <section>
        <h2>Recent Patient Records</h2>

        <table>
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Age</th>
                    <th>Last Visit</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($recentPatients && $recentPatients->num_rows > 0): ?>

                    <?php while ($patient = $recentPatients->fetch_assoc()): ?>

                        <?php
                        $age = "Not available";

                        if (!empty($patient["date_of_birth"])) {
                            $birthDate = new DateTime($patient["date_of_birth"]);
                            $today = new DateTime();
                            $age = $birthDate->diff($today)->y;
                        }
                        ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($patient["patient_id"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars((string)$age); ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($patient["last_visit"])
                                    ? htmlspecialchars($patient["last_visit"])
                                    : "No visit recorded";
                                ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($patient["status"] ?? "Not specified"); ?>
                            </td>

                            <td>
                                <a href="patient.php">View Records</a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No patient records available.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Important Reminders</h2>

        <ul>
            <li>Review patients scheduled for follow-up.</li>
            <li>Ensure patient records are updated after consultations.</li>
            <li>Maintain confidentiality of patient information.</li>
            <li>Review ongoing treatment progress.</li>
        </ul>
    </section>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>