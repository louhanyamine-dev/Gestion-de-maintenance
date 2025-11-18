<?php
require_once __DIR__ . '/../config/db.php';

// Suppression d'une famille si demandé
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        // Vérifier s'il y a des équipements associés
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM equipements WHERE famille_id = ?");
        $checkStmt->execute([$delete_id]);
        $equipementsCount = $checkStmt->fetchColumn();
        
        if ($equipementsCount > 0) {
            header("Location: list.php?error=has_equipements");
            exit;
        }
        
        $stmtDel = $pdo->prepare("DELETE FROM familles WHERE id = ?");
        $stmtDel->execute([$delete_id]);
        header("Location: list.php?success=deleted");
        exit;
    } catch (PDOException $e) {
        header("Location: list.php?error=db_error");
        exit;
    }
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$unite_filter = isset($_GET['unite_filter']) ? intval($_GET['unite_filter']) : 0;

$searchCondition = '';
$searchParams = [];

if (!empty($search) && $unite_filter > 0) {
    $searchCondition = "WHERE f.nom LIKE ? AND f.unite_id = ?";
    $searchParams = ["%$search%", $unite_filter];
} elseif (!empty($search)) {
    $searchCondition = "WHERE f.nom LIKE ?";
    $searchParams = ["%$search%"];
} elseif ($unite_filter > 0) {
    $searchCondition = "WHERE f.unite_id = ?";
    $searchParams = [$unite_filter];
}

