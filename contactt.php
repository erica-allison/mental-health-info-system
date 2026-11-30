<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Mental Health Information System</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header>
        <h1>Contact Us</h1>
        <p>We Are Here to Help You</p>

        <nav>
            <a href="indexx.php">Home</a>
            <a href="aboutt.php">About Us</a>
            <a href="services.php">Services</a>
            <a href="contactt.php">Contact Us</a>
            <a href="login.php">System Portal</a>
        </nav>

        <hr>
    </header>

    <main>

        <section>
            <h2>Get in Touch</h2>

            <p>
                Thank you for visiting the Mental Health Information System.
                We value your feedback, questions and suggestions.
                Please reach out to us using the contact information
                provided below or submit an enquiry through our contact form.
            </p>
        </section>

        <hr>

        <section>
            <h2>Our Contact Information</h2>

            <p><strong>Organization:</strong> Mental Health Information System</p>
            <p><strong>Email:</strong> info@mhis.co.ke</p>
            <p><strong>Phone:</strong> +254 700 000 000</p>
            <p><strong>Location:</strong> Nairobi, Kenya</p>
            <p><strong>Working Hours:</strong> Monday - Friday, 8:00 AM - 5:00 PM</p>
        </section>

        <hr>

        <section>
            <h2>Send Us a Message</h2>

            <p>
                Fill in the form below to send us your questions,
                comments or feedback.
            </p>

            <form id="contactForm" action="send-message.php" method="post">

                <label for="fullname">Full Name:</label>
                <br>
                <input type="text" id="fullname" name="fullname"
                    placeholder="Enter your full name" required>

                <br><br>

                <label for="email">Email Address:</label>
                <br>
                <input type="email" id="email" name="email"
                    placeholder="Enter your email address" required>

                <br><br>

                <label for="phone">Phone Number:</label>
                <br>
                <input type="tel" id="phone" name="phone"
                    placeholder="Enter your phone number">

                <br><br>

                <label for="subject">Subject:</label>
                <br>
                <select id="subject" name="subject" required>
                    <option value="">Select a subject</option>
                    <option value="general">General Enquiry</option>
                    <option value="technical">Technical Support</option>
                    <option value="feedback">Feedback</option>
                    <option value="services">Questions About Services</option>
                    <option value="other">Other</option>
                </select>

                <br><br>

                <label for="message">Your Message:</label>
                <br>
                <textarea id="message" name="message"
                    rows="6" cols="40"
                    placeholder="Write your message here..." required></textarea>

                <br><br>

                <button type="submit">Send Message</button>
                <button type="reset">Clear Form</button>

                <p id="contactMessage"></p>

            </form>
        </section>

        <hr>

        <section>
            <h2>Our Location</h2>

            <p>
                The Mental Health Information System is designed
                to support mental healthcare information management
                within healthcare facilities in Kenya.
            </p>

            <p><strong>Country:</strong> Kenya</p>
            <p><strong>City:</strong> Nairobi</p>
        </section>

        <hr>

        <section>
            <h2>Frequently Asked Questions</h2>

            <h3>What is the Mental Health Information System?</h3>
            <p>
                It is a digital platform designed to support the
                management and organization of mental health
                patient information.
            </p>

            <h3>Who can access the doctor portal?</h3>
            <p>
                Only authorized healthcare professionals with
                valid login credentials should access the doctor portal.
            </p>

            <h3>How can I get assistance?</h3>
            <p>
                You can contact us through the email address,
                phone number or enquiry form provided above.
            </p>
        </section>

    </main>

    <footer>
        <hr>

        <h3>Mental Health Information System</h3>
        <p>Improving Mental Healthcare Through Information and Technology.</p>

        <p>
            <a href="indexx.php">Home</a> |
            <a href="aboutt.php">About Us</a> |
            <a href="services.php">Services</a> |
            <a href="contactt.php">Contact Us</a> |
            <a href="login.php">System Portal</a>
        </p>

        <p>&copy; 2026 Mental Health Information System. All Rights Reserved.</p>
    </footer>

</body>
</html>