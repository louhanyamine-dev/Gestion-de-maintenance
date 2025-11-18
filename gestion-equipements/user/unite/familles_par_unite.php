<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Vérifier que l'utilisateur est connecté et n'est pas admin
if (!is_logged_in() || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Vérifier si une unité est spécifiée
$unite_id = isset($_GET['unite_id']) ? intval($_GET['unite_id']) : 0;
if ($unite_id <= 0) {
    header("Location: list.php?error=invalid_unite");
    exit;
}

// Récupérer les informations de l'unité
$uniteStmt = $pdo->prepare("SELECT * FROM unites WHERE id = ?");
$uniteStmt->execute([$unite_id]);
$unite = $uniteStmt->fetch(PDO::FETCH_ASSOC);

if (!$unite) {
    header("Location: list.php?error=unite_not_found");
    exit;
}

// Récupérer les familles de cette unité
$famillesStmt = $pdo->prepare("
    SELECT f.*, COUNT(e.id) as equipements_count
    FROM familles f
    LEFT JOIN equipements e ON f.id = e.famille_id
    WHERE f.unite_id = ?
    GROUP BY f.id
    ORDER BY f.nom");
$famillesStmt->execute([$unite_id]);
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
    $total_unites = $total_familles = $total_equipements = 0;
    $total_pieces = $total_interventions = $total_besoins = 0;
}

$user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Utilisateur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Familles de <?= htmlspecialchars($unite['nom']) ?> - OCP GestionMaint</title>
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
            
            /* Gradients OCP */
            --ocp-gradient-main: linear-gradient(135deg, #16a085 0%, #2980b9 50%, #27ae60 100%);
            --ocp-gradient-green: linear-gradient(135deg, #16a085 0%, #27ae60 100%);
            --ocp-gradient-blue: linear-gradient(135deg, #2980b9 0%, #3498db 100%);
            --ocp-gradient-success: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --ocp-gradient-info: linear-gradient(135deg, #3498db 0%, #5dade2 100%);
            --ocp-gradient-warning: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            --ocp-gradient-danger: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            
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
            opacity: 0.08;
            animation: float 30s infinite ease-in-out;
        }

        .floating-shape:nth-child(1) {
            width: 400px;
            height: 400px;
            top: -200px;
            left: -200px;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            width: 300px;
            height: 300px;
            top: 30%;
            right: -150px;
            animation-delay: -10s;
        }

        .floating-shape:nth-child(3) {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: 25%;
            animation-delay: -20s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-60px) rotate(120deg); }
            66% { transform: translateY(60px) rotate(240deg); }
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

        /* === HEADER PREMIUM === */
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

        /* === BANNIÈRE D'INFORMATION === */
        .info-banner {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 2.5rem;
            border-radius: 24px;
            margin-bottom: 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        .info-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1.5" fill="white" opacity="0.2"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
        }

        .info-banner-content {
            position: relative;
            z-index: 1;
        }

        .info-banner h2 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .info-banner p {
            font-size: 1.2rem;
            opacity: 0.95;
            font-weight: 500;
        }

        /* === BARRE D'OUTILS === */
        .toolbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2rem 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-lg);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            border: 1px solid var(--border-light);
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 16px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-secondary {
            background: var(--ocp-gradient-blue);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-secondary:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .toolbar-info .badge {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 800;
            font-size: 1rem;
            box-shadow: var(--shadow-md);
        }

        /* === GRILLE DES FAMILLES === */
        .families-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2.5rem;
        }

        .family-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-light);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .family-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--ocp-gradient-main);
        }

        .family-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .family-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .family-icon {
            width: 70px;
            height: 70px;
            background: var(--ocp-gradient-main);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            box-shadow: var(--shadow-md);
            transition: transform 0.3s ease;
        }

        .family-card:hover .family-icon {
            transform: rotate(10deg) scale(1.1);
        }

        .family-info {
            flex: 1;
        }

        .family-name {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }

        .family-id {
            font-size: 1rem;
            color: var(--text-secondary);
            font-weight: 600;
            background: rgba(22, 160, 133, 0.1);
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            display: inline-block;
        }

        .family-description {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-style: italic;
            line-height: 1.6;
            font-size: 1.05rem;
            padding: 1rem;
            background: rgba(22, 160, 133, 0.05);
            border-radius: 12px;
            border-left: 4px solid var(--ocp-green-primary);
        }

        .family-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--ocp-gradient-main);
            border-radius: 16px;
            color: white;
            box-shadow: var(--shadow-md);
        }

        .stat-item {
            text-align: center;
            flex: 1;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 900;
            margin-bottom: 0.25rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .stat-label {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
        }

        .family-actions {
            display: flex;
            gap: 1rem;
        }

        .btn-view {
            background: var(--ocp-gradient-success);
            color: white;
            box-shadow: var(--shadow-md);
            flex: 1;
            justify-content: center;
            padding: 1rem 1.5rem;
            font-size: 0.95rem;
        }

        .btn-view:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        /* === ÉTAT VIDE === */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-secondary);
        }

        .empty-icon {
            font-size: 6rem;
            margin-bottom: 2rem;
            opacity: 0.3;
            background: var(--ocp-gradient-main);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .empty-title {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--text-primary);
            font-weight: 800;
        }

        .empty-description {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* === RESPONSIVE === */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 2rem 1.5rem;
            }
            
            .families-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
                gap: 2rem;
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
            
            .families-grid {
                grid-template-columns: 1fr;
            }
            
            .family-header {
                flex-direction: column;
                text-align: center;
            }
            
            .family-stats {
                flex-direction: column;
                gap: 1rem;
            }
            
            .toolbar {
                flex-direction: column;
                text-align: center;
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
        <!-- Header Premium -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Familles de <?= htmlspecialchars($unite['nom']) ?></h1>
                    <div class="breadcrumb">
                        <a href="/Projetstage2/gestion-equipements/user/index.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/Projetstage2/gestion-equipements/user/unite/list.php">Unités</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Familles</span>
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
            <!-- Bannière d'information -->
            <div class="info-banner fade-in">
                <div class="info-banner-content">
                    <h2>
                        <i class="fas fa-info-circle"></i>
                        Consultation des Familles
                    </h2>
                    <p>Vous consultez les familles de l'unité "<?= htmlspecialchars($unite['nom']) ?>" en mode lecture seule.</p>
                </div>
            </div>

            <!-- Barre d'outils -->
            <div class="toolbar fade-in">
                <a href="/Projetstage2/gestion-equipements/user/unite/list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour aux unités
                </a>
                <div class="toolbar-info">
                    <span class="badge">
                        <i class="fas fa-folder"></i>
                        <?= count($familles) ?> famille<?= count($familles) > 1 ? 's' : '' ?> trouvée<?= count($familles) > 1 ? 's' : '' ?>
                    </span>
                </div>
            </div>

            <!-- Grille des Familles -->
            <?php if (empty($familles)): ?>
                <div class="card fade-in">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <h3 class="empty-title">Aucune famille trouvée</h3>
                            <p class="empty-description">
                                Cette unité ne contient aucune famille d'équipements pour le moment.
                                Les familles permettent de regrouper les équipements par catégorie.
                            </p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="families-grid">
                    <?php foreach ($familles as $index => $famille): ?>
                        <div class="family-card slide-in" style="animation-delay: <?= $index * 0.1 ?>s;">
                            <div class="family-header">
                                <div class="family-icon">
                                    <i class="fas fa-folder"></i>
                                </div>
                                <div class="family-info">
                                    <div class="family-name"><?= htmlspecialchars($famille['nom']) ?></div>
                                    <div class="family-id">ID: #<?= $famille['id'] ?></div>
                                </div>
                            </div>
                            
                            <?php if (!empty($famille['description'])): ?>
                                <div class="family-description">
                                    <i class="fas fa-quote-left"></i>
                                    <?= htmlspecialchars($famille['description']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="family-stats">
                                <div class="stat-item">
                                    <div class="stat-number"><?= $famille['equipements_count'] ?></div>
                                    <div class="stat-label">Équipements</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-number"><?= $unite_id ?></div>
                                    <div class="stat-label">ID Unité</div>
                                </div>
                            </div>
                            
                            <div class="family-actions">
                                <a href="/Projetstage2/gestion-equipements/user/equipements/list.php?famille_id=<?= $famille['id'] ?>"
                                   class="btn btn-view">
                                    <i class="fas fa-eye"></i>
                                    Voir les Équipements
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation échelonnée pour les cartes de famille
            const cards = document.querySelectorAll('.slide-in');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Effets de survol pour les cartes de famille
            const familyCards = document.querySelectorAll('.family-card');
            familyCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });

            // Effet de clic pour les boutons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    // Effet de ripple
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });

            // Défilement fluide pour une meilleure UX
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Effet parallaxe léger pour l'arrière-plan
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const shapes = document.querySelectorAll('.floating-shape');
                shapes.forEach((shape, index) => {
                    const speed = 0.5 + (index * 0.1);
                    shape.style.transform = `translateY(${scrolled * speed}px)`;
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
        });

        // Style pour l'effet ripple
        const style = document.createElement('style');
        style.textContent = `
            .ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.6);
                transform: scale(0);
                animation: ripple-animation 0.6s linear;
                pointer-events: none;
            }
            
            @keyframes ripple-animation {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
