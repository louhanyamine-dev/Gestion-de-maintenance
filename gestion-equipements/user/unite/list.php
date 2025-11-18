<?php
session_start();

// Les chemins sont corrigés pour remonter de deux niveaux depuis le dossier où se trouve ce fichier.
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Vérifier que l'utilisateur est connecté et n'est pas admin
if (!is_logged_in() || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Récupérer les unités avec le nombre de familles associées
$unitesStmt = $pdo->prepare("
    SELECT u.*, COUNT(f.id) as familles_count
    FROM unites u
    LEFT JOIN familles f ON u.id = f.unite_id
    GROUP BY u.id
    ORDER BY u.nom");
$unitesStmt->execute();
$unites = $unitesStmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer toutes les familles avec leurs unités
$famillesStmt = $pdo->prepare("
    SELECT f.*, u.nom as unite_nom
    FROM familles f
    LEFT JOIN unites u ON f.unite_id = u.id
    ORDER BY f.nom");
$famillesStmt->execute();
$familles = $famillesStmt->fetchAll(PDO::FETCH_ASSOC);

// Variables pour la sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

try {
    $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
    $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
    $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
    $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
    $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
    $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    // Initialiser les compteurs à 0 en cas d'erreur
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
    <title>Consultation des Unités et Familles - OCP GestionMaint</title>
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
            
            /* Gradients OCP */
            --ocp-gradient-main: linear-gradient(135deg, #16a085 0%, #2980b9 50%, #27ae60 100%);
            --ocp-gradient-green: linear-gradient(135deg, #16a085 0%, #27ae60 100%);
            --ocp-gradient-blue: linear-gradient(135deg, #2980b9 0%, #3498db 100%);
            --ocp-gradient-success: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --ocp-gradient-info: linear-gradient(135deg, #3498db 0%, #5dade2 100%);
            --ocp-gradient-warning: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            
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
            background: linear-gradient(135deg, #ecf0f1 0%, #d5dbdb 50%, #bdc3c7 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* === LAYOUT PRINCIPAL === */
        .main-content {
            margin-left: 280px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }

        .user-sidebar.collapsed ~ .main-content {
            margin-left: 70px;
        }

        /* === HEADER === */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 2rem 2.5rem;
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
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-title h1 {
            font-size: 2.75rem;
            font-weight: 900;
            background: var(--ocp-gradient-main);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-secondary);
            font-size: 1rem;
            font-weight: 500;
        }

        .breadcrumb a {
            color: var(--ocp-green-primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .breadcrumb a:hover {
            color: var(--ocp-blue-primary);
        }

        .ocp-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .ocp-logo {
            width: 60px;
            height: 60px;
            background: var(--ocp-gradient-main);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 900;
            font-size: 1.5rem;
            box-shadow: var(--shadow-md);
            transform: rotate(-5deg);
            transition: transform 0.3s ease;
        }

        .ocp-logo:hover {
            transform: rotate(0deg) scale(1.05);
        }

        .ocp-info {
            text-align: right;
        }

        .ocp-info .system-name {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .ocp-info .company-name {
            font-weight: 800;
            font-size: 1.1rem;
            background: var(--ocp-gradient-green);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* === CONTAINER === */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2.5rem;
        }

        /* === SECTION DE RECHERCHE === */
        .search-section {
            background: var(--bg-secondary);
            border-radius: 24px;
            padding: 2rem 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-xl);
            border: 1px solid rgba(22, 160, 133, 0.1);
        }

        .search-box {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1.25rem 1.25rem 1.25rem 3.5rem;
            border: 2px solid var(--border-light);
            border-radius: 16px;
            font-size: 1.1rem;
            font-weight: 500;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--ocp-green-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(22, 160, 133, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1.2rem;
        }

        /* === ONGLETS === */
        .tabs-container {
            margin-bottom: -1px;
        }

        .tabs {
            display: flex;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 0.75rem;
            border-radius: 20px 20px 0 0;
            box-shadow: var(--shadow-md);
        }

        .tab {
            flex: 1;
            padding: 1.25rem 2rem;
            background: transparent;
            border: none;
            border-radius: 16px;
            font-weight: 800;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            color: var(--text-primary);
            position: relative;
            overflow: hidden;
        }

        .tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--ocp-gradient-main);
            transition: left 0.4s ease;
            z-index: -1;
        }

        .tab.active::before {
            left: 0;
        }

        .tab.active {
            color: white;
            box-shadow: var(--shadow-lg);
            transform: translateY(-3px);
        }

        .tab:hover:not(.active) {
            background: rgba(22, 160, 133, 0.1);
            transform: translateY(-1px);
        }

        .tab-badge {
            background: rgba(255, 255, 255, 0.9);
            color: var(--ocp-green-primary);
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 700;
            min-width: 2rem;
            text-align: center;
        }

        .tab.active .tab-badge {
            background: rgba(255, 255, 255, 0.3);
            color: white;
        }

        /* === SECTIONS DE CONTENU === */
        .content-section {
            display: none;
            background: var(--bg-secondary);
            border-radius: 0 0 20px 20px;
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            border: 1px solid rgba(22, 160, 133, 0.1);
        }

        .content-section.active {
            display: block;
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* === TABLEAU === */
        .table-responsive {
            overflow-x: auto;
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
            vertical-align: middle;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(22, 160, 133, 0.05) 0%, rgba(41, 128, 185, 0.05) 100%);
            transform: translateX(5px);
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
            box-shadow: var(--shadow-sm);
        }

        .name-text {
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .familles-count-badge {
            background: var(--ocp-gradient-success);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.95rem;
            display: inline-block;
            box-shadow: var(--shadow-sm);
        }

        .unite-badge {
            background: var(--ocp-gradient-info);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.95rem;
            display: inline-block;
            box-shadow: var(--shadow-sm);
        }

        .btn-view-details {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-md);
            border: none;
            cursor: pointer;
        }

        .btn-view-details:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            background: var(--ocp-gradient-blue);
        }

        /* === ÉTAT VIDE === */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-secondary);
        }

        .empty-icon {
            font-size: 5rem;
            color: var(--ocp-green-primary);
            opacity: 0.3;
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .empty-state p {
            font-size: 1rem;
            color: var(--text-secondary);
        }

        /* === ANIMATIONS === */
        .fade-in {
            animation: fadeIn 0.8s ease-out;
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

        /* === RESPONSIVE === */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 1.5rem;
            }
            
            .page-title h1 {
                font-size: 2.25rem;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 1.5rem;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .page-title h1 {
                font-size: 1.8rem;
            }
            
            .tabs {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .tab {
                padding: 1rem;
            }
            
            .table th,
            .table td {
                padding: 1rem 0.75rem;
                font-size: 0.9rem;
            }
        }

        /* === SCROLLBAR PERSONNALISÉE === */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--ocp-gradient-main);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--ocp-gradient-blue);
        }
    </style>
</head>

<body>
    <!-- La sidebar utilisateur standard est incluse -->
    <?php include __DIR__ . '/../user_sidebar.php'; ?>

    <div class="main-content">
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Consultation des Unités et Familles</h1>
                    <div class="breadcrumb">
                        <a href="/Projetstage2/gestion-equipements/user/index.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Unités & Familles</span>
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

        <div class="container">
            <!-- Section de recherche -->
            <div class="search-section fade-in">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Rechercher par nom..." id="searchInput">
                </div>
            </div>

            <!-- Onglets -->
            <div class="tabs-container fade-in">
                <div class="tabs">
                    <button class="tab active" data-tab="unites">
                        <i class="fas fa-building"></i>
                        Unités
                        <span class="tab-badge"><?= count($unites) ?></span>
                    </button>
                    <button class="tab" data-tab="familles">
                        <i class="fas fa-folder-open"></i>
                        Familles
                        <span class="tab-badge"><?= count($familles) ?></span>
                    </button>
                </div>
            </div>

            <!-- Section des Unités -->
            <div id="unites-section" class="content-section active fade-in">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-building"></i> Nom de l'Unité</th>
                                <th><i class="fas fa-folder"></i> Nombre de Familles</th>
                                <th><i class="fas fa-cogs"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($unites)): ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-building"></i>
                                            </div>
                                            <h3>Aucune unité trouvée</h3>
                                            <p>Il n'y a actuellement aucune unité dans le système.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($unites as $index => $unite): ?>
                                    <tr style="animation-delay: <?= $index * 100 ?>ms;">
                                        <td>
                                            <span class="id-badge">#<?= $unite['id'] ?></span>
                                        </td>
                                        <td>
                                            <div class="name-text"><?= htmlspecialchars($unite['nom']) ?></div>
                                        </td>
                                        <td>
                                            <span class="familles-count-badge">
                                                <?= $unite['familles_count'] ?> famille<?= $unite['familles_count'] > 1 ? 's' : '' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="familles_par_unite.php?unite_id=<?= $unite['id'] ?>" class="btn-view-details">
                                                <i class="fas fa-eye"></i>
                                                Voir les Familles
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section des Familles -->
            <div id="familles-section" class="content-section fade-in">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-folder-open"></i> Nom de la Famille</th>
                                <th><i class="fas fa-building"></i> Unité Associée</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($familles)): ?>
                                <tr>
                                    <td colspan="3">
                                        <div class="empty-state">
                                            <div class="empty-icon">
                                                <i class="fas fa-folder-open"></i>
                                            </div>
                                            <h3>Aucune famille trouvée</h3>
                                            <p>Il n'y a actuellement aucune famille dans le système.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($familles as $index => $famille): ?>
                                    <tr style="animation-delay: <?= $index * 100 ?>ms;">
                                        <td>
                                            <span class="id-badge">#<?= $famille['id'] ?></span>
                                        </td>
                                        <td>
                                            <div class="name-text"><?= htmlspecialchars($famille['nom']) ?></div>
                                        </td>
                                        <td>
                                            <span class="unite-badge">
                                                <?= htmlspecialchars($famille['unite_nom'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Éléments DOM
            const tabs = document.querySelectorAll('.tab');
            const sections = document.querySelectorAll('.content-section');
            const searchInput = document.getElementById('searchInput');

            // Logique des onglets
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const targetId = this.dataset.tab + '-section';
                    
                    // Retirer la classe active de tous les onglets
                    tabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Retirer la classe active de toutes les sections
                    sections.forEach(s => s.classList.remove('active'));
                    
                    // Ajouter la classe active à la section cible
                    const targetSection = document.getElementById(targetId);
                    if (targetSection) {
                        targetSection.classList.add('active');
                    }
                    
                    // Mettre à jour le placeholder de la recherche
                    searchInput.placeholder = this.dataset.tab === 'unites' 
                        ? 'Rechercher une unité...' 
                        : 'Rechercher une famille...';
                    
                    // Réinitialiser la recherche
                    searchInput.value = '';
                    filterRows('');
                });
            });

            // Logique de recherche
            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase().trim();
                filterRows(filter);
            });

            // Fonction de filtrage
            function filterRows(filter) {
                const activeTab = document.querySelector('.tab.active').dataset.tab;
                const rows = document.querySelectorAll(`#${activeTab}-section tbody tr`);
                
                let visibleCount = 0;
                
                rows.forEach(row => {
                    const nameCell = row.querySelector('.name-text');
                    const uniteCell = row.querySelector('.unite-badge');
                    
                    if (nameCell) {
                        const name = nameCell.textContent.toLowerCase();
                        const unite = uniteCell ? uniteCell.textContent.toLowerCase() : '';
                        
                        const isVisible = name.includes(filter) || unite.includes(filter);
                        row.style.display = isVisible ? '' : 'none';
                        
                        if (isVisible) {
                            visibleCount++;
                            // Animation d'apparition
                            row.style.animation = `fadeInUp 0.3s ease-out ${visibleCount * 50}ms both`;
                        }
                    }
                });
                
                // Mettre à jour le compteur dans l'onglet actif
                const activeTabBadge = document.querySelector('.tab.active .tab-badge');
                if (activeTabBadge && filter) {
                    activeTabBadge.textContent = visibleCount;
                } else if (activeTabBadge) {
                    // Restaurer le compteur original
                    const originalCount = activeTab === 'unites' ? <?= count($unites) ?> : <?= count($familles) ?>;
                    activeTabBadge.textContent = originalCount;
                }
            }

            // Animation d'entrée pour les lignes du tableau
            function animateTableRows() {
                const visibleRows = document.querySelectorAll('.content-section.active tbody tr:not([style*="display: none"])');
                visibleRows.forEach((row, index) => {
                    row.style.animation = `fadeInUp 0.6s ease-out ${index * 100}ms both`;
                });
            }

            // Animer les lignes au chargement
            animateTableRows();

            // Effet de survol amélioré pour les boutons
            document.querySelectorAll('.btn-view-details').forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px) scale(1.02)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Effet de clic pour les onglets
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    this.style.transform = 'translateY(-3px) scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });

            // Amélioration de l'accessibilité
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    this.value = '';
                    filterRows('');
                    this.blur();
                }
            });

            // Raccourcis clavier pour les onglets
            document.addEventListener('keydown', function(e) {
                if (e.altKey) {
                    if (e.key === '1') {
                        e.preventDefault();
                        tabs[0].click();
                    } else if (e.key === '2') {
                        e.preventDefault();
                        tabs[1].click();
                    }
                }
            });
        });
    </script>
</body>
</html>
