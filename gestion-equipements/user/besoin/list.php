<?php
session_start();
// --- CHEMINS CORRIGÉS ---
// On remonte de 2 niveaux pour atteindre le dossier 'gestion-equipements'
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';

// Vérifier que l'utilisateur est connecté et n'est PAS admin
if (!is_logged_in() || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: /Projetstage2/gestion-equipements/login.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Fonctionnalité de recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$searchParams = [];
if (!empty($search)) {
    $searchCondition = "WHERE p.nom LIKE ? OR b.commentaire LIKE ?";
    $searchParams = ["%$search%", "%$search%"];
}

// Compter le nombre total d'enregistrements pour la pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM besoins b LEFT JOIN pieces_rechange p ON b.piece_id = p.id $searchCondition");
$countStmt->execute($searchParams);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Récupérer les besoins pour la page actuelle
$stmt = $pdo->prepare("
    SELECT b.id, b.quantite_demandee, b.date_demande, b.commentaire, p.nom AS piece_nom
    FROM besoins b
    LEFT JOIN pieces_rechange p ON b.piece_id = p.id
    $searchCondition
    ORDER BY b.date_demande DESC
    LIMIT $limit OFFSET $offset");
$stmt->execute($searchParams);
$besoins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtenir les comptes pour la sidebar (si nécessaire pour le template)
try {
  $total_besoins_count = $pdo->query("SELECT COUNT(*) FROM besoins")->fetchColumn() ?: 0;
} catch (PDOException $e) {
  $total_besoins_count = 0;
}

$user_name = $_SESSION['user_name'] ?? 'Utilisateur';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation des Besoins - OCP GestionMaint</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* === STYLE OCP UNIFIÉ === */
        :root {
            --ocp-green-primary: #16a085; --ocp-green-secondary: #27ae60; --ocp-blue-primary: #2980b9;
            --ocp-blue-secondary: #3498db; --ocp-orange: #e67e22; --ocp-red: #e74c3c; --ocp-purple: #9b59b6;
            --ocp-gradient-main: linear-gradient(135deg, #16a085 0%, #2980b9 50%, #27ae60 100%);
            --ocp-gradient-success: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            --ocp-gradient-info: linear-gradient(135deg, #3498db 0%, #5dade2 100%);
            --ocp-gradient-purple: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            --text-primary: #2c3e50; --text-secondary: #7f8c8d; --text-light: #bdc3c7;
            --bg-primary: #ecf0f1; --bg-secondary: #ffffff; --border-light: #d5dbdb;
            --shadow-sm: 0 2px 4px rgba(22, 160, 133, 0.1); --shadow-md: 0 4px 12px rgba(22, 160, 133, 0.15);
            --shadow-lg: 0 8px 25px rgba(22, 160, 133, 0.2); --shadow-xl: 0 12px 35px rgba(22, 160, 133, 0.25);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #ecf0f1 0%, #d5dbdb 25%, #bdc3c7 50%, #95a5a6 75%, #7f8c8d 100%); min-height: 100vh; color: var(--text-primary); line-height: 1.6; overflow-x: hidden; }
        .bg-animation { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; overflow: hidden; }
        .floating-shape { position: absolute; border-radius: 50%; background: var(--ocp-gradient-main); opacity: 0.06; animation: float 25s infinite ease-in-out; }
        .floating-shape:nth-child(1) { width: 300px; height: 300px; top: -150px; left: -150px; }
        .floating-shape:nth-child(2) { width: 200px; height: 200px; top: 20%; right: -100px; animation-delay: -8s; }
        @keyframes float { 0%, 100% { transform: translateY(0px) rotate(0deg); } 33% { transform: translateY(-40px) rotate(120deg); } 66% { transform: translateY(40px) rotate(240deg); } }
        .main-content { margin-left: 280px; min-height: 100vh; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
        .user-sidebar.collapsed ~ .main-content { margin-left: 80px; }
        .header { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px) saturate(180%); padding: 2.5rem; box-shadow: var(--shadow-lg); position: sticky; top: 0; z-index: 100; border-bottom: 4px solid transparent; border-image: var(--ocp-gradient-main) 1; }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1600px; margin: 0 auto; }
        .page-title h1 { font-size: 3rem; font-weight: 900; background: var(--ocp-gradient-main); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .breadcrumb { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 1.1rem; }
        .breadcrumb a { color: var(--ocp-green-primary); text-decoration: none; font-weight: 600; }
        .ocp-brand { display: flex; align-items: center; gap: 1.5rem; }
        .ocp-logo { width: 70px; height: 70px; background: var(--ocp-gradient-main); border-radius: 20px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 900; font-size: 1.8rem; box-shadow: var(--shadow-lg); }
        .container { max-width: 1600px; margin: 0 auto; padding: 3rem 2.5rem; }
        .search-section { background: rgba(255, 255, 255, 0.95); border-radius: 24px; padding: 2rem 2.5rem; margin-bottom: 2.5rem; box-shadow: var(--shadow-lg); display: flex; justify-content: space-between; align-items: center; gap: 2rem; }
        .search-box { position: relative; flex: 1; }
        .search-input { width: 100%; padding: 1.25rem 1.25rem 1.25rem 3.5rem; border: 2px solid var(--border-light); border-radius: 16px; font-size: 1.1rem; }
        .search-input:focus { outline: none; border-color: var(--ocp-green-primary); box-shadow: 0 0 0 4px rgba(22, 160, 133, 0.1); }
        .search-icon { position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: var(--text-secondary); }
        .search-badge { background: var(--ocp-gradient-main); color: white; padding: 0.75rem 1.5rem; border-radius: 25px; font-weight: 800; box-shadow: var(--shadow-md); }
        .table-container { background: rgba(255, 255, 255, 0.95); border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-lg); }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: var(--ocp-gradient-main); color: white; padding: 1.5rem; text-align: left; font-weight: 800; text-transform: uppercase; }
        .table td { padding: 1.5rem; border-bottom: 1px solid var(--border-light); vertical-align: middle; }
        .table tbody tr:hover { background: rgba(22, 160, 133, 0.05); }
        .badge { padding: 0.5rem 1rem; border-radius: 20px; color: white; font-weight: 700; display: inline-block; box-shadow: var(--shadow-sm); }
        .badge.id { background: var(--ocp-gradient-main); }
        .badge.piece { background: var(--ocp-gradient-purple); }
        .badge.quantity { background: var(--ocp-gradient-success); }
        .badge.date { background: var(--ocp-gradient-info); }
        .pagination { display: flex; justify-content: center; gap: 1rem; margin-top: 2.5rem; }
        .pagination a, .pagination span { padding: 1rem 1.5rem; border-radius: 16px; text-decoration: none; font-weight: 700; }
        .pagination a { background: white; color: var(--ocp-green-primary); box-shadow: var(--shadow-sm); }
        .pagination a:hover { background: var(--ocp-gradient-main); color: white; transform: translateY(-2px); }
        .pagination .current { background: var(--ocp-gradient-main); color: white; box-shadow: var(--shadow-md); }
        .empty-state { text-align: center; padding: 5rem 2rem; }
        .empty-icon { font-size: 6rem; color: var(--ocp-green-primary); margin-bottom: 2rem; opacity: 0.3; }
        .empty-title { font-size: 2rem; color: var(--text-primary); margin-bottom: 1rem; }
        .stats-footer { text-align: center; margin-top: 2.5rem; padding: 2rem; background: white; border-radius: 20px; box-shadow: var(--shadow-md); }
        .fade-in { animation: fadeIn 0.8s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div class="bg-animation"><div class="floating-shape"></div><div class="floating-shape"></div></div>

    <!-- --- CHEMIN DE LA SIDEBAR CORRIGÉ --- -->
    <!-- On remonte d'un niveau pour trouver la sidebar dans le dossier 'user' -->
    <?php include __DIR__ . '/../user_sidebar.php'; ?>

    <div class="main-content">
        <header class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Consultation des Besoins</h1>
                    <div class="breadcrumb">
                        <!-- Chemin corrigé pour le lien d'accueil de l'utilisateur -->
                        <a href="/Projetstage2/gestion-equipements/user/index.php"><i class="fas fa-home"></i> Accueil</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Besoins</span>
                    </div>
                </div>
                <div class="ocp-brand"><div class="ocp-logo">OCP</div></div>
            </div>
        </header>

        <div class="container">
            <div class="search-section fade-in">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <form method="GET" style="display: contents;">
                        <input type="text" name="search" class="search-input"
                               placeholder="Rechercher par pièce ou commentaire..."
                               value="<?= htmlspecialchars($search) ?>"
                               onchange="this.form.submit()">
                    </form>
                </div>
                <div class="search-badge">
                    <i class="fas fa-clipboard-list"></i>
                    <?= $totalRecords ?> besoin<?= $totalRecords > 1 ? 's' : '' ?>
                </div>
            </div>

            <div class="table-container fade-in">
                <?php if (empty($besoins)): ?>
                    <div class="empty-state">
                        <div class="empty-icon"><i class="fas fa-clipboard-list"></i></div>
                        <h3 class="empty-title">Aucun besoin trouvé</h3>
                        <p>
                            <?php if (!empty($search)): ?>
                                Aucun résultat pour votre recherche "<?= htmlspecialchars($search) ?>".
                            <?php else: ?>
                                Il n'y a actuellement aucun besoin enregistré dans le système.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-puzzle-piece"></i> Pièce Demandée</th>
                                <th><i class="fas fa-boxes"></i> Quantité</th>
                                <th><i class="fas fa-calendar-alt"></i> Date</th>
                                <th><i class="fas fa-comment-dots"></i> Commentaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($besoins as $b): ?>
                                <tr>
                                    <td><span class="badge id">#<?= htmlspecialchars($b['id']) ?></span></td>
                                    <td><span class="badge piece"><?= htmlspecialchars($b['piece_nom'] ?: 'N/A') ?></span></td>
                                    <td><span class="badge quantity"><?= htmlspecialchars($b['quantite_demandee']) ?></span></td>
                                    <td><span class="badge date"><?= htmlspecialchars(date("d/m/Y", strtotime($b['date_demande']))) ?></span></td>
                                    <td><?= nl2br(htmlspecialchars($b['commentaire'] ?: 'Aucun')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination fade-in">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="<?= $i == $page ? 'current' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <footer class="stats-footer fade-in">
                Affichage de <strong><?= count($besoins) ?></strong> sur un total de <strong><?= $totalRecords ?></strong> besoins.
            </footer>
        </div>
    </div>
</body>
</html>