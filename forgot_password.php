<?php
session_start();
require_once 'config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    if (!empty($email)) {
        $stmt = $conn->prepare("SELECT id, email FROM staff WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expiry) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token = ?, expiry = ?");
            $stmt->bind_param("sssss", $email, $token, $expiry, $token, $expiry);
            $stmt->execute();

            sendResetEmail($email, $token);

            $success = 'A reset link has been sent to your email.';
        } else {
            $error = 'Email not found';
        }
        $stmt->close();
    } else {
        $error = 'Please enter your email address';
    }
}

function sendResetEmail($email, $token) {
    return true;
}
?>

<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title> SIBMS - Forgot Password </title>
        <link rel="stylesheet" href="css/forgot.css">
    </head>
    <body>
        <div class="forgot-container">
            <div class="forgot-card">
                <div class="card-header">
                    <div class="logo-circle">
                        <img src="images/logo.png" alt="SIBMS Logo" class="logo">
                    </div>
                </div>

                <div class="card-body">
                    <div class="lock-icon"> 🔒 </div>

                    <h1 class="title"> Forgot Password? </h1>

                    <p class="subtitle"> No worries! Enter your email address and we'll send you instructions to reset your password. </p>
                    
                    <form id="forgotForm" method="POST" action="">
                        <div class="input-group">
                            <span class="input-icon"> 📧 </span>
                            <input type="email" name="email" id="email" placeholder="Enter your email" class="input-field" required>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>

                        <button type="submit" id="resetBtn" class="reset-btn"> SEND RESET LINK </button>
                    </form>

                    <div class="back-login">
                        <a href="index.php" class="back-link"> ← Back to Login </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            const form = document.getElementById('forgotForm');
            const emailInput = document.getElementById('email');
            const resetBtn = document.getElementById('resetBtn');

            form.addEventListener('submit', function(e) {
                emailInput.classList.remove('error');

                if (emailInput.value.trim() === '') {
                    e.preventDefault();
                    emailInput.classList.add('error');
                    return false;
                }

                resetBtn.disabled = true;
                resetBtn.textContent = 'SENDING...';

                setTimeout(function() {
                    if (resetBtn.disabled) {
                        resetBtn.disabled = false;
                        resetBtn.textContent = 'SEND RESET LINK';
                    }
                }, 2000);
            });

            emailInput.addEventListener('input', function() {
                this.classList.remove('error');
            });
        </script>
    </body>
</html>