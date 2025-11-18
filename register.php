<?php
session_start();
require_once __DIR__ . '/gestion-equipements/config/db.php';
require_once __DIR__ . '/gestion-equipements/includes/auth.php';

if (is_logged_in()) {
    header('Location: /Projetstage2/gestion-equipements/index.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    
    if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        try {
            // Vérifier si le nom ou l'email existent déjà dans 'utilisateurs'
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE nom = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Ce nom d'utilisateur ou cet email est déjà utilisé.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                // Insérer dans 'utilisateurs' avec rôle 'utilisateur' par défaut
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, mot_de_passe, email, role) VALUES (?, ?, ?, 'utilisateur')");
                $stmt->execute([$username, $password_hash, $email]);
                $message = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                header('Location: login.php?message=' . urlencode($message));
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'inscription: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - GestionMaint Professional</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --ocp-primary: #1e3a8a;
            --ocp-secondary: #1e40af;
            --ocp-accent: #f59e0b;
            --ocp-success: #059669;
            --ocp-danger: #dc2626;
            --ocp-warning: #d97706;
            --ocp-info: #0284c7;
            --ocp-light: #f8fafc;
            --ocp-dark: #1e293b;
            --ocp-gradient: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            --ocp-gradient-accent: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #059669 0%, #047857 50%, #065f46 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Animated Background Elements */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        /* Floating Shapes */
        .floating-shape {
            position: absolute;
            opacity: 0.1;
            animation: floatShapes 15s ease-in-out infinite;
        }

        .floating-shape:nth-child(1) {
            top: 15%;
            left: 15%;
            width: 100px;
            height: 100px;
            background: var(--ocp-gradient-accent);
            border-radius: 50%;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            top: 60%;
            right: 15%;
            width: 140px;
            height: 140px;
            background: linear-gradient(45deg, #10b981, #047857);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation-delay: 5s;
        }

        .floating-shape:nth-child(3) {
            bottom: 25%;
            left: 25%;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #059669, #065f46);
            transform: rotate(45deg);
            animation-delay: 10s;
        }

        @keyframes floatShapes {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(15px) rotate(240deg); }
        }

        /* Main Register Container */
        .register-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            padding: 0;
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideIn 0.8s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Header Section */
        .register-header {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            padding: 3rem 2rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .register-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="headerGrid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23headerGrid)"/></svg>');
            opacity: 0.3;
        }

        .logo-container {
            position: relative;
            z-index: 2;
            margin-bottom: 1.5rem;
        }

        .company-logo {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            border: 3px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .company-logo i {
            font-size: 3rem;
            color: white;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .app-title {
            position: relative;
            z-index: 2;
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 0.5rem;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            letter-spacing: -1px;
        }

        .app-subtitle {
            position: relative;
            z-index: 2;
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Form Section */
        .register-form {
            padding: 3rem 2rem 2rem;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 2rem;
        }

        .welcome-text h2 {
            font-size: 1.8rem;
            color: var(--ocp-dark);
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .welcome-text p {
            color: #64748b;
            font-size: 1rem;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            border-left: 4px solid;
            animation: slideInAlert 0.5s ease-out;
        }

        @keyframes slideInAlert {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: rgba(5, 150, 105, 0.1);
            border-color: var(--ocp-success);
            color: var(--ocp-success);
        }

        .alert-error {
            background: rgba(220, 38, 38, 0.1);
            border-color: var(--ocp-danger);
            color: var(--ocp-danger);
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 1.8rem;
            position: relative;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--ocp-dark);
            margin-bottom: 0.8rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.2rem 1rem 3.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            position: relative;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--ocp-success);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            background: white;
        }

        .form-icon {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus + .form-icon {
            color: var(--ocp-success);
        }

        /* Password Strength Indicator */
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: var(--ocp-danger); width: 25%; }
        .strength-fair { background: var(--ocp-warning); width: 50%; }
        .strength-good { background: var(--ocp-info); width: 75%; }
        .strength-strong { background: var(--ocp-success); width: 100%; }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            border: none;
            padding: 1.2rem;
            border-radius: 12px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 8px 25px rgba(5, 150, 105, 0.3);
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.5s ease;
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(5, 150, 105, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Login Link */
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }

        .login-link p {
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .login-link a {
            color: var(--ocp-success);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .login-link a:hover {
            color: var(--ocp-accent);
            transform: translateX(-5px);
        }

        /* Footer */
        .register-footer {
            text-align: center;
            padding: 1.5rem 2rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Form Grid for better layout */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .register-container {
                margin: 1rem;
                max-width: calc(100% - 2rem);
            }

            .register-header {
                padding: 2rem 1.5rem 1.5rem;
            }

            .app-title {
                font-size: 2rem;
            }

            .company-logo {
                width: 100px;
                height: 100px;
            }

            .company-logo i {
                font-size: 2.5rem;
            }

            .register-form {
                padding: 2rem 1.5rem;
            }

            .welcome-text h2 {
                font-size: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        /* Loading Animation */
        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .loading.show {
            display: block;
        }

        .spinner {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Validation Icons */
        .validation-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .validation-icon.valid {
            color: var(--ocp-success);
            opacity: 1;
        }

        .validation-icon.invalid {
            color: var(--ocp-danger);
            opacity: 1;
        }
    </style>
</head>
<body>
    <!-- Floating Background Shapes -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <!-- Main Register Container -->
    <div class="register-container">
        <!-- Header Section -->
        <div class="register-header">
            <div class="logo-container">
                <div class="company-logo">
                    <i class="fas fa-user-plus"></i>
                </div>
            </div>
            <h1 class="app-title">GestionMaint</h1>
            <p class="app-subtitle">Professional</p>
        </div>

        <!-- Form Section -->
        <div class="register-form">
            <div class="welcome-text">
                <h2>Créer un compte</h2>
                <p>Rejoignez notre plateforme professionnelle</p>
            </div>

            <!-- Alert Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Register Form -->
            <form action="register.php" method="POST" id="registerForm">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i>
                        Nom d'utilisateur
                    </label>
                    <div style="position: relative;">
                        <input type="text" id="username" name="username" class="form-control" 
                               placeholder="Choisissez un nom d'utilisateur" required>
                        <i class="fas fa-user form-icon"></i>
                        <i class="fas fa-check validation-icon" id="usernameValid"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope"></i>
                        Adresse email
                    </label>
                    <div style="position: relative;">
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="votre@email.com" required>
                        <i class="fas fa-envelope form-icon"></i>
                        <i class="fas fa-check validation-icon" id="emailValid"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i>
                        Mot de passe
                    </label>
                    <div style="position: relative;">
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Minimum 6 caractères" required>
                        <i class="fas fa-lock form-icon"></i>
                        <i class="fas fa-check validation-icon" id="passwordValid"></i>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock"></i>
                        Confirmer le mot de passe
                    </label>
                    <div style="position: relative;">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               placeholder="Répétez votre mot de passe" required>
                        <i class="fas fa-lock form-icon"></i>
                        <i class="fas fa-check validation-icon" id="confirmValid"></i>
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text">
                        <i class="fas fa-user-plus"></i>
                        Créer mon compte
                    </span>
                    <div class="loading">
                        <div class="spinner"></div>
                    </div>
                </button>
            </form>

            <!-- Login Link -->
            <div class="login-link">
                <p>Vous avez déjà un compte ?</p>
                <a href="login.php">
                    <i class="fas fa-sign-in-alt"></i>
                    Se connecter
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="register-footer">
            &copy; <?= date('Y') ?> GestionMaint Professional - Système de Maintenance
        </div>
    </div>

    <script>
        // Enhanced form handling
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = submitBtn.querySelector('.btn-text');
            const loading = submitBtn.querySelector('.loading');
            
            // Show loading state
            btnText.style.opacity = '0';
            loading.classList.add('show');
            submitBtn.disabled = true;
            
            // Re-enable after 3 seconds (fallback)
            setTimeout(() => {
                btnText.style.opacity = '1';
                loading.classList.remove('show');
                submitBtn.disabled = false;
            }, 3000);
        });

        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            const passwordValid = document.getElementById('passwordValid');
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength-bar';
            if (strength >= 2) {
                strengthBar.classList.add('strength-weak');
                passwordValid.className = 'fas fa-check validation-icon valid';
            }
            if (strength >= 3) strengthBar.classList.add('strength-fair');
            if (strength >= 4) strengthBar.classList.add('strength-good');
            if (strength >= 5) strengthBar.classList.add('strength-strong');
            
            if (password.length < 6) {
                passwordValid.className = 'fas fa-times validation-icon invalid';
            }
        });

        // Confirm password validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const confirmValid = document.getElementById('confirmValid');
            
            if (confirmPassword && password === confirmPassword) {
                confirmValid.className = 'fas fa-check validation-icon valid';
            } else if (confirmPassword) {
                confirmValid.className = 'fas fa-times validation-icon invalid';
            } else {
                confirmValid.className = 'fas fa-check validation-icon';
            }
        });

        // Email validation
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value;
            const emailValid = document.getElementById('emailValid');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && emailRegex.test(email)) {
                emailValid.className = 'fas fa-check validation-icon valid';
            } else if (email) {
                emailValid.className = 'fas fa-times validation-icon invalid';
            } else {
                emailValid.className = 'fas fa-check validation-icon';
            }
        });

        // Username validation
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value;
            const usernameValid = document.getElementById('usernameValid');
            
            if (username && username.length >= 3) {
                usernameValid.className = 'fas fa-check validation-icon valid';
            } else if (username) {
                usernameValid.className = 'fas fa-times validation-icon invalid';
            } else {
                usernameValid.className = 'fas fa-check validation-icon';
            }
        });

        // Enhanced input focus effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.3s ease';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Auto-hide alerts
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.parentNode.removeChild(alert);
                    }
                }, 300);
            }, 5000);
        });

        // Focus first input on page load
        window.addEventListener('load', () => {
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>