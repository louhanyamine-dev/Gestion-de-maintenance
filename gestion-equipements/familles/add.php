<?php
require_once __DIR__ . '/../config/db.php';

// Vérifier si une unité est spécifiée dans l'URL
$unite_id = isset($_GET['unite_id']) ? intval($_GET['unite_id']) : 0;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $unite_id = isset($_POST['unite_id']) ? intval($_POST['unite_id']) : 0;
    $description = trim($_POST['description'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom de la famille est requis.";
    }
    
    if ($unite_id <= 0) {
        $errors[] = "Veuillez sélectionner une unité valide.";
    }
    
    // Vérifier si le nom existe déjà dans cette unité
    if (empty($errors)) {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM familles WHERE nom = ? AND unite_id = ?");
        $checkStmt->execute([$nom, $unite_id]);
        if ($checkStmt->fetchColumn() > 0) {
            $errors[] = "Une famille avec ce nom existe déjà dans cette unité.";
        }
    }
    
    // Insertion en base
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO familles (nom, unite_id, description) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $unite_id, $description]);
            
            // Redirection différente selon si on vient d'une unité spécifique ou non
            $redirect = $unite_id > 0 ? "../unites/list.php?success=famille_added" : "list.php?success=added";
            header("Location: $redirect");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }
}

// Récupérer toutes les unités
$unitesStmt = $pdo->query("SELECT * FROM unites ORDER BY nom");
$unites = $unitesStmt->fetchAll(PDO::FETCH_ASSOC);

// Si une unité est spécifiée, vérifier qu'elle existe
if ($unite_id > 0) {
    $uniteCheck = $pdo->prepare("SELECT * FROM unites WHERE id = ?");
    $uniteCheck->execute([$unite_id]);
    $selectedUnite = $uniteCheck->fetch(PDO::FETCH_ASSOC);
    
    if (!$selectedUnite) {
        $unite_id = 0; // Reset si l'unité n'existe pas
    }
}

