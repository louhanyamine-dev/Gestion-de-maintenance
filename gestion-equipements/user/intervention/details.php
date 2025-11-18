<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Vérifier que l'utilisateur est connecté et n'est pas admin
if (!is_logged_in() || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Vérifier si un ID d'intervention est fourni
$intervention_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($intervention_id <= 0) {
    header("Location: list.php?error=invalid_id");
    exit;
}

// Récupérer les détails de l'intervention avec toutes les informations de l'équipement
$stmt = $pdo->prepare("
    SELECT 
        i.id, i.date, i.type, i.description,
        e.id as equipement_id, e.nom as equipement_nom, e.description as equipement_description,
        e.marque, e.type as equipement_type, e.numero_serie, e.date_acquisition,
        e.etat, e.localisation, e.specifications_techniques,
        u.id as unite_id, u.nom as unite_nom, u.description as unite_description,
        f.id as famille_id, f.nom as famille_nom, f.description as famille_description
    FROM interventions i
    LEFT JOIN equipements e ON i.equipement_id = e.id
    LEFT JOIN unites u ON e.unite_id = u.id
    LEFT JOIN familles f ON e.famille_id = f.id
    WHERE i.id = ?
");
$stmt->execute([$intervention_id]);
$intervention = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$intervention) {
    header("Location: list.php?error=intervention_not_found");
    exit;
}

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
    <title>Détails de l'Intervention #<?= $intervention['id'] ?> - OCP GestionMaint</title>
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

        .intervention-id {
            background: var(--ocp-gradient-main);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 800;
            font-size: 1.1rem;
            box-shadow: var(--shadow-md);
        }

        /* === GRILLE DE DÉTAILS === */
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2.5rem;
            margin-bottom: 2.5rem;
        }

        .detail-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .detail-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--ocp-gradient-main);
        }

        .detail-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card-icon {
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

        .detail-card:hover .card-icon {
            transform: rotate(10deg) scale(1.1);
        }

        .card-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .card-subtitle {
            font-size: 1rem;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-light);
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 700;
            color: var(--text-secondary);
            font-size: 1rem;
            min-width: 120px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 1.1rem;
            text-align: right;
            flex: 1;
        }

        /* === BADGES SPÉCIALISÉS === */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .status-bon {
            background: var(--ocp-gradient-success);
            color: white;
        }

        .status-moyen {
            background: var(--ocp-gradient-warning);
            color: white;
        }

        .status-mauvais {
            background: var(--ocp-gradient-danger);
            color: white;
        }

        .type-badge {
            background: var(--ocp-gradient-info);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            box-shadow: var(--shadow-sm);
        }

        .unite-badge {
            background: var(--ocp-gradient-purple);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .famille-badge {
            background: var(--ocp-gradient-green);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        /* === SECTION DESCRIPTION === */
        .description-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
        }

        .description-content {
            background: rgba(22, 160, 133, 0.05);
            border-left: 4px solid var(--ocp-green-primary);
            padding: 1.5rem;
            border-radius: 12px;
            font-style: italic;
            line-height: 1.8;
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        /* === RESPONSIVE === */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 2rem 1.5rem;
            }
            
            .details-grid {
                grid-template-columns: 1fr;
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
            
            .toolbar {
                flex-direction: column;
                text-align: center;
            }
            
            .detail-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .detail-value {
                text-align: left;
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
                    <h1>Détails de l'Intervention</h1>
                    <div class="breadcrumb">
                        <a href="/Projetstage2/gestion-equipements/user/index.php">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="/Projetstage2/gestion-equipements/user/intervention/list.php">Interventions</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Détails</span>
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
            <!-- Barre d'outils -->
            <div class="toolbar fade-in">
                <a href="/Projetstage2/gestion-equipements/user/intervention/list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour à la liste
                </a>
                <div class="intervention-id">
                    <i class="fas fa-tools"></i>
                    Intervention #<?= $intervention['id'] ?>
                </div>
            </div>

            <!-- Grille de détails -->
            <div class="details-grid">
                <!-- Informations de l'intervention -->
                <div class="detail-card slide-in">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div>
                            <div class="card-title">Intervention</div>
                            <div class="card-subtitle">Informations générales</div>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-calendar-alt"></i>
                            Date
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['date']) ?>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-tag"></i>
                            Type
                        </div>
                        <div class="detail-value">
                            <span class="type-badge"><?= htmlspecialchars($intervention['type']) ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-hashtag"></i>
                            ID Intervention
                        </div>
                        <div class="detail-value">
                            #<?= $intervention['id'] ?>
                        </div>
                    </div>
                </div>

                <!-- Informations de l'équipement -->
                <div class="detail-card slide-in" style="animation-delay: 0.2s;">
                    <div class="card-header">
                        <div class="card-icon" style="background: var(--ocp-gradient-success);">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div>
                            <div class="card-title">Équipement</div>
                            <div class="card-subtitle">Informations techniques</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['equipement_nom'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-cogs"></i>
                            Nom
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['equipement_nom']) ?>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-hashtag"></i>
                            ID Équipement
                        </div>
                        <div class="detail-value">
                            #<?= $intervention['equipement_id'] ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['marque'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-tag"></i>
                            Marque
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['marque']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($intervention['equipement_type'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-cube"></i>
                            Type
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['equipement_type']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($intervention['numero_serie'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-barcode"></i>
                            N° Série
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['numero_serie']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($intervention['etat'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-info-circle"></i>
                            État
                        </div>
                        <div class="detail-value">
                            <span class="status-badge status-<?= strtolower($intervention['etat']) ?>">
                                <?= htmlspecialchars($intervention['etat']) ?>
                            </span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($intervention['localisation'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-map-marker-alt"></i>
                            Localisation
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['localisation']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($intervention['date_acquisition'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-calendar-plus"></i>
                            Date d'acquisition
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['date_acquisition']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="detail-item">
                        <div class="detail-value" style="text-align: center; color: var(--text-light); font-style: italic;">
                            <i class="fas fa-exclamation-triangle"></i>
                            Aucun équipement associé à cette intervention
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Informations de l'unité -->
                <div class="detail-card slide-in" style="animation-delay: 0.4s;">
                    <div class="card-header">
                        <div class="card-icon" style="background: var(--ocp-gradient-purple);">
                            <i class="fas fa-building"></i>
                        </div>
                        <div>
                            <div class="card-title">Unité</div>
                            <div class="card-subtitle">Localisation organisationnelle</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['unite_nom'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-building"></i>
                            Nom de l'unité
                        </div>
                        <div class="detail-value">
                            <span class="unite-badge">
                                <i class="fas fa-building"></i>
                                <?= htmlspecialchars($intervention['unite_nom']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-hashtag"></i>
                            ID Unité
                        </div>
                        <div class="detail-value">
                            #<?= $intervention['unite_id'] ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['unite_description'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-info-circle"></i>
                            Description
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['unite_description']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="detail-item">
                        <div class="detail-value" style="text-align: center; color: var(--text-light); font-style: italic;">
                            <i class="fas fa-minus-circle"></i>
                            Aucune unité associée
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Informations de la famille -->
                <div class="detail-card slide-in" style="animation-delay: 0.6s;">
                    <div class="card-header">
                        <div class="card-icon" style="background: var(--ocp-gradient-green);">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div>
                            <div class="card-title">Famille</div>
                            <div class="card-subtitle">Catégorie d'équipement</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['famille_nom'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-folder-open"></i>
                            Nom de la famille
                        </div>
                        <div class="detail-value">
                            <span class="famille-badge">
                                <i class="fas fa-folder-open"></i>
                                <?= htmlspecialchars($intervention['famille_nom']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-hashtag"></i>
                            ID Famille
                        </div>
                        <div class="detail-value">
                            #<?= $intervention['famille_id'] ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($intervention['famille_description'])): ?>
                    <div class="detail-item">
                        <div class="detail-label">
                            <i class="fas fa-info-circle"></i>
                            Description
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($intervention['famille_description']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="detail-item">
                        <div class="detail-value" style="text-align: center; color: var(--text-light); font-style: italic;">
                            <i class="fas fa-minus-circle"></i>
                            Aucune famille associée
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section Description -->
            <?php if (!empty($intervention['description'])): ?>
            <div class="description-section fade-in">
                <div class="card-header">
                    <div class="card-icon" style="background: var(--ocp-gradient-info);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div>
                        <div class="card-title">Description de l'intervention</div>
                        <div class="card-subtitle">Détails et observations</div>
                    </div>
                </div>
                
                <div class="description-content">
                    <i class="fas fa-quote-left" style="color: var(--ocp-green-primary); margin-right: 0.5rem;"></i>
                    <?= nl2br(htmlspecialchars($intervention['description'])) ?>
                    <i class="fas fa-quote-right" style="color: var(--ocp-green-primary); margin-left: 0.5rem;"></i>
                </div>
            </div>
            <?php endif; ?>

            <!-- Spécifications techniques de l'équipement -->
            <?php if (!empty($intervention['specifications_techniques'])): ?>
            <div class="description-section fade-in">
                <div class="card-header">
                    <div class="card-icon" style="background: var(--ocp-gradient-warning);">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div>
                        <div class="card-title">Spécifications Techniques</div>
                        <div class="card-subtitle">Caractéristiques de l'équipement</div>
                    </div>
                </div>
                
                <div class="description-content">
                    <i class="fas fa-tools" style="color: var(--ocp-orange); margin-right: 0.5rem;"></i>
                    <?= nl2br(htmlspecialchars($intervention['specifications_techniques'])) ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Description de l'équipement -->
            <?php if (!empty($intervention['equipement_description'])): ?>
            <div class="description-section fade-in">
                <div class="card-header">
                    <div class="card-icon" style="background: var(--ocp-gradient-success);">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div>
                        <div class="card-title">Description de l'équipement</div>
                        <div class="card-subtitle">Informations générales</div>
                    </div>
                </div>
                
                <div class="description-content">
                    <i class="fas fa-cogs" style="color: var(--ocp-green-primary); margin-right: 0.5rem;"></i>
                    <?= nl2br(htmlspecialchars($intervention['equipement_description'])) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation échelonnée pour les cartes de détails
            const cards = document.querySelectorAll('.slide-in');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.2}s`;
            });

            // Effets de survol pour les cartes de détails
            const detailCards = document.querySelectorAll('.detail-card');
            detailCards.forEach(card => {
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

            // Effet parallaxe léger pour l'arrière-plan
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const shapes = document.querySelectorAll('.floating-shape');
                shapes.forEach((shape, index) => {
                    const speed = 0.5 + (index * 0.1);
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
                // Escape pour retourner à la liste
                if (e.key === 'Escape') {
                    window.location.href = '/Projetstage2/gestion-equipements/user/intervention/list.php';
                }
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
