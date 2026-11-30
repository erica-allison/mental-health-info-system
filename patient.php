<?php
require_once "config/database.php";
require_once "config/session.php";

// Allow doctors only
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "doctor") {
    header("Location: login.php");
    exit();
}

$message = "";
$temporaryPassword = "";
$registeredPatientId = "";
$emailForCredentials = "";

// Register a new patient and, if provided, their initial appointment.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register_patient"])) {

    $id = trim($_POST["patient_id"] ?? "");
    $name = trim($_POST["fullname"] ?? "");
    $dob = $_POST["dob"] ?? "";
    $dob = ($dob === "") ? null : $dob;
    $appointmentDate = $_POST["appointment"] ?? "";
    $gender = trim($_POST["gender"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $emailForCredentials = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $emergency = trim($_POST["emergency_contact"] ?? "");
    $history = trim($_POST["medical_history"] ?? "");
    $assessment = trim($_POST["assessment"] ?? "");
    $treatment = trim($_POST["treatment"] ?? "");

    if (
        $id === "" ||
        $name === "" ||
        $emailForCredentials === "" ||
        !filter_var($emailForCredentials, FILTER_VALIDATE_EMAIL)
    ) {
        $message = "Please enter the required patient details and a valid email address.";

    } elseif (
        $appointmentDate !== "" &&
        (
            strtotime($appointmentDate) === false ||
            $appointmentDate < date("Y-m-d")
        )
    ) {
        $message = "Please select a valid appointment date that is not in the past.";

    } else {

        $check = $conn->prepare(
            "SELECT patient_id FROM patients WHERE patient_id = ? OR email = ?"
        );

        $check->bind_param("ss", $id, $emailForCredentials);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $message = "That Patient ID or email address is already registered.";

        } else {

            $temporaryPassword = bin2hex(random_bytes(6));
            $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
            $mustChangePassword = 1;

            $insertSql = "INSERT INTO patients
                (patient_id, full_name, date_of_birth, gender, phone, email, address,
                 emergency_contact, medical_history, assessment, treatment_plan,
                 password_hash, must_change_password)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($insertSql);

            if ($stmt) {

                $stmt->bind_param(
                    "ssssssssssssi",
                    $id,
                    $name,
                    $dob,
                    $gender,
                    $phone,
                    $emailForCredentials,
                    $address,
                    $emergency,
                    $history,
                    $assessment,
                    $treatment,
                    $passwordHash,
                    $mustChangePassword
                );

                if ($stmt->execute()) {

                    $registeredPatientId = $id;
                    $message = "Patient registered successfully!";

                    if ($appointmentDate !== "") {

                        $appointmentStatus = "Scheduled";
                        $appointmentNotes = "Initial appointment";

                        $appointmentSql = "INSERT INTO appointments
                            (patient_id, appointment_date, appointment_status, notes)
                            VALUES (?, ?, ?, ?)";

                        $appointmentStmt = $conn->prepare($appointmentSql);

                        if ($appointmentStmt) {

                            $appointmentStmt->bind_param(
                                "ssss",
                                $id,
                                $appointmentDate,
                                $appointmentStatus,
                                $appointmentNotes
                            );

                            if (!$appointmentStmt->execute()) {
                                $message .= " However, the initial appointment could not be saved.";
                            }

                            $appointmentStmt->close();

                        } else {
                            $message .= " However, the appointment query could not be prepared.";
                        }
                    }

                } else {

                    $message = "Patient registration failed. Please check the details and try again.";
                    $temporaryPassword = "";
                }

                $stmt->close();

            } else {

                $message = "The patient registration query could not be prepared.";
                $temporaryPassword = "";
            }
        }

        $check->close();
    }
}

