<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php'; // Assurez-vous d'avoir l'authentification

// --- POUR LA SIDEBAR ---
$current_dir = 'utilisateurs'; // Indique à la sidebar que nous sommes dans la section "utilisateurs"

// Récupération des comptes pour les badges de la sidebar
try {
    $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
    $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
    $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
    $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
    $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
    $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
    $total_utilisateurs = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    // En cas d'erreur, on met les comptes à 0 pour éviter un crash
    $total_unites = $total_familles = $total_equipements = 0;
    $total_pieces = $total_interventions = $total_besoins = $total_utilisateurs = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';

$nom = '';
$email = '';
$role = 'utilisateur'; // Rôle par défaut
$errors = [];

// Traitement du formulaire lorsqu'il est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyage des données
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'utilisateur';

    // Validation
    if (empty($nom)) {
        $errors['nom'] = "Le nom est obligatoire.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'adresse email n'est pas valide.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = "Cette adresse email est déjà utilisée.";
        }
    }

    // Si aucune erreur, insérer dans la base de données
    if (empty($errors)) {
        try {
            // Note : on ne devrait jamais stocker un mot de passe en clair.
            // Ceci est un exemple simplifié. Il faudrait ajouter un champ mot de passe et le crypter.
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, role) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $email, $role]);
            
            // Redirection vers la liste avec un message de succès
            header("Location: list.php?success=add");
            exit;
        } catch (PDOException $e) {
            $errors['db'] = "Erreur lors de l'ajout de l'utilisateur : " . $e->getMessage();
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Utilisateur - GestionMaint</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* OCP Premium Green Theme */
        :root {
            --primary-green: #00C851;
            --dark-green: #00A644;
            --light-green: #4CAF50;
            --accent-green: #2E7D32;
            --emerald: #00BFA5;
            --mint: #00E676;
            --forest: #1B5E20;
            --sage: #81C784;
            
            --gradient-primary: linear-gradient(135deg, #00C851 0%, #00A644 50%, #2E7D32 100%);
            --gradient-secondary: linear-gradient(135deg, #00BFA5 0%, #00E676 100%);
            --gradient-accent: linear-gradient(135deg, #4CAF50 0%, #81C784 100%);
            --gradient-dark: linear-gradient(135deg, #1B5E20 0%, #2E7D32 100%);
            
            --text-primary: #1A1A1A;
            --text-secondary: #4A5568;
            --text-light: #718096;
            --bg-primary: #F7FAFC;
            --bg-secondary: #EDF2F7;
            --card-bg: #FFFFFF;
            --border-light: #E2E8F0;
            --shadow-sm: 0 4px 6px rgba(0, 200, 81, 0.07);
            --shadow-md: 0 10px 25px rgba(0, 200, 81, 0.15);
            --shadow-lg: 0 20px 40px rgba(0, 200, 81, 0.2);
            --shadow-xl: 0 25px 50px rgba(0, 200, 81, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 25%, #f0fdf4 50%, #ecfdf5 75%, #f7fee7 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .sidebar.collapsed ~ .main-content {
            margin-left: 80px;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 3px solid transparent;
            border-image: var(--gradient-primary) 1;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1600px;
            margin: 0 auto;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title .page-title-icon {
            font-size: 2.5rem;
            color: var(--primary-green);
        }

        .page-title h1 {
            font-size: 2.8rem;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 4px 8px rgba(0,0,0,0.1);
            letter-spacing: -0.02em;
            margin-bottom: 0.5rem;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-secondary);
            font-size: 1rem;
            font-weight: 500;
        }

        .breadcrumb a {
            color: var(--primary-green);
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .breadcrumb a:hover {
            color: var(--dark-green);
            text-shadow: 0 0 5px rgba(0, 200, 81, 0.3);
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 3rem 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 120px);
        }

        /* FORM CONTAINER */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
            width: 100%;
            max-width: 600px;
        }

        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .form-header {
            background: var(--gradient-primary);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .form-body {
            padding: 2.5rem;
        }

        /* ALERTS */
        .alert {
            padding: 1.5rem 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 600;
            position: relative;
            box-shadow: var(--shadow-sm);
            border: 2px solid transparent;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            border-color: rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.1), rgba(0, 200, 81, 0.05));
            border-color: rgba(0, 200, 81, 0.3);
            color: var(--primary-green);
        }

        /* FORM GROUPS */
        .form-group {
            margin-bottom: 2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .required { color: #ef4444; }

        .form-control {
            width: 100%;
            padding: 1.25rem 1.5rem;
            border: 2px solid var(--border-light);
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            background: white;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1);
        }

        .form-control.is-invalid {
            border-color: #ef4444;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }

        .invalid-feedback {
            color: #ef4444;
            font-size: 0.875rem;
            font-weight: 600;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .invalid-feedback::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        /* BUTTONS */
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-submit {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-cancel {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-green);
            border: 2px solid rgba(0, 200, 81, 0.2);
            box-shadow: var(--shadow-sm);
        }

        .btn-cancel:hover {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-2px);
        }

        .form-actions {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid var(--border-light);
        }

        /* ANIMATIONS */
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .slide-in { animation: slideIn 0.6s ease-out forwards; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .main-content { margin-left: 0; }
            .container { padding: 2rem 1.5rem; }
        }

        @media (max-width: 768px) {
            .page-title h1 { font-size: 2rem; }
            .form-actions { flex-direction: column; }
            .form-body { padding: 2rem 1.5rem; }
        }
    </style>
</head>
<body>
    <!-- Inclusion de votre sidebar existante -->
    <?php include '../includes/sidebar.php'; ?>

    <button id="sidebarToggle" aria-label="Toggle Sidebar">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <div class="page-title-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h1>Ajouter un Utilisateur</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="list.php">Utilisateurs</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Ajouter</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <div class="form-container fade-in">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-user-plus"></i>
                        Nouvel Utilisateur
                    </h2>
                </div>

                <div class="form-body">
                    <?php if (!empty($errors['db'])): ?>
                        <div class="alert alert-danger slide-in">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div><?= htmlspecialchars($errors['db']) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="add.php" novalidate>
                        <!-- Champ Nom -->
                        <div class="form-group slide-in" style="animation-delay: 0.1s;">
                            <label for="nom">
                                <i class="fas fa-user"></i>
                                Nom complet <span class="required">*</span>
                            </label>
                            <input type="text" id="nom" name="nom" 
                                   class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>" 
                                   value="<?= htmlspecialchars($nom) ?>" 
                                   placeholder="Entrez le nom complet de l'utilisateur"
                                   required>
                            <?php if (isset($errors['nom'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['nom']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Champ Email -->
                        <div class="form-group slide-in" style="animation-delay: 0.2s;">
                            <label for="email">
                                <i class="fas fa-envelope"></i>
                                Adresse Email <span class="required">*</span>
                            </label>
                            <input type="email" id="email" name="email" 
                                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                   value="<?= htmlspecialchars($email) ?>" 
                                   placeholder="exemple@domaine.com"
                                   required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Champ Rôle -->
                        <div class="form-group slide-in" style="animation-delay: 0.3s;">
                            <label for="role">
                                <i class="fas fa-user-tag"></i>
                                Rôle <span class="required">*</span>
                            </label>
                            <select id="role" name="role" class="form-control">
                                <option value="utilisateur" <?= ($role === 'utilisateur') ? 'selected' : '' ?>>
                                    👤 Utilisateur
                                </option>
                                <option value="admin" <?= ($role === 'admin') ? 'selected' : '' ?>>
                                    👑 Administrateur
                                </option>
                            </select>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="form-actions slide-in" style="animation-delay: 0.4s;">
                            <a href="list.php" class="btn btn-cancel">
                                <i class="fas fa-times"></i>
                                Annuler
                            </a>
                            <button type="submit" class="btn btn-submit">
                                <i class="fas fa-check"></i>
                                Ajouter l'utilisateur
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Script pour la sidebar (identique au premier fichier)
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        
        if(localStorage.getItem('sidebar-collapsed') === 'true'){
            sidebar.classList.add('collapsed');
        }
        
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
        });

        // Auto-masquage des messages d'erreur
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 8000);
            });
        });

        // Animation des champs au focus
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Validation en temps réel
        document.getElementById('nom').addEventListener('input', function() {
            if (this.value.trim().length > 0) {
                this.classList.remove('is-invalid');
                const feedback = this.parentElement.querySelector('.invalid-feedback');
                if (feedback) feedback.style.display = 'none';
            }
        });

        document.getElementById('email').addEventListener('input', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (emailRegex.test(this.value)) {
                this.classList.remove('is-invalid');
                const feedback = this.parentElement.querySelector('.invalid-feedback');
                if (feedback) feedback.style.display = 'none';
            }
        });
    </script>
</body>
</html>