// Statistiques pour les unités
$statsStmt = $pdo->query("
    SELECT u.*, COUNT(f.id) as familles_count 
    FROM unites u 
    LEFT JOIN familles f ON u.id = f.unite_id 
    GROUP BY u.id 
    ORDER BY u.nom
");
$unitesStats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $unite_id > 0 ? 'Ajouter une Famille à '.htmlspecialchars($selectedUnite['nom']) : 'Ajouter une Famille' ?> - GestionMaint</title>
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

        /* SIDEBAR STYLES */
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
        }

        .sidebar-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
            color: #ecf0f1;
        }

        .sidebar-subtitle {
            font-size: 0.9rem;
            color: #bdc3c7;
            margin-top: 0.5rem;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .nav-section-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #95a5a6;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 1.5rem 0.5rem;
            margin-bottom: 0.5rem;
        }

        .nav-item {
            margin: 0.25rem 0.75rem;
            border-radius: 12px;
            overflow: hidden;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.25rem;
            color: #ecf0f1;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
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
        }

        .nav-icon {
            font-size: 1.2rem;
            margin-right: 1rem;
            width: 24px;
            text-align: center;
        }

        .nav-badge {
            background: #e74c3c;
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            margin-left: auto;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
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
            margin-top: 0.5rem;
        }

        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* FORM STYLES */
        .form-container {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
            align-items: start;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .form-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .form-title {
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-body {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-label.required::after {
            content: " *";
            color: #e74c3c;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .form-control.error {
            border-color: #e74c3c;
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-help {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.25rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            padding-top: 1rem;
            border-top: 1px solid #e1e5e9;
        }

        /* BUTTONS */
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
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }

        /* ALERTS */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-weight: 500;
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .alert ul {
            margin: 0;
            padding-left: 1rem;
        }

        .alert li {
            margin-bottom: 0.25rem;
        }

        /* SIDEBAR INFO */
        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .info-header {
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .info-title {
            font-size: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-body {
            padding: 1.5rem;
        }

        .unite-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .unite-name {
            font-weight: 500;
            color: #333;
        }

        .unite-count {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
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
            .form-container {
                grid-template-columns: 1fr;
            }
            .form-actions {
                flex-direction: column;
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
            <img src="../image/image.png" alt="Logo" class="sidebar-logo">
            <h2 class="sidebar-title">GestionMaint</h2>
            <p class="sidebar-subtitle">Système de Maintenance</p>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Navigation Principale</div>
            <div class="nav-item">
                <a href="../index.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-home"></i></span>
                    <span>Tableau de bord</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="../unites/list.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-building"></i></span>
                    <span>Unités</span>
                    <span class="nav-badge"><?= count($unites) ?></span>
                </a>
            </div>
            <div class="nav-item">
                <a href="list.php" class="nav-link active">
                    <span class="nav-icon"><i class="fas fa-folder"></i></span>
                    <span>Familles</span>
                </a>
            </div>
            <div class="nav-item">
                <a href="../equipements/list.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-cog"></i></span>
                    <span>Équipements</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="page-title">
                <h1><?= $unite_id > 0 ? 'Ajouter une Famille à '.htmlspecialchars($selectedUnite['nom']) : 'Ajouter une Famille' ?></h1>
                <div class="breadcrumb">
                    <a href="../index.php">Accueil</a>
                    <i class="fas fa-chevron-right"></i>
                    <a href="list.php">Familles</a>
                    <i class="fas fa-chevron-right"></i>
                    <span>Ajouter</span>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <!-- Errors -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error fade-in">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Erreurs détectées :</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <!-- Formulaire principal -->
                <div class="form-card fade-in">
                    <div class="form-header">
                        <h2 class="form-title">
                            <i class="fas fa-folder-plus"></i>
                            Nouvelle Famille d'Équipements
                        </h2>
                    </div>
                    <div class="form-body">
                        <form method="POST">
                            <div class="form-group">
                                <?php if ($unite_id > 0): ?>
                                    <input type="hidden" name="unite_id" value="<?= $unite_id ?>">
                                    <div style="padding: 0.75rem; background: #f8f9fa; border-radius: 8px;">
                                        <strong>Unité :</strong> <?= htmlspecialchars($selectedUnite['nom']) ?>
                                    </div>
                                <?php else: ?>
                                    <label for="unite_id" class="form-label required">Unité</label>
                                    <select name="unite_id" id="unite_id" class="form-control form-select" required>
                                        <option value="">Sélectionner une unité</option>
                                        <?php foreach ($unites as $unite): ?>
                                            <option value="<?= $unite['id'] ?>" 
                                                    <?= (isset($_POST['unite_id']) && $_POST['unite_id'] == $unite['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($unite['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-help">Choisissez l'unité à laquelle cette famille appartient</div>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label for="nom" class="form-label required">Nom de la famille</label>
                                <input type="text" name="nom" id="nom" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" 
                                       placeholder="Ex: Moteurs électriques, Pompes centrifuges..." required>
                                <div class="form-help">Nom descriptif de la famille d'équipements</div>
                            </div>

                            <div class="form-group">
                                <label for="description" class="form-label">Description</label>
                                <textarea name="description" id="description" class="form-control form-textarea" 
                                          placeholder="Description détaillée de la famille (optionnel)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                <div class="form-help">Description optionnelle pour plus de détails</div>
                            </div>

                            <div class="form-actions">
                                <?php if ($unite_id > 0): ?>
                                    <a href="../unites/list.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i>
                                        Retour aux unités
                                    </a>
                                <?php else: ?>
                                    <a href="list.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i>
                                        Annuler
                                    </a>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Informations sur les unités -->
                <div class="info-card fade-in">
                    <div class="info-header">
                        <h3 class="info-title">
                            <i class="fas fa-info-circle"></i>
                            Unités disponibles
                        </h3>
                    </div>
                    <div class="info-body">
                        <?php if (empty($unitesStats)): ?>
                            <p style="color: #666; text-align: center; padding: 1rem;">
                                <i class="fas fa-exclamation-triangle"></i><br>
                                Aucune unité disponible.<br>
                                <a href="../unites/add.php" style="color: #667eea;">Créer une unité</a>
                            </p>
                        <?php else: ?>
                            <?php foreach ($unitesStats as $unite): ?>
                                <div class="unite-item <?= $unite_id == $unite['id'] ? 'active-unite' : '' ?>">
                                    <span class="unite-name"><?= htmlspecialchars($unite['nom']) ?></span>
                                    <span class="unite-count"><?= $unite['familles_count'] ?> famille(s)</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validation en temps réel
        document.getElementById('nom').addEventListener('input', function() {
            const value = this.value.trim();
            if (value.length < 3) {
                this.classList.add('error');
            } else {
                this.classList.remove('error');
            }
        });

        // Mise en évidence de l'unité sélectionnée
        <?php if ($unite_id > 0): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.unite-item').forEach(item => {
                    if (item.querySelector('.unite-name').textContent === "<?= htmlspecialchars($selectedUnite['nom']) ?>") {
                        item.style.background = 'rgba(102, 126, 234, 0.1)';
                        item.style.borderLeft = '4px solid #667eea';
                    }
                });
            });
        <?php else: ?>
            document.getElementById('unite_id').addEventListener('change', function() {
                const selectedId = this.value;
                document.querySelectorAll('.unite-item').forEach(item => {
                    item.style.background = '#f8f9fa';
                    item.style.borderLeft = 'none';
                });
                
                if (selectedId) {
                    const unites = <?= json_encode($unitesStats) ?>;
                    const selectedUnite = unites.find(u => u.id == selectedId);
                    if (selectedUnite) {
                        document.querySelectorAll('.unite-item').forEach(item => {
                            if (item.querySelector('.unite-name').textContent === selectedUnite.nom) {
                                item.style.background = 'rgba(102, 126, 234, 0.1)';
                                item.style.borderLeft = '4px solid #667eea';
                            }
                        });
                    }
                }
            });
        <?php endif; ?>

        // Animation d'apparition
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>