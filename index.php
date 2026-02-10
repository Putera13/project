<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>SIBMS - Login</title>
        <link rel="stylesheet" href="css/index.css">
    </head>
    <body>
        <div class="login-container">
            <div class="login-card">
                <div class="card-header">
                    <div class="logo-circle">
                        <img src="images/logo.png" alt="SIBMS Logo" class="logo">
                    </div>
                </div>

                <div class="card-body">
                    <h1 class="title"> Welcome to SIBMS </h1>
                    <form id="loginForm" method="POST" action="process.php">
                        <div class="input-group">
                            <span class="input-icon"> 📧 </span>
                            <input type="email" name="email" id="email" placeholder="Email" class="input-field" required>
                        </div>

                        <div class="input-group">
                            <span class="input-icon"> 🔒 </span>
                            <input type="password" name="password" id="password" placeholder="Password" class="input-field" required>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <button type="submit" id="loginBtn" class="login-btn"> LOGIN </button>
                    </form>

                    <div class="forgot-password">
                        Forgot your password? <a href="forgot_password.php" class="forgot-link"> Forgot Password </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            const form = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const loginBtn = document.getElementById('loginBtn');

            form.addEventListener('submit', function(e) {
                let isValid = true;

                emailInput.classList.remove('error');
                passwordInput.classList.remove('error');

                //if (emailInput.value.trim() === '') {
                //    emailInput.classList.add('error');
                //    isValid = false;
                //}

                //if (passwordInput.value.trim() === '') {
                //    passwordInput.classList.add('error');
                //    isValid = false;
                //}

                //if (!isValid) {
                //    e.preventDefault();
                //    return false;
                //}

                loginBtn.disabled = false;
                loginBtn.textContent = 'LOGGING IN...';

                setTimeout(function() {
                    if (loginBtn.disabled) {
                        loginBtn.disabled = false;
                        loginBtn.textContent = 'LOGIN';
                    }
                }, 2000);
            });

            emailInput.addEventListener('input', function() {
                this.classList.remove('error');
            });

            passwordInput.addEventListener('input', function() {
                this.classList.remove('error');
            });
        </script>
    </body>
</html>