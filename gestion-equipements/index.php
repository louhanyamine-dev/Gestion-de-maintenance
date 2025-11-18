<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Get current page to highlight active menu item in sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Fetch dynamic data from the database for stats cards
try {
    $stmtUnites = $pdo->query("SELECT COUNT(*) FROM unites");
    $total_unites = $stmtUnites->fetchColumn();
    
    $stmtFamilles = $pdo->query("SELECT COUNT(*) FROM familles");
    $total_familles = $stmtFamilles->fetchColumn();
    
    $stmtEquipements = $pdo->query("SELECT COUNT(*) FROM equipements");
    $total_equipements = $stmtEquipements->fetchColumn();
    
    $stmtPieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange");
    $total_pieces = $stmtPieces->fetchColumn();
    
    $stmtInterventions = $pdo->query("SELECT COUNT(*) FROM interventions");
    $total_interventions = $stmtInterventions->fetchColumn();
    
    $stmtBesoins = $pdo->query("SELECT COUNT(*) FROM besoins");
    $total_besoins = $stmtBesoins->fetchColumn();
} catch (PDOException $e) {
    error_log("Database error fetching dashboard counts: " . $e->getMessage());
    // Set default values in case of error
    $total_unites = 0;
    $total_familles = 0;
    $total_equipements = 0;
    $total_pieces = 0;
    $total_interventions = 0;
    $total_besoins = 0;
}

// Mock data for charts (replace with DB queries if needed)
$equipementsParUnite = [
    ['unite_nom' => 'Unité Production A', 'nb_equipements' => 45],
    ['unite_nom' => 'Unité Production B', 'nb_equipements' => 32],
    ['unite_nom' => 'Unité Maintenance', 'nb_equipements' => 28],
    ['unite_nom' => 'Unité Qualité', 'nb_equipements' => 51]
];

$labelsUnites = [];
$dataEquipements = [];
foreach ($equipementsParUnite as $row) {
    $labelsUnites[] = $row['unite_nom'];
    $dataEquipements[] = (int)$row['nb_equipements'];
}