// Update an existing patient's details and optionally reschedule their earliest upcoming appointment.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_patient"])) {

    $updateId = trim($_POST["patient_id"] ?? "");
    $newPhone = trim($_POST["phone"] ?? "");
    $newHistory = trim($_POST["medical_history"] ?? "");
    $newTreatment = trim($_POST["treatment_plan"] ?? "");
    $newAppointment = $_POST["appointment"] ?? "";

    $updateSql = "UPDATE patients
                  SET phone = ?, medical_history = ?, treatment_plan = ?
                  WHERE patient_id = ?";

    $updateStmt = $conn->prepare($updateSql);

    if ($updateStmt) {

        $updateStmt->bind_param(
            "ssss",
            $newPhone,
            $newHistory,
            $newTreatment,
            $updateId
        );

        if ($updateStmt->execute()) {

            $message = "Patient information updated successfully.";

            if ($newAppointment !== "") {

                if (
                    strtotime($newAppointment) === false ||
                    $newAppointment < date("Y-m-d")
                ) {

                    $message .= " Please select a valid appointment date that is not in the past.";

                } else {

                    $findSql = "SELECT appointment_id
                                FROM appointments
                                WHERE patient_id = ?
                                AND appointment_status = 'Scheduled'
                                AND appointment_date >= CURDATE()
                                ORDER BY appointment_date ASC
                                LIMIT 1";

                    $findStmt = $conn->prepare($findSql);
                    $findStmt->bind_param("s", $updateId);
                    $findStmt->execute();

                    $existingAppointment = $findStmt->get_result()->fetch_assoc();
                    $findStmt->close();

                    if ($existingAppointment) {

                        $appointmentId = (int)$existingAppointment["appointment_id"];

                        $changeSql = "UPDATE appointments
                                      SET appointment_date = ?
                                      WHERE appointment_id = ?";

                        $changeStmt = $conn->prepare($changeSql);
                        $changeStmt->bind_param("si", $newAppointment, $appointmentId);

                        if ($changeStmt->execute()) {
                            $message .= " The upcoming appointment date was updated.";
                        } else {
                            $message .= " The appointment date could not be updated.";
                        }

                        $changeStmt->close();

                    } else {

                        $message .= " No upcoming scheduled appointment was found to reschedule. Use the Schedule Appointment section to create one.";
                    }
                }
            }

        } else {

            $message = "Patient information update failed.";
        }

        $updateStmt->close();

    } else {

        $message = "The patient update query could not be prepared.";
    }
}

// Schedule a new appointment for an already registered patient.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["schedule_appointment"])) {

    $appointmentPatientId = trim($_POST["appointment_patient_id"] ?? "");
    $newAppointmentDate = $_POST["appointment_date"] ?? "";
    $appointmentNotes = trim($_POST["appointment_notes"] ?? "");

    if ($appointmentPatientId === "" || $newAppointmentDate === "") {

        $message = "Please enter a Patient ID and select an appointment date.";

    } elseif (
        strtotime($newAppointmentDate) === false ||
        $newAppointmentDate < date("Y-m-d")
    ) {

        $message = "Please select a valid appointment date that is not in the past.";

    } else {

        $checkPatient = $conn->prepare(
            "SELECT patient_id FROM patients WHERE patient_id = ?"
        );

        $checkPatient->bind_param("s", $appointmentPatientId);
        $checkPatient->execute();

        $patientExists = $checkPatient->get_result()->fetch_assoc();
        $checkPatient->close();

        if (!$patientExists) {

            $message = "Patient not found. Please check the Patient ID.";

        } else {

            $appointmentStatus = "Scheduled";

            $insertAppointmentSql = "INSERT INTO appointments
                (patient_id, appointment_date, appointment_status, notes)
                VALUES (?, ?, ?, ?)";

            $insertAppointment = $conn->prepare($insertAppointmentSql);

            if ($insertAppointment) {

                $insertAppointment->bind_param(
                    "ssss",
                    $appointmentPatientId,
                    $newAppointmentDate,
                    $appointmentStatus,
                    $appointmentNotes
                );

                if ($insertAppointment->execute()) {
                    $message = "Appointment scheduled successfully.";
                } else {
                    $message = "The appointment could not be saved. Please try again.";
                }

                $insertAppointment->close();

            } else {

                $message = "The appointment query could not be prepared.";
            }
        }
    }
}

// Load patient records after processing forms.
$patients = [];
$searchTerm = trim($_GET["search"] ?? "");

$patientSql = "SELECT patients.*,
                  (SELECT MIN(appointment_date)
                   FROM appointments
                   WHERE appointments.patient_id = patients.patient_id
                     AND appointment_date >= CURDATE()
                     AND appointment_status = 'Scheduled') AS next_appointment
               FROM patients";

if ($searchTerm !== "") {
    $patientSql .= " WHERE patients.patient_id LIKE ? OR patients.full_name LIKE ?";
}

$patientSql .= " ORDER BY patients.created_at DESC";

$patientQuery = $conn->prepare($patientSql);

