<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: ../production/dashboard.php");
    exit();
}

$date_filtre = date('Y-m-d');

// --- CALCULS POUR LE BILAN (ECRAN SEULEMENT) ---
$stmt_e = $pdo->prepare("SELECT SUM(montant_paye) FROM factures WHERE DATE(date_facture) = ?");
$stmt_e->execute([$date_filtre]);
$total_entrees = $stmt_e->fetchColumn() ?: 0;

$stmt_s = $pdo->prepare("SELECT SUM(montant) FROM depenses WHERE statut = 'approuvé' AND DATE(date_depense) = ?");
$stmt_s->execute([$date_filtre]);
$total_sorties = $stmt_s->fetchColumn() ?: 0;

$solde = $total_entrees - $total_sorties;

// --- LISTES POUR ECRAN ET IMPRESSION ---
$stmt_cmd = $pdo->prepare("SELECT numero_facture, client_nom, montant_paye FROM factures WHERE DATE(date_facture) = ? ORDER BY date_facture DESC");
$stmt_cmd->execute([$date_filtre]);
$commandes_jour = $stmt_cmd->fetchAll();

$stmt_dep = $pdo->prepare("SELECT d.motif, d.montant, u.nom FROM depenses d JOIN users u ON d.user_id = u.id WHERE DATE(d.date_depense) = ? AND d.statut = 'approuvé'");
$stmt_dep->execute([$date_filtre]);
$depenses_jour = $stmt_dep->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Caisse - <?= $date_filtre ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* CONFIGURATION DE L'IMPRESSION */
        @media print {
            /* Cacher la sidebar, le bouton imprimer et la section BILAN */
            .no-print, aside, button, #bilan-cartes { display: none !important; }
            
            /* Ajuster le contenu principal */
            main { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
            
            /* Forcer l'affichage des listes en noir et blanc propre */
            .bg-white { border: none !important; }
            .shadow-sm { box-shadow: none !important; }
            body { background: white !important; }
            
            /* Afficher l'entête papier */
            .print-header { display: block !important; }
        }
        .print-header { display: none; }
    </style>
</head>
<body class="bg-slate-50 flex text-slate-800 font-sans">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        
        <header class="flex justify-between items-center mb-10 no-print">
            <div>
                <h1 class="text-3xl font-black tracking-tighter italic">Rapport Quotidien</h1>
                <p class="text-slate-400 font-bold text-[10px] uppercase">Journal de caisse</p>
            </div>
            <button onclick="window.print()" class="bg-indigo-600 text-white px-8 py-3 rounded-2xl font-black flex items-center shadow-lg hover:bg-indigo-700 transition-all">
                <i data-lucide="printer" class="w-5 h-5 mr-2"></i> Imprimer les Listes
            </button>
        </header>

        <div class="print-header text-center mb-10 border-b-2 border-black pb-4">
            <h1 class="text-2xl font-black italic">CONNECT-PRINT</h1>
            <p class="text-sm font-bold uppercase tracking-widest">Détail des flux du <?= date('d/m/Y') ?></p>
        </div>

        <div id="bilan-cartes" class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <div class="bg-white p-6 rounded-[2rem] border-l-8 border-green-500 shadow-sm">
                <p class="text-[10px] font-black text-slate-400 uppercase">Recettes Totales</p>
                <p class="text-2xl font-black text-green-600"><?= number_format($total_entrees, 0, ',', ' ') ?> FC</p>
            </div>
            <div class="bg-white p-6 rounded-[2rem] border-l-8 border-red-500 shadow-sm">
                <p class="text-[10px] font-black text-slate-400 uppercase">Dépenses Totales</p>
                <p class="text-2xl font-black text-red-600"><?= number_format($total_sorties, 0, ',', ' ') ?> FC</p>
            </div>
            <div class="bg-slate-900 p-6 rounded-[2rem] text-white shadow-xl">
                <p class="text-[10px] font-black text-blue-400 uppercase">Net en Caisse</p>
                <p class="text-2xl font-black"><?= number_format($solde, 0, ',', ' ') ?> FC</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
            
            <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-slate-100">
                <h2 class="text-xs font-black uppercase text-green-600 mb-6 flex items-center border-b pb-2">
                    <i data-lucide="list-plus" class="mr-2 w-4 h-4"></i> Détail des Entrées (Ventes)
                </h2>
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-[10px] text-slate-400 border-b uppercase">
                            <th class="pb-2">Désignation</th>
                            <th class="pb-2 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($commandes_jour as $c): ?>
                        <tr class="border-b border-slate-50">
                            <td class="py-3">
                                <span class="font-bold text-slate-700"><?= $c['numero_facture'] ?></span><br>
                                <span class="text-[10px] text-slate-400 uppercase"><?= $c['client_nom'] ?></span>
                            </td>
                            <td class="py-3 text-right font-black text-green-600"><?= number_format($c['montant_paye'], 0, ',', ' ') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-slate-100">
                <h2 class="text-xs font-black uppercase text-red-600 mb-6 flex items-center border-b pb-2">
                    <i data-lucide="list-minus" class="mr-2 w-4 h-4"></i> Détail des Sorties (Dépenses)
                </h2>
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-[10px] text-slate-400 border-b uppercase">
                            <th class="pb-2">Motif</th>
                            <th class="pb-2 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($depenses_jour as $d): ?>
                        <tr class="border-b border-slate-50">
                            <td class="py-3">
                                <span class="font-bold text-slate-700 uppercase"><?= htmlspecialchars($d['motif']) ?></span><br>
                                <span class="text-[10px] text-slate-400">Par : <?= $d['nom'] ?></span>
                            </td>
                            <td class="py-3 text-right font-black text-red-600"><?= number_format($d['montant'], 0, ',', ' ') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>

        <div class="print-header mt-20 flex justify-between px-10">
            <div class="text-center border-t border-black w-48 pt-2">
                <p class="text-[10px] font-bold uppercase">Signature Caissier</p>
            </div>
            <div class="text-center border-t border-black w-48 pt-2">
                <p class="text-[10px] font-bold uppercase">Signature Direction</p>
            </div>
        </div>

    </main>

    <script>lucide.createIcons();</script>
</body>
</html>