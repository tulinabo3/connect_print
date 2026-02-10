<?php
session_start();
require_once '../../config/db.php';

// Sécurité : Seuls admin et superadmin peuvent gérer le stock
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

// 1. Récupération des catégories pour les filtres
$categories = $pdo->query("SELECT * FROM categories ORDER BY description ASC")->fetchAll();

// 2. Récupération dynamique des produits avec jointure sur les catégories
$sql = "SELECT p.*, c.description 
        FROM produits_stock p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.designation ASC";
$stocks = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du stock | Connect-Print</title>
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
                <h1 class="text-3xl font-black text-print-dark">Stock & matières</h1>
                <p class="text-slate-500 font-medium">Gérez vos inventaires et consommables d'impression.</p>
            </div>
            <a href="ajouter_produit.php" class="bg-print-blue text-white px-6 py-3 rounded-2xl font-bold flex items-center shadow-lg hover:bg-blue-600 transition-all">
                <i data-lucide="plus-circle" class="w-5 h-5 mr-2"></i>
                Ajouter un article
            </a>
        </header>

        <div class="flex flex-wrap gap-3 mb-8">
            <button class="px-6 py-2 bg-white border border-slate-200 rounded-full text-sm font-bold text-print-blue shadow-sm">Tout</button>
            <?php foreach($categories as $cat): ?>
                <button class="px-6 py-2 bg-white border border-slate-100 rounded-full text-sm font-bold text-slate-400 hover:text-print-blue transition-all">
                    <?= htmlspecialchars($cat['nom']) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase tracking-widest">Article</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase tracking-widest">Catégorie</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase tracking-widest">Quantité</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase tracking-widest">Statut</th>
                        <th class="p-6 text-xs font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($stocks)): ?>
                        <tr><td colspan="5" class="p-10 text-center text-slate-400">Aucun article en stock.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($stocks as $art): 
                        // Vérification du seuil d'alerte selon tes colonnes réelles
                        $isLow = $art['quantite_actuelle'] <= $art['seuil_alerte'];
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="p-6">
                            <p class="font-bold text-print-dark"><?= htmlspecialchars($art['designation']) ?></p>
                            <p class="text-[11px] text-slate-400 font-medium italic">ID: #STK-00<?= $art['id_stock'] ?></p>
                        </td>
                        <td class="p-6">
                            <span class="text-sm font-medium text-slate-600">
                                <?= htmlspecialchars($art['nom_categorie'] ?? 'Non classé') ?>
                            </span>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center space-x-2">
                                <span class="font-black text-print-dark"><?= number_format($art['quantite_actuelle'], 0, ',', ' ') ?></span>
                                <span class="text-[10px] font-bold text-slate-400"><?= htmlspecialchars($art['unite_mesure']) ?></span>
                            </div>
                        </td>
                        <td class="p-6">
                            <?php if ($isLow): ?>
                                <span class="flex items-center text-red-500 text-[11px] font-black uppercase">
                                    <i data-lucide="alert-triangle" class="w-3 h-3 mr-1"></i> Stock critique
                                </span>
                            <?php else: ?>
                                <span class="flex items-center text-green-500 text-[11px] font-black uppercase">
                                    <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i> Disponible
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="p-6 text-right">
                            <div class="flex justify-end space-x-2">
                                <a href="editer_stock.php?id=<?= $art['id_stock'] ?>" class="p-2 hover:bg-blue-50 text-print-blue rounded-lg transition-colors">
                                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                                </a>
                                <button title="Historique" class="p-2 hover:bg-slate-100 text-slate-400 rounded-lg transition-colors">
                                    <i data-lucide="history" class="w-4 h-4"></i>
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