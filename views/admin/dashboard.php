<?php
session_start();
require_once '../../config/db.php';
// require_once '../../core/auth.php'; // Décommentez si le fichier existe

// Sécurité : Seuls admin et superadmin peuvent entrer ici
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

// --- 1. RÉCUPÉRATION DES CHIFFRES CLÉS ---

// Ventes du jour (Somme des montants payés aujourd'hui)
$totalVentesAuj = $pdo->query("SELECT SUM(montant_paye) FROM factures WHERE DATE(date_facture) = CURDATE()")->fetchColumn() ?? 0;

// Commandes actives (Tout ce qui n'est pas 'termine')
$commandesActives = $pdo->query("SELECT COUNT(*) FROM production_jobs WHERE statut != 'pret'")->fetchColumn() ?? 0;

// Alertes stock (Articles sous le seuil d'alerte)
$alertesStock = $pdo->query("SELECT COUNT(*) FROM produits_stock WHERE quantite_actuelle <= seuil_alerte")->fetchColumn() ?? 0;

// Dépenses du mois (Si vous avez une table depenses, sinon 0 par défaut)
 $totalDepenses = $pdo->query("SELECT SUM(montant) FROM depenses WHERE MONTH(date_depense) = MONTH(CURDATE())")->fetchColumn() ?? 0;


// --- 2. DERNIÈRES FACTURES ---
$stmtFactures = $pdo->query("SELECT * FROM factures ORDER BY date_facture DESC LIMIT 5");
$dernieresFactures = $stmtFactures->fetchAll();

// --- 3. ÉTAT DE L'ATELIER (Exemple basé sur les types de jobs) ---
$totalJobs = $pdo->query("SELECT COUNT(*) FROM production_jobs WHERE statut != 'pret'")->fetchColumn() ?: 1;
$numJobsImpression = $pdo->query("SELECT COUNT(*) FROM production_jobs WHERE statut = 'attente'")->fetchColumn();
$percentImpression = ($numJobsImpression / $totalJobs) * 100;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'print-blue': '#077bec',
                        'print-orange': '#ff6c00',
                        'print-dark': '#1e293b'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        
        <header class="flex justify-between items-center mb-10">
            <div>
                <h1 class="text-3xl font-black text-print-dark">Tableau de bord</h1>
                <p class="text-slate-500 font-medium">Vue d'ensemble des activités de l'imprimerie.</p>
            </div>
            <div class="flex items-center space-x-4">
                <div class="text-right mr-4">
                    <p class="text-xs font-bold text-slate-400 uppercase">Aujourd'hui</p>
                    <p class="font-bold text-print-dark"><?= date('d F Y') ?></p>
                </div>
                <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-100">
                    <i data-lucide="calendar" class="text-print-blue"></i>
                </div>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
            
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="bg-blue-50 p-3 rounded-xl text-print-blue"><i data-lucide="banknote"></i></div>
                </div>
                <p class="text-slate-400 text-xs font-bold mb-1">Encaissements (Auj.)</p>
                <p class="text-2xl font-black text-print-dark"><?= number_format($totalVentesAuj, 0, ',', ' ') ?> FC</p>
            </div>

            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="bg-orange-50 p-3 rounded-xl text-print-orange"><i data-lucide="shopping-bag"></i></div>
                </div>
                <p class="text-slate-400 text-xs font-bold mb-1">Commandes actives</p>
                <p class="text-2xl font-black text-print-dark"><?= $commandesActives ?></p>
            </div>

            <div class="bg-white p-6 rounded-[2rem] shadow-sm border <?= $alertesStock > 0 ? 'border-red-200 bg-red-50' : 'border-slate-100' ?> transition-all">
                <div class="flex justify-between items-start mb-4">
                    <div class="<?= $alertesStock > 0 ? 'bg-red-500 text-white' : 'bg-green-50 text-green-600' ?> p-3 rounded-xl">
                        <i data-lucide="package-search"></i>
                    </div>
                </div>
                <p class="text-slate-400 text-xs font-bold mb-1">Alertes stock</p>
                <p class="text-2xl font-black <?= $alertesStock > 0 ? 'text-red-600' : 'text-green-600' ?>">
                    <?= $alertesStock ?> article<?= $alertesStock > 1 ? 's' : '' ?>
                </p>
            </div>

            <div class="bg-print-dark p-6 rounded-[2rem] shadow-lg text-white">
                <div class="flex justify-between items-start mb-4">
                    <div class="bg-white/10 p-3 rounded-xl"><i data-lucide="trending-up"></i></div>
                </div>
                <p class="text-slate-400 text-xs font-bold mb-1">Dépenses (Mois)</p>
                <p class="text-2xl font-black tracking-tight"><?= number_format($totalDepenses, 0, ',', ' ') ?> FC</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="font-black text-print-dark text-lg">Dernières factures</h3>
                    <a href="ventes.php" class="text-print-blue text-xs font-bold hover:underline">Voir tout</a>
                </div>
                
                <div class="space-y-4">
                    <?php foreach($dernieresFactures as $f): ?>
                    <div class="flex items-center justify-between p-4 hover:bg-slate-50 rounded-2xl transition-all border border-transparent hover:border-slate-100">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-500 font-bold text-xs uppercase">
                                <?= substr($f['client_nom'], 0, 2) ?>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-print-dark">#<?= $f['numero_facture'] ?></p>
                                <p class="text-[10px] text-slate-400 font-medium">Client : <?= htmlspecialchars($f['client_nom']) ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-black text-print-dark"><?= number_format($f['total_ttc'], 0) ?> FC</p>
                            <span class="text-[9px] px-2 py-0.5 <?= $f['statut_paiement'] == 'payé' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?> rounded-full font-bold uppercase">
                                <?= $f['statut_paiement'] ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8">
                <h3 class="font-black text-print-dark text-lg mb-8">État de l'atelier</h3>
                <div class="space-y-6">
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-2">
                            <span class="text-slate-400 uppercase">Jobs en Impression</span>
                            <span class="text-print-blue"><?= round($percentImpression) ?>%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="bg-print-blue h-full" style="width: <?= $percentImpression ?>%"></div>
                        </div>
                    </div>
                </div>

                <?php if($alertesStock > 0): ?>
                <div class="mt-10 p-6 bg-red-50 rounded-3xl border border-red-100">
                    <p class="text-red-600 font-bold text-sm mb-2">Alerte Stock</p>
                    <p class="text-[11px] text-red-800 leading-relaxed">
                        Attention, <?= $alertesStock ?> article(s) sont presque épuisés. Vérifiez la gestion du stock pour éviter un arrêt de production.
                    </p>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>