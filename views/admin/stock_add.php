<?php
session_start();
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "INSERT INTO produits_stock (designation, category_id, quantite_actuelle, unite_mesure, prix_achat_unitaire, seuil_alerte) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_POST['designation'], $_POST['category_id'], $_POST['quantite'], 
        $_POST['unite'], $_POST['prix'], $_POST['seuil']
    ]);
    header("Location: stock.php?success=1");
}

// On récupère les catégories pour le menu déroulant
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un Produit | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 flex">
    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <div class="max-w-xl mx-auto bg-white p-10 rounded-[2.5rem] shadow-sm">
            <h2 class="text-xl font-black text-[#1e293b] mb-6 italic">Ajouter au stock</h2>
            <form method="POST" class="space-y-4">
                <input type="text" name="designation" placeholder="Désignation (ex: Papier A4 80g)" class="w-full p-4 bg-slate-50 rounded-2xl outline-none focus:ring-2 focus:ring-[#077bec]" required>
                
                <select name="category_id" class="w-full p-4 bg-slate-50 rounded-2xl outline-none">
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="quantite" placeholder="Quantité initiale" class="p-4 bg-slate-50 rounded-2xl outline-none">
                    <input type="text" name="unite" placeholder="Unité (ex: Rames, Rouleaux)" class="p-4 bg-slate-50 rounded-2xl outline-none">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="prix" placeholder="Prix d'achat" class="p-4 bg-slate-50 rounded-2xl outline-none">
                    <input type="number" name="seuil" placeholder="Seuil d'alerte" class="p-4 bg-slate-50 rounded-2xl outline-none">
                </div>

                <button type="submit" class="w-full bg-[#077bec] text-white font-black py-4 rounded-2xl shadow-lg">Enregistrer le produit</button>
            </form>
        </div>
    </main>
</body>
</html>