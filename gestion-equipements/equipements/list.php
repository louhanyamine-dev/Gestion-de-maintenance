<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Suppression d'un équipement si demandé
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $stmtDel = $pdo->prepare("DELETE FROM equipements WHERE id = ?");
        $stmtDel->execute([$delete_id]);
        header("Location: list.php?success=deleted");
        exit;
    } catch (PDOException $e) {
        header("Location: list.php?error=db_error");
        exit;
    }
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$searchParams = [];
if (!empty($search)) {
    $searchCondition = "WHERE e.nom LIKE ? OR e.description LIKE ? OR e.marque LIKE ? OR e.type LIKE ?";
    $searchParams = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

// Count total records
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM equipements e $searchCondition");
$countStmt->execute($searchParams);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Récupérer tous les équipements avec leurs unités et familles associées (jointure)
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
    <title>Liste des Équipements - GestionMaint OCP</title>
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
            gap: 1rem;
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

        .breadcrumb a {
            color: var(--primary-green);
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .breadcrumb a:hover {
            color: var(--dark-green);
            text-shadow: 0 0 5px rgba(0, 200, 81, 0.3);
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

        .btn-sm {
            padding: 0.6rem 1.2rem;
            font-size: 0.85rem;
        }

        /* TABLE STYLES */
        .table-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .table-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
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
            vertical-align: middle;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.05), rgba(0, 200, 81, 0.02));
            transform: scale(1.01);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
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

        .btn-edit:hover,
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        .pagination a, .pagination span {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .pagination a {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-green);
            border-color: rgba(0, 200, 81, 0.2);
            box-shadow: var(--shadow-sm);
        }

        .pagination a:hover {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .pagination .current {
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-md);
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 5rem;
            color: var(--primary-green);
            margin-bottom: 1.5rem;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1.8rem;
            color: var(--text-primary);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .empty-state p {
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        /* STATS FOOTER */
        .stats-footer {
            text-align: center;
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            color: var(--text-secondary);
            font-weight: 500;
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
            
            .search-container {
                max-width: 100%;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            .table {
                min-width: 800px;
            }
            
            .action-buttons {
                flex-wrap: wrap;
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
            <div class="header-content">
                <div class="page-title">
                    <div style="width: 4rem; height: 4rem; background: var(--gradient-primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                        <i class="fas fa-cogs" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <div>
                        <h1>Équipements</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Équipements</span>
                        </div>
                    </div>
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
                        case 'deleted': echo 'Équipement supprimé avec succès !'; break;
                        case 'added': echo 'Équipement ajouté avec succès !'; break;
                        case 'updated': echo 'Équipement modifié avec succès !'; break;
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
                               placeholder="Rechercher un équipement..."
                               value="<?= htmlspecialchars($search) ?>">
                        <?php if (isset($_GET['page'])): ?>
                            <input type="hidden" name="page" value="<?= $_GET['page'] ?>">
                        <?php endif; ?>
                    </form>
                </div>
                
                <a href="add.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Ajouter un équipement
                </a>
            </div>

            <!-- Table -->
            <div class="table-container fade-in">
                <?php if (empty($equipements)): ?>
                    <div class="empty-state">
                        <i class="fas fa-cogs"></i>
                        <h3>Aucun équipement trouvé</h3>
                        <p>
                            <?php if (!empty($search)): ?>
                                Aucun résultat pour "<?= htmlspecialchars($search) ?>"
                            <?php else: ?>
                                Commencez par ajouter votre premier équipement
                            <?php endif; ?>
                        </p>
                        <?php if (empty($search)): ?>
                            <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">
                                <i class="fas fa-plus"></i>
                                Ajouter un équipement
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-tag"></i> Nom</th>
                                <th><i class="fas fa-info-circle"></i> Description</th>
                                <th><i class="fas fa-industry"></i> Marque</th>
                                <th><i class="fas fa-cube"></i> Type</th>
                                <th><i class="fas fa-building"></i> Unité</th>
                                <th><i class="fas fa-folder"></i> Famille</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipements as $e): ?>
                                <tr class="slide-in">
                                    <td><span class="badge badge-primary">#<?= htmlspecialchars($e['id']) ?></span></td>
                                    <td><strong style="font-size: 1.1rem;"><?= htmlspecialchars($e['nom']) ?></strong></td>
                                    <td><?= htmlspecialchars($e['description'] ?: 'N/A') ?></td>
                                    <td><?= htmlspecialchars($e['marque'] ?: 'N/A') ?></td>
                                    <td><?= htmlspecialchars($e['type'] ?: 'N/A') ?></td>
                                    <td>
                                        <?php if ($e['unite_nom']): ?>
                                            <span class="badge badge-success"><?= htmlspecialchars($e['unite_nom']) ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($e['famille_nom']): ?>
                                            <span class="badge badge-success"><?= htmlspecialchars($e['famille_nom']) ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit.php?id=<?= $e['id'] ?>" class="btn btn-edit btn-sm" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="list.php?delete_id=<?= $e['id'] ?>"
                                               class="btn btn-delete btn-sm" title="Supprimer"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet équipement ?')">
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

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination fade-in">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Stats Footer -->
            <div class="stats-footer fade-in">
                <p>
                    <strong>Affichage de <?= count($equipements) ?> équipement(s) sur <?= $totalRecords ?> au total</strong>
                    <?php if (!empty($search)): ?>
                        - Recherche: "<em><?= htmlspecialchars($search) ?></em>"
                    <?php endif; ?>
                </p>
            </div>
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

        // Auto-submit search form
        document.querySelector('.search-input').addEventListener('input', function() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });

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

        // Animation d'apparition des éléments
        document.addEventListener('DOMContentLoaded', function() {
            // Add stagger animation to table rows
            const rows = document.querySelectorAll('.table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
