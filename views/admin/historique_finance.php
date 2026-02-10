<?php
session_start();
require_once '../../config/db.php';

// Changement vers superadmin comme demandé dans votre code
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: ../production/dashboard.php");
    exit();
}

// --- 1. FONCTION DE CALCUL POUR LES STATISTIQUES (ECRAN UNIQUEMENT) ---
function getStats($pdo, $periode) {
    $where = "";
    if($periode == 'jour') $where = "WHERE DATE(date_facture) = CURDATE()";
    elseif($periode == 'semaine') $where = "WHERE YEARWEEK(date_facture, 1) = YEARWEEK(CURDATE(), 1)";
    elseif($periode == 'mois') $where = "WHERE MONTH(date_facture) = MONTH(CURDATE()) AND YEAR(date_facture) = YEAR(CURDATE())";
    elseif($periode == 'annee') $where = "WHERE YEAR(date_facture) = YEAR(CURDATE())";

    $sql_e = "SELECT SUM(montant_paye) FROM factures " . $where;
    $entrees = $pdo->query($sql_e)->fetchColumn() ?: 0;

    $where_d = str_replace('date_facture', 'date_depense', $where);
    $and_statut = (empty($where_d)) ? "WHERE statut='approuvé'" : " AND statut='approuvé'";
    $sql_s = "SELECT SUM(montant) FROM depenses " . $where_d . $and_statut;
    $sorties = $pdo->query($sql_s)->fetchColumn() ?: 0;

    return ['e' => $entrees, 's' => $sorties, 'n' => ($entrees - $sorties)];
}

$stats_j = getStats($pdo, 'jour');
$stats_s = getStats($pdo, 'semaine');
$stats_m = getStats($pdo, 'mois');
$stats_a = getStats($pdo, 'annee');

// --- 2. LOGIQUE DE RECHERCHE FILTRÉE ---
$search = $_GET['q'] ?? '';
$results = [];

if (!empty($search)) {
    $searchTerm = "%$search%";
    $sql_search = "SELECT DISTINCT f.* FROM factures f 
                   LEFT JOIN facture_details fd ON f.id = fd.facture_id 
                   WHERE f.client_nom LIKE :q1 
                   OR f.numero_facture LIKE :q2 
                   OR fd.designation LIKE :q3 
                   ORDER BY f.date_facture DESC";
                   
    $stmt = $pdo->prepare($sql_search);
    $stmt->execute(['q1' => $searchTerm, 'q2' => $searchTerm, 'q3' => $searchTerm]);
    $results = $stmt->fetchAll();
} else {
    $results = $pdo->query("SELECT * FROM factures ORDER BY date_facture DESC LIMIT 20")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique & Rapports | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @media print {
            /* 1. On cache TOUT par défaut */
            body * { visibility: hidden; }
            
            /* 2. On affiche uniquement le bloc du tableau et son contenu */
            #printable-area, #printable-area * { visibility: visible; }
            
            /* 3. On positionne le tableau en haut à gauche de la page imprimée */
            #printable-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            /* 4. On cache les éléments spécifiques à l'intérieur du bloc (comme le bouton action) */
            .no-print { display: none !important; }
            
            /* 5. Optimisation du tableau pour le papier */
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd !important; padding: 8px !important; font-size: 10px; }
        }
    </style>
