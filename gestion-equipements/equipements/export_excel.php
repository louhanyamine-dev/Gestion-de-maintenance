<?php
require_once __DIR__ . '/../config/db.php';

// En-têtes pour dire للمتصفح: هذا ملف Excel
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=liste_equipements.csv');

// Ouvrir la sortie standard comme un fichier
$output = fopen('php://output', 'w');

// Titres des colonnes
fputcsv($output, ['ID', 'Nom', 'Description', 'Marque', 'Type', 'Unité', 'Famille']);

// Charger les données
$stmt = $pdo->query("
    SELECT e.id, e.nom, e.description, e.marque, e.type, u.nom AS unite_nom, f.nom AS famille_nom
    FROM equipements e
    LEFT JOIN unites u ON e.unite_id = u.id
    LEFT JOIN familles f ON e.famille_id = f.id
    ORDER BY e.id DESC
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['nom'],
        $row['description'],
        $row['marque'],
        $row['type'],
        $row['unite_nom'],
        $row['famille_nom']
    ]);
}

fclose($output);
exit;
?>
