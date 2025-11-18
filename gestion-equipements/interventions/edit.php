<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$intervention = null;
$equipements = [];
$errors = [];

// Fetch all equipements for the dropdown
try {
  $stmtEquipements = $pdo->query("SELECT id, nom FROM equipements ORDER BY nom ASC");
  $equipements = $stmtEquipements->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $errors[] = "Erreur lors du chargement des équipements : " . $e->getMessage();
}

// Check if an ID is provided for editing
if (isset($_GET['id'])) {
  $id = intval($_GET['id']);
  if ($id <= 0) {
      header("Location: list.php?error=no_id");
      exit;
  }
  
  try {
      $stmt = $pdo->prepare("SELECT id, date, type, description, equipement_id FROM interventions WHERE id = ?");
      $stmt->execute([$id]);
      $intervention = $stmt->fetch(PDO::FETCH_ASSOC);
      
      if (!$intervention) {
          header("Location: list.php?error=not_found");
          exit;
      }
  } catch (PDOException $e) {
      header("Location: list.php?error=db_error");
      exit;
  }
} else {
  header("Location: list.php?error=no_id");
  exit;
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = intval($_POST['id']);
  $equipement_id = intval($_POST['equipement_id']);
  $date = trim($_POST['date']);
  $type = trim($_POST['type']);
  $description = trim($_POST['description']);
  
  // Basic validation
  if ($equipement_id <= 0) {
      $errors[] = "Veuillez sélectionner un équipement.";
  }
  if (empty($date)) {
      $errors[] = "La date de l'intervention est requise.";
  }
  if (empty($type)) {
      $errors[] = "Le type d'intervention est requis.";
  }
  if (empty($description)) {
      $errors[] = "La description de l'intervention est requise.";
  }
  
  if (empty($errors)) {
      try {
          $stmtUpdate = $pdo->prepare("UPDATE interventions SET equipement_id = ?, date = ?, type = ?, description = ? WHERE id = ?");
          $stmtUpdate->execute([$equipement_id, $date, $type, $description, $id]);
          
          header("Location: list.php?success=updated");
          exit;
      } catch (PDOException $e) {
          $errors[] = "Erreur lors de la mise à jour de l'intervention : " . $e->getMessage();
      }
  }
  
  // If there are errors, re-populate the $intervention variable with POST data to keep form values
  $intervention = [
      'id' => $id,
      'equipement_id' => $equipement_id,
      'date' => $date,
      'type' => $type,
      'description' => $description
  ];
}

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
    <title>Modifier une Intervention - GestionMaint OCP</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* OCP Premium Green Theme - Matching Previous Pages */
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

        /* FORM CONTAINER - MATCHING TABLE STYLE */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .form-container:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .form-header {
            background: var(--gradient-primary);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-body {
            padding: 2.5rem;
        }

        /* ALERTS - MATCHING TABLE STYLE */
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

        .alert-error {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            border-color: rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .alert-error ul {
            margin: 0;
            padding-left: 1rem;
        }

        .alert-error li {
            margin-bottom: 0.25rem;
        }

        /* FORM GROUPS - MATCHING TABLE STYLE */
        .form-group {
            margin-bottom: 2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .required {
            color: #ef4444;
        }

        .form-control {
            width: 100%;
            padding: 1.25rem 1.5rem;
            border: 2px solid var(--border-light);
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            background: white;
            color: var(--text-primary);
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1);
        }

        .form-control::placeholder {
            color: var(--text-light);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        select.form-control {
            cursor: pointer;
        }

        /* BUTTONS - MATCHING TABLE STYLE */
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

        .btn-secondary {
            background: rgba(255, 255, 255, 0.95);
            color: var(--primary-green);
            border: 2px solid rgba(0, 200, 81, 0.2);
            box-shadow: var(--shadow-sm);
        }

        .btn-secondary:hover {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .form-actions {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid var(--border-light);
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
            
            .form-container {
                margin: 1rem 0;
            }
            
            .form-body {
                padding: 1.5rem;
            }
            
            .page-title h1 {
                font-size: 2rem;
            }
            
            .form-actions {
                flex-direction: column;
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
                        <i class="fas fa-edit" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <div>
                        <h1>Modifier une Intervention</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="/Projetstage2/gestion-equipements/interventions/list.php">Interventions</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Modifier</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <div class="form-container fade-in">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-edit"></i>
                        Modifier l'Intervention
                    </h2>
                </div>
                
                <div class="form-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error slide-in">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Erreurs de validation :</strong>
                                <ul>
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= htmlspecialchars($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="edit.php?id=<?= htmlspecialchars($intervention['id']) ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($intervention['id']) ?>">
                        
                        <div class="form-group slide-in" style="animation-delay: 0.1s;">
                            <label for="equipement_id">
                                <i class="fas fa-cogs"></i>
                                Équipement <span class="required">*</span>
                            </label>
                            <select id="equipement_id" name="equipement_id" class="form-control" required>
                                <option value="">-- Sélectionnez un équipement --</option>
                                <?php foreach ($equipements as $e): ?>
                                    <option value="<?= $e['id'] ?>" <?= ($intervention['equipement_id'] == $e['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.2s;">
                            <label for="date">
                                <i class="fas fa-calendar-alt"></i>
                                Date d'intervention <span class="required">*</span>
                            </label>
                            <input type="date" id="date" name="date" class="form-control" 
                                   value="<?= htmlspecialchars($intervention['date']) ?>" required>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.3s;">
                            <label for="type">
                                <i class="fas fa-wrench"></i>
                                Type d'intervention <span class="required">*</span>
                            </label>
                            <select id="type" name="type" class="form-control" required>
                                <option value="Révision" <?= ($intervention['type'] == 'Révision') ? 'selected' : '' ?>>Révision</option>
                                <option value="Panne" <?= ($intervention['type'] == 'Panne') ? 'selected' : '' ?>>Panne</option>
                                <option value="Maintenance préventive" <?= ($intervention['type'] == 'Maintenance préventive') ? 'selected' : '' ?>>Maintenance préventive</option>
                                <option value="Maintenance corrective" <?= ($intervention['type'] == 'Maintenance corrective') ? 'selected' : '' ?>>Maintenance corrective</option>
                                <option value="Réparation" <?= ($intervention['type'] == 'Réparation') ? 'selected' : '' ?>>Réparation</option>
                                <option value="Autre" <?= ($intervention['type'] == 'Autre') ? 'selected' : '' ?>>Autre</option>
                            </select>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.4s;">
                            <label for="description">
                                <i class="fas fa-align-left"></i>
                                Description de l'intervention <span class="required">*</span>
                            </label>
                            <textarea id="description" name="description" class="form-control" 
                                      placeholder="Décrivez l'intervention effectuée, les problèmes rencontrés, les solutions appliquées..." required><?= htmlspecialchars($intervention['description']) ?></textarea>
                        </div>

                        <div class="form-actions slide-in" style="animation-delay: 0.5s;">
                            <a href="list.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Annuler
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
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

            // Form validation enhancement
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.hasAttribute('required') && !this.value.trim()) {
                        this.style.borderColor = '#ef4444';
                    } else {
                        this.style.borderColor = 'rgba(0, 200, 81, 0.2)';
                    }
                });
                
                input.addEventListener('input', function() {
                    if (this.style.borderColor === 'rgb(239, 68, 68)') {
                        this.style.borderColor = 'rgba(0, 200, 81, 0.2)';
                    }
                });
            });

            // Auto-hide error messages
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 8000);
            });
        });
    </script>
</body>
</html>
