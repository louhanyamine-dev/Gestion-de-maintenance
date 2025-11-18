<?php
// Démarrer la session et inclure les configurations
session_start();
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

// Charger les unités et TOUTES les familles pour la logique JavaScript
try {
  $stmtUnites = $pdo->query("SELECT id, nom FROM unites ORDER BY nom ASC");
  $unites = $stmtUnites->fetchAll(PDO::FETCH_ASSOC);

  // CORRECTION : On récupère l'unite_id avec chaque famille
  $stmtFamilles = $pdo->query("SELECT id, nom, unite_id FROM familles ORDER BY nom ASC");
  $all_familles = $stmtFamilles->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
  $errors[] = "Erreur lors du chargement des listes : " . $e->getMessage();
}

// Vérifier si un ID est fourni et charger les données de l'équipement
if (isset($_GET['id'])) {
  $id = intval($_GET['id']);
  if ($id <= 0) {
      header("Location: list.php?error=invalid_id");
      exit;
  }
  try {
      $stmt = $pdo->prepare("SELECT id, nom, description, marque, type, unite_id, famille_id FROM equipements WHERE id = ?");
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
  $nom = trim($_POST['nom']);
  $description = trim($_POST['description']);
  $marque = trim($_POST['marque']);
  $type = trim($_POST['type']);
  $unite_id = intval($_POST['unite_id']);
  $famille_id = intval($_POST['famille_id']);

  // Mettre à jour formData pour le sticky form
  $formData = compact('id', 'nom', 'description', 'marque', 'type', 'unite_id', 'famille_id');

  // Validation
  if (empty($nom)) $errors[] = "Le nom de l'équipement est requis.";
  if (empty($marque)) $errors[] = "La marque est requise.";
  if (empty($type)) $errors[] = "Le type est requis.";
  if ($unite_id <= 0) $errors[] = "Veuillez sélectionner une unité.";
  if ($famille_id <= 0) $errors[] = "Veuillez sélectionner une famille.";
  
  if (empty($errors)) {
      try {
          $stmtUpdate = $pdo->prepare("UPDATE equipements SET nom = ?, description = ?, marque = ?, type = ?, unite_id = ?, famille_id = ? WHERE id = ?");
          $stmtUpdate->execute([$nom, $description, $marque, $type, $unite_id, $famille_id, $id]);
          header("Location: list.php?success=updated");
          exit;
      } catch (PDOException $e) {
          $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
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
    <title>Modifier un Équipement - GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Thème OCP Premium Green (identique aux pages précédentes) */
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

        /* Layout Principal */
        .main-content { margin-left: 280px; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar.collapsed ~ .main-content { margin-left: 80px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 3rem 2rem; }

        /* Header */
        .header { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px) saturate(180%); padding: 2rem; box-shadow: var(--shadow-md); position: sticky; top: 0; z-index: 100; border-bottom: 3px solid transparent; border-image: var(--gradient-primary) 1; }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1600px; margin: 0 auto; }
        .page-title { display: flex; align-items: center; gap: 1rem; }
        .page-title .page-title-icon { font-size: 2.5rem; color: var(--primary-green); }
        .page-title h1 { font-size: 2.8rem; font-weight: 900; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 0.5rem; }
        .breadcrumb { display: flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); font-size: 1rem; font-weight: 500; }
        .breadcrumb a { color: var(--primary-green); text-decoration: none; font-weight: 600; }
        .breadcrumb a:hover { color: var(--dark-green); }

        /* Formulaire */
        .form-container { background: var(--card-bg); border-radius: 24px; box-shadow: var(--shadow-md); border: 1px solid var(--border-light); }
        .form-header { background: var(--gradient-primary); color: white; padding: 2rem; text-align: center; border-radius: 24px 24px 0 0; }
        .form-title { font-size: 2rem; font-weight: 700; margin: 0; text-transform: uppercase; }
        .form-body { padding: 2.5rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; }
        .alert { padding: 1.5rem 2rem; border-radius: 16px; margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem; font-weight: 600; }
        .alert-error { background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05)); border: 2px solid rgba(231, 76, 60, 0.3); color: #e74c3c; }
        .alert-error ul { margin: 0; padding-left: 1rem; }
        .form-group { margin-bottom: 2rem; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-group label { display: block; margin-bottom: 0.75rem; font-weight: 700; color: var(--text-primary); font-size: 1rem; text-transform: uppercase; }
        .required { color: #ef4444; }
        .form-control { width: 100%; padding: 1.25rem 1.5rem; border: 2px solid var(--border-light); border-radius: 12px; font-size: 1rem; font-weight: 500; background: white; color: var(--text-primary); transition: all 0.3s ease; }
        .form-control:focus { outline: none; border-color: var(--primary-green); box-shadow: 0 0 0 4px rgba(0, 200, 81, 0.1); }
        textarea.form-control { resize: vertical; min-height: 120px; }
        .btn { padding: 1rem 2rem; border: none; border-radius: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.75rem; cursor: pointer; transition: all 0.3s ease; font-size: 1rem; text-transform: uppercase; }
        .btn-primary { background: var(--gradient-primary); color: white; box-shadow: var(--shadow-md); }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
        .btn-secondary { background: #F7FAFC; color: var(--primary-green); border: 2px solid var(--border-light); }
        .btn-secondary:hover { background: var(--primary-green); color: white; }
        .form-actions { display: flex; gap: 1.5rem; justify-content: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid var(--border-light); }
        
        /* Animations et Responsive */
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 768px) { .main-content { margin-left: 0; } .sidebar { left: -280px; } .sidebar.active { left: 0; } #sidebarToggle { left: 20px; } .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <!-- Sidebar -->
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
                    <div class="page-title-icon"><i class="fas fa-edit"></i></div>
                    <div>
                        <h1>Modifier l'Équipement</h1>
                        <div class="breadcrumb">
                            <a href="/Projetstage2/gestion-equipements/index.php">Accueil</a>
                            <i class="fas fa-chevron-right"></i>
                            <a href="list.php">Équipements</a>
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
                        Mise à jour de l'Équipement
                    </h2>
                </div>
                
                <div class="form-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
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
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nom"><i class="fas fa-tag"></i> Nom <span class="required">*</span></label>
                                <input type="text" id="nom" name="nom" class="form-control" 
                                       value="<?= htmlspecialchars($formData['nom']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="marque"><i class="fas fa-copyright"></i> Marque <span class="required">*</span></label>
                                <input type="text" id="marque" name="marque" class="form-control" 
                                       value="<?= htmlspecialchars($formData['marque']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="type"><i class="fas fa-cog"></i> Type / Modèle <span class="required">*</span></label>
                                <input type="text" id="type" name="type" class="form-control" 
                                       value="<?= htmlspecialchars($formData['type']) ?>" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                                <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars($formData['description']) ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="unite_id"><i class="fas fa-building"></i> Unité <span class="required">*</span></label>
                                <select id="unite_id" name="unite_id" class="form-control" required>
                                    <option value="">-- Sélectionnez une unité --</option>
                                    <?php foreach ($unites as $unite): ?>
                                        <option value="<?= htmlspecialchars($unite['id']) ?>" 
                                            <?= ($formData['unite_id'] == $unite['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($unite['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="famille_id"><i class="fas fa-sitemap"></i> Famille <span class="required">*</span></label>
                                <select id="famille_id" name="famille_id" class="form-control" required>
                                    <option value="">-- Sélectionnez d'abord une unité --</option>
                                    <?php /* Le contenu sera généré par JavaScript */ ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="list.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- Logique pour la sidebar et les alertes ---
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
                    setTimeout(() => alert.style.display = 'none', 500);
                }, 8000);
            });

            // --- NOUVELLE LOGIQUE POUR LES LISTES DÉROULANTES DÉPENDANTES ---

            // 1. Récupérer les données PHP en JavaScript
            const allFamilles = <?= json_encode($all_familles) ?>;
            const initialFamilleId = '<?= $formData['famille_id'] ?? '' ?>';

            // 2. Sélectionner les éléments du DOM
            const uniteSelect = document.getElementById('unite_id');
            const familleSelect = document.getElementById('famille_id');

            // 3. Fonction pour mettre à jour la liste des familles
            function updateFamillesDropdown() {
                const selectedUniteId = uniteSelect.value;
                
                // Vider la liste actuelle
                familleSelect.innerHTML = '';

                // Ajouter une option par défaut
                let defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.textContent = selectedUniteId ? '-- Sélectionnez une famille --' : '-- Sélectionnez d\'abord une unité --';
                familleSelect.appendChild(defaultOption);

                if (selectedUniteId) {
                    // Filtrer les familles pour l'unité sélectionnée
                    const filteredFamilles = allFamilles.filter(f => f.unite_id == selectedUniteId);
                    
                    // Remplir la liste avec les familles filtrées
                    filteredFamilles.forEach(famille => {
                        let option = document.createElement('option');
                        option.value = famille.id;
                        option.textContent = famille.nom;
                        familleSelect.appendChild(option);
                    });
                }
                
                // Resélectionner la famille initiale si elle correspond à la nouvelle liste
                familleSelect.value = initialFamilleId;
            }

            // 4. Écouter les changements sur la liste des unités
            uniteSelect.addEventListener('change', updateFamillesDropdown);

            // 5. Appeler la fonction une fois au chargement pour initialiser la liste
            updateFamillesDropdown();
        });
    </script>
</body>
</html>