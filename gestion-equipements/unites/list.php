<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Suppression d'une unité si demandé
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        // Vérifier s'il y a des familles associées
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM familles WHERE unite_id = ?");
        $checkStmt->execute([$delete_id]);
        $famillesCount = $checkStmt->fetchColumn();
        
        if ($famillesCount > 0) {
            header("Location: list.php?error=has_familles");
            exit;
        }
        
        $stmtDel = $pdo->prepare("DELETE FROM unites WHERE id = ?");
        $stmtDel->execute([$delete_id]);
        header("Location: list.php?success=deleted");
        exit;
    } catch (PDOException $e) {
        header("Location: list.php?error=db_error");
        exit;
    }
}

// Suppression d'une famille si demandé
if (isset($_GET['delete_famille_id'])) {
    $delete_famille_id = intval($_GET['delete_famille_id']);
    try {
        $stmtDel = $pdo->prepare("DELETE FROM familles WHERE id = ?");
        $stmtDel->execute([$delete_famille_id]);
        header("Location: list.php?success=famille_deleted");
        exit;
    } catch (PDOException $e) {
        header("Location: list.php?error=db_error");
        exit;
    }
}

// Ajout d'une nouvelle unité
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_unite'])) {
    $nom_unite = trim($_POST['nom_unite']);
    if (!empty($nom_unite)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO unites (nom) VALUES (?)");
            $stmt->execute([$nom_unite]);
            header("Location: list.php?success=added");
            exit;
        } catch (PDOException $e) {
            header("Location: list.php?error=db_error");
            exit;
        }
    }
}

// Ajout d'une nouvelle famille
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_famille'])) {
    $nom_famille = trim($_POST['nom_famille']);
    $unite_id = intval($_POST['unite_id']);
    if (!empty($nom_famille) && $unite_id > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO familles (nom, unite_id) VALUES (?, ?)");
            $stmt->execute([$nom_famille, $unite_id]);
            header("Location: list.php?success=famille_added");
            exit;
        } catch (PDOException $e) {
            header("Location: list.php?error=db_error");
            exit;
        }
    }
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$searchParams = [];
if (!empty($search)) {
    $searchCondition = "WHERE u.nom LIKE ?";
    $searchParams = ["%$search%"];
}

