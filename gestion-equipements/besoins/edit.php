<?php
// Démarrer la session avant toute sortie
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php'; // S'assurer que l'utilisateur est authentifié

$errors = [];
$formData = []; // Pour le sticky form

// --- LOGIQUE PHP DE LA PAGE ---

// Obtenir les comptes pour la barre latérale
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

// Charger toutes les pièces pour le menu déroulant
try {
  $stmtPieces = $pdo->query("SELECT id, nom FROM pieces_rechange ORDER BY nom ASC");
  $pieces = $stmtPieces->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $errors[] = "Erreur lors du chargement des pièces : " . $e->getMessage();
}

// Vérifier si un ID est fourni et charger les données du besoin
if (isset($_GET['id'])) {
  $id = intval($_GET['id']);
  if ($id <= 0) {
      header("Location: list.php?error=invalid_id");
      exit;
  }
  try {
      // Charger les données initiales du besoin
      $stmt = $pdo->prepare("SELECT id, piece_id, quantite_demandee, date_demande, commentaire FROM besoins WHERE id = ?");
      $stmt->execute([$id]);
      $formData = $stmt->fetch(PDO::FETCH_ASSOC);
      if (!$formData) {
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

// Gérer la soumission du formulaire de mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = intval($_POST['id']);
  $piece_id = trim($_POST['piece_id']);
  $quantite_demandee = intval($_POST['quantite_demandee']);
  $commentaire = trim($_POST['commentaire']);
  $date_demande = trim($_POST['date_demande']); // Permettre la modification de la date

  // Mettre à jour formData avec les nouvelles données soumises pour le sticky form
  $formData['piece_id'] = $piece_id;
  $formData['quantite_demandee'] = $quantite_demandee;
  $formData['commentaire'] = $commentaire;
  $formData['date_demande'] = $date_demande;

  // Validation
  if (empty($piece_id)) {
      $errors[] = "La pièce de rechange est obligatoire.";
  }
  if ($quantite_demandee <= 0) {
      $errors[] = "La quantité demandée doit être un nombre positif.";
  }
  if (empty($date_demande)) {
      $errors[] = "La date de la demande est obligatoire.";
  }
  
  if (empty($errors)) {
      try {
          $stmtUpdate = $pdo->prepare("UPDATE besoins SET piece_id = ?, quantite_demandee = ?, commentaire = ?, date_demande = ? WHERE id = ?");
          $stmtUpdate->execute([$piece_id, $quantite_demandee, $commentaire, $date_demande, $id]);
          header("Location: list.php?success=updated");
          exit;
      } catch (PDOException $e) {
          $errors[] = "Erreur lors de la mise à jour du besoin : " . $e->getMessage();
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
    <title>Modifier un Besoin - GestionMaint</title>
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

        /* Styles de la Sidebar (collez les styles complets ici si vous n'utilisez pas d'include) */
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1a1a1a; color: #e5e7eb; display: flex; flex-direction: column; box-shadow: var(--shadow-xl); z-index: 9999; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); border-right: 3px solid transparent; border-image: var(--gradient-primary) 1; }
        .sidebar.collapsed { width: 80px; }
        /* ... etc ... */
        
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
                        <i class="fas fa-edit"></i>
                    </div>
                    <div>
                        <h1>Modifier la Demande</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="list.php">Besoins</a>
                            <i class="fas fa-chevron-right"></i>
                            <span>Modifier</span>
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
                        <i class="fas fa-pencil-alt"></i>
                        Mise à jour de la demande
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

                    <form action="edit.php?id=<?= htmlspecialchars($formData['id']) ?>" method="POST">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($formData['id']) ?>">
                        
                        <div class="form-group slide-in" style="animation-delay: 0.1s;">
                            <label for="piece_id">
                                <i class="fas fa-puzzle-piece"></i>
                                Pièce de rechange <span class="required">*</span>
                            </label>
                            <select id="piece_id" name="piece_id" class="form-control" required>
                                <option value="">-- Sélectionnez une pièce --</option>
                                <?php foreach ($pieces as $piece): ?>
                                    <option value="<?= htmlspecialchars($piece['id']) ?>"
                                         <?= ($formData['piece_id'] == $piece['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($piece['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.2s;">
                            <label for="quantite_demandee">
                                <i class="fas fa-sort-numeric-up"></i>
                                Quantité Demandée <span class="required">*</span>
                            </label>
                            <input type="number" id="quantite_demandee" name="quantite_demandee" class="form-control"
                                   value="<?= htmlspecialchars($formData['quantite_demandee']) ?>" required min="1">
                        </div>
                        
                        <div class="form-group slide-in" style="animation-delay: 0.3s;">
                            <label for="date_demande">
                                <i class="fas fa-calendar-alt"></i>
                                Date de la demande <span class="required">*</span>
                            </label>
                            <input type="date" id="date_demande" name="date_demande" class="form-control"
                                   value="<?= htmlspecialchars($formData['date_demande']) ?>" required>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.4s;">
                            <label for="commentaire">
                                <i class="fas fa-comment-dots"></i>
                                Commentaire
                            </label>
                            <textarea id="commentaire" name="commentaire" class="form-control" rows="4" placeholder="Saisissez des commentaires supplémentaires ici..."><?= htmlspecialchars($formData['commentaire']) ?></textarea>
                        </div>

                        <div class="form-actions slide-in" style="animation-delay: 0.5s;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Enregistrer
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
            
            if (toggleBtn && sidebar) {
                if(localStorage.getItem('sidebar-collapsed') === 'true'){
                    sidebar.classList.add('collapsed');
                }
                
                toggleBtn.addEventListener('click', () => {
                    sidebar.classList.toggle('collapsed');
                    localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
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