</head>
<body class="bg-slate-50 flex text-slate-800">

    <div class="no-print">
        <?php include '../../includes/sidebar.php'; ?>
    </div>

    <main class="flex-1 ml-72 p-10">
        <header class="flex justify-between items-center mb-10 no-print">
            <div>
                <h1 class="text-3xl font-black italic">Historique Général</h1>
                <p class="text-slate-400 font-bold text-[10px] uppercase">Statistiques et Recherche</p>
            </div>
            <a href="rapport_detaille.php" class="bg-slate-900 px-6 py-3 rounded-xl text-white hover:text-white-800 font-bold">Rapport Filtre</a>
            <!-- <button onclick="window.print()" class="bg-slate-900 text-white px-6 py-3 rounded-xl font-bold flex items-center shadow-lg hover:bg-black transition-all">
                <i data-lucide="printer" class="w-4 h-4 mr-2"></i> Imprimer les factures
            </button> -->
            
        </header>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-10 no-print">
            <?php 
            $periodes = ['Aujourd\'hui' => $stats_j, 'Cette Semaine' => $stats_s, 'Ce Mois' => $stats_m, 'Cette Année' => $stats_a];
            foreach($periodes as $nom => $data): ?>
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100">
                <p class="text-[9px] font-black text-slate-400 uppercase mb-2"><?= $nom ?></p>
                <div class="space-y-1">
                    <p class="text-green-600 font-bold text-xs">+ <?= number_format($data['e'], 0, ',', ' ') ?> FC</p>
                    <p class="text-red-500 font-bold text-xs">- <?= number_format($data['s'], 0, ',', ' ') ?> FC</p>
                    <div class="pt-2 border-t mt-2">
                        <p class="text-lg font-black text-slate-900"><?= number_format($data['n'], 0, ',', ' ') ?> FC</p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white p-4 rounded-[2rem] shadow-sm border mb-8 no-print">
            <form method="GET" class="flex gap-4">
                <div class="flex-1 relative">
                    <i data-lucide="search" class="absolute left-4 top-4 text-slate-400 w-5 h-5"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Rechercher un client, N° de facture ou matériel..." 
                           class="w-full bg-slate-50 border-none rounded-2xl p-4 pl-12 outline-none focus:ring-2 focus:ring-indigo-500 font-medium">
                </div>
                <button type="submit" class="bg-indigo-600 text-white px-8 rounded-2xl font-black">RECHERCHER</button>
            </form>
        </div>

        <div id="printable-area">
            <div class="hidden print:block mb-6 border-b-2 border-black pb-4">
                <h1 class="text-xl font-black">RAPPORT DES FACTURATIONS - CONNECT-PRINT</h1>
                <p class="text-sm">Date d'édition : <?= date('d/m/Y H:i') ?></p>
            </div>

            <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-6 border-b flex justify-between items-center bg-slate-50/50 no-print">
                    <h2 class="font-black text-sm uppercase tracking-widest">Détails des factures</h2>
                    <span class="text-[10px] bg-indigo-100 text-indigo-600 px-3 py-1 rounded-full font-bold">
                        <?= count($results) ?> résultat(s)
                    </span>
                </div>
                
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[10px] font-black text-slate-400 uppercase tracking-tighter">
                        <tr>
                            <th class="p-6">Date</th>
                            <th class="p-6">N° Facture</th>
                            <th class="p-6">Client</th>
                            <th class="p-6">Total TTC</th>
                            <th class="p-6">Payé</th>
                            <th class="p-6">Reste</th>
                            <th class="p-6 no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($results as $row): 
                            $reste = $row['total_ttc'] - $row['montant_paye'];
                        ?>
                        <tr class="hover:bg-slate-50/50 transition-all">
                            <td class="p-6 text-xs text-slate-500"><?= date('d/m/Y', strtotime($row['date_facture'])) ?></td>
                            <td class="p-6 font-bold text-indigo-600">#<?= $row['numero_facture'] ?></td>
                            <td class="p-6 font-black text-slate-800 uppercase text-xs"><?= htmlspecialchars($row['client_nom']) ?></td>
                            <td class="p-6 font-bold text-xs"><?= number_format($row['total_ttc'], 0, ',', ' ') ?></td>
                            <td class="p-6 font-bold text-green-600 text-xs"><?= number_format($row['montant_paye'], 0, ',', ' ') ?></td>
                            <td class="p-6 font-bold <?= $reste > 0 ? 'text-red-500' : 'text-slate-300' ?> text-xs">
                                <?= number_format($reste, 0, ',', ' ') ?>
                            </td>
                            <td class="p-6 no-print">
                                <button class="text-slate-400 hover:text-indigo-600"><i data-lucide="eye" class="w-5 h-5"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if(empty($results)): ?>
                    <div class="p-20 text-center text-slate-400 italic">Aucune donnée trouvée.</div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>