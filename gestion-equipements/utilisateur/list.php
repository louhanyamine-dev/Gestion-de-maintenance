<?php
session_start();
// Le chemin d'accès au fichier de configuration de la base de données
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php'; // Assurez-vous d'avoir l'authentification

// --- Logique PHP ---
try {
    // Récupérer tous les utilisateurs, les plus récents en premier
    $stmt = $pdo->query("SELECT id, nom, email, role FROM utilisateurs ORDER BY id DESC");
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // En cas d'erreur de connexion, afficher un message clair
    die("Erreur de base de données : " . $e->getMessage());
}

// Obtenir les comptes pour la barre latérale
try {
    $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
    $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
    $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
    $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
    $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
    $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
    $total_utilisateurs = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_unites = $total_familles = $total_equipements = 0;
    $total_pieces = $total_interventions = $total_besoins = $total_utilisateurs = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';

// Variables pour la page
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = 'utilisateurs';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - GestionMaint</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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

        .page-title .page-title-icon {
            font-size: 2.5rem;
            color: var(--primary-green);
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

        /* BUTTONS */
        .btn {
            text-decoration: none;
            color: #fff;
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-add {
            background: var(--gradient-primary);
            box-shadow: var(--shadow-md);
        }

        .btn-add:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-edit {
            background: linear-gradient(135deg, #ffc107, #e0a800);
            color: var(--text-primary);
            padding: 0.75rem 1.25rem;
            font-size: 0.875rem;
        }

        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 193, 7, 0.4);
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            padding: 0.75rem 1.25rem;
            font-size: 0.875rem;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.4);
        }

        /* TABLE CONTAINER */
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

        .table-wrapper {
            overflow-x: auto;
        }

        /* TABLE */
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        thead {
            background: var(--gradient-primary);
        }

        th {
            padding: 1.5rem 2rem;
            font-size: 0.875rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        tbody tr {
            border-bottom: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        tbody tr:last-child {
            border-bottom: none;
        }

        tbody tr:hover {
            background: linear-gradient(135deg, rgba(0, 200, 81, 0.05), rgba(0, 200, 81, 0.02));
            transform: translateX(5px);
        }

        td {
            padding: 1.5rem 2rem;
            vertical-align: middle;
            color: var(--text-secondary);
            font-weight: 500;
        }

        td:first-child {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.1rem;
        }

        .actions-cell {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        /* ROLE BADGES */
        .role-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-admin {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.15), rgba(220, 53, 69, 0.1));
            color: #dc3545;
            border: 2px solid rgba(220, 53, 69, 0.3);
        }

        .role-user {
            background: linear-gradient(135deg, rgba(108, 117, 125, 0.15), rgba(108, 117, 125, 0.1));
            color: #6c757d;
            border: 2px solid rgba(108, 117, 125, 0.3);
        }

        /* EMPTY STATE */
        .empty-row td {
            text-align: center;
            padding: 4rem;
            color: var(--text-light);
            font-size: 1.2rem;
            font-weight: 600;
        }

        /* ANIMATIONS */
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .slide-in { animation: slideIn 0.6s ease-out forwards; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .main-content { margin-left: 0; }
            .container { padding: 2rem 1.5rem; }
        }

        @media (max-width: 768px) {
            .page-title h1 { font-size: 2rem; }
            .header-content { flex-direction: column; gap: 1rem; align-items: flex-start; }
            .actions-cell { flex-direction: column; gap: 0.5rem; }
            th, td { padding: 1rem; }
        }
    </style>
</head>
<body>
    <!-- Inclusion de votre sidebar existante -->
    <?php include '../includes/sidebar.php'; ?>

    <button id="sidebarToggle" aria-label="Toggle Sidebar">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <div class="page-title-icon">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <div>
                        <h1>Gestion des Utilisateurs</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Utilisateurs</span>
                        </div>
                    </div>
                </div>
                <a href="add.php" class="btn btn-add">
                    <i class="fas fa-plus"></i>
                    Ajouter un utilisateur
                </a>
            </div>
        </header>

        <!-- Content -->
        <div class="container">
            <div class="table-container fade-in">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-user"></i> Nom</th>
                                <th><i class="fas fa-envelope"></i> Email</th>
                                <th><i class="fas fa-user-tag"></i> Rôle</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($utilisateurs)): ?>
                                <tr class="empty-row">
                                    <td colspan="5">
                                        <i class="fas fa-users" style="font-size: 3rem; color: var(--text-light); margin-bottom: 1rem; display: block;"></i>
                                        Aucun utilisateur trouvé.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($utilisateurs as $index => $user): ?>
                                    <tr class="slide-in" style="animation-delay: <?= $index * 0.1 ?>s;">
                                        <td>#<?= htmlspecialchars($user['id']) ?></td>
                                        <td><strong><?= htmlspecialchars($user['nom']) ?></strong></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <?php if (strtolower($user['role']) == 'admin'): ?>
                                                <span class="role-badge role-admin">
                                                    <i class="fas fa-crown"></i> Administrateur
                                                </span>
                                            <?php else: ?>
                                                <span class="role-badge role-user">
                                                    <i class="fas fa-user"></i> Utilisateur
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="actions-cell">
                                            <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-edit">
                                                <i class="fas fa-pencil-alt"></i> Modifier
                                            </a>
                                            <a href="delete.php?id=<?= $user['id'] ?>" class="btn btn-delete" 
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                                                <i class="fas fa-trash-alt"></i> Supprimer
                                            </a>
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
        // Script pour la sidebar (identique au premier fichier)
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        
        if(localStorage.getItem('sidebar-collapsed') === 'true'){
            sidebar.classList.add('collapsed');
        }
        
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
        });

        // Animation au scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.slide-in').forEach(el => {
            observer.observe(el);
        });

        // Auto-masquage des messages d'erreur
        document.addEventListener('DOMContentLoaded', function() {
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
