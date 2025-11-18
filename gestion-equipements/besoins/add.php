<?php
// Démarrer la session avant toute sortie
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php'; // Assurez-vous que l'authentification est requise

$errors = [];

// Obtenir les comptes pour la barre latérale
try {
  $total_unites = $pdo->query("SELECT COUNT(*) FROM unites")->fetchColumn() ?: 0;
  $total_familles = $pdo->query("SELECT COUNT(*) FROM familles")->fetchColumn() ?: 0;
  $total_equipements = $pdo->query("SELECT COUNT(*) FROM equipements")->fetchColumn() ?: 0;
  $total_pieces = $pdo->query("SELECT COUNT(*) FROM pieces_rechange")->fetchColumn() ?: 0;
  $total_interventions = $pdo->query("SELECT COUNT(*) FROM interventions")->fetchColumn() ?: 0;
  $total_besoins = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
} catch (PDOException $e) {
  // En cas d'erreur, initialiser les comptes à 0
  $total_unites = $total_familles = $total_equipements = 0;
  $total_pieces = $total_interventions = $total_besoins = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';

// Récupérer les pièces de rechange pour la liste déroulante
$stmtPieces = $pdo->query("SELECT id, nom FROM pieces_rechange ORDER BY nom ASC");
$pieces = $stmtPieces->fetchAll(PDO::FETCH_ASSOC);

// Initialiser les données du formulaire pour le formulaire "sticky"
$formData = [
    'piece_id' => $_POST['piece_id'] ?? '',
    'quantite_demandee' => $_POST['quantite_demandee'] ?? 1,
    'date_demande' => $_POST['date_demande'] ?? date('Y-m-d'),
    'commentaire' => $_POST['commentaire'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer et nettoyer les données du formulaire
    $piece_id = trim($formData['piece_id']);
    $quantite_demandee = intval($formData['quantite_demandee']);
    $date_demande = trim($formData['date_demande']);
    $commentaire = trim($formData['commentaire']);

    // Validation
    if (empty($piece_id)) {
        $errors[] = "La pièce demandée est obligatoire.";
    } else {
        $stmtCheckPiece = $pdo->prepare("SELECT COUNT(*) FROM pieces_rechange WHERE id = ?");
        $stmtCheckPiece->execute([$piece_id]);
        if ($stmtCheckPiece->fetchColumn() == 0) {
            $errors[] = "La pièce sélectionnée n'est pas valide.";
        }
    }

    if ($quantite_demandee <= 0) {
        $errors[] = "La quantité demandée doit être un nombre positif.";
    }

    if (empty($date_demande)) {
        $errors[] = "La date de demande est obligatoire.";
    }

    if (empty($errors)) {
        try {
            // CORRECTION ICI : la colonne 'statut' a été retirée de la requête
            $stmt = $pdo->prepare("INSERT INTO besoins (piece_id, quantite_demandee, date_demande, commentaire) VALUES (?, ?, ?, ?)");
            $stmt->execute([$piece_id, $quantite_demandee, $date_demande, $commentaire]);
            
            header("Location: list.php?success=added");
            exit;
        } catch (PDOException $e) {
            // L'erreur SQL n'apparaîtra plus
            $errors[] = "Erreur lors de l'ajout du besoin : " . $e->getMessage();
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Besoin - GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Thème OCP Premium Green - Identique aux autres pages */
        :root {
            --primary-green: #00C851;
            --dark-green: #00A644;
            --light-green: #4CAF50;
            --accent-green: #2E7D32;
            --gradient-primary: linear-gradient(135deg, #00C851 0%, #00A644 50%, #2E7D32 100%);
            --text-primary: #1A1A1A;
            --text-secondary: #4A5568;
            --bg-primary: #F7FAFC;
            --card-bg: #FFFFFF;
            --border-light: #E2E8F0;
            --shadow-sm: 0 4px 6px rgba(0, 200, 81, 0.07);
            --shadow-md: 0 10px 25px rgba(0, 200, 81, 0.15);
            --shadow-lg: 0 20px 40px rgba(0, 200, 81, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 25%, #f0fdf4 50%, #ecfdf5 75%, #f7fee7 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Styles de la Sidebar (collez les styles complets de la sidebar ici) */
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1a1a1a; color: #e5e7eb; display: flex; flex-direction: column; box-shadow: var(--shadow-xl); z-index: 9999; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); border-right: 3px solid transparent; border-image: var(--gradient-primary) 1; }
        .sidebar.collapsed { width: 80px; }
        .sidebar-header { padding: 2rem 1.5rem; text-align: center; border-bottom: 2px solid #374151; background: #111111; }
        /* ... etc. Collez tous les styles de la sidebar ici pour la cohérence ... */
        .user-info { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.5rem; background: linear-gradient(135deg, #1B5E20 0%, #2E7D32 100%); border-radius: 16px; margin: 1rem 1.5rem; }
        .user-avatar { width: 45px; height: 45px; background: var(--gradient-primary); border-radius: 50%; color: white; font-weight: 800; display: flex; justify-content: center; align-items: center; font-size: 1.3rem; }
        .user-name { flex-grow: 1; font-weight: 700; font-size: 1.1rem; color: white; }
        .sidebar.collapsed .user-name { display: none; }
        .nav-link { display: flex; align-items: center; padding: 1rem 1.2rem; color: #e5e7eb; border-radius: 16px; font-weight: 600; text-decoration: none; transition: all 0.3s ease; }
        .nav-link.active, .nav-link:hover { background: var(--gradient-primary); color: white; }
        .nav-icon { width: 28px; font-size: 1.3rem; margin-right: 1.2rem; }
        .nav-badge { margin-left: auto; background: #ef4444; color: white; font-size: 0.8rem; padding: 0.3rem 0.8rem; border-radius: 20px; }
        #sidebarToggle { position: fixed; top: 20px; left: 292px; background: var(--gradient-primary); border: none; color: white; font-size: 1.3rem; padding: 12px 15px; border-radius: 12px; cursor: pointer; z-index: 10000; transition: all 0.4s ease; }
        .sidebar.collapsed + #sidebarToggle { left: 92px; }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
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

        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1600px; margin: 0 auto; }
        .page-title { display: flex; align-items: center; gap: 1rem; }
        .page-title .page-title-icon { font-size: 2.5rem; color: var(--primary-green); }
        .page-title h1 { font-size: 2.8rem; font-weight: 900; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 0.5rem; }
        .breadcrumb { display: flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); font-size: 1rem; font-weight: 500; }
        .breadcrumb a { color: var(--primary-green); text-decoration: none; font-weight: 600; }
        .breadcrumb a:hover { color: var(--dark-green); }
        .container { max-width: 1200px; margin: 0 auto; padding: 3rem 2rem; }

        /* FORM CONTAINER */
        .form-container { background: var(--card-bg); border-radius: 24px; box-shadow: var(--shadow-md); margin-bottom: 2rem; border: 1px solid var(--border-light); }
        .form-header { background: var(--gradient-primary); color: white; padding: 2rem; text-align: center; border-radius: 24px 24px 0 0; }
        .form-title { font-size: 2rem; font-weight: 700; margin: 0; text-transform: uppercase; }
        .form-body { padding: 2.5rem; }
        .alert { padding: 1.5rem 2rem; border-radius: 16px; margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem; font-weight: 600; }
        .alert-error { background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05)); border: 2px solid rgba(231, 76, 60, 0.3); color: #e74c3c; }
        .alert-error ul { margin: 0; padding-left: 1rem; }
        
        /* FORM GROUPS */
        .form-group { margin-bottom: 2rem; }
        .form-group label { display: block; margin-bottom: 0.75rem; font-weight: 700; color: var(--text-primary); font-size: 1rem; text-transform: uppercase; }
        .required { color: #ef4444; }
        .form-control { width: 100%; padding: 1.25rem 1.5rem; border: 2px solid var(--border-light); border-radius: 12px; font-size: 1rem; font-weight: 500; background: white; color: var(--text-primary); transition: all 0.3s ease; }
        .form-control:focus { outline: none; border-color: var(--primary-green); box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1); }
        textarea.form-control { resize: vertical; min-height: 120px; }
        
        /* BUTTONS & ACTIONS */
        .btn { padding: 1rem 2rem; border: none; border-radius: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.75rem; cursor: pointer; transition: all 0.3s ease; font-size: 1rem; text-transform: uppercase; }
        .btn-primary { background: var(--gradient-primary); color: white; box-shadow: var(--shadow-md); }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
        .btn-secondary { background: #F7FAFC; color: var(--primary-green); border: 2px solid var(--border-light); }
        .btn-secondary:hover { background: var(--primary-green); color: white; }
        .form-actions { display: flex; gap: 1.5rem; justify-content: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--border-light); }
        
        /* ANIMATIONS & RESPONSIVE */
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .slide-in { animation: slideIn 0.6s ease-out forwards; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
        @media (max-width: 1024px) { .main-content { margin-left: 0; } #sidebarToggle { left: 20px; } }
        @media (max-width: 768px) { .sidebar { left: -280px; } .sidebar.active { left: 0; } .form-actions { flex-direction: column; } }
    </style>
</head>
<body>
    <!-- Inclusion de la Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <button id="sidebarToggle" aria-label="Toggle Sidebar">
      <i class="fas fa-bars"></i>
    </button>

    <!-- Contenu Principal -->
    <div class="main-content">
        <!-- En-tête -->
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <div class="page-title-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div>
                        <h1>Nouvelle Demande</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="/Projetstage2/gestion-equipements/besoins/list.php">Besoins</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Ajouter</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Contenu de la page -->
        <div class="container">
            <div class="form-container fade-in">
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-plus-circle"></i>
                        Créer une demande de pièce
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

                    <form method="post" action="">
                        <div class="form-group slide-in" style="animation-delay: 0.1s;">
                            <label for="piece_id">
                                <i class="fas fa-puzzle-piece"></i>
                                Pièce demandée <span class="required">*</span>
                            </label>
                            <select id="piece_id" name="piece_id" class="form-control" required>
                                <option value="">-- Sélectionnez une pièce --</option>
                                <?php foreach ($pieces as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($formData['piece_id'] == $p['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group slide-in" style="animation-delay: 0.2s;">
                            <label for="quantite_demandee">
                                <i class="fas fa-sort-numeric-up"></i>
                                Quantité demandée <span class="required">*</span>
                            </label>
                            <input type="number" id="quantite_demandee" name="quantite_demandee" class="form-control" value="<?= htmlspecialchars($formData['quantite_demandee']) ?>" min="1" required>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.3s;">
                            <label for="date_demande">
                                <i class="fas fa-calendar-alt"></i>
                                Date de demande <span class="required">*</span>
                            </label>
                            <input type="date" id="date_demande" name="date_demande" class="form-control" value="<?= htmlspecialchars($formData['date_demande']) ?>" required>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.4s;">
                            <label for="commentaire">
                                <i class="fas fa-comment-dots"></i>
                                Commentaire
                            </label>
                            <textarea id="commentaire" name="commentaire" class="form-control" rows="4" placeholder="Ajoutez une justification, une priorité ou d'autres détails..."><?= htmlspecialchars($formData['commentaire']) ?></textarea>
                        </div>
                        
                        <div class="form-actions slide-in" style="animation-delay: 0.5s;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Soumettre la demande
                            </button>
                            <a href="list.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Script pour la sidebar et les alertes (identique)
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            
            if (toggleBtn) {
                if(localStorage.getItem('sidebar-collapsed') === 'true'){
                    if (sidebar) sidebar.classList.add('collapsed');
                }
                
                toggleBtn.addEventListener('click', () => {
                    if (sidebar) {
                        sidebar.classList.toggle('collapsed');
                        localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
                    }
                });
            }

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