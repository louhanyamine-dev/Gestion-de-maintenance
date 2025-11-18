<?php
session_start();

// --- DÉBUT DE LA CORRECTION ---
// Les chemins remontent maintenant de deux niveaux (../../) pour atteindre la racine du projet.
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
// --- FIN DE LA CORRECTION ---

// Seuls les utilisateurs connectés peuvent voir cette page
if (!is_logged_in()) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Fonctionnalité de recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$searchParams = [];

if (!empty($search)) {
    // Recherche sur le nom, description, marque, type, nom de l'unité ou nom de la famille
    $searchCondition = "WHERE e.nom LIKE ? OR e.description LIKE ? OR e.marque LIKE ? OR e.type LIKE ? OR u.nom LIKE ? OR f.nom LIKE ?";
    $searchParams = ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%"];
}

// Compter le total des enregistrements pour la pagination
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM equipements e 
    LEFT JOIN unites u ON e.unite_id = u.id 
    LEFT JOIN familles f ON e.famille_id = f.id 
    $searchCondition");
$countStmt->execute($searchParams);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Récupérer les équipements
$stmt = $pdo->prepare("
    SELECT e.id, e.nom, e.description, e.marque, e.type, u.nom AS unite_nom, f.nom AS famille_nom
    FROM equipements e
    LEFT JOIN unites u ON e.unite_id = u.id
    LEFT JOIN familles f ON e.famille_id = f.id
    $searchCondition
    ORDER BY e.id DESC
    LIMIT $limit OFFSET $offset");
$stmt->execute($searchParams);
$equipements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtenir la page actuelle pour le menu actif
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Comptes pour la barre latérale
try {
    $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
    $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
    $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
    $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
    $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
    $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_unites = $total_familles = $total_equipements = 0;
    $total_pieces = $total_interventions = $total_besoins = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation des Équipements - OCP GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* === VARIABLES CSS OCP === */
        :root {
            /* Couleurs OCP */
            --ocp-green-primary: #16a085;
            --ocp-green-secondary: #27ae60;
            --ocp-blue-primary: #2980b9;
            --ocp-blue-secondary: #3498db;
            --ocp-orange: #e67e22;
            --ocp-red: #e74c3c;
            --ocp-purple: #9b59b6;
            --ocp-yellow: #f1c40f;
            
            /* Gradients OCP */
            --ocp-gradient-main: linear-gradient(135deg, #16a085 0%, #2980b9 50%, #27ae60 100%);
            --ocp-gradient-green: linear-gradient(135deg, #16a085 0%, #27ae60 100%);
            --ocp-gradient-blue: linear-gradient(135deg, #2980b9 0%, #3498db 100%);
            --ocp-gradient-success: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --ocp-gradient-info: linear-gradient(135deg, #3498db 0%, #5dade2 100%);
            --ocp-gradient-warning: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            --ocp-gradient-danger: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            --ocp-gradient-purple: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            
            /* Couleurs de base */
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-light: #bdc3c7;
            --bg-primary: #ecf0f1;
            --bg-secondary: #ffffff;
            --border-light: #d5dbdb;
            --border-medium: #bdc3c7;
            
            /* Ombres */
            --shadow-sm: 0 2px 4px rgba(22, 160, 133, 0.1);
            --shadow-md: 0 4px 12px rgba(22, 160, 133, 0.15);
            --shadow-lg: 0 8px 25px rgba(22, 160, 133, 0.2);
            --shadow-xl: 0 12px 35px rgba(22, 160, 133, 0.25);
        }

        /* === RESET ET BASE === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #ecf0f1 0%, #d5dbdb 25%, #bdc3c7 50%, #95a5a6 75%, #7f8c8d 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* === ÉLÉMENTS D'ARRIÈRE-PLAN ANIMÉS === */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .floating-shape {
            position: absolute;
            border-radius: 50%;
            background: var(--ocp-gradient-main);
            opacity: 0.06;
            animation: float 25s infinite ease-in-out;
        }

        .floating-shape:nth-child(1) {
            width: 300px;
            height: 300px;
            top: -150px;
            left: -150px;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            width: 200px;
            height: 200px;
            top: 20%;
            right: -100px;
            animation-delay: -8s;
        }

        .floating-shape:nth-child(3) {
            width: 150px;
            height: 150px;
            bottom: -75px;
            left: 20%;
            animation-delay: -16s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-40px) rotate(120deg); }
            66% { transform: translateY(40px) rotate(240deg); }
        }

        /* === LAYOUT PRINCIPAL === */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .user-sidebar.collapsed ~ .main-content {
            margin-left: 70px;
        }

        /* === HEADER === */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            padding: 2.5rem 2.5rem;
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 4px solid transparent;
            border-image: var(--ocp-gradient-main) 1;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1600px;
            margin: 0 auto;
        }

        .page-title h1 {
            font-size: 3rem;
            font-weight: 900;
            background: var(--ocp-gradient-main);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 4px 8px rgba(0,0,0,0.1);
            letter-spacing: -0.02em;
            margin-bottom: 0.75rem;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-secondary);
            font-size: 1.1rem;
            font-weight: 500;
        }

        .breadcrumb a {
            color: var(--ocp-green-primary);
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .breadcrumb a:hover {
            color: var(--ocp-blue-primary);
            text-shadow: 0 0 8px rgba(22, 160, 133, 0.4);
        }

        .ocp-brand {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .ocp-logo {
            width: 70px;
            height: 70px;
            background: var(--ocp-gradient-main);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 900;
            font-size: 1.8rem;
            box-shadow: var(--shadow-lg);
            transform: rotate(-8deg);
            transition: all 0.4s ease;
        }

        .ocp-logo:hover {
            transform: rotate(0deg) scale(1.1);
        }

        .ocp-info {
            text-align: right;
        }

        .ocp-info .system-name {
            font-size: 1rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .ocp-info .company-name {
            font-weight: 800;
            font-size: 1.3rem;
            background: var(--ocp-gradient-green);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* === CONTAINER === */
        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 3rem 2.5rem;
        }

        /* === SECTION DE RECHERCHE === */
        .search-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2rem 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-lg);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
            border: 1px solid var(--border-light);
        }

        .search-box {
            position: relative;
            flex: 1;
            max-width: 500px;
        }

        .search-input {
            width: 100%;
            padding: 1.25rem 1.25rem 1.25rem 3.5rem;
            border: 2px solid var(--border-light);
            border-radius: 16px;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            background: white;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--ocp-green-primary);
            box-shadow: 0 0 0 4px rgba(22, 160, 133, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1.3rem;
        }

        .search-stats {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .search-badge {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 800;
            font-size: 1rem;
            box-shadow: var(--shadow-md);
        }

        /* === CONTENEUR TABLEAU === */
        .table-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin-bottom: 2.5rem;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .table-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 2rem 1.5rem;
            text-align: left;
            font-weight: 800;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
        }

        .table th::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: rgba(255, 255, 255, 0.3);
        }

        .table td {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid var(--border-light);
            font-weight: 500;
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s ease;
            background: white;
        }

        .table tbody tr:nth-child(even) {
            background: rgba(22, 160, 133, 0.02);
        }

        .table tbody tr:hover {
            background: rgba(22, 160, 133, 0.05);
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(22, 160, 133, 0.1);
        }

        /* === BADGES ET ÉLÉMENTS === */
        .id-badge {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-weight: 800;
            font-size: 0.95rem;
            display: inline-block;
            min-width: 60px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .equipement-name {
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .equipement-description {
            font-size: 0.9rem;
            color: var(--text-secondary);
            font-style: italic;
            line-height: 1.4;
        }

        .marque-badge {
            background: var(--ocp-gradient-warning);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .type-badge {
            background: var(--ocp-gradient-purple);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .unite-badge {
            background: var(--ocp-gradient-info);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .famille-badge {
            background: var(--ocp-gradient-success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        /* === PAGINATION === */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            margin-top: 2.5rem;
        }

        .pagination a,
        .pagination span {
            padding: 1rem 1.5rem;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            min-width: 50px;
            text-align: center;
        }

        .pagination a {
            background: rgba(255, 255, 255, 0.95);
            color: var(--ocp-green-primary);
            border-color: rgba(22, 160, 133, 0.2);
            box-shadow: var(--shadow-sm);
        }

        .pagination a:hover {
            background: var(--ocp-gradient-main);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .pagination .current {
            background: var(--ocp-gradient-main);
            color: white;
            box-shadow: var(--shadow-md);
        }

        /* === ÉTAT VIDE === */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-secondary);
        }

        .empty-icon {
            font-size: 6rem;
            color: var(--ocp-green-primary);
            margin-bottom: 2rem;
            opacity: 0.3;
        }

        .empty-title {
            font-size: 2rem;
            color: var(--text-primary);
            margin-bottom: 1rem;
            font-weight: 800;
        }

        .empty-description {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* === FOOTER STATISTIQUES === */
        .stats-footer {
            text-align: center;
            margin-top: 2.5rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: var(--shadow-md);
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 1.1rem;
        }

        /* === RESPONSIVE === */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 2rem 1.5rem;
            }
            
            .search-section {
                flex-direction: column;
                align-items: stretch;
                gap: 1.5rem;
            }
            
            .search-box {
                max-width: none;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 2rem 1.5rem;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1.5rem;
                text-align: center;
            }
            
            .page-title h1 {
                font-size: 2.2rem;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            .table th,
            .table td {
                padding: 1rem 0.75rem;
                font-size: 0.9rem;
            }
            
            .pagination {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }

        /* === ANIMATIONS === */
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in {
            animation: slideIn 0.6s ease-out forwards;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* === SCROLLBAR PERSONNALISÉE === */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--ocp-gradient-main);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--ocp-gradient-blue);
        }
    </style>
</head>

<body>
    <!-- Arrière-plan animé -->
    <div class="bg-animation">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>

    <!-- Sidebar Utilisateur -->
    <?php include __DIR__ . '/../user_sidebar.php'; ?>

    <!-- Contenu Principal -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Consultation des Équipements</h1>
                    <div class="breadcrumb">
                        <a href="/Projetstage2/gestion-equipements/user/index.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Équipements</span>
                    </div>
                </div>
                
                <div class="ocp-brand">
                    <div class="ocp-info">
                        <div class="system-name">Système de Gestion</div>
                        <div class="company-name">OCP GestionMaint</div>
                    </div>
                    <div class="ocp-logo">
                        OCP
                    </div>
                </div>
            </div>
        </header>

        <!-- Contenu -->
        <div class="container">
            <!-- Section de recherche -->
            <div class="search-section fade-in">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <form method="GET" style="display: contents;">
                        <input type="text" name="search" class="search-input"
                               placeholder="Rechercher par nom, marque, type, unité ou famille..."
                               value="<?= htmlspecialchars($search) ?>"
                               onchange="this.form.submit()">
                        <?php if (isset($_GET['page'])): ?>
                            <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page']) ?>">
                        <?php endif; ?>
                    </form>
                </div>
                
                <div class="search-stats">
                    <span class="search-badge">
                        <i class="fas fa-cogs"></i>
                        <?= $totalRecords ?> équipement<?= $totalRecords > 1 ? 's' : '' ?>
                    </span>
                </div>
            </div>

            <!-- Tableau -->
            <div class="table-container fade-in">
                <?php if (empty($equipements)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <h3 class="empty-title">Aucun équipement trouvé</h3>
                        <p class="empty-description">
                            <?php if (!empty($search)): ?>
                                Aucun résultat pour "<?= htmlspecialchars($search) ?>". Essayez de modifier votre recherche.
                            <?php else: ?>
                                Aucun équipement n'est disponible pour le moment dans le système.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-cogs"></i> Nom de l'Équipement</th>
                                <th><i class="fas fa-info-circle"></i> Description</th>
                                <th><i class="fas fa-tag"></i> Marque</th>
                                <th><i class="fas fa-cube"></i> Type</th>
                                <th><i class="fas fa-building"></i> Unité</th>
                                <th><i class="fas fa-folder-open"></i> Famille</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipements as $index => $e): ?>
                                <tr class="slide-in" style="animation-delay: <?= $index * 100 ?>ms;">
                                    <td>
                                        <span class="id-badge">#<?= htmlspecialchars($e['id']) ?></span>
                                    </td>
                                    <td>
                                        <div class="equipement-name"><?= htmlspecialchars($e['nom']) ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($e['description'])): ?>
                                            <div class="equipement-description"><?= htmlspecialchars($e['description']) ?></div>
                                        <?php else: ?>
                                            <span style="color: var(--text-light); font-style: italic;">
                                                <i class="fas fa-minus-circle"></i> Non spécifiée
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($e['marque'])): ?>
                                            <span class="marque-badge">
                                                <?= htmlspecialchars($e['marque']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--text-light); font-style: italic;">
                                                <i class="fas fa-minus-circle"></i> N/A
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($e['type'])): ?>
                                            <span class="type-badge">
                                                <?= htmlspecialchars($e['type']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--text-light); font-style: italic;">
                                                <i class="fas fa-minus-circle"></i> N/A
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($e['unite_nom'])): ?>
                                            <span class="unite-badge">
                                                <i class="fas fa-building"></i>
                                                <?= htmlspecialchars($e['unite_nom']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--text-light); font-style: italic;">
                                                <i class="fas fa-minus-circle"></i> Non associé
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($e['famille_nom'])): ?>
                                            <span class="famille-badge">
                                                <i class="fas fa-folder-open"></i>
                                                <?= htmlspecialchars($e['famille_nom']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--text-light); font-style: italic;">
                                                <i class="fas fa-minus-circle"></i> Non associé
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php endif; ?>
                    
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    
                    if ($start > 1): ?>
                        <a href="?page=1&search=<?= urlencode($search) ?>">1</a>
                        <?php if ($start > 2): ?>
                            <span>...</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" 
                           class="<?= $i == $page ? 'current' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?>
                            <span>...</span>
                        <?php endif; ?>
                        <a href="?page=<?= $totalPages ?>&search=<?= urlencode($search) ?>"><?= $totalPages ?></a>
                    <?php endif; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Footer Statistiques -->
            <footer class="stats-footer">
                <i class="fas fa-info-circle"></i>
                Affichage de <?= count($equipements) ?> sur un total de <?= $totalRecords ?> équipements
                <?php if (!empty($search)): ?>
                    pour la recherche "<?= htmlspecialchars($search) ?>"
                <?php endif; ?>
            </footer>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation échelonnée pour les lignes du tableau
            const rows = document.querySelectorAll('.slide-in');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 100}ms`;
            });

            // Effet de survol amélioré pour les lignes du tableau
            const tableRows = document.querySelectorAll('.table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(10px) scale(1.01)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });

            // Auto-submit du formulaire de recherche avec délai
            let searchTimeout;
            const searchInput = document.querySelector('.search-input');
            
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        this.form.submit();
                    }, 500);
                });
            }

            // Effet parallaxe léger pour l'arrière-plan
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const shapes = document.querySelectorAll('.floating-shape');
                shapes.forEach((shape, index) => {
                    const speed = 0.3 + (index * 0.1);
                    shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`;
                });
            });

            // Animation d'entrée pour les éléments visibles
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observer tous les éléments avec la classe fade-in
            document.querySelectorAll('.fade-in').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease-out';
                observer.observe(el);
            });

            // Raccourcis clavier
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + K pour focus sur la recherche
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    searchInput?.focus();
                }
                
                // Escape pour vider la recherche
                if (e.key === 'Escape' && document.activeElement === searchInput) {
                    searchInput.value = '';
                    searchInput.form.submit();
                }
            });
        });
    </script>
</body>
</html>
