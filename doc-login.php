<?php
require_once "config/database.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Login | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header>
        <h1>Mental Health Information System</h1>

        <nav>
            <a href="indexx.php">Home</a>
            <a href="aboutt.php">About Us</a>
            <a href="services.php">Services</a>
            <a href="contactt.php">Contact Us</a>
            <a href="doc-login.php">Doctor Portal</a>
        </nav>
    </header>

    <main>

        <section>
            <h2>Doctor Login</h2>

            <p>Welcome to the Doctor Portal. Please enter your login details to access the system.</p>

            <form id="loginForm">

                <label for="email">Email Address:</label><br>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
                <br><br>

                <label for="password">Password:</label><br>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
                <br><br>

                <p class="message" id="loginMessage"></p>

                <button type="submit">Login</button>

            </form>
        </section>

        <p><a href="indexx.php">Back to Home</a></p>

    </main>

    <footer>
        <p>&copy; 2026 Mental Health Information System. All rights reserved.</p>
    </footer>

    <script src="js/script.js"></script>

</body>
</html>