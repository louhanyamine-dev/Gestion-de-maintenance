<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_GET['unite_id']) || !is_numeric($_GET['unite_id'])) {
    die("ID unité manquant ou invalide");
}

$unite_id = intval($_GET['unite_id']);

// Récupérer l'unité pour afficher son nom
$stmt = $pdo->prepare("SELECT * FROM unites WHERE id = ?");
$stmt->execute([$unite_id]);
$unite = $stmt->fetch();

if (!$unite) {
    die("Unité introuvable");
}

// Récupérer familles liées à cette unité
$stmt2 = $pdo->prepare("SELECT * FROM familles WHERE unite_id = ? ORDER BY id DESC");
$stmt2->execute([$unite_id]);
$familles = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Familles de l'unité <?= htmlspecialchars($unite['nom']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background:#f7f7f7; }
        h1 { color:#007BFF; }
        table { border-collapse: collapse; width: 100%; background: white; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align:center; }
        th { background-color: #007BFF; color: white; }
        a.button {
            padding: 6px 12px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<h1>Familles de l'unité : <?= htmlspecialchars($unite['nom']) ?></h1>

<a href="add_famille.php?unite_id=<?= $unite_id ?>" class="button">+ Ajouter une famille</a>
<a href="list.php" class="button" style="background:#6c757d;">← Retour aux unités</a>

<table>
    <thead>
        <tr><th>ID</th><th>Nom de la famille</th></tr>
    </thead>
    <tbody>
        <?php if (empty($familles)): ?>
            <tr><td colspan="2">Aucune famille trouvée.</td></tr>
        <?php else: ?>
            <?php foreach ($familles as $f): ?>
                <tr>
                    <td><?= htmlspecialchars($f['id']) ?></td>
                    <td><?= htmlspecialchars($f['nom']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
