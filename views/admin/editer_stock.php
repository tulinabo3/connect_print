<?php
session_start();
require_once '../../config/db.php';

// Sécurité : Seuls admin et superadmin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

$message = "";
$status = "";

// 1. Vérification de l'ID du produit
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: stock.php");
    exit();
}

$id = intval($_GET['id']);

// 2. Récupération des données du produit
$stmt = $pdo->prepare("SELECT * FROM produits_stock WHERE id_stock = ?");
$stmt->execute([$id]);
$produit = $stmt->fetch();

if (!$produit) {
    header("Location: stock.php");
    exit();
}

// 3. Récupération des catégories pour le menu déroulant
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();

// 4. Traitement de la mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $designation = $_POST['designation'];
    $category_id = $_POST['category_id'];
    $quantite = $_POST['quantite'];
    $unite = $_POST['unite'];
    $prix_achat = $_POST['prix_achat'];
    $seuil = $_POST['seuil'];

    try {
        $sql = "UPDATE produits_stock SET 
                designation = ?, 
                category_id = ?, 
                quantite_actuelle = ?, 
                unite_mesure = ?, 
                prix_achat_unitaire = ?, 
                seuil_alerte = ?,
                last_update = NOW()
                WHERE id_stock = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$designation, $category_id, $quantite, $unite, $prix_achat, $seuil, $id]);
        
        header("Location: stock.php?update_success=1");
        exit();
    } catch (Exception $e) {
        $message = "Erreur de mise à jour : " . $e->getMessage();
        $status = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Article | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10 flex flex-col items-center">
        
        <div class="w-full max-w-2xl mb-6 flex justify-between items-center">
            <a href="stock.php" class="flex items-center text-slate-400 hover:text-print-blue transition-colors font-bold text-sm">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Retour au stock
            </a>
            <span class="text-xs font-black text-slate-300 uppercase tracking-widest">ID PRODUIT:<?= $produit['id_stock'] ?></span>
        </div>

        <div class="bg-white rounded-[2.5rem] shadow-xl border border-slate-100 p-10 w-full max-w-2xl">
            <h1 class="text-2xl font-black text-slate-800 mb-8 italic">Modifier l'article</h1>

            <?php if($message): ?>
                <div class="bg-red-100 text-red-600 p-4 rounded-2xl mb-6 font-bold text-sm"><?= $message ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-6">
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Désignation du produit</label>
                    <input type="text" name="designation" value="<?= htmlspecialchars($produit['designation']) ?>" required
                           class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all font-bold text-slate-700">
                </div>

                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Catégorie</label>
                    <select name="category_id" required
                            class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all appearance-none">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($cat['id'] == $produit['category_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Stock actuel</label>
                        <input type="number" name="quantite" value="<?= $produit['quantite_actuelle'] ?>" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all font-mono font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Unité de mesure</label>
                        <input type="text" name="unite" value="<?= htmlspecialchars($produit['unite_mesure']) ?>" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Prix d'achat unit.</label>
                        <input type="number" step="0.01" name="prix_achat" value="<?= $produit['prix_achat_unitaire'] ?>" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all font-mono">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Seuil d'alerte</label>
                        <input type="number" name="seuil" value="<?= $produit['seuil_alerte'] ?>" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-orange-500 transition-all font-mono text-orange-600 font-bold">
                    </div>
                </div>

                <div class="flex space-x-3 pt-4">
                    <button type="submit" class="flex-1 bg-[#077bec] hover:bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-lg transition-all flex items-center justify-center">
                        <i data-lucide="refresh-cw" class="w-5 h-5 mr-2"></i> Mettre à jour
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>