<?php
session_start();
require_once '../../config/db.php';
require_once '../../core/auth.php';

// Sécurité : Seuls admin et superadmin
if ($_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

// Simulation de données de ventes (à remplacer par SELECT * FROM ventes)
$ventes = [
    ['id' => '2026-001', 'client' => 'Goma Tech SARL', 'date' => '19/01/2026', 'montant' => 150000, 'statut' => 'payé'],
    ['id' => '2026-002', 'client' => 'Ets. Malkia', 'date' => '19/01/2026', 'montant' => 45000, 'statut' => 'en attente'],
    ['id' => '2026-003', 'client' => 'Paroisse St. Esprit', 'date' => '18/01/2026', 'montant' => 320000, 'statut' => 'payé'],
    ['id' => '2026-004', 'client' => 'John Doe', 'date' => '18/01/2026', 'montant' => 12000, 'statut' => 'annulé'],
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique des ventes | Connect-Print</title>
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
                <h1 class="text-3xl font-black text-print-dark">Journal des ventes</h1>
                <p class="text-slate-500 font-medium text-sm">Consultez et gérez toutes les transactions de l'imprimerie.</p>
            </div>
            <div class="flex space-x-3">
                <button class="bg-white border border-slate-200 text-print-dark px-5 py-3 rounded-2xl font-bold flex items-center shadow-sm hover:bg-slate-50">
                    <i data-lucide="download" class="w-4 h-4 mr-2"></i>
                    Exporter (.xlsx)
                </button>
                <a href="../caissier/pos.php" class="bg-print-orange text-white px-6 py-3 rounded-2xl font-bold flex items-center shadow-lg hover:scale-105 transition-all">
                    <i data-lucide="plus" class="w-5 h-5 mr-2"></i>
                    Nouvelle vente
                </a>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-slate-400 text-[11px] font-bold uppercase mb-1">Total encaissé (Mois)</p>
                <p class="text-2xl font-black text-print-dark">5 420 000 FC</p>
            </div>
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-slate-400 text-[11px] font-bold uppercase mb-1">Factures impayées</p>
                <p class="text-2xl font-black text-print-orange">12</p>
            </div>
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-slate-400 text-[11px] font-bold uppercase mb-1">Nombre de ventes (Auj.)</p>
                <p class="text-2xl font-black text-print-blue">24</p>
            </div>
        </div>

        <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-slate-50/50 border-b border-slate-50">
                    <tr>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase">Référence</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase">Client</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase">Date</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase">Montant</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase">Statut</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php foreach ($ventes as $v): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors group">
                        <td class="p-6 font-bold text-print-blue text-sm">#<?= $v['id'] ?></td>
                        <td class="p-6 text-sm font-bold text-print-dark"><?= $v['client'] ?></td>
                        <td class="p-6 text-sm text-slate-500 font-medium"><?= $v['date'] ?></td>
                        <td class="p-6 text-sm font-black text-print-dark"><?= number_format($v['montant'], 0, ',', ' ') ?> FC</td>
                        <td class="p-6 text-sm">
                            <?php if ($v['statut'] === 'payé'): ?>
                                <span class="bg-green-100 text-green-600 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter">Payé</span>
                            <?php elseif ($v['statut'] === 'en attente'): ?>
                                <span class="bg-orange-100 text-print-orange px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter">En attente</span>
                            <?php else: ?>
                                <span class="bg-slate-100 text-slate-400 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter">Annulé</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-6 text-right">
                            <div class="flex justify-end space-x-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button title="Imprimer reçu" class="p-2 hover:bg-blue-50 text-print-blue rounded-lg">
                                    <i data-lucide="printer" class="w-4 h-4"></i>
                                </button>
                                <button title="Détails" class="p-2 hover:bg-slate-100 text-slate-400 rounded-lg">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>