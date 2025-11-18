<?php
require_once __DIR__ . '/../config/db.php';

$message = '';
$errors = [];

// Initialize form data for sticky form
$formData = [
    'nom' => $_POST['nom'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $nom = trim($formData['nom']);

    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom de l'unité est obligatoire.";
    } else {
        // Vérifier unicité
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM unites WHERE nom = ?");
        $stmtCheck->execute([$nom]);
        if ($stmtCheck->fetchColumn() > 0) {
            $errors[] = "Cette unité existe déjà.";
        }
    }

    if (empty($errors)) {
        try {
            // Insertion en DB
            $stmt = $pdo->prepare("INSERT INTO unites (nom) VALUES (?)");
            $stmt->execute([$nom]);
            
            // Redirect to list page with success message
            header("Location: list.php?success=added");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'ajout de l'unité: " . $e->getMessage();
        }
    }
}

// Get current page to highlight active menu item
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une unité - GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        /* SIDEBAR STYLES - Same as dashboard */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s ease;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.1);
        }

        .sidebar-logo {
            max-width: 180px;
            height: auto;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }

        .sidebar-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
            color: #ecf0f1;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .sidebar-subtitle {
            font-size: 0.9rem;
            color: #bdc3c7;
            margin-top: 0.5rem;
            font-weight: 300;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .nav-section {
            margin-bottom: 2rem;
        }

        .nav-section-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #95a5a6;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 1.5rem 0.5rem;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .nav-item {
            margin: 0.25rem 0.75rem;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.25rem;
            color: #ecf0f1;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            position: relative;
            border-radius: 12px;
        }

        .nav-link:hover {
            background: rgba(52, 152, 219, 0.15);
            color: #3498db;
            transform: translateX(8px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
            transform: translateX(4px);
        }

        .nav-icon {
            font-size: 1.2rem;
            margin-right: 1rem;
            width: 24px;
            text-align: center;
        }

        .nav-text {
            flex: 1;
            font-weight: 500;
        }

        .nav-badge {
            background: #e74c3c;
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-weight: 600;
            margin-left: auto;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            font-size: 0.9rem;
        }

        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* CONTENT AREA */
        .container {
            max-width: 800px; /* Adjusted for form */
            margin: 0 auto;
            padding: 2rem;
        }

        /* FORM STYLES */
        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .form-group input[type="text"] {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.8);
        }

        .form-group input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #e1e5e9;
            color: #333;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .btn-secondary:hover {
            background: #d1d5d9;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        /* ALERTS */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(39, 174, 96, 0.1);
            border: 1px solid rgba(39, 174, 96, 0.3);
            color: #27ae60;
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .error-list {
            list-style: none;
            padding: 0;
            margin-top: 0.5rem;
            color: #e74c3c;
            font-size: 0.85rem;
        }

        .error-list li {
            margin-bottom: 0.25rem;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .container {
                padding: 1rem;
            }

            .form-card {
                padding: 1.5rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* ANIMATIONS */
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="/Projetstage2/gestion-equipements/image/image.png" alt="Logo" class="sidebar-logo">
            <h2 class="sidebar-title">GestionMaint</h2>
            <p class="sidebar-subtitle">Système de Maintenance</p>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-section-title">Navigation Principale</div>
                
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/index.php" class="nav-link">
                        <span class="nav-icon">🏠</span>
                        <span class="nav-text">Tableau de bord</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/unites/list.php" 
                       class="nav-link <?= ($current_dir == 'unites') ? 'active' : '' ?>">
                        <span class="nav-icon">🏢</span>
                        <span class="nav-text">Unités</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/familles/list.php" class="nav-link">
                        <span class="nav-icon">📂</span>
                        <span class="nav-text">Familles</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/equipements/list.php" class="nav-link">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-text">Équipements</span>
                    </a>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Maintenance</div>
                
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/pieces/list.php" class="nav-link">
                        <span class="nav-icon">🧩</span>
                        <span class="nav-text">Pièces de rechange</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/interventions/list.php" class="nav-link">
                        <span class="nav-icon">🛠️</span>
                        <span class="nav-text">Interventions</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/besoins/list.php" class="nav-link">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Besoins</span>
                    </a>
                </div>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <i class="fas fa-plus-circle" style="font-size: 2rem; color: #667eea;"></i>
                    <div>
                        <h1>Ajouter une unité</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="/Projetstage2/gestion-equipements/unites/list.php">Unités</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Ajouter</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <!-- Success/Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error fade-in">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        Des erreurs ont été détectées:
                        <ul class="error-list">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="form-card fade-in">
                <form method="post" action="">
                    <div class="form-group">
                        <label for="nom">Nom de l'unité <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($formData['nom']) ?>" required>
                    </div>
                    
                    <div class="form-actions">
                        <a href="list.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Ajouter l'unité
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>