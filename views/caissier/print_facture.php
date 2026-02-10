<?php
session_start();
require_once '../../config/db.php';

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM factures WHERE id = ?");
$stmt->execute([$id]);
$f = $stmt->fetch();

if (!$f) die("Facture introuvable");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= $f['numero_facture'] ?></title>
    <style>
        /* CONFIGURATION FORMAT POS 80MM */
        @page { size: 80mm auto; margin: 0; }
        body { 
            font-family: 'Courier New', monospace; 
            width: 72mm; /* Largeur imprimable standard POS */
            margin: 0 auto; 
            padding: 10px;
            font-size: 11px;
            color: #000;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        
        /* Cacher le bouton pendant l'impression */
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print(); window.onafterprint = function(){ window.close(); }">

    <div class="text-center">
        <h3 style="margin:0;">CONNECT-PRINT</h3>
        <p style="margin:2px 0;">Atelier d'Impression</p>
        <div class="line"></div>
        <p>Facture: <?= $f['numero_facture'] ?><br>
        Date: <?= date('d/m/Y H:i', strtotime($f['date_facture'])) ?></p>
    </div>

    <div class="line"></div>
    <p>CLIENT: <span class="bold"><?= strtoupper($f['client_nom']) ?></span></p>
    <div class="line"></div>

    <table>
        <tr>
            <td>TOTAL TTC</td>
            <td class="text-right bold"><?= number_format($f['total_ttc'], 0, ',', ' ') ?> FC</td>
        </tr>
        <tr>
            <td>MONTANT PAYE</td>
            <td class="text-right"><?= number_format($f['montant_paye'], 0, ',', ' ') ?> FC</td>
        </tr>
        <tr style="font-size: 13px;">
            <td class="bold">RESTE A PAYER</td>
            <td class="text-right bold"><?= number_format($f['total_ttc'] - $f['montant_paye'], 0, ',', ' ') ?> FC</td>
        </tr>
    </table>

    <div class="line"></div>
    <div class="text-center">
        <p>Statut: <?= strtoupper($f['statut_paiement']) ?></p>
        <p class="bold">MERCI DE VOTRE CONFIANCE !</p>
    </div>

    <div class="text-center no-print" style="margin-top:20px;">
        <button onclick="window.print()">Réimprimer</button>
        <button onclick="window.close()">Fermer</button>
    </div>

</body>
</html>