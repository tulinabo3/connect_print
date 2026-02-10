<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: ../production/dashboard.php");
    exit();
}

// --- 1. RÉCUPÉRATION DES FILTRES ---
$date_debut = $_GET['date_debut'] ?? date('Y-m-01');
$date_fin = $_GET['date_fin'] ?? date('Y-m-t');
$client = $_GET['client'] ?? '';

// --- 2. REQUÊTE ---
$sql = "SELECT f.* FROM factures f WHERE f.date_facture BETWEEN :debut AND :fin";
$params = ['debut' => $date_debut, 'fin' => $date_fin];

if (!empty($client)) {
    $sql .= " AND f.client_nom LIKE :client";
    $params['client'] = "%$client%";
}

$sql .= " ORDER BY f.date_facture ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rapports = $stmt->fetchAll();

// --- 3. CALCUL DES TOTAUX ---
$total_general = 0;
$total_encaisse = 0;
foreach ($rapports as $r) {
    $total_general += $r['total_ttc'];
    $total_encaisse += $r['montant_paye'];
}
$total_du = $total_general - $total_encaisse;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Filtré | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @media print {
            /* On cache tout le site par défaut */
            body * { visibility: hidden; }
            
            /* On affiche uniquement la zone du rapport */
            #printable-report, #printable-report * { visibility: visible; }
            
            /* On positionne en haut de page */
            #printable-report {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 0;
                margin: 0;
            }

            /* On force les bordures et on enlève les ombres pour le papier */
            .shadow-sm, .rounded-[2.5rem] { border: 1px solid #000 !important; box-shadow: none !important; border-radius: 0 !important; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd !important; padding: 8px !important; font-size: 10px; }
            
            /* Cacher le bouton s'il est à l'intérieur d'une zone visible */
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 flex text-slate-800">

    <div class="no-print">
        <?php include '../../includes/sidebar.php'; ?>
    </div>

    <main class="flex-1 ml-72 p-10">
        
        <header class="no-print mb-10">
            <h1 class="text-3xl font-black mb-6 italic">Générateur de Rapport</h1>
            <form class="bg-white p-8 rounded-[2rem] shadow-sm border flex flex-wrap gap-6 items-end">
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-2">Début</label>
                    <input type="date" name="date_debut" value="<?= $date_debut ?>" class="w-full bg-slate-50 border-none rounded-xl p-3 font-bold outline-none ring-2 ring-transparent focus:ring-indigo-500">
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-2">Fin</label>
                    <input type="date" name="date_fin" value="<?= $date_fin ?>" class="w-full bg-slate-50 border-none rounded-xl p-3 font-bold outline-none ring-2 ring-transparent focus:ring-indigo-500">
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-2">Client</label>
                    <input type="text" name="client" value="<?= htmlspecialchars($client) ?>" placeholder="Nom du client..." class="w-full bg-slate-50 border-none rounded-xl p-3 font-bold outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <button type="submit" class="bg-slate-900 text-white px-8 py-3 rounded-xl font-black">FILTRER</button>
                <button type="button" onclick="window.print()" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-black flex items-center shadow-lg">
                    <i data-lucide="printer" class="w-4 h-4 mr-2"></i> IMPRIMER
                </button>
            </form>
        </header>

        <div id="printable-report" class="bg-white p-10 rounded-[2.5rem] shadow-sm border border-slate-100">
            
            <div class="hidden print:block text-center border-b-2 border-black pb-6 mb-8">
                <h1 class="text-2xl font-black uppercase italic">CONNECT-PRINT</h1>
                <p class="text-xs font-bold uppercase tracking-widest">Rapport de Facturation Détaillé</p>
                <p class="text-[10px] mt-2">
                    Période du <b><?= date('d/m/Y', strtotime($date_debut)) ?></b> au <b><?= date('d/m/Y', strtotime($date_fin)) ?></b>
                    <?= !empty($client) ? " | Client : <b>".strtoupper(htmlspecialchars($client))."</b>" : "" ?>
                </p>
            </div>

            <div class="flex justify-between items-center mb-8 no-print">
                <h2 class="font-black text-sm uppercase tracking-widest text-slate-400 flex items-center">
                    <i data-lucide="file-spreadsheet" class="mr-2 w-5 h-5"></i> Résultats du filtre
                </h2>
                <span class="bg-slate-100 text-slate-600 px-4 py-1 rounded-full text-[10px] font-bold">
                    <?= count($rapports) ?> facture(s) trouvée(s)
                </span>
            </div>

            <table class="w-full text-left mb-10">
                <thead>
                    <tr class="text-[10px] font-black uppercase text-slate-400 border-b">
                        <th class="py-4">Date</th>
                        <th class="py-4">N° Facture</th>
                        <th class="py-4">Client</th>
                        <th class="py-4 text-right">Total TTC</th>
                        <th class="py-4 text-right">Montant Payé</th>
                    </tr>
                </thead>
                <tbody class="text-xs">
                    <?php foreach ($rapports as $r): ?>
                    <tr class="border-b border-slate-50">
                        <td class="py-4"><?= date('d/m/Y', strtotime($r['date_facture'])) ?></td>
                        <td class="py-4 font-bold">#<?= $r['numero_facture'] ?></td>
                        <td class="py-4 uppercase font-black"><?= htmlspecialchars($r['client_nom']) ?></td>
                        <td class="py-4 text-right"><?= number_format($r['total_ttc'], 0, ',', ' ') ?> FC</td>
                        <td class="py-4 text-right font-black text-green-600"><?= number_format($r['montant_paye'], 0, ',', ' ') ?> FC</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="flex justify-end mt-10">
                <div class="w-full md:w-80 space-y-2">
                    <div class="flex justify-between text-[10px] font-black uppercase text-slate-400">
                        <span>Somme Totale Facturée</span>
                        <span><?= number_format($total_general, 0, ',', ' ') ?> FC</span>
                    </div>
                    <div class="flex justify-between text-[10px] font-black uppercase text-green-600">
                        <span>Somme Totale Encaissée</span>
                        <span><?= number_format($total_encaisse, 0, ',', ' ') ?> FC</span>
                    </div>
                    <div class="flex justify-between text-lg font-black bg-slate-900 text-white p-5 rounded-2xl mt-4">
                        <span class="text-xs uppercase">Reste Dû</span>
                        <span><?= number_format($total_du, 0, ',', ' ') ?> FC</span>
                    </div>
                </div>
            </div>

            <div class="hidden print:flex justify-between mt-20 px-6">
                <div class="text-center w-48 border-t border-black pt-2">
                    <p class="text-[9px] font-black uppercase tracking-tighter">Visa Comptabilité</p>
                </div>
                <div class="text-center w-48 border-t border-black pt-2">
                    <p class="text-[9px] font-black uppercase tracking-tighter">Direction Générale</p>
                </div>
            </div>
        </div>

    </main>

    <script>lucide.createIcons();</script>
</body>
</html>