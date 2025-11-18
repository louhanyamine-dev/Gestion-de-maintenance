<?php
$host = 'localhost';
$db   = 'test'; // Ton nom de base
$user = 'root';                // Par défaut sous XAMPP
$pass = '';                    // Mot de passe vide sous XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur connexion DB : " . $e->getMessage());
}
?>