<?php
// conf/db.php

// Paramètres de connexion (XAMPP par défaut)
$host = 'localhost';
$db   = 'connect_print';
$user = 'root';
$pass = ''; 
$charset = 'utf8mb4';

// Configuration du DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Options de sécurité et de performance
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lance une erreur si une requête échoue
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retourne les données sous forme de tableau associatif
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Utilise les vraies requêtes préparées (Sécurité ++)
];

try {
    // Création de l'instance PDO
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // En cas d'erreur, on arrête tout et on affiche le message (à cacher en production)
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Optionnel : Définir une constante pour l'URL racine du projet
define('URL_ROOT', 'http://localhost/connect-print');