// Récupérer toutes les familles avec informations sur l'unité
$stmt = $pdo->prepare("
    SELECT f.*, u.nom as unite_nom, COUNT(e.id) as equipements_count
    FROM familles f 
    JOIN unites u ON f.unite_id = u.id 
    LEFT JOIN equipements e ON f.id = e.famille_id
    $searchCondition 
    GROUP BY f.id 
    ORDER BY u.nom, f.nom
");
$stmt->execute($searchParams);
$familles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer toutes les unités pour le filtre
$unitesStmt = $pdo->query("SELECT * FROM unites ORDER BY nom");
$unites = $unitesStmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$statsStmt = $pdo->query("
    SELECT 
        COUNT(DISTINCT f.id) as total_familles,
        COUNT(DISTINCT f.unite_id) as unites_avec_familles,
        COUNT(e.id) as total_equipements
    FROM familles f 
    LEFT JOIN equipements e ON f.id = e.famille_id
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Familles - GestionMaint</title>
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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.families {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .stat-icon.units {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .stat-icon.equipment {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .stat-info p {
            color: #666;
            font-size: 0.9rem;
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
            position: relative;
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

        .alert-close {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
        }

        .alert-close:hover {
            opacity: 1;
        }

        /* TOOLBAR */
        .toolbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            flex: 1;
            align-items: center;
        }

        .search-container {
            position: relative;
            flex: 1;
            max-width: 300px;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid #e1e5e9;
            border-radius: 50px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 0.95rem;
            background: white;
            min-width: 200px;
        }

        .filter-select:focus {
            outline: none;
            border-color: #667eea;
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

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }

        /* CARDS */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* TABLE */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.05);
            transform: scale(1.01);
            transition: all 0.3s ease;
        }

        /* BADGES */
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-primary {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .badge-success {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
        }

        .badge-info {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .badge-warning {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
        }

        /* ACTION BUTTONS */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-edit {
            background: #f39c12;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-view {
            background: #3498db;
            color: white;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #666;
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .empty-state p {
            margin-bottom: 2rem;
            color: #666;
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
            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            .search-filters {
                flex-direction: column;
            }
            .stats-grid {
                grid-template-columns: 1fr;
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
    <a href="/Projetstage2/gestion-equipements/utilisateur/list.php" class="nav-link <?= ($current_dir == 'utilisateur') ? 'active' : '' ?>">
        <span class="nav-icon"><i class="fas fa-users"></i></span>
        <span>Utilisateurs</span>
        <?php if (isset($total_utilisateurs)) : ?>
            <span class="nav-badge"><?= $total_utilisateurs ?></span>
        <?php endif; ?>
    </a>
</div>

            <div class="nav-item">
                <a href="list.php" class="nav-link active">
                    <span class="nav-icon"><i class="fas fa-folder"></i></span>
                    <span>Familles</span>
                    <span class="nav-badge"><?= count($familles) ?></span>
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
                <h1>Gestion des Familles</h1>
                <div class="breadcrumb">
                    <span>Accueil</span>
                    <i class="fas fa-chevron-right"></i>
                    <span>Familles</span>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <!-- Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success fade-in" id="successAlert">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    switch($_GET['success']) {
                        case 'deleted': echo 'Famille supprimée avec succès !'; break;
                        case 'added': echo 'Famille ajoutée avec succès !'; break;
                        case 'updated': echo 'Famille modifiée avec succès !'; break;
                        default: echo 'Opération réussie !';
                    }
                    ?>
                    <button class="alert-close" onclick="closeAlert('successAlert')">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error fade-in" id="errorAlert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php 
                    switch($_GET['error']) {
                        case 'has_equipements': echo 'Impossible de supprimer cette famille car elle contient des équipements.'; break;
                        case 'db_error': echo 'Une erreur est survenue lors de l\'opération.'; break;
                        default: echo 'Une erreur est survenue.';
                    }
                    ?>
                    <button class="alert-close" onclick="closeAlert('errorAlert')">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid fade-in">
                <div class="stat-card">
                    <div class="stat-icon families">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total_familles'] ?></h3>
                        <p>Total des familles</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon units">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['unites_avec_familles'] ?></h3>
                        <p>Unités avec familles</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon equipment">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $stats['total_equipements'] ?></h3>
                        <p>Total équipements</p>
                    </div>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="toolbar fade-in">
                <div class="search-filters">
                    <div class="search-container">
                        <i class="fas fa-search search-icon"></i>
                        <form method="GET" style="display: contents;">
                            <input type="text" name="search" class="search-input" 
                                   placeholder="Rechercher une famille..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <input type="hidden" name="unite_filter" value="<?= $unite_filter ?>">
                        </form>
                    </div>
                    <form method="GET" style="display: contents;">
                        <select name="unite_filter" class="filter-select" onchange="this.form.submit()">
                            <option value="0">Toutes les unités</option>
                            <?php foreach ($unites as $unite): ?>
                                <option value="<?= $unite['id'] ?>" <?= $unite_filter == $unite['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($unite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                    </form>
                </div>
                
            </div>

            <!-- Table -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-folder"></i>
                        Liste des Familles
                        <span style="margin-left: auto; background: rgba(255,255,255,0.2); padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem;">
                            <?= count($familles) ?>
                        </span>
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($familles)): ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <h3>Aucune famille trouvée</h3>
                            <p>
                                <?php if (!empty($search) || $unite_filter > 0): ?>
                                    Aucune famille ne correspond aux critères de recherche.
                                <?php else: ?>
                                    Commencez par ajouter votre première famille d'équipements.
                                <?php endif; ?>
                            </p>
                            <a href="add.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Ajouter une famille
                            </a>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom de la famille</th>
                                    <th>Unité</th>
                                    <th>Équipements</th>
                                    <th>Date création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($familles as $famille): ?>
                                    <tr>
                                        <td><span class="badge badge-primary">#<?= $famille['id'] ?></span></td>
                                        <td><strong><?= htmlspecialchars($famille['nom']) ?></strong></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($famille['unite_nom']) ?></span></td>
                                        <td>
                                            <span class="badge badge-<?= $famille['equipements_count'] > 0 ? 'success' : 'warning' ?>">
                                                <?= $famille['equipements_count'] ?> équipement(s)
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($famille['created_at'] ?? 'now')) ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="../equipements/list.php?famille_id=<?= $famille['id'] ?>" 
                                                   class="btn btn-view btn-sm" title="Voir les équipements">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit.php?id=<?= $famille['id'] ?>" 
                                                   class="btn btn-edit btn-sm" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="list.php?delete_id=<?= $famille['id'] ?>" 
                                                   class="btn btn-delete btn-sm" title="Supprimer"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette famille ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Footer -->
            <div style="text-align: center; color: rgba(255,255,255,0.8); font-size: 0.9rem;">
                <p>
                    Affichage de <?= count($familles) ?> famille(s) sur <?= $stats['total_familles'] ?> au total
                    <?php if (!empty($search)): ?>
                        - Recherche: "<?= htmlspecialchars($search) ?>"
                    <?php endif; ?>
                    <?php if ($unite_filter > 0): ?>
                        - Filtrée par unité
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Fermer les alertes
        function closeAlert(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-20px)';
                setTimeout(() => alert.remove(), 300);
            }
        }

        // Auto-fermeture des alertes après 5 secondes
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-20px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Recherche automatique
        document.querySelector('.search-input').addEventListener('input', function() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });

        // Animation d'apparition des éléments
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = ${index * 0.05}s;
                row.classList.add('fade-in');
            });
        });
    </script>
</body>
</html>