$monthlyData = [
    ['month' => 'Jan', 'preventive' => 8, 'corrective' => 7],
    ['month' => 'Fév', 'preventive' => 12, 'corrective' => 10],
    ['month' => 'Mar', 'preventive' => 10, 'corrective' => 8],
    ['month' => 'Avr', 'preventive' => 15, 'corrective' => 10],
    ['month' => 'Mai', 'preventive' => 13, 'corrective' => 10],
    ['month' => 'Jun', 'preventive' => 16, 'corrective' => 12]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GestionMaint - Tableau de bord</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="includes/sidebar-styles.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Animated Background Elements */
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
            background: var(--gradient-secondary);
            opacity: 0.1;
            animation: float 20s infinite ease-in-out;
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
            top: 50%;
            right: -100px;
            animation-delay: -7s;
        }

        .floating-shape:nth-child(3) {
            width: 150px;
            height: 150px;
            bottom: -75px;
            left: 30%;
            animation-delay: -14s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(30px) rotate(240deg); }
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        /* Premium Header */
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
            gap: 1.5rem;
        }

        .page-title-icon {
            width: 70px;
            height: 70px;
            background: var(--gradient-primary);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            box-shadow: var(--shadow-md);
            animation: pulse-glow 3s infinite;
        }

        @keyframes pulse-glow {
            0%, 100% { box-shadow: var(--shadow-md); }
            50% { box-shadow: var(--shadow-lg); }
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
        }

        .header-stats {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .quick-stat {
            text-align: center;
            padding: 1rem 1.5rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            border: 2px solid transparent;
            background-clip: padding-box;
            position: relative;
            transition: all 0.3s ease;
        }

        .quick-stat::before {
            content: '';
            position: absolute;
            inset: 0;
            padding: 2px;
            background: var(--gradient-primary);
            border-radius: 16px;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            z-index: -1;
        }

        .quick-stat:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .quick-stat-number {
            font-size: 2rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .quick-stat-label {
            font-size: 0.9rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Container */
        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        /* Premium Welcome Section */
        .dashboard-welcome {
            text-align: center;
            margin-bottom: 4rem;
            padding: 4rem 3rem;
            background: var(--gradient-primary);
            border-radius: 30px;
            color: white;
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
        }

        .dashboard-welcome::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .dashboard-title {
            font-size: 3.5rem;
            font-weight: 900;
            margin-bottom: 1.5rem;
            text-shadow: 0 4px 8px rgba(0,0,0,0.3);
            letter-spacing: -0.02em;
            position: relative;
            z-index: 1;
        }

        .dashboard-subtitle {
            font-size: 1.4rem;
            opacity: 0.95;
            font-weight: 400;
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        /* Premium Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border-light);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--gradient-primary);
            border-radius: 24px 24px 0 0;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(0, 200, 81, 0.05) 0%, transparent 70%);
            transition: all 0.4s ease;
            opacity: 0;
        }

        .stat-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .stat-card:hover::after {
            opacity: 1;
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 2rem;
        }

        .stat-card-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            color: white;
            box-shadow: var(--shadow-md);
            position: relative;
            z-index: 1;
        }

        .stat-card-icon.unites { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card-icon.familles { 
            background: var(--gradient-primary);
        }
        .stat-card-icon.equipements { 
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .stat-card-icon.pieces { 
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .stat-card-icon.interventions { 
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .stat-card-icon.besoins { 
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .stat-card-trend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1rem;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card-trend.positive {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.15), rgba(40, 167, 69, 0.05));
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .stat-card-trend.negative {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(220, 53, 69, 0.05));
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.2);
        }

        .stat-card-content {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .stat-card-number {
            font-size: 4rem;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            text-shadow: 0 4px 8px rgba(0,0,0,0.1);
            line-height: 1;
        }

        .stat-card-label {
            font-size: 1.2rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Premium Charts Section */
        .charts-section {
            margin-top: 4rem;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 6px;
            background: var(--gradient-primary);
            border-radius: 3px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s ease;
            border: 1px solid var(--border-light);
            position: relative;
            overflow: hidden;
        }

        .chart-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-secondary);
        }

        .chart-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .chart-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 2rem;
            text-align: center;
            position: relative;
        }

        .chart-container {
            position: relative;
            height: 400px;
        }

        .full-width-chart {
            grid-column: 1 / -1;
        }

        /* Premium Animations */
        .fade-in-up {
            animation: fadeInUp 1s ease-out forwards;
            opacity: 0;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .scale-in {
            animation: scaleIn 0.8s ease-out forwards;
            opacity: 0;
            transform: scale(0.8);
        }

        @keyframes scaleIn {
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 2rem 1.5rem;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .header-stats {
                width: 100%;
                justify-content: space-around;
            }
            
            .dashboard-title {
                font-size: 2.5rem;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 1.5rem 1rem;
            }
            
            .dashboard-welcome {
                padding: 2.5rem 1.5rem;
            }
            
            .stat-card {
                padding: 2rem;
            }
            
            .chart-card {
                padding: 1.5rem;
            }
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

    <!-- Sidebar -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Premium Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <div class="page-title-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div>
                        <h1>Tableau de Bord</h1>
                        <p style="color: var(--text-secondary); font-weight: 500; margin-top: 0.5rem;">Centre de contrôle principal</p>
                    </div>
                </div>
                <div class="header-stats">
                    <div class="quick-stat">
                        <div class="quick-stat-number"><?= $total_equipements ?></div>
                        <div class="quick-stat-label">Équipements</div>
                    </div>
                    <div class="quick-stat">
                        <div class="quick-stat-number"><?= $total_interventions ?></div>
                        <div class="quick-stat-label">Interventions</div>
                    </div>
                    <div class="quick-stat">
                        <div class="quick-stat-number"><?= $total_unites ?></div>
                        <div class="quick-stat-label">Unités</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="container">
            <!-- Premium Welcome Section -->
            <div class="dashboard-welcome fade-in-up" style="animation-delay: 0.1s;">
                <h2 class="dashboard-title">Système de Gestion de Maintenance OCP</h2>
                <p class="dashboard-subtitle">Plateforme intelligente de supervision et de gestion intégrée pour l'optimisation de vos équipements industriels et processus de maintenance</p>
            </div>

            <!-- Premium Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card scale-in" style="animation-delay: 0.2s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon unites">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+2.5%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_unites ?>">0</div>
                        <div class="stat-card-label">Unités Opérationnelles</div>
                    </div>
                </div>

                <div class="stat-card scale-in" style="animation-delay: 0.3s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon familles">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+1.2%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_familles ?>">0</div>
                        <div class="stat-card-label">Familles d'Équipements</div>
                    </div>
                </div>

                <div class="stat-card scale-in" style="animation-delay: 0.4s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon equipements">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+5.4%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_equipements ?>">0</div>
                        <div class="stat-card-label">Équipements Actifs</div>
                    </div>
                </div>

                <div class="stat-card scale-in" style="animation-delay: 0.5s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon pieces">
                            <i class="fas fa-puzzle-piece"></i>
                        </div>
                        <div class="stat-card-trend negative">
                            <i class="fas fa-arrow-down"></i>
                            <span>-1.8%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_pieces ?>">0</div>
                        <div class="stat-card-label">Pièces de Rechange</div>
                    </div>
                </div>

                <div class="stat-card scale-in" style="animation-delay: 0.6s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon interventions">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12.3%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_interventions ?>">0</div>
                        <div class="stat-card-label">Interventions Réalisées</div>
                    </div>
                </div>

                <div class="stat-card scale-in" style="animation-delay: 0.7s;">
                    <div class="stat-card-header">
                        <div class="stat-card-icon besoins">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <span>+7.0%</span>
                        </div>
                    </div>
                    <div class="stat-card-content">
                        <div class="stat-card-number" data-target="<?= $total_besoins ?>">0</div>
                        <div class="stat-card-label">Besoins Identifiés</div>
                    </div>
                </div>
            </div>

            <!-- Premium Charts Section -->
            <div class="charts-section">
                <h3 class="section-title fade-in-up" style="animation-delay: 0.8s;">Analyses Avancées & Intelligence Opérationnelle</h3>
                
                <div class="charts-grid">
                    <div class="chart-card fade-in-up" style="animation-delay: 0.9s;">
                        <h4 class="chart-title">Distribution des Équipements par Unité</h4>
                        <div class="chart-container">
                            <canvas id="equipementsChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card fade-in-up" style="animation-delay: 1.0s;">
                        <h4 class="chart-title">Vue d'Ensemble des Ressources</h4>
                        <div class="chart-container">
                            <canvas id="overviewChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card full-width-chart fade-in-up" style="animation-delay: 1.1s;">
                        <h4 class="chart-title">Évolution Temporelle des Interventions (Préventive vs Corrective)</h4>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Premium Counter Animation with Easing
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-card-number');
            
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'));
                const duration = 2500;
                let start = 0;
                let startTime = null;

                function easeOutCubic(t) {
                    return 1 - Math.pow(1 - t, 3);
                }

                function animate(currentTime) {
                    if (!startTime) startTime = currentTime;
                    const progress = Math.min((currentTime - startTime) / duration, 1);
                    const easedProgress = easeOutCubic(progress);
                    const current = Math.ceil(easedProgress * target);
                    
                    counter.textContent = current.toLocaleString();
                    
                    if (progress < 1) {
                        requestAnimationFrame(animate);
                    }
                }
                
                requestAnimationFrame(animate);
            });
        }

        // Premium Chart Initialization
        function initCharts() {
            // Equipment Distribution Chart (Enhanced Doughnut)
            const equipementsCtx = document.getElementById('equipementsChart').getContext('2d');
            new Chart(equipementsCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($labelsUnites) ?>,
                    datasets: [{
                        data: <?= json_encode($dataEquipements) ?>,
                        backgroundColor: [
                            '#00C851',
                            '#00BFA5',
                            '#4CAF50',
                            '#81C784',
                            '#2E7D32'
                        ],
                        borderColor: '#ffffff',
                        borderWidth: 4,
                        hoverOffset: 20,
                        hoverBorderWidth: 6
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
                                    size: 13, 
                                    weight: '600',
                                    family: 'Inter'
                                },
                                color: '#4A5568'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            borderColor: '#00C851',
                            borderWidth: 2,
                            cornerRadius: 12,
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.parsed + ' équipements';
                                }
                            }
                        }
                    },
                    cutout: '60%',
                    animation: {
                        animateRotate: true,
                        duration: 2000
                    }
                }
            });

            // Overview Chart (Enhanced Bar)
            const overviewCtx = document.getElementById('overviewChart').getContext('2d');
            new Chart(overviewCtx, {
                type: 'bar',
                data: {
                    labels: ['Unités', 'Familles', 'Équipements', 'Pièces', 'Interventions', 'Besoins'],
                    datasets: [{
                        data: [<?= $total_unites ?>, <?= $total_familles ?>, <?= $total_equipements ?>, <?= $total_pieces ?>, <?= $total_interventions ?>, <?= $total_besoins ?>],
                        backgroundColor: [
                            '#667eea',
                            '#00C851',
                            '#f093fb',
                            '#4facfe',
                            '#43e97b',
                            '#fa709a'
                        ],
                        borderRadius: 15,
                        borderSkipped: false,
                        hoverBackgroundColor: [
                            '#5a6fd8',
                            '#00A644',
                            '#e081e9',
                            '#3d9afc',
                            '#31d769',
                            '#f85f98'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            borderColor: '#00C851',
                            borderWidth: 2,
                            cornerRadius: 12
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { 
                                color: 'rgba(0,0,0,0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#4A5568',
                                font: { family: 'Inter', weight: '500' }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#4A5568',
                                font: { family: 'Inter', weight: '600' }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeOutCubic'
                    }
                }
            });

            // Monthly Interventions Chart (Enhanced Line)
            const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
            new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
                    datasets: [{
                        label: 'Maintenance Préventive',
                        data: <?= json_encode(array_column($monthlyData, 'preventive')) ?>,
                        borderColor: '#00C851',
                        backgroundColor: 'rgba(0, 200, 81, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#00C851',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 4,
                        pointRadius: 8,
                        pointHoverRadius: 12,
                        pointHoverBorderWidth: 6
                    }, {
                        label: 'Maintenance Corrective',
                        data: <?= json_encode(array_column($monthlyData, 'corrective')) ?>,
                        borderColor: '#FF6B35',
                        backgroundColor: 'rgba(255, 107, 53, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#FF6B35',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 4,
                        pointRadius: 8,
                        pointHoverRadius: 12,
                        pointHoverBorderWidth: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 25,
                                font: { 
                                    weight: '600',
                                    family: 'Inter',
                                    size: 13
                                },
                                color: '#4A5568'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            borderColor: '#00C851',
                            borderWidth: 2,
                            cornerRadius: 12
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { 
                                color: 'rgba(0,0,0,0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#4A5568',
                                font: { family: 'Inter', weight: '500' }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#4A5568',
                                font: { family: 'Inter', weight: '600' }
                            }
                        }
                    },
                    animation: {
                        duration: 2500,
                        easing: 'easeOutCubic'
                    }
                }
            });
        }

        // Initialize everything when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Staggered animations for elements
            const elementsToAnimate = document.querySelectorAll('.fade-in-up, .scale-in');
            elementsToAnimate.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });

            // Start animations with delay
            setTimeout(() => {
                animateCounters();
                initCharts();
            }, 800);

            // Add smooth scroll behavior
            document.documentElement.style.scrollBehavior = 'smooth';
        });

        // Add intersection observer for scroll animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, observerOptions);

        // Observe all animated elements
        document.querySelectorAll('.fade-in-up, .scale-in').forEach(el => {
            el.style.animationPlayState = 'paused';
            observer.observe(el);
        });
    </script>
</body>
</html>
