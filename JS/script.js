document.addEventListener("DOMContentLoaded", function () {

    const storageKey = "mhis_demo_patients";

    let patients = JSON.parse(sessionStorage.getItem(storageKey)) || [];

    function savePatients() {
        sessionStorage.setItem(storageKey, JSON.stringify(patients));
    }

    function calculateAge(dob) {
        if (!dob) {
            return "";
        }

        const birthDate = new Date(dob);
        const today = new Date();

        let age = today.getFullYear() - birthDate.getFullYear();

        const monthDifference = today.getMonth() - birthDate.getMonth();

        if (
            monthDifference < 0 ||
            (monthDifference === 0 && today.getDate() < birthDate.getDate())
        ) {
            age--;
        }

        return age;
    }

    const patientForms = document.querySelectorAll("main form");


    if (
        document.querySelector("h2") &&
        document.querySelector("h2").textContent.includes("Doctor Dashboard")
    ) {

        const dashboardSections = document.querySelectorAll("main section");

        dashboardSections.forEach(function (section) {

            const heading = section.querySelector("h2");

            if (heading && heading.textContent.includes("System Overview")) {

                const figures = section.querySelectorAll("div p");

                if (figures.length >= 4) {

                    const today = new Date().toISOString().split("T")[0];

                    const todayAppointments = patients.filter(function (patient) {
                        return patient.appointment === today;
                    }).length;

                    const pendingFollowUps = patients.filter(function (patient) {
                        return patient.status === "Pending Follow-up";
                    }).length;

                    const newPatients = patients.filter(function (patient) {
                        return patient.status === "Registered";
                    }).length;

                    figures[0].textContent = patients.length;
                    figures[1].textContent = todayAppointments;
                    figures[2].textContent = pendingFollowUps;
                    figures[3].textContent = newPatients;

                }

            }

            if (heading && heading.textContent.includes("Recent Patient Records")) {

                const tableBody = section.querySelector("tbody");

                if (tableBody) {

                    tableBody.innerHTML = "";

                    patients.slice(-5).reverse().forEach(function (patient) {

                        const row = document.createElement("tr");

                        [
                            patient.id,
                            patient.name,
                            patient.age,
                            patient.appointment || "Not scheduled",
                            patient.status
                        ].forEach(function (value) {

                            const cell = document.createElement("td");
                            cell.textContent = value;

                            row.appendChild(cell);

                        });

                        const actionCell = document.createElement("td");

                        const link = document.createElement("a");

                        link.href = "patient.html";
                        link.textContent = "View";

                        actionCell.appendChild(link);
                        row.appendChild(actionCell);

                        tableBody.appendChild(row);

                    });

                    if (patients.length === 0) {

                        const row = document.createElement("tr");
                        const cell = document.createElement("td");

                        cell.colSpan = 6;
                        cell.textContent = "No patient records available.";

                        row.appendChild(cell);
                        tableBody.appendChild(row);

                    }

                }

            }

        });

    }

    const loginForm = document.querySelector("#loginForm");

    if (loginForm) {

        loginForm.addEventListener("submit", function (event) {

            event.preventDefault();

            const email = loginForm.elements["email"].value.trim();
            const password = loginForm.elements["password"].value;

            const message = document.querySelector("#loginMessage");

            if (
                email === "doctor@mhis.com" &&
                password === "doctor123"
            ) {

                window.location.href = "dashboard.html";

            } else {

                message.textContent = "Incorrect email or password. Please try again.";

            }

        });

    }

    const contactForm = document.querySelector("#contactForm");

    if (contactForm) {

        contactForm.addEventListener("submit", function (event) {

            event.preventDefault();

            const message = document.querySelector("#contactMessage");

            message.textContent = "Thank you for your message. The contact form is currently a demonstration and does not send messages.";

            contactForm.reset();

        });

    }

});