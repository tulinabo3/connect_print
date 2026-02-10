<?php
session_start();
require_once '../../config/db.php';

if (isset($_GET['id'])) {
    // On met à jour le statut dans 'production_jobs'
    $stmt = $pdo->prepare("UPDATE production_jobs SET status = 'terminé', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    
    header("Location: dashboard.php"); // Retour à l'atelier
    exit();
}