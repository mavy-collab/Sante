<?php
// includes/db_connection.php

$host = 'localhost'; // ou l'adresse de votre serveur MySQL
$dbname = 'sante'; // à remplacer
$username = 'root'; // à remplacer
$password = ''; // à remplacer

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}