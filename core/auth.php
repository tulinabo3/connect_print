<?php
// core/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté.
 * Sinon, redirection vers la racine (index.php)
 */
if (!isset($_SESSION['user_id'])) {
    // On remonte de deux niveaux pour atteindre index.php depuis /views/production/
    header("Location: ../../index.php");
    exit();
}

/**
 * Optionnel : Fonction pour vérifier si l'utilisateur a un rôle précis
 */
function checkRole($role) {
    if ($_SESSION['user_role'] !== $role) {
        header("Location: ../../index.php?error=unauthorized");
        exit();
    }
}