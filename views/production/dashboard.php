<?php
session_start();
require_once '../../config/db.php';

// 1. Protection de la page : Seuls les rôles autorisés
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

$userId = $_SESSION['user_id'];

// 2. Requêtes pour les compteurs (Stats)
// Nombre de travaux en attente ou en cours
$stmtAttente = $pdo->prepare("SELECT COUNT(*) FROM production_jobs WHERE statut != 'pret'");
$stmtAttente->execute();
$travauxEnAttente = $stmtAttente->fetchColumn();

// Nombre de travaux terminés aujourd'hui
$stmtTermines = $pdo->prepare("SELECT COUNT(*) FROM production_jobs WHERE statut = 'pret' AND DATE(date_limite) = CURDATE()");
$stmtTermines->execute();
$travauxTerminesAujourdhui = $stmtTermines->fetchColumn();

// 3. Récupération de la liste des jobs (On joint avec la table factures pour le nom du client)
$sql = "SELECT pj.*, f.client_nom, f.numero_facture 
        FROM production_jobs pj
        JOIN factures f ON pj.facture_id = f.id
        WHERE pj.statut != 'pret'
        ORDER BY pj.id_job DESC";
$jobs = $pdo->query($sql)->fetchAll();

// Traitement de l'action "Marquer comme terminé" (si on clique sur le bouton)
if (isset($_GET['done_id'])) {
    $idToUpdate = $_GET['done_id'];
    $update = $pdo->prepare("UPDATE production_jobs SET statut = 'pret' WHERE id_job = ?");
    $update->execute([$idToUpdate]);
    header("Location: dashboard.php?success=job_done");
    exit();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Production | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'print-blue': '#077bec',
                        'print-orange': '#ff6c00',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-8">
        
        <header class="flex justify-between items-center mb-10">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Production</h1>
                <p class="text-slate-500">Bienvenue, <?= htmlspecialchars($_SESSION['user_nom']) ?>. Voici tes travaux du jour.</p>
            </div>
            <div class="flex items-center space-x-4">
                <span class="bg-green-100 text-green-600 px-4 py-2 rounded-full text-xs font-bold flex items-center">
                    <span class="w-2 h-2 bg-green-500 rounded-full mr-2 animate-pulse"></span> Système Connecté
                </span>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 flex items-center space-x-4">
                <div class="bg-blue-100 p-4 rounded-2xl text-print-blue">
                    <i data-lucide="clock"></i>
                </div>
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">En Attente</p>
                    <p class="text-2xl font-black text-slate-800"><?= $travauxEnAttente ?></p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 flex items-center space-x-4">
                <div class="bg-orange-100 p-4 rounded-2xl text-print-orange">
                    <i data-lucide="check-circle"></i>
                </div>
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Terminés (Auj.)</p>
                    <p class="text-2xl font-black text-slate-800"><?= $travauxTerminesAujourdhui ?></p>
                </div>
            </div>

            <div class="bg-print-blue p-6 rounded-[2rem] shadow-lg shadow-blue-200 flex items-center space-x-4 text-white">
                <div class="bg-white/20 p-4 rounded-2xl text-white">
                    <i data-lucide="trending-up"></i>
                </div>
                <div>
                    <p class="text-white/60 text-xs font-bold uppercase tracking-widest text-white">Objectif Jour</p>
                    <p class="text-2xl font-black"><?=number_format(($travauxTerminesAujourdhui*100)/($travauxEnAttente+$travauxTerminesAujourdhui),2) ?>%</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-8 border-b border-slate-50 flex justify-between items-center">
                <h2 class="font-bold text-slate-800 text-print-blue uppercase tracking-wider text-sm flex items-center">
                   <i data-lucide="list" class="w-4 h-4 mr-2"></i> File d'attente des impressions
                </h2>
                <button onclick="window.location.reload()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2 rounded-xl text-sm transition font-medium">
                    Actualiser
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50">
                            <th class="px-8 py-4 text-xs font-bold text-slate-400 uppercase tracking-widest">Client / Commande</th>
                            <th class="px-8 py-4 text-xs font-bold text-slate-400 uppercase tracking-widest">Détails techniques</th>
                            <th class="px-8 py-4 text-xs font-bold text-slate-400 uppercase tracking-widest text-center">Statut</th>
                            <th class="px-8 py-4 text-xs font-bold text-slate-400 uppercase tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($jobs)): ?>
                            <tr>
                                <td colspan="4" class="px-8 py-10 text-center text-slate-400 italic">Aucun travail en attente dans la file.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($jobs as $job): ?>
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-8 py-6">
                                    <p class="font-bold text-slate-700">Client : <?= htmlspecialchars($job['client_nom']) ?></p>
                                    <p class="text-xs text-slate-400">#<?= htmlspecialchars($job['numero_facture']) ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="max-w-xs overflow-hidden text-ellipsis whitespace-nowrap text-sm text-slate-600 font-medium">
                                        <?= htmlspecialchars($job['note_technique']) ?>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-orange-50 text-orange-500 text-[10px] font-black uppercase italic animate-pulse">
                                        <span class="w-2 h-2 bg-orange-500 rounded-full mr-2"></span> <?= htmlspecialchars($job['statut']) ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <a href="dashboard.php?done_id=<?= $job['id_job'] ?>" class="bg-green-500 hover:bg-green-600 text-white p-3 rounded-xl shadow-md transition inline-block" title="Marquer comme terminé">
                                        <i data-lucide="check" class="w-5 h-5"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>