if ($searchTerm !== "") {
    $likeSearch = "%" . $searchTerm . "%";
    $patientQuery->bind_param("ss", $likeSearch, $likeSearch);
}

$patientQuery->execute();
$patientResult = $patientQuery->get_result();

while ($row = $patientResult->fetch_assoc()) {
    $patients[] = $row;
}

$patientQuery->close();

// Load upcoming scheduled appointments.
$upcomingAppointments = [];

$appointmentsSql = "SELECT
                        appointments.appointment_id,
                        appointments.patient_id,
                        appointments.appointment_date,
                        appointments.appointment_status,
                        appointments.notes,
                        patients.full_name
                    FROM appointments
                    INNER JOIN patients
                    ON patients.patient_id = appointments.patient_id
                    WHERE appointments.appointment_date >= CURDATE()
                    AND appointments.appointment_status = 'Scheduled'
                    ORDER BY appointments.appointment_date ASC";

$appointmentsResult = $conn->query($appointmentsSql);

if ($appointmentsResult) {
    while ($appointmentRow = $appointmentsResult->fetch_assoc()) {
        $upcomingAppointments[] = $appointmentRow;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<header>
    <h1>Mental Health Information System</h1>
    <h2>Patient Management</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a> |
        <a href="patient.php">Patient Management</a> |
        <a href="indexx.php">Home</a> |
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <section>
        <h2>Patient Management Portal</h2>

        <p>
            Manage patient information, register new patients,
            search existing records and manage appointments.
        </p>

        <?php if ($message !== ""): ?>
            <p class="message">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>
    </section>

    <section>
        <h2>Register New Patient</h2>

        <?php if ($temporaryPassword !== ""): ?>
            <div class="message">
                <h3>Patient Login Credentials</h3>

                <p>
                    Patient ID:
                    <strong><?php echo htmlspecialchars($registeredPatientId); ?></strong>
                </p>

                <p>
                    Email:
                    <strong><?php echo htmlspecialchars($emailForCredentials); ?></strong>
                </p>

                <p>
                    Temporary Password:
                    <strong><?php echo htmlspecialchars($temporaryPassword); ?></strong>
                </p>

                <p>
                    Give this temporary password to the patient securely.
                    They should change it after signing in.
                </p>
            </div>
        <?php endif; ?>

        <form method="POST" action="patient.php">

            <label for="patient-id">Patient ID:</label><br>
            <input type="text" id="patient-id" name="patient_id"
                   placeholder="Enter patient ID" required>
            <br><br>

            <label for="fullname">Full Name:</label><br>
            <input type="text" id="fullname" name="fullname"
                   placeholder="Enter full name" required>
            <br><br>

            <label for="dob">Date of Birth:</label><br>
            <input type="date" id="dob" name="dob"
                   max="<?php echo date('Y-m-d'); ?>" required>
            <br><br>

            <label for="gender">Gender:</label><br>
            <select id="gender" name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
                <option value="Prefer not to say">Prefer not to say</option>
            </select>
            <br><br>

            <label for="phone">Phone Number:</label><br>
            <input type="tel" id="phone" name="phone"
                   placeholder="Enter phone number" required>
            <br><br>

            <label for="email">Email Address:</label><br>
            <input type="email" id="email" name="email"
                   placeholder="Enter email address" required>
            <br><br>

            <label for="address">Residential Address:</label><br>
            <textarea id="address" name="address" rows="3"></textarea>
            <br><br>

            <label for="emergency-contact">Next of Kin:</label><br>
            <input type="text" id="emergency-contact" name="emergency_contact">
            <br><br>

            <label for="medical-history">Relevant Medical History:</label><br>
            <textarea id="medical-history" name="medical_history" rows="4"></textarea>
            <br><br>

            <label for="assessment">Clinical Assessment:</label><br>
            <textarea id="assessment" name="assessment" rows="4"></textarea>
            <br><br>

            <label for="treatment">Treatment Plan:</label><br>
            <textarea id="treatment" name="treatment" rows="4"></textarea>
            <br><br>

            <label for="appointment">Initial Appointment Date (optional):</label><br>
            <input type="date" id="appointment" name="appointment"
                   min="<?php echo date('Y-m-d'); ?>">
            <br><br>

            <button type="submit" name="register_patient" value="1">
                Register Patient
            </button>

            <button type="reset">Clear Form</button>

        </form>
    </section>

    <section>
        <h2>Schedule Appointment for Existing Patient</h2>

        <p>
            Use this section when a patient is already registered
            but does not yet have an appointment, or needs an additional appointment.
        </p>

        <form method="POST" action="patient.php">

            <label for="appointment-patient-id">Patient ID:</label><br>
            <input type="text" id="appointment-patient-id"
                   name="appointment_patient_id"
                   placeholder="e.g. MHIS005" required>
            <br><br>

            <label for="appointment-date">Appointment Date:</label><br>
            <input type="date" id="appointment-date"
                   name="appointment_date"
                   min="<?php echo date('Y-m-d'); ?>" required>
            <br><br>

            <label for="appointment-notes">Appointment Notes:</label><br>
            <textarea id="appointment-notes"
                      name="appointment_notes"
                      rows="3"
                      placeholder="Optional appointment notes"></textarea>
            <br><br>

            <button type="submit" name="schedule_appointment" value="1">
                Schedule Appointment
            </button>

        </form>
    </section>

    <section>
        <h2>Search Patient Records</h2>

        <form action="patient.php" method="get">

            <label for="search">Search by Patient ID or Name:</label><br>

            <input type="search" id="search" name="search"
                   value="<?php echo htmlspecialchars($searchTerm); ?>"
                   placeholder="Enter patient ID or name">

            <button type="submit">Search</button>

            <a href="patient.php">Clear Search</a>

        </form>
    </section>

    <section>
        <h2>Patient Records</h2>

        <table>
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Phone Number</th>
                    <th>Next Appointment</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($patients as $patient): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($patient["patient_id"]); ?></td>

                        <td><?php echo htmlspecialchars($patient["full_name"]); ?></td>

                        <td>
                            <?php
                            if (!empty($patient["date_of_birth"])) {
                                $dobObject = new DateTime($patient["date_of_birth"]);
                                $todayObject = new DateTime();
                                echo $todayObject->diff($dobObject)->y;
                            } else {
                                echo "Not provided";
                            }
                            ?>
                        </td>

                        <td><?php echo htmlspecialchars($patient["gender"]); ?></td>

                        <td><?php echo htmlspecialchars($patient["phone"]); ?></td>

                        <td>
                            <?php
                            echo !empty($patient["next_appointment"])
                                ? htmlspecialchars($patient["next_appointment"])
                                : "Not scheduled";
                            ?>
                        </td>

                        <td><?php echo htmlspecialchars($patient["status"]); ?></td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($patients)): ?>
                    <tr>
                        <td colspan="7">No patient records found.</td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </section>

    <section>
        <h2>Upcoming Appointments</h2>

        <table>
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Appointment Date</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($upcomingAppointments as $appointment): ?>

                    <tr>
                        <td><?php echo htmlspecialchars($appointment["patient_id"]); ?></td>

                        <td><?php echo htmlspecialchars($appointment["full_name"]); ?></td>

                        <td><?php echo htmlspecialchars($appointment["appointment_date"]); ?></td>

                        <td><?php echo htmlspecialchars($appointment["appointment_status"]); ?></td>

                        <td><?php echo htmlspecialchars($appointment["notes"] ?? ""); ?></td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($upcomingAppointments)): ?>
                    <tr>
                        <td colspan="5">No upcoming appointments have been scheduled.</td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </section>

    <section>
        <h2>Update Patient Information</h2>

        <form action="patient.php" method="post">

            <label for="update-id">Patient ID:</label><br>
            <input type="text" id="update-id" name="patient_id" required>
            <br><br>

            <label for="update-phone">New Phone Number:</label><br>
            <input type="tel" id="update-phone" name="phone">
            <br><br>

            <label for="update-history">Updated Medical History:</label><br>
            <textarea id="update-history" name="medical_history" rows="4"></textarea>
            <br><br>

            <label for="update-treatment">Updated Treatment Plan:</label><br>
            <textarea id="update-treatment" name="treatment_plan" rows="4"></textarea>
            <br><br>

            <label for="update-appointment">
                Reschedule Earliest Upcoming Appointment (optional):
            </label><br>

            <input type="date" id="update-appointment"
                   name="appointment"
                   min="<?php echo date('Y-m-d'); ?>">
            <br><br>

            <button type="submit" name="update_patient" value="1">
                Update Patient Record
            </button>

        </form>
    </section>

    <p>
        <a href="dashboard.php">Return to Doctor Dashboard</a>
    </p>

</main>

<footer>
    <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
</footer>

</body>
</html>