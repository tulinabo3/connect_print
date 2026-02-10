<?php
// On définit manuellement le chemin de la DB car le cron s'exécute en ligne de commande
require_once __DIR__ . '/../../config/db.php';

// 1. Définir la date et le mail du DG
$date_jour = date('Y-m-d');
$email_dg = "tulinabochristophe3@gmail.com"; // REMPLACEZ PAR LE VRAI MAIL

// 2. Récupérer les données financières du jour
$stmt_e = $pdo->prepare("SELECT SUM(montant_paye) FROM factures WHERE DATE(date_facture) = ?");
$stmt_e->execute([$date_jour]);
$entrees = $stmt_e->fetchColumn() ?: 0;

$stmt_s = $pdo->prepare("SELECT SUM(montant) FROM depenses WHERE statut = 'approuvé' AND DATE(date_depense) = ?");
$stmt_s->execute([$date_jour]);
$sorties = $stmt_s->fetchColumn() ?: 0;

$solde = $entrees - $sorties;

// 3. Préparer le contenu du mail (Format HTML pro)
$subject = "Rapport de Caisse Automatique - " . date('d/m/Y');

$message = "
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .box { padding: 20px; border: 1px solid #ddd; border-radius: 10px; max-width: 500px; }
        .total { font-size: 20px; font-weight: bold; }
        .green { color: green; }
        .red { color: red; }
    </style>
</head>
<body>
    <div class='box'>
        <h2>Journal Connect-Print - " . date('d/m/Y') . "</h2>
        <p>Bonjour DG, voici le résumé automatique de la caisse à 20h00 :</p>
        <hr>
        <p class='total green'>Recettes : " . number_format($entrees, 0, ',', ' ') . " FC</p>
        <p class='total red'>Dépenses : " . number_format($sorties, 0, ',', ' ') . " FC</p>
        <hr>
        <p class='total'>SOLDE NET : " . number_format($solde, 0, ',', ' ') . " FC</p>
        <br>
        <p><small>Ceci est un message automatique généré par le système Connect-Print.</small></p>
    </div>
</body>
</html>
";

// 4. En-têtes pour envoyer du HTML
$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
$headers .= "From: Système Connect-Print <noreply@votre-domaine.com>" . "\r\n";

// 5. Envoi effectif
mail($email_dg, $subject, $message, $headers);
?>