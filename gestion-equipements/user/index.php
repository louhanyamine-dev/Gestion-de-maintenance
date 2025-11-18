<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier que l'utilisateur est connecté et n'est pas admin
if (!is_logged_in() || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Get current page for sidebar highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Fetch comprehensive stats for user dashboard
try {
    // Basic counts
    $stmtUnites = $pdo->query("SELECT COUNT(*) FROM unites");
    $total_unites = $stmtUnites->fetchColumn();
    
    $stmtFamilles = $pdo->query("SELECT COUNT(*) FROM familles");
    $total_familles = $stmtFamilles->fetchColumn();
    
    $stmtEquipements = $pdo->query("SELECT COUNT(*) FROM equipements");
    $total_equipements = $stmtEquipements->fetchColumn();
    
    $stmtInterventions = $pdo->query("SELECT COUNT(*) FROM interventions");
    $total_interventions = $stmtInterventions->fetchColumn();
    
    $stmtPieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange");
    $total_pieces = $stmtPieces->fetchColumn();
    
    $stmtBesoins = $pdo->query("SELECT COUNT(*) FROM besoins");
    $total_besoins = $stmtBesoins->fetchColumn();
    
    // Recent interventions
    $stmtRecentInterventions = $pdo->query("
        SELECT i.*, e.nom as equipement_nom, u.nom as unite_nom 
        FROM interventions i 
        LEFT JOIN equipements e ON i.equipement_id = e.id 
        LEFT JOIN unites u ON e.unite_id = u.id 
        ORDER BY i.date_intervention DESC 
        LIMIT 5
    ");
    $recent_interventions = $stmtRecentInterventions->fetchAll(PDO::FETCH_ASSOC);
    
    // Equipment by unit for chart
    $stmtEquipementsParUnite = $pdo->query("
        SELECT u.nom as unite_nom, COUNT(e.id) as nb_equipements 
        FROM unites u 
        LEFT JOIN equipements e ON u.id = e.unite_id 
        GROUP BY u.id, u.nom 
        ORDER BY nb_equipements DESC
    ");
    $equipementsParUnite = $stmtEquipementsParUnite->fetchAll(PDO::FETCH_ASSOC);
    
    // Interventions by month for chart
    $stmtInterventionsParMois = $pdo->query("
        SELECT 
            DATE_FORMAT(date_intervention, '%Y-%m') as mois,
            COUNT(*) as nb_interventions
        FROM interventions 
        WHERE date_intervention >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(date_intervention, '%Y-%m')
        ORDER BY mois
    ");
    $interventionsParMois = $stmtInterventionsParMois->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Database error fetching user dashboard data: " . $e->getMessage());
    $total_unites = $total_familles = $total_equipements = 0;
    $total_interventions = $total_pieces = $total_besoins = 0;
    $recent_interventions = [];
    $equipementsParUnite = [];
    $interventionsParMois = [];
}

// Prepare chart data
$labelsUnites = [];
$dataEquipements = [];
foreach ($equipementsParUnite as $row) {
    $labelsUnites[] = $row['unite_nom'];
    $dataEquipements[] = (int)$row['nb_equipements'];
}

$labelsMois = [];
$dataInterventions = [];
foreach ($interventionsParMois as $row) {
    $labelsMois[] = date('M Y', strtotime($row['mois'] . '-01'));
    $dataInterventions[] = (int)$row['nb_interventions'];
}

$user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Utilisateur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GestionMaint - Tableau de Bord Utilisateur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Modern OCP Dashboard Styles */
        :root {
            /* OCP Color Palette */
            --ocp-green-primary: #16a085;
            --ocp-green-secondary: #27ae60;
            --ocp-blue-primary: #2980b9;
            --ocp-blue-secondary: #3498db;
            --ocp-orange: #e67e22;
            --ocp-red: #e74c3c;
            --ocp-purple: #9b59b6;
            --ocp-yellow: #f1c40f;
            
            /* Modern Gradients */
            --gradient-primary: linear-gradient(135deg, #16a085 0%, #2980b9 50%, #27ae60 100%);
            --gradient-secondary: linear-gradient(135deg, #3498db 0%, #9b59b6 100%);
            --gradient-accent: linear-gradient(135deg, #e67e22 0%, #f1c40f 100%);
            --gradient-success: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --gradient-danger: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            
            /* Base Colors */
            --text-primary: #2c3e50;
            --text-secondary: #7f8c8d;
            --text-light: #bdc3c7;
            --bg-primary: #ecf0f1;
            --bg-secondary: #ffffff;
            --border-light: #d5dbdb;
            
            /* Shadows */
            --shadow-sm: 0 2px 4px rgba(22, 160, 133, 0.1);
            --shadow-md: 0 4px 12px rgba(22, 160, 133, 0.15);
            --shadow-lg: 0 8px 25px rgba(22, 160, 133, 0.2);
            --shadow-xl: 0 12px 35px rgba(22, 160, 133, 0.25);
        }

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

        /* Animated Background */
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
            background: var(--gradient-primary);
            opacity: 0.08;
            animation: float 30s infinite ease-in-out;
        }

        .floating-shape:nth-child(1) {
            width: 500px;
            height: 500px;
            top: -250px;
            left: -250px;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            width: 350px;
            height: 350px;
            top: 30%;
            right: -175px;
            animation-delay: -10s;
        }

        .floating-shape:nth-child(3) {
            width: 250px;
            height: 250px;
            bottom: -125px;
            left: 25%;
            animation-delay: -20s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-60px) rotate(120deg); }
            66% { transform: translateY(60px) rotate(240deg); }
        }

        /* Main Layout */
        .main-content {
            margin-left: 300px;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .modern-sidebar.collapsed ~ .main-content {
            margin-left: 80px;
        }

        /* Premium Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            padding: 3rem 2.5rem;
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 4px solid transparent;
            border-image: var(--gradient-primary) 1;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1800px;
            margin: 0 auto;
        }

        .page-title h1 {
            font-size: 3.5rem;
            font-weight: 900;
            background: var(--gradient-primary);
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

        .breadcrumb-icon {
            width: 20px;
            height: 20px;
            fill: var(--ocp-green-primary);
        }

        .header-stats {
            display: flex;
            gap: 2rem;
        }

        .quick-stat {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            padding: 2rem 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow-md);
            text-align: center;
            min-width: 160px;
            border: 1px solid rgba(22, 160, 133, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .quick-stat::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-primary);
        }

        .quick-stat:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .quick-stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            line-height: 1;
        }

        .quick-stat-label {
            font-size: 0.95rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Container */
        .container {
            max-width: 1800px;
            margin: 0 auto;
            padding: 3rem 2.5rem;
        }

        /* Welcome Hero Section */
        .dashboard-hero {
            background: var(--gradient-primary);
            color: white;
            padding: 4rem 3rem;
            border-radius: 28px;
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        .dashboard-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="heroPattern" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1.5" fill="white" opacity="0.15"/></pattern></defs><rect width="100" height="100" fill="url(%23heroPattern)"/></svg>');
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 2rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }

        .hero-icon svg {
            width: 50px;
            height: 50px;
            fill: white;
        }

        .dashboard-title {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 1rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .dashboard-subtitle {
            font-size: 1.3rem;
            opacity: 0.95;
            font-weight: 500;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(22, 160, 133, 0.1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--gradient-primary);
        }

        .stat-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .stat-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .stat-card-icon {
            width: 70px;
            height: 70px;
            background: var(--gradient-primary);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        .stat-card-icon svg {
            width: 35px;
            height: 35px;
            fill: currentColor;
        }

        .stat-card:hover .stat-card-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-card-number {
            font-size: 3.5rem;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 1.5rem 0;
            line-height: 1;
        }

        .stat-card-label {
            font-size: 1.2rem;
            color: var(--text-secondary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
        }

        .stat-card-trend {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            color: var(--ocp-green-secondary);
            padding: 0.75rem 1.5rem;
            background: rgba(39, 174, 96, 0.1);
            border-radius: 25px;
            border: 1px solid rgba(39, 174, 96, 0.2);
        }

        .stat-card-trend svg {
            width: 16px;
            height: 16px;
            fill: currentColor;
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.5rem;
            margin-bottom: 3rem;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(22, 160, 133, 0.1);
            transition: all 0.3s ease;
        }

        .chart-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .chart-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-light);
        }

        .chart-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-secondary);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: var(--shadow-sm);
        }

        .chart-icon svg {
            width: 30px;
            height: 30px;
            fill: currentColor;
        }

        .chart-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-primary);
        }

        .chart-container {
            height: 400px;
            position: relative;
        }

        /* Activity Section */
        .activity-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(22, 160, 133, 0.1);
        }

        .activity-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-light);
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            transition: all 0.3s ease;
            border-radius: 16px;
            margin-bottom: 0.5rem;
        }

        .activity-item:hover {
            background: rgba(22, 160, 133, 0.05);
            transform: translateX(8px);
            box-shadow: var(--shadow-sm);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-accent);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
        }

        .activity-icon svg {
            width: 24px;
            height: 24px;
            fill: currentColor;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .activity-meta {
            font-size: 0.95rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .activity-date {
            font-size: 0.9rem;
            color: var(--text-light);
            font-weight: 600;
            background: rgba(22, 160, 133, 0.1);
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }

        /* Responsive Design */
        @media (max-width: 1400px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1024px) {
            .main-content {
                margin-left: 0;
            }
            
            .header-content {
                flex-direction: column;
                gap: 2rem;
                text-align: center;
            }
            
            .header-stats {
                justify-content: center;
                flex-wrap: wrap;
                gap: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 2rem 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .page-title h1 {
                font-size: 2.5rem;
            }
            
            .dashboard-title {
                font-size: 2rem;
            }
            
            .header-stats {
                gap: 1rem;
            }
            
            .quick-stat {
                min-width: 140px;
                padding: 1.5rem 2rem;
            }
        }

        /* Animations */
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

        /* Counter Animation */
        .counter {
            display: inline-block;
        }

        /* Loading States */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid var(--ocp-blue-primary);
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient-primary);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-secondary);
        }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>

    <!-- Modern Sidebar -->
    <?php include __DIR__ . '/user_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Premium Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Tableau de Bord</h1>
                    <div class="breadcrumb">
                        <svg class="breadcrumb-icon" viewBox="0 0 24 24">
                            <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                        </svg>
                        <span>Accueil</span>
                        <svg class="breadcrumb-icon" viewBox="0 0 24 24">
                            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
                        </svg>
                        <span>Dashboard Utilisateur</span>
                    </div>
                </div>
                <div class="header-stats">
                    <div class="quick-stat">
                        <div class="quick-stat-number counter" data-target="<?= $total_equipements ?>">0</div>
                        <div class="quick-stat-label">Équipements</div>
                    </div>
                    <div class="quick-stat">
                        <div class="quick-stat-number counter" data-target="<?= $total_interventions ?>">0</div>
                        <div class="quick-stat-label">Interventions</div>
                    </div>
                    <div class="quick-stat">
                        <div class="quick-stat-number counter" data-target="<?= $total_unites ?>">0</div>
                        <div class="quick-stat-label">Unités</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="container">
            <!-- Hero Welcome Section -->
            <div class="dashboard-hero fade-in">
                <div class="hero-content">
                    <div class="hero-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                    </div>
                    <h2 class="dashboard-title">Bienvenue, <?= htmlspecialchars($user_name) ?> !</h2>
                    <p class="dashboard-subtitle">Consultez les informations du système de gestion de maintenance OCP en temps réel</p>
                </div>
            </div>

            <!-- Stats Cards Grid -->
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_unites ?>">0</div>
                    <div class="stat-card-label">Unités de Production</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>Actives</span>
                    </div>
                </div>

                <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M10 4H4c-1.11 0-2 .89-2 2v3h2V6h4V4zm6 0v2h4v3h2V6c0-1.11-.89-2-2-2h-4zm-6 15H4v-3H2v3c0 1.11.89 2 2 2h4v-2zm6 0v2h4c1.11 0 2-.89 2-2v-3h-2v3h-4z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_familles ?>">0</div>
                    <div class="stat-card-label">Familles d'Équipements</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>Organisées</span>
                    </div>
                </div>

                <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_equipements ?>">0</div>
                    <div class="stat-card-label">Équipements Totaux</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>En service</span>
                    </div>
                </div>

                <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_interventions ?>">0</div>
                    <div class="stat-card-label">Interventions</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>Réalisées</span>
                    </div>
                </div>

                <div class="stat-card fade-in" style="animation-delay: 0.4s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M20,5H4V19L13.5,9.5V19H20V5M20,3A2,2 0 0,1 22,5V19A2,2 0 0,1 20,21H4A2,2 0 0,1 2,19V5A2,2 0 0,1 4,3H20Z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_pieces ?>">0</div>
                    <div class="stat-card-label">Pièces de Rechange</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>Disponibles</span>
                    </div>
                </div>

                <div class="stat-card fade-in" style="animation-delay: 0.5s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M19,3H5C3.9,3 3,3.9 3,5V19C3,20.1 3.9,21 5,21H19C20.1,21 21,20.1 21,19V5C21,3.9 20.1,3 19,3M9,17H7V10H9V17M13,17H11V7H13V17M17,17H15V13H17V17Z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-card-number counter" data-target="<?= $total_besoins ?>">0</div>
                    <div class="stat-card-label">Besoins Identifiés</div>
                    <div class="stat-card-trend">
                        <svg viewBox="0 0 24 24">
                            <path d="M7 14l5-5 5 5z"/>
                        </svg>
                        <span>En cours</span>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <div class="chart-card fade-in">
                    <div class="chart-header">
                        <div class="chart-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M22,21H2V3H4V19H6V10H10V19H12V6H16V19H18V14H22V21Z"/>
                            </svg>
                        </div>
                        <div class="chart-title">Équipements par Unité</div>
                    </div>
                    <div class="chart-container">
                        <canvas id="equipementsChart"></canvas>
                    </div>
                </div>

                <div class="chart-card fade-in" style="animation-delay: 0.2s;">
                    <div class="chart-header">
                        <div class="chart-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M16,11.78L20.24,4.45L21.97,5.45L16.74,14.5L10.23,10.75L5.46,19H22V21H2V3H4V17.54L9.5,8L16,11.78Z"/>
                            </svg>
                        </div>
                        <div class="chart-title">Interventions par Mois</div>
                    </div>
                    <div class="chart-container">
                        <canvas id="interventionsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="activity-card fade-in">
                <div class="activity-header">
                    <div class="chart-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M13,3A9,9 0 0,0 4,12H1L4.96,16.03L9,12H6A7,7 0 0,1 13,5A7,7 0 0,1 20,12A7,7 0 0,1 13,19C11.07,19 9.32,18.21 8.06,16.94L6.64,18.36C8.27,20 10.5,21 13,21A9,9 0 0,0 22,12A9,9 0 0,0 13,3Z"/>
                        </svg>
                    </div>
                    <div class="chart-title">Interventions Récentes</div>
                </div>
                <ul class="activity-list">
                    <?php if (empty($recent_interventions)): ?>
                        <li class="activity-item">
                            <div class="activity-icon">
                                <svg viewBox="0 0 24 24">
                                    <path d="M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M11,7H13V13H11V7M11,15H13V17H11V15Z"/>
                                </svg>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">Aucune intervention récente</div>
                                <div class="activity-meta">Le système est en attente d'interventions</div>
                            </div>
                        </li>
                    <?php else: ?>
                        <?php foreach ($recent_interventions as $intervention): ?>
                            <li class="activity-item slide-in">
                                <div class="activity-icon">
                                    <svg viewBox="0 0 24 24">
                                        <path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/>
                                    </svg>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        <?= htmlspecialchars($intervention['type_intervention'] ?? 'Intervention') ?>
                                    </div>
                                    <div class="activity-meta">
                                        <?= htmlspecialchars($intervention['equipement_nom'] ?? 'Équipement') ?> - 
                                        <?= htmlspecialchars($intervention['unite_nom'] ?? 'Unité') ?>
                                    </div>
                                </div>
                                <div class="activity-date">
                                    <?= date('d/m/Y', strtotime($intervention['date_intervention'])) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Counter Animation
        function animateCounters() {
            const counters = document.querySelectorAll('.counter');
            const speed = 200;
            
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText;
                const increment = target / speed;
                
                if (count < target) {
                    counter.innerText = Math.ceil(count + increment);
                    setTimeout(animateCounters, 1);
                } else {
                    counter.innerText = target;
                }
            });
        }

        // Initialize Charts
        function initCharts() {
            // Equipment Chart
            const ctxEquipements = document.getElementById('equipementsChart');
            if (ctxEquipements) {
                new Chart(ctxEquipements.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode($labelsUnites) ?>,
                        datasets: [{
                            label: 'Équipements',
                            data: <?= json_encode($dataEquipements) ?>,
                            backgroundColor: [
                                '#16a085',
                                '#2980b9',
                                '#9b59b6',
                                '#e67e22',
                                '#f1c40f',
                                '#e74c3c'
                            ],
                            borderWidth: 0,
                            hoverOffset: 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 25,
                                    usePointStyle: true,
                                    font: {
                                        size: 14,
                                        weight: '600'
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Interventions Chart
            const ctxInterventions = document.getElementById('interventionsChart');
            if (ctxInterventions) {
                new Chart(ctxInterventions.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($labelsMois) ?>,
                        datasets: [{
                            label: 'Interventions',
                            data: <?= json_encode($dataInterventions) ?>,
                            borderColor: '#16a085',
                            backgroundColor: 'rgba(22, 160, 133, 0.1)',
                            borderWidth: 4,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#16a085',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 3,
                            pointRadius: 8,
                            pointHoverRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                ticks: {
                                    font: {
                                        size: 14,
                                        weight: '500'
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    font: {
                                        size: 14,
                                        weight: '500'
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            // Start counter animation
            setTimeout(animateCounters, 500);
            
            // Initialize charts
            setTimeout(initCharts, 800);
            
            // Add staggered animation to activity items
            const activityItems = document.querySelectorAll('.activity-item');
            activityItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });

            // Parallax effect for floating shapes
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const shapes = document.querySelectorAll('.floating-shape');
                shapes.forEach((shape, index) => {
                    const speed = 0.5 + (index * 0.1);
                    shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.05}deg)`;
                });
            });

            // Add hover effects to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-12px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });
        });

        // Add loading states for better UX
        window.addEventListener('load', function() {
            document.body.classList.remove('loading');
        });
    </script>
</body>
</html>
