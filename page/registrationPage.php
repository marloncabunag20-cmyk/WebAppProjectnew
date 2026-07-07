<?php
require_once '../php/db_connect.php';
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JC Gas - Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/bootstrap-modal-alert.css">
    <script src="../js/custom-modal-alert.js"></script>

</head>

<body>
    <div class="card mt-5">
        <h2 class="register-title text-center"><i class="bi bi-person-plus me-2"></i>Create Account</h2>
        <p class="subtitle text-center">Register to get started</p>

        <form action="../php/register.php" method="POST">
            <input type="hidden" name="latitude" id="lat_input">
            <input type="hidden" name="longitude" id="lng_input">

            <div class="input-group">
                <label>Full Name</label>
                <input type="text" name="fullName" placeholder="Enter full name" required>
            </div>

            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter username" required>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="input-group">
                        <label>House Number</label>
                        <input type="text" name="houseNumber" placeholder="e.g. 123" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="input-group">
                        <label>Street</label>
                        <input type="text" name="street" placeholder="Street Name" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="input-group">
                        <label>Barangay</label>
                        <input type="text" name="barangay" placeholder="Enter Barangay" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="input-group">
                        <label>City</label>
                        <input type="text" name="city" placeholder="Enter City" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="input-group">
                        <label>Province</label>
                        <input type="text" name="province" placeholder="Enter Province" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="input-group">
                        <label>Zip Code</label>
                        <input type="text" name="zipCode" placeholder="Enter Zip Code" required>
                    </div>
                </div>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn-register">Register</button>
        </form>

        <p class="link-text text-center">
            Already have an account?
            <a href="loginPage.html">Login</a>
        </p>
    </div>

    <script>
        window.addEventListener('load', function() {
            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('lat_input').value = position.coords.latitude;
                    document.getElementById('lng_input').value = position.coords.longitude;
                }, function(error) {
                    console.warn("Geolocation error: " + error.message);
                });
            }
        });
    </script>

</body>
</html>
