<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php'; // Assurez-vous d'avoir l'authentification

$piece = null;
$equipements = [];
$errors = [];
$formData = []; // Pour sticky form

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


// Charger tous les équipements pour le menu déroulant
try {
  $stmtEquipements = $pdo->query("SELECT id, nom FROM equipements ORDER BY nom ASC");
  $equipements = $stmtEquipements->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $errors[] = "Erreur lors du chargement des équipements : " . $e->getMessage();
}

// Vérifier si un ID est fourni pour la modification
if (isset($_GET['id'])) {
  $id = intval($_GET['id']);
  if ($id <= 0) {
      header("Location: list.php?error=invalid_id");
      exit;
  }
  try {
      $stmt = $pdo->prepare("SELECT id, nom, quantite, ref, equipement_id FROM pieces_rechange WHERE id = ?");
      $stmt->execute([$id]);
      $piece = $stmt->fetch(PDO::FETCH_ASSOC);
      if (!$piece) {
          header("Location: list.php?error=not_found");
          exit;
      }
      // Initialiser les données du formulaire avec les données de la pièce
      $formData = $piece;
  } catch (PDOException $e) {
      header("Location: list.php?error=db_error");
      exit;
  }
} else {
  header("Location: list.php?error=no_id");
  exit;
}

// Gérer la soumission du formulaire pour la mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = intval($_POST['id']);
  $nom = trim($_POST['nom']);
  $quantite = intval($_POST['quantite']);
  $ref = trim($_POST['ref']);
  $equipement_id = trim($_POST['equipement_id']);

  // Validation
  if (empty($nom)) {
      $errors[] = "Le nom de la pièce est obligatoire.";
  }
  if ($quantite < 0) {
      $errors[] = "La quantité doit être un nombre positif.";
  }
  if (empty($equipement_id)) {
    $errors[] = "Veuillez sélectionner un équipement associé.";
  } else {
      // Valider que l'equipement_id existe
      $stmtCheckEquipement = $pdo->prepare("SELECT COUNT(*) FROM equipements WHERE id = ?");
      $stmtCheckEquipement->execute([$equipement_id]);
      if ($stmtCheckEquipement->fetchColumn() == 0) {
          $errors[] = "L'équipement sélectionné n'est pas valide.";
      }
  }

  // Si pas d'erreurs, mettre à jour la base de données
  if (empty($errors)) {
      try {
          $stmtUpdate = $pdo->prepare("UPDATE pieces_rechange SET nom = ?, quantite = ?, ref = ?, equipement_id = ? WHERE id = ?");
          $stmtUpdate->execute([$nom, $quantite, $ref, $equipement_id, $id]);
          header("Location: list.php?success=updated");
          exit;
      } catch (PDOException $e) {
          $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
      }
  }

  // En cas d'erreurs, repeupler $formData avec les données POST pour le sticky form
  $formData = [
      'id' => $id,
      'nom' => $nom,
      'quantite' => $quantite,
      'ref' => $ref,
      'equipement_id' => $equipement_id
  ];
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier une Pièce de Rechange - GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* OCP Premium Green Theme - Identique à la page d'ajout */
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

        /* Styles de la Sidebar (identiques au premier fichier) */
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
            z-index: 9999;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 3px solid transparent;
            border-image: var(--gradient-primary) 1;
        }

        /* ... (collez ici TOUS les styles de la sidebar du premier fichier) ... */
        .sidebar.collapsed { width: 80px; }
        .sidebar-header { padding: 2rem 1.5rem; text-align: center; border-bottom: 2px solid #374151; background: #111111; display: flex; flex-direction: column; align-items: center; position: relative; overflow: hidden; }
        .sidebar-header::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--gradient-primary); }
        .sidebar-header img { max-width: 140px; margin-bottom: 1rem; filter: drop-shadow(0 0 8px var(--primary-green)); transition: all 0.4s ease; border-radius: 12px; }
        .sidebar.collapsed .sidebar-header img { max-width: 50px; margin-bottom: 0.5rem; }
        .sidebar-header h2 { margin: 0; font-size: 1.8rem; font-weight: 800; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; text-shadow: 0 0 10px rgba(0, 200, 81, 0.3); }
        .sidebar.collapsed .sidebar-header h2 { opacity: 0; height: 0; overflow: hidden; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.5rem; background: var(--gradient-dark); border-radius: 16px; margin: 1rem 1.5rem; }
        .sidebar.collapsed .user-info { margin: 1rem 0.5rem; padding: 1rem 0.5rem; justify-content: center; }
        .user-avatar { width: 45px; height: 45px; background: var(--gradient-primary); border-radius: 50%; color: white; font-weight: 800; display: flex; justify-content: center; align-items: center; font-size: 1.3rem; text-transform: uppercase; }
        .user-name { flex-grow: 1; font-weight: 700; font-size: 1.1rem; color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar.collapsed .user-name { opacity: 0; width: 0; overflow: hidden; margin: 0; }
        .sidebar-nav { flex-grow: 1; padding: 1.5rem 0; background: #1f1f1f; }
        .nav-section { margin-bottom: 2.5rem; }
        .nav-section-title { padding: 0 2rem 0.8rem; font-size: 0.8rem; font-weight: 700; color: var(--primary-green); text-transform: uppercase; letter-spacing: 1.5px; }
        .sidebar.collapsed .nav-section-title { opacity: 0; height: 0; overflow: hidden; padding: 0; margin: 0; }
        .nav-item { margin: 0.3rem 1.5rem; }
        .nav-link { display: flex; align-items: center; padding: 1rem 1.2rem; color: #e5e7eb; border-radius: 16px; font-weight: 600; text-decoration: none; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); position: relative; overflow: hidden; }
        .nav-link:hover { color: white; transform: translateX(8px) scale(1.02); box-shadow: 0 8px 25px rgba(0, 200, 81, 0.4); }
        .nav-link.active { background: var(--gradient-primary); color: white; transform: translateX(6px); box-shadow: 0 10px 30px rgba(0, 200, 81, 0.6); }
        .nav-icon { width: 28px; font-size: 1.3rem; margin-right: 1.2rem; text-align: center; flex-shrink: 0; }
        .sidebar.collapsed .nav-icon { margin-right: 0; font-size: 1.6rem; }
        .nav-badge { margin-left: auto; background: linear-gradient(135deg, #ef4444, #dc2626); color: white; font-size: 0.8rem; font-weight: 700; padding: 0.3rem 0.8rem; border-radius: 20px; }
        .sidebar.collapsed .nav-badge { opacity: 0; width: 0; padding: 0; margin-left: 0; overflow: hidden; }
        .sidebar-footer { padding: 1.5rem; border-top: 2px solid #374151; background: #111111; text-align: center; font-size: 0.9rem; color: #9ca3af; }
        .sidebar.collapsed .sidebar-footer { display: none; }
        #sidebarToggle { position: fixed; top: 20px; left: 292px; background: var(--gradient-primary); border: none; color: white; font-size: 1.3rem; padding: 12px 15px; border-radius: 12px; cursor: pointer; box-shadow: 0 4px 20px rgba(0, 200, 81, 0.4); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); z-index: 10000; }
        .sidebar.collapsed + #sidebarToggle { left: 92px; }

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

        /* FORM CONTAINER (identique) */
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

        /* ALERTS (identique) */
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

        /* FORM GROUPS (identique) */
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
        
        .required { color: #ef4444; }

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
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1);
        }

        /* BUTTONS (identique) */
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
        }

        .form-actions {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid var(--border-light);
        }

        /* ANIMATIONS & RESPONSIVE (identique) */
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .slide-in { animation: slideIn 0.6s ease-out forwards; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
        
        @media (max-width: 1024px) {
            .main-content { margin-left: 0; }
            .container { padding: 2rem 1.5rem; }
            #sidebarToggle { left: 20px; }
        }
        
        @media (max-width: 768px) {
            .sidebar { left: -280px; width: 280px; }
            .sidebar.active { left: 0; }
            .page-title h1 { font-size: 2rem; }
            .form-actions { flex-direction: column; }
        }
    </style>
</head>
<body>
    <!-- La sidebar est maintenant incluse via PHP -->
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
                        <i class="fas fa-edit"></i>
                    </div>
                    <div>
                        <h1>Modifier la Pièce</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="list.php">Pièces de rechange</a>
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
                        <i class="fas fa-puzzle-piece"></i>
                        Mise à jour de la Pièce
                    </h2>
                </div>
                
                <div class="form-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error slide-in">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Erreurs de validation :</strong>
                                <ul>
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= htmlspecialchars($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="edit.php?id=<?= htmlspecialchars($formData['id']) ?>" method="POST">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($formData['id']) ?>">
                        
                        <div class="form-group slide-in" style="animation-delay: 0.1s;">
                            <label for="nom">
                                <i class="fas fa-tag"></i>
                                Nom de la pièce <span class="required">*</span>
                            </label>
                            <input type="text" id="nom" name="nom" class="form-control"
                                   value="<?= htmlspecialchars($formData['nom']) ?>" required>
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.2s;">
                            <label for="quantite">
                                <i class="fas fa-boxes"></i>
                                Quantité <span class="required">*</span>
                            </label>
                            <input type="number" id="quantite" name="quantite" class="form-control"
                                   value="<?= htmlspecialchars($formData['quantite']) ?>" required min="0">
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.3s;">
                            <label for="ref">
                                <i class="fas fa-barcode"></i>
                                Référence
                            </label>
                            <input type="text" id="ref" name="ref" class="form-control"
                                   value="<?= htmlspecialchars($formData['ref']) ?>">
                        </div>

                        <div class="form-group slide-in" style="animation-delay: 0.4s;">
                            <label for="equipement_id">
                                <i class="fas fa-cogs"></i>
                                Équipement Associé <span class="required">*</span>
                            </label>
                            <select id="equipement_id" name="equipement_id" class="form-control" required>
                                <option value="">-- Sélectionnez un équipement --</option>
                                <?php foreach ($equipements as $equipement): ?>
                                    <option value="<?= htmlspecialchars($equipement['id']) ?>"
                                         <?= ($formData['equipement_id'] == $equipement['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($equipement['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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