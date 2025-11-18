<?php
session_start();
require_once __DIR__ . '/gestion-equipements/config/db.php';
require_once __DIR__ . '/gestion-equipements/includes/auth.php';

if (is_logged_in()) {
    // Rediriger en fonction du rôle si déjà connecté
    if ($_SESSION['is_admin']) {
        header('Location: /Projetstage2/gestion-equipements/index.php');
    } else {
        header('Location: /Projetstage2/gestion-equipements/users/index.php');
    }
    exit();
}

$error = '';
$message = $_GET['message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE nom = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['mot_de_passe'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['nom'];
                $_SESSION['user_name'] = $user['nom'];
                $_SESSION['is_admin'] = $user['role'] === 'admin' ? 1 : 0;
                
                // Redirection en fonction du rôle
                if ($user['role'] === 'admin') {
                    header('Location: /Projetstage2/gestion-equipements/index.php');
                } else {
                    header('Location: /Projetstage2/gestion-equipements/user/index.php');
                }
                exit();
            } else {
                $error = "Nom d'utilisateur ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - GestionMaint Professional</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --login-primary: #059669;
            --login-secondary: #047857;
            --login-accent: #10b981;
            --login-success: #059669;
            --login-danger: #dc2626;
            --login-warning: #d97706;
            --login-info: #0284c7;
            --login-light: #f8fafc;
            --login-dark: #1e293b;
            --login-gradient: linear-gradient(135deg, #059669 0%, #10b981 100%);
            --login-gradient-accent: linear-gradient(135deg, #34d399 0%, #059669 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #047857 0%, #059669 50%, #10b981 100%);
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
            top: 10%;
            left: 10%;
            width: 80px;
            height: 80px;
            background: var(--login-gradient-accent);
            border-radius: 50%;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            top: 70%;
            right: 10%;
            width: 120px;
            height: 120px;
            background: linear-gradient(45deg, #10b981, #047857);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation-delay: 5s;
        }

        .floating-shape:nth-child(3) {
            bottom: 20%;
            left: 20%;
            width: 60px;
            height: 60px;
            background: var(--login-gradient);
            transform: rotate(45deg);
            animation-delay: 10s;
        }

        @keyframes floatShapes {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(15px) rotate(240deg); }
        }

        /* Main Login Container */
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            padding: 0;
            width: 100%;
            max-width: 450px;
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
        .login-header {
            background: var(--login-gradient);
            padding: 3rem 2rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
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
        .login-form {
            padding: 3rem 2rem 2rem;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 2rem;
        }

        .welcome-text h2 {
            font-size: 1.8rem;
            color: var(--login-dark);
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
            border-color: var(--login-success);
            color: var(--login-success);
        }

        .alert-error {
            background: rgba(220, 38, 38, 0.1);
            border-color: var(--login-danger);
            color: var(--login-danger);
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 2rem;
            position: relative;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--login-dark);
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
            border-color: var(--login-primary);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            background: white;
            transform: scale(1.02);
        }

        .form-control.valid {
            border-color: var(--login-success);
            background: rgba(5, 150, 105, 0.05);
        }

        .form-control.invalid {
            border-color: var(--login-danger);
            background: rgba(220, 38, 38, 0.05);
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
            color: var(--login-primary);
        }

        .validation-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.1rem;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .validation-icon.show {
            opacity: 1;
        }

        .validation-icon.valid {
            color: var(--login-success);
        }

        .validation-icon.invalid {
            color: var(--login-danger);
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            background: var(--login-gradient);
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

        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Register Link */
        .register-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }

        .register-link p {
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .register-link a {
            color: var(--login-primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .register-link a:hover {
            color: var(--login-accent);
            transform: translateX(5px);
        }

        /* Footer */
        .login-footer {
            text-align: center;
            padding: 1.5rem 2rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                margin: 1rem;
                max-width: calc(100% - 2rem);
            }

            .login-header {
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

            .login-form {
                padding: 2rem 1.5rem;
            }

            .welcome-text h2 {
                font-size: 1.5rem;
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
    </style>
</head>
<body>
    <!-- Floating Background Shapes -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <!-- Main Login Container -->
    <div class="login-container">
        <!-- Header Section -->
        <div class="login-header">
            <div class="logo-container">
                <div class="company-logo">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
            </div>
            <h1 class="app-title">GestionMaint</h1>
            <p class="app-subtitle">Connexion</p>
        </div>

        <!-- Form Section -->
        <div class="login-form">
            <div class="welcome-text">
                <h2>Bienvenue</h2>
                <p>Connectez-vous à votre espace professionnel</p>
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

            <!-- Login Form -->
            <form action="login.php" method="POST" id="loginForm">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i>
                        Nom d'utilisateur
                    </label>
                    <div style="position: relative;">
                        <input type="text" id="username" name="username" class="form-control"
                               placeholder="Entrez votre nom d'utilisateur" required>
                        <i class="fas fa-user form-icon"></i>
                        <i class="fas fa-check validation-icon" id="username-valid"></i>
                        <i class="fas fa-times validation-icon" id="username-invalid"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i>
                        Mot de passe
                    </label>
                    <div style="position: relative;">
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Entrez votre mot de passe" required>
                        <i class="fas fa-lock form-icon"></i>
                        <i class="fas fa-check validation-icon" id="password-valid"></i>
                        <i class="fas fa-times validation-icon" id="password-invalid"></i>
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text">
                        <i class="fas fa-sign-in-alt"></i>
                        Se connecter
                    </span>
                    <div class="loading">
                        <div class="spinner"></div>
                    </div>
                </button>
            </form>

            <!-- Register Link -->
            <div class="register-link">
                <p>Pas encore de compte ?</p>
                <a href="register.php">
                    <i class="fas fa-user-plus"></i>
                    Créer un compte
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="login-footer">
            &copy; <?= date('Y') ?> GestionMaint Professional - Système de Maintenance
        </div>
    </div>

    <script>
        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('loginForm');
            const username = document.getElementById('username');
            const password = document.getElementById('password');
            const submitBtn = document.getElementById('submitBtn');

            // Real-time validation
            username.addEventListener('input', function() {
                const isValid = this.value.length >= 3;
                updateFieldValidation(this, isValid, 'username');
            });

            password.addEventListener('input', function() {
                const isValid = this.value.length >= 1;
                updateFieldValidation(this, isValid, 'password');
            });

            function updateFieldValidation(field, isValid, type) {
                const validIcon = document.getElementById(type + '-valid');
                const invalidIcon = document.getElementById(type + '-invalid');

                if (field.value.length === 0) {
                    field.classList.remove('valid', 'invalid');
                    validIcon.classList.remove('show');
                    invalidIcon.classList.remove('show');
                    return;
                }

                if (isValid) {
                    field.classList.add('valid');
                    field.classList.remove('invalid');
                    validIcon.classList.add('show', 'valid');
                    invalidIcon.classList.remove('show');
                } else {
                    field.classList.add('invalid');
                    field.classList.remove('valid');
                    invalidIcon.classList.add('show', 'invalid');
                    validIcon.classList.remove('show');
                }
            }

            // Enhanced form handling
            form.addEventListener('submit', function(e) {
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

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                // Enter key to submit
                if (e.key === 'Enter' && !e.shiftKey) {
                    const usernameValue = username.value;
                    const passwordValue = password.value;
                    
                    if (usernameValue && passwordValue) {
                        form.submit();
                    }
                }
            });

            // Focus first empty input on page load
            if (!username.value) {
                username.focus();
            } else if (!password.value) {
                password.focus();
            }
        });
    </script>
</body>
</html>
