<?php
session_start();
require_once '../../config/db.php';

// Sécurité : Accès Admin uniquement
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: ../production/dashboard.php");
    exit();
}

$message = "";

// LOGIQUE DE VALIDATION OU REJET
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action']; // 'approuve' ou 'rejete'
    $statut = ($action === 'approuve') ? 'approuvé' : 'rejeté';

    try {
        $sql = "UPDATE depenses SET statut = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$statut, $id]);
        
        $message = "La dépense a été " . $statut . " avec succès.";
    } catch (Exception $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupérer les dépenses EN ATTENTE
$attente = $pdo->query("SELECT d.*, u.nom as createur 
                        FROM depenses d 
                        JOIN users u ON d.user_id = u.id 
                        WHERE d.statut = 'en attente' 
                        ORDER BY d.date_depense DESC")->fetchAll();

// Récupérer les 10 dernières dépenses TRAITÉES
$historique = $pdo->query("SELECT d.*, u.nom as createur 
                           FROM depenses d 
                           JOIN users u ON d.user_id = u.id 
                           WHERE d.statut != 'en attente' 
                           ORDER BY d.date_depense DESC LIMIT 10")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Validation Dépenses | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <header class="mb-10 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">Validation des Flux</h1>
                <p class="text-slate-500 font-medium">Approuvez ou rejetez les demandes de décaissement.</p>
            </div>
            <div class="bg-orange-100 text-orange-600 px-6 py-3 rounded-2xl font-black flex items-center">
                <i data-lucide="alert-circle" class="mr-2 w-5 h-5"></i>
                <?= count($attente) ?> EN ATTENTE
            </div>
        </header>

        <?php if($message): ?>
            <div class="bg-white border-l-4 border-indigo-500 p-4 rounded-xl shadow-sm mb-8 text-indigo-600 font-bold italic">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <section class="mb-12">
            <div class="flex justify-between items-center border-b border-slate-200 mb-10">
    <div class="flex space-x-8">
        <a href="?tab=depenses" class="pb-4 px-2 font-black text-sm uppercase tracking-widest transition-all <?= $current_tab === 'depenses' ? 'border-b-4 border-orange-600 text-orange-600' : 'text-slate-400 hover:text-slate-600' ?>">
            <i data-lucide="hand-coins" class="inline w-4 h-4 mr-2"></i> Demandes en attente
        </a>
        <a href="?tab=historique" class="pb-4 px-2 font-black text-sm uppercase tracking-widest transition-all <?= $current_tab === 'historique' ? 'border-b-4 border-slate-800 text-slate-800' : 'text-slate-400 hover:text-slate-600' ?>">
            <i data-lucide="history" class="inline w-4 h-4 mr-2"></i> Historique
        </a>
    </div>

    <a href="rapport_caisse.php" class="mb-4 bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-2xl font-black text-xs uppercase tracking-widest flex items-center shadow-lg shadow-indigo-100 transition-all transform hover:-translate-y-1">
        <i data-lucide="bar-chart-3" class="w-4 h-4 mr-2"></i> 
        Voir le Rapport de Caisse
    </a>
</div>
            <h2 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6 ml-2">Demandes à traiter</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach($attente as $d): ?>
                <div class="bg-white rounded-[2rem] p-6 shadow-xl border border-slate-100 transform transition-hover hover:scale-[1.02]">
                    <div class="flex justify-between items-start mb-4">
                        <span class="bg-slate-100 text-slate-500 text-[10px] font-black px-3 py-1 rounded-full uppercase italic"><?= $d['categorie_depense'] ?></span>
                        <span class="text-[10px] text-slate-400 font-bold"><?= date('d/m/Y H:i', strtotime($d['date_depense'])) ?></span>
                    </div>
                    
                    <h3 class="text-lg font-black text-slate-800 mb-1"><?= htmlspecialchars($d['motif']) ?></h3>
                    <p class="text-xs text-slate-400 mb-6 italic">Demandé par : <span class="text-indigo-500 font-bold"><?= $d['createur'] ?></span></p>
                    
                    <div class="text-2xl font-black text-slate-900 mb-8">
                        <?= number_format($d['montant'], 0, ',', ' ') ?> <span class="text-xs text-slate-400">FC</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <a href="?action=approuve&id=<?= $d['id'] ?>" class="bg-green-500 hover:bg-green-600 text-white text-center py-3 rounded-xl font-black text-xs transition-all flex items-center justify-center">
                            <i data-lucide="check" class="w-4 h-4 mr-1"></i> APPROUVER
                        </a>
                        <a href="?action=rejete&id=<?= $d['id'] ?>" class="bg-red-50 hover:bg-red-100 text-red-500 text-center py-3 rounded-xl font-black text-xs transition-all flex items-center justify-center">
                            <i data-lucide="x" class="w-4 h-4 mr-1"></i> REJETER
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($attente)): ?>
                    <div class="col-span-full bg-slate-200/50 border-2 border-dashed border-slate-300 rounded-[2rem] p-12 text-center text-slate-400 font-bold">
                        Aucune demande en attente de validation.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section>
            <h2 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6 ml-2">Historique récent</h2>
            <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-black text-slate-400 uppercase">
                            <th class="p-6">Date</th>
                            <th class="p-6">Utilisateur</th>
                            <th class="p-6">Motif</th>
                            <th class="p-6">Montant</th>
                            <th class="p-6 text-right">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach($historique as $h): ?>
                        <tr class="text-sm">
                            <td class="p-6 text-slate-400"><?= date('d/m/Y', strtotime($h['date_depense'])) ?></td>
                            <td class="p-6 font-bold text-slate-700"><?= $h['createur'] ?></td>
                            <td class="p-6 text-slate-500"><?= htmlspecialchars($h['motif']) ?></td>
                            <td class="p-6 font-black text-slate-800"><?= number_format($h['montant'], 0, ',', ' ') ?> FC</td>
                            <td class="p-6 text-right">
                                <span class="px-4 py-2 rounded-full text-[10px] font-black uppercase <?= $h['statut'] === 'approuvé' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?>">
                                    <?= $h['statut'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>