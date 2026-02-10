<?php
session_start();
require_once '../../config/db.php';

// Sécurité : Accès Admin uniquement
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

// 1. Récupération des statistiques globales du stock
$total_articles = $pdo->query("SELECT COUNT(*) FROM produits_stock")->fetchColumn();
$alertes = $pdo->query("SELECT COUNT(*) FROM produits_stock WHERE quantite_actuelle <= seuil_alerte")->fetchColumn();
$valeur_stock = $pdo->query("SELECT SUM(quantite_actuelle * prix_achat_unitaire) FROM produits_stock")->fetchColumn();

// 2. Récupération des 15 dernières consommations (Historique technique)
$sql_logs = "SELECT cl.*, p.designation, p.unite_mesure, f.numero_facture, f.client_nom 
             FROM consommation_log cl
             JOIN produits_stock p ON cl.id_stock = p.id_stock
             JOIN production_jobs pj ON cl.id_job = pj.id_job
             JOIN factures f ON pj.facture_id = f.id
             ORDER BY cl.date_saisie DESC LIMIT 15";
$historique = $pdo->query($sql_logs)->fetchAll();

// 3. Liste des articles les plus consommés (Top 5)
$sql_top = "SELECT p.designation, SUM(cl.quantite_consommee) as total_use, p.unite_mesure
            FROM consommation_log cl
            JOIN produits_stock p ON cl.id_stock = p.id_stock
            GROUP BY cl.id_stock
            ORDER BY total_use DESC LIMIT 5";
$top_conso = $pdo->query($sql_top)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vue Stock & Analyses | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <header class="flex justify-between items-center mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-800">Analyse des Stocks</h1>
                <p class="text-slate-500 font-medium">Suivi des consommations et état des matières premières.</p>
            </div>
            <div class="flex space-x-3">
                <a href="stock.php" class="bg-white border border-slate-200 text-slate-600 px-6 py-3 rounded-2xl font-bold flex items-center hover:bg-slate-50 transition-all">
                    <i data-lucide="package" class="w-5 h-5 mr-2"></i> Inventaire
                </a>
                <a href="consommation_matiere.php" class="bg-indigo-600 text-white px-6 py-3 rounded-2xl font-bold flex items-center shadow-lg shadow-indigo-100 hover:bg-indigo-700 transition-all">
                    <i data-lucide="plus-circle" class="w-5 h-5 mr-2"></i> Déclarer une sortie
                </a>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-100">
                <p class="text-xs font-black text-slate-400 uppercase mb-2">Valeur Estimée</p>
                <p class="text-3xl font-black text-slate-800"><?= number_format($valeur_stock, 0, ',', ' ') ?> <span class="text-sm font-bold text-slate-400">FC</span></p>
            </div>
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-100">
                <p class="text-xs font-black text-slate-400 uppercase mb-2">Articles en Alerte</p>
                <p class="text-3xl font-black <?= $alertes > 0 ? 'text-red-500' : 'text-green-500' ?>"><?= $alertes ?></p>
            </div>
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-100">
                <p class="text-xs font-black text-slate-400 uppercase mb-2">Total Références</p>
                <p class="text-3xl font-black text-slate-800"><?= $total_articles ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8">
                <h2 class="text-xl font-black text-slate-800 mb-8 italic">Derniers écoulements stock</h2>
                <div class="overflow-hidden">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-50">
                                <th class="pb-4">Date</th>
                                <th class="pb-4">Article</th>
                                <th class="pb-4">Commande</th>
                                <th class="pb-4 text-right">Qté Sortie</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach($historique as $log): ?>
                            <tr class="text-sm">
                                <td class="py-4 text-slate-400"><?= date('d/m H:i', strtotime($log['date_saisie'])) ?></td>
                                <td class="py-4 font-bold text-slate-700"><?= htmlspecialchars($log['designation']) ?></td>
                                <td class="py-4">
                                    <p class="text-xs font-bold text-indigo-600">FAC #<?= $log['numero_facture'] ?></p>
                                    <p class="text-[10px] text-slate-400"><?= htmlspecialchars($log['client_nom']) ?></p>
                                </td>
                                <td class="py-4 text-right font-black text-red-500">
                                    - <?= $log['quantite_consommee'] ?> <span class="text-[9px] text-slate-300"><?= $log['unite_mesure'] ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white shadow-2xl">
                <h2 class="text-lg font-black mb-8 italic">Top 5 - Consommables</h2>
                <div class="space-y-6">
                    <?php foreach($top_conso as $top): ?>
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-2">
                            <span class="text-slate-400"><?= htmlspecialchars($top['designation']) ?></span>
                            <span><?= number_format($top['total_use'], 1) ?> <?= $top['unite_mesure'] ?></span>
                        </div>
                        <div class="w-full h-1.5 bg-white/10 rounded-full overflow-hidden">
                            <div class="bg-indigo-400 h-full" style="width: 70%;"></div> </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-12 p-6 bg-white/5 rounded-3xl border border-white/10">
                    <p class="text-[11px] leading-relaxed text-slate-400">
                        <i data-lucide="info" class="w-3 h-3 inline mr-1 text-indigo-400"></i>
                        Ces données proviennent directement des déclarations de consommation effectuées par les opérateurs après chaque impression terminée.
                    </p>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>