// Récupérer toutes les unités avec le nombre de familles
$stmt = $pdo->prepare("
    SELECT u.*, COUNT(f.id) as familles_count 
    FROM unites u 
    LEFT JOIN familles f ON u.id = f.unite_id 
    $searchCondition 
    GROUP BY u.id 
    ORDER BY u.id DESC");
$stmt->execute($searchParams);
$unites = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer toutes les familles
$famillesStmt = $pdo->prepare("
    SELECT f.*, u.nom as unite_nom 
    FROM familles f 
    JOIN unites u ON f.unite_id = u.id 
    ORDER BY u.nom, f.nom");
$famillesStmt->execute();
$familles = $famillesStmt->fetchAll(PDO::FETCH_ASSOC);

// Get current page to highlight active menu item
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Get counts for sidebar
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
    <title>Gestion des Unités et Familles - GestionMaint OCP</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* OCP Premium Green Theme - Matching Index Page */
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

        /* Premium Sidebar - OCP Green Theme */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: #1a1a1a;
            color: #e5e7eb;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-xl);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            z-index: 9999;
            overflow-y: auto;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 3px solid transparent;
            border-image: var(--gradient-primary) 1;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 2px solid #374151;
            background: #111111;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }

        .sidebar-header img {
            max-width: 140px;
            margin-bottom: 1rem;
            filter: drop-shadow(0 0 8px var(--primary-green));
            transition: all 0.4s ease;
            border-radius: 12px;
        }

        .sidebar.collapsed .sidebar-header img {
            max-width: 50px;
            margin-bottom: 0.5rem;
        }

        .sidebar-header img:hover {
            transform: scale(1.08) rotate(2deg);
            filter: drop-shadow(0 0 15px var(--primary-green));
        }

        .sidebar-header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 0 10px rgba(0, 200, 81, 0.3);
            transition: all 0.4s ease;
            letter-spacing: -0.02em;
        }

        .sidebar.collapsed .sidebar-header h2 {
            opacity: 0;
            height: 0;
            overflow: hidden;
            margin: 0;
        }

        .sidebar-header p {
            margin: 0.5rem 0 0;
            font-size: 0.9rem;
            color: #9ca3af;
            font-weight: 500;
            transition: all 0.4s ease;
            opacity: 0.9;
        }

        .sidebar.collapsed .sidebar-header p {
            opacity: 0;
            height: 0;
            overflow: hidden;
            margin: 0;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: var(--gradient-dark);
            border-radius: 16px;
            margin: 1rem 1.5rem;
            user-select: none;
            transition: all 0.4s ease;
            box-shadow: 0 4px 15px rgba(0, 200, 81, 0.2);
            border: 1px solid rgba(0, 200, 81, 0.1);
        }

        .sidebar.collapsed .user-info {
            margin: 1rem 0.5rem;
            padding: 1rem 0.5rem;
            justify-content: center;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: var(--gradient-primary);
            border-radius: 50%;
            color: white;
            font-weight: 800;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.3rem;
            text-transform: uppercase;
            box-shadow: 0 0 15px rgba(0, 200, 81, 0.6);
            transition: all 0.3s ease;
            border: 3px solid rgba(255, 255, 255, 0.1);
        }

        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 0 25px rgba(0, 200, 81, 0.8);
        }

        .user-name {
            flex-grow: 1;
            font-weight: 700;
            font-size: 1.1rem;
            color: white;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: all 0.4s ease;
        }

        .sidebar.collapsed .user-name {
            opacity: 0;
            width: 0;
            overflow: hidden;
            margin: 0;
        }

        .sidebar-nav {
            flex-grow: 1;
            padding: 1.5rem 0;
            background: #1f1f1f;
            transition: all 0.4s ease;
        }

        .nav-section {
            margin-bottom: 2.5rem;
        }

        .nav-section-title {
            padding: 0 2rem 0.8rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary-green);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            transition: all 0.4s ease;
            position: relative;
        }

        .nav-section-title::after {
            content: '';
            position: absolute;
            bottom: 0.3rem;
            left: 2rem;
            width: 30px;
            height: 2px;
            background: var(--gradient-primary);
            border-radius: 1px;
        }

        .sidebar.collapsed .nav-section-title {
            opacity: 0;
            height: 0;
            overflow: hidden;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin: 0.3rem 1.5rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.2rem;
            color: #e5e7eb;
            border-radius: 16px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            border: 1px solid transparent;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient-primary);
            transition: all 0.4s ease;
            z-index: -1;
        }

        .nav-link:hover {
            color: white;
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0, 200, 81, 0.4);
            border-color: var(--primary-green);
        }

        .nav-link:hover::before {
            left: 0;
        }

        .nav-link.active {
            background: var(--gradient-primary);
            color: white;
            transform: translateX(6px);
            box-shadow: 0 10px 30px rgba(0, 200, 81, 0.6);
            border-color: var(--light-green);
        }

        .nav-link.active::before {
            left: 0;
        }

        .nav-icon {
            width: 28px;
            font-size: 1.3rem;
            margin-right: 1.2rem;
            text-align: center;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .sidebar.collapsed .nav-icon {
            margin-right: 0;
            font-size: 1.6rem;
        }

        .nav-link:hover .nav-icon,
        .nav-link.active .nav-icon {
            transform: scale(1.2);
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
        }

        .nav-badge {
            margin-left: auto;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            min-width: 28px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(239, 68, 68, 0.4);
            transition: all 0.4s ease;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .nav-badge:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.6);
        }

        .sidebar.collapsed .nav-badge {
            opacity: 0;
            width: 0;
            padding: 0;
            margin-left: 0;
            overflow: hidden;
        }

        .sidebar-footer {
            padding: 1.5rem;
            border-top: 2px solid #374151;
            background: #111111;
            text-align: center;
            font-size: 0.9rem;
            color: #9ca3af;
            font-weight: 500;
            transition: all 0.4s ease;
            position: relative;
        }

        .sidebar-footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gradient-secondary);
        }

        .sidebar.collapsed .sidebar-footer {
            opacity: 0;
            height: 0;
            overflow: hidden;
            padding: 0;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: #1a1a1a;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--gradient-primary);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-secondary);
        }

        #sidebarToggle {
            position: fixed;
            top: 20px;
            left: 292px;
            background: var(--gradient-primary);
            border: none;
            color: white;
            font-size: 1.3rem;
            padding: 12px 15px;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(0, 200, 81, 0.4);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 10000;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        #sidebarToggle:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 6px 30px rgba(0, 200, 81, 0.6);
        }

        .sidebar.collapsed + #sidebarToggle {
            left: 92px;
        }

        /* Hover Effects for Icons */
        .nav-link:hover .fa-home { color: #fbbf24; }
        .nav-link:hover .fa-building { color: #8b5cf6; }
        .nav-link:hover .fa-cogs { color: #f472b6; }
        .nav-link:hover .fa-puzzle-piece { color: #06b6d4; }
        .nav-link:hover .fa-tools { color: #10b981; }
        .nav-link:hover .fa-clipboard-list { color: #f59e0b; }
        .nav-link:hover .fa-sign-out-alt { color: #ef4444; }

        .nav-link.active .fa-home,
        .nav-link.active .fa-building,
        .nav-link.active .fa-cogs,
        .nav-link.active .fa-puzzle-piece,
        .nav-link.active .fa-tools,
        .nav-link.active .fa-clipboard-list,
        .nav-link.active .fa-sign-out-alt {
            color: white;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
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

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 3rem 2rem;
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

        .alert-success {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.1), rgba(39, 174, 96, 0.05));
            border-color: rgba(39, 174, 96, 0.3);
            color: #27ae60;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            border-color: rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .alert-close {
            position: absolute;
            right: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
            transition: all 0.3s ease;
        }

        .alert-close:hover {
            opacity: 1;
            transform: translateY(-50%) scale(1.1);
        }

        /* TOOLBAR */
        .toolbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            border: 1px solid var(--border-light);
        }

        .search-container {
            flex: 1;
            max-width: 500px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1.5rem 1rem 3.5rem;
            border: 2px solid var(--border-light);
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            background: white;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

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

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-sm {
            padding: 0.6rem 1.2rem;
            font-size: 0.85rem;
        }

        /* CARDS */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            padding: 2rem;
            border-bottom: 2px solid var(--border-light);
            background: var(--gradient-primary);
            color: white;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-body {
            padding: 2rem;
        }

        /* TABS */
        .tabs {
            display: flex;
            border-bottom: 3px solid var(--border-light);
            margin-bottom: 2rem;
            background: white;
            border-radius: 16px 16px 0 0;
            overflow: hidden;
        }

        .tab {
            padding: 1.5rem 2.5rem;
            background: none;
            border: none;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 4px solid transparent;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tab.active {
            color: var(--primary-green);
            border-bottom-color: var(--primary-green);
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.05), rgba(0, 200, 81, 0.02));
        }

        .tab:hover:not(.active) {
            color: var(--primary-green);
            background: rgba(0, 200, 81, 0.05);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* TABLE */
        .table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table th {
            background: var(--gradient-primary);
            color: white;
            padding: 1.5rem;
            text-align: left;
            font-weight: 700;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            font-weight: 500;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.05), rgba(0, 200, 81, 0.02));
            transform: scale(1.01);
        }

        /* BADGES */
        .badge {
            padding: 0.4rem 1rem;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-primary {
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.15), rgba(0, 200, 81, 0.05));
            color: var(--primary-green);
            border: 2px solid rgba(0, 200, 81, 0.2);
        }

        .badge-success {
            background: linear-gradient(135deg, rgba(39, 174, 96, 0.15), rgba(39, 174, 96, 0.05));
            color: #27ae60;
            border: 2px solid rgba(39, 174, 96, 0.2);
        }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(10px);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            max-width: 600px;
            width: 90%;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border-light);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }

        .modal-title {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .close {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .close:hover {
            color: #e74c3c;
            transform: scale(1.1);
        }

        .form-group {
            margin-bottom: 2rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1.5rem;
            border: 2px solid var(--border-light);
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1);
        }

        /* ACTION BUTTONS */
        .action-buttons {
            display: flex;
            gap: 0.75rem;
        }

        .btn-edit {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .btn-delete {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .btn-manage {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-edit:hover,
        .btn-delete:hover,
        .btn-manage:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .main-content {
                margin-left: 0;
            }
            
            .container {
                padding: 2rem 1.5rem;
            }
            
            #sidebarToggle {
                left: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                left: -280px;
                transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                width: 280px;
            }
            
            .sidebar.active {
                left: 0;
                box-shadow: 0 0 50px rgba(0, 0, 0, 0.5);
            }
            
            .container {
                padding: 1.5rem 1rem;
            }
            
            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
        }

        /* ANIMATIONS */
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
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>

    <!-- Premium OCP Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="/Projetstage2/gestion-equipements/image/image.png" alt="Logo OCP" class="sidebar-logo">
            <h2>GestionMaint</h2>
            <p>Système de Maintenance OCP</p>
        </div>
        
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
            <div class="user-name" title="<?= htmlspecialchars($user_name) ?>"><?= htmlspecialchars($user_name) ?></div>
        </div>
        
        <nav class="sidebar-nav" role="navigation" aria-label="Navigation Principale">
            <div class="nav-section">
                <div class="nav-section-title">Navigation Principale</div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/index.php" class="nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-home"></i></span>
                        <span>Tableau de bord</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/unites/list.php" class="nav-link <?= ($current_dir == 'unites') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-building"></i></span>
                        <span>Unités</span>
                        <span class="nav-badge"><?= $total_unites ?></span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/equipements/list.php" class="nav-link <?= ($current_dir == 'equipements') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-cogs"></i></span>
                        <span>Équipements</span>
                        <span class="nav-badge"><?= $total_equipements ?></span>
                    </a>
                </div>
            </div>
            
            <div class="nav-section">
                <div class="nav-section-title">Maintenance</div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/pieces/list.php" class="nav-link <?= ($current_dir == 'pieces') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-puzzle-piece"></i></span>
                        <span>Pièces de rechange</span>
                        <span class="nav-badge"><?= $total_pieces ?></span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/interventions/list.php" class="nav-link <?= ($current_dir == 'interventions') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-tools"></i></span>
                        <span>Interventions</span>
                        <span class="nav-badge"><?= $total_interventions ?></span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="/Projetstage2/gestion-equipements/besoins/list.php" class="nav-link <?= ($current_dir == 'besoins') ? 'active' : '' ?>">
                        <span class="nav-icon"><i class="fas fa-clipboard-list"></i></span>
                        <span>Besoins</span>
                        <span class="nav-badge"><?= $total_besoins ?></span>
                    </a>
                </div>
            </div>
            
            <div class="nav-section">
                <div class="nav-section-title">Utilisateur</div>
                <div class="nav-item">
                    <a href="/Projetstage2/logout.php" class="nav-link">
                        <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                        <span>Déconnexion</span>
                    </a>
                </div>
            </div>
        </nav>
        
        <div class="sidebar-footer">
            &copy; <?= date('Y') ?> GestionMaint OCP
        </div>
    </div>

    <button id="sidebarToggle" aria-label="Toggle Sidebar" title="Basculer le menu">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Premium Header -->
        <header class="header">
            <div class="page-title">
                <h1>Gestion des Unités et Familles</h1>
                <div class="breadcrumb">
                    <span>Accueil</span>
                    <i class="fas fa-chevron-right"></i>
                    <span>Unités & Familles</span>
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
                        case 'deleted': echo 'Unité supprimée avec succès !'; break;
                        case 'added': echo 'Unité ajoutée avec succès !'; break;
                        case 'famille_deleted': echo 'Famille supprimée avec succès !'; break;
                        case 'famille_added': echo 'Famille ajoutée avec succès !'; break;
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
                        case 'has_familles': echo 'Impossible de supprimer cette unité car elle contient des familles.'; break;
                        case 'db_error': echo 'Une erreur est survenue lors de l\'opération.'; break;
                        default: echo 'Une erreur est survenue.';
                    }
                    ?>
                    <button class="alert-close" onclick="closeAlert('errorAlert')">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Toolbar -->
            <div class="toolbar fade-in">
                <div class="search-container">
                    <i class="fas fa-search search-icon"></i>
                    <form method="GET" style="display: contents;">
                        <input type="text" name="search" class="search-input"
                               placeholder="Rechercher une unité..."
                               value="<?= htmlspecialchars($search) ?>">
                    </form>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn btn-primary" onclick="openModal('addUniteModal')">
                        <i class="fas fa-plus"></i>
                        Ajouter une unité
                    </button>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="switchTab('unites')">
                    <i class="fas fa-building"></i> Unités (<?= count($unites) ?>)
                </button>
                <button class="tab" onclick="switchTab('familles')">
                    <i class="fas fa-folder"></i> Familles (<?= count($familles) ?>)
                </button>
            </div>

            <!-- Unités Tab -->
            <div id="unites-tab" class="tab-content active">
                <div class="card fade-in">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-building"></i>
                            Liste des Unités
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($unites)): ?>
                            <div style="text-align: center; padding: 4rem; color: var(--text-secondary);">
                                <i class="fas fa-building" style="font-size: 5rem; margin-bottom: 1.5rem; opacity: 0.3; color: var(--primary-green);"></i>
                                <h3 style="font-size: 1.8rem; margin-bottom: 1rem; color: var(--text-primary);">Aucune unité trouvée</h3>
                                <p style="font-size: 1.1rem;">Commencez par ajouter votre première unité</p>
                            </div>
                        <?php else: ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom de l'unité</th>
                                        <th>Familles</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($unites as $unite): ?>
                                        <tr class="slide-in">
                                            <td><span class="badge badge-primary">#<?= $unite['id'] ?></span></td>
                                            <td><strong style="font-size: 1.1rem;"><?= htmlspecialchars($unite['nom']) ?></strong></td>
                                            <td><span class="badge badge-success"><?= $unite['familles_count'] ?> famille(s)</span></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="familles_par_unite.php?unite_id=<?= $unite['id'] ?>" class="btn btn-manage btn-sm">
                                                        <i class="fas fa-folder"></i> Gérer les familles
                                                    </a>
                                                    <a href="edit.php?id=<?= $unite['id'] ?>" class="btn btn-edit btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="list.php?delete_id=<?= $unite['id'] ?>"
                                                        class="btn btn-delete btn-sm"
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette unité ?')">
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
            </div>

            <!-- Familles Tab -->
            <div id="familles-tab" class="tab-content">
                <div class="card fade-in">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-folder"></i>
                            Liste des Familles
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($familles)): ?>
                            <div style="text-align: center; padding: 4rem; color: var(--text-secondary);">
                                <i class="fas fa-folder" style="font-size: 5rem; margin-bottom: 1.5rem; opacity: 0.3; color: var(--primary-green);"></i>
                                <h3 style="font-size: 1.8rem; margin-bottom: 1rem; color: var(--text-primary);">Aucune famille trouvée</h3>
                                <p style="font-size: 1.1rem;">Commencez par ajouter votre première famille</p>
                            </div>
                        <?php else: ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom de la famille</th>
                                        <th>Unité</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($familles as $famille): ?>
                                        <tr class="slide-in">
                                            <td><span class="badge badge-primary">#<?= $famille['id'] ?></span></td>
                                            <td><strong style="font-size: 1.1rem;"><?= htmlspecialchars($famille['nom']) ?></strong></td>
                                            <td><span class="badge badge-success"><?= htmlspecialchars($famille['unite_nom']) ?></span></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="../familles/edit.php?id=<?= $famille['id'] ?>" class="btn btn-edit btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="list.php?delete_famille_id=<?= $famille['id'] ?>"
                                                        class="btn btn-delete btn-sm"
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
            </div>
        </div>
    </div>

    <!-- Modal Ajouter Unité -->
    <div id="addUniteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Ajouter une nouvelle unité</h3>
                <button class="close" onclick="closeModal('addUniteModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nom de l'unité</label>
                    <input type="text" name="nom_unite" class="form-control" required
                           placeholder="Ex: Unité de Production A">
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeModal('addUniteModal')" style="background: var(--text-secondary); color: white;">Annuler</button>
                    <button type="submit" name="add_unite" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ajouter Famille -->
    <div id="addFamilleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Ajouter une nouvelle famille</h3>
                <button class="close" onclick="closeModal('addFamilleModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Unité</label>
                    <select name="unite_id" class="form-control" required>
                        <option value="">Sélectionner une unité</option>
                        <?php foreach ($unites as $unite): ?>
                            <option value="<?= $unite['id'] ?>"><?= htmlspecialchars($unite['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nom de la famille</label>
                    <input type="text" name="nom_famille" class="form-control" required
                           placeholder="Ex: Moteurs électriques">
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeModal('addFamilleModal')" style="background: var(--text-secondary); color: white;">Annuler</button>
                    <button type="submit" name="add_famille" class="btn btn-success">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            
            // Load state from localStorage
            if(localStorage.getItem('sidebar-collapsed') === 'true') {
                sidebar.classList.add('collapsed');
            }
            
            // Toggle functionality
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                const collapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebar-collapsed', collapsed);
                
                // Add rotation animation to toggle button
                toggleBtn.style.transform = collapsed ? 'scale(1.1) rotate(90deg)' : 'scale(1.1) rotate(0deg)';
                setTimeout(() => {
                    toggleBtn.style.transform = '';
                }, 300);
            });
            
            // Mobile responsive toggle
            function handleResize() {
                if(window.innerWidth <= 768) {
                    sidebar.classList.remove('collapsed');
                    toggleBtn.addEventListener('click', handleMobileToggle);
                } else {
                    sidebar.classList.remove('active');
                    toggleBtn.removeEventListener('click', handleMobileToggle);
                }
            }
            
            function handleMobileToggle(e) {
                e.stopPropagation();
                sidebar.classList.toggle('active');
            }
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', (e) => {
                if(window.innerWidth <= 768 && 
                   !sidebar.contains(e.target) && 
                   !toggleBtn.contains(e.target) && 
                   sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                }
            });
            
            // Handle window resize
            window.addEventListener('resize', handleResize);
            handleResize(); // Initial call
            
            // Add smooth hover effects to nav links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(8px) scale(1.02)';
                });
                
                link.addEventListener('mouseleave', function() {
                    if(!this.classList.contains('active')) {
                        this.style.transform = '';
                    }
                });
            });
            
            // Add pulse animation to badges
            const badges = document.querySelectorAll('.nav-badge');
            badges.forEach(badge => {
                setInterval(() => {
                    badge.style.transform = 'scale(1.1)';
                    setTimeout(() => {
                        badge.style.transform = 'scale(1)';
                    }, 200);
                }, 3000);
            });
        });

        // Gestion des onglets
        function switchTab(tabName) {
            // Masquer tous les contenus d'onglets
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activer l'onglet et le contenu sélectionnés
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        // Gestion des modals
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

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

        // Fermer les modals en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        });

        // Animation d'apparition des éléments
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
