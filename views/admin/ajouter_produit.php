<?php
session_start();
require_once '../../config/db.php';

// Sécurité : Seuls admin et superadmin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

// 1. Récupération des catégories pour la liste déroulante
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();

// 2. Traitement du formulaire
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $designation = $_POST['designation'];
    $category_id = $_POST['category_id'];
    $quantite = $_POST['quantite'];
    $unite = $_POST['unite'];
    $prix_achat = $_POST['prix_achat'];
    $seuil = $_POST['seuil'];

    try {
        $sql = "INSERT INTO produits_stock (designation, category_id, quantite_actuelle, unite_mesure, prix_achat_unitaire, seuil_alerte) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$designation, $category_id, $quantite, $unite, $prix_achat, $seuil]);
        
        header("Location: stock.php?success=1");
        exit();
    } catch (Exception $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter au stock | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10 flex justify-center items-center">
        
        <div class="bg-white rounded-[2.5rem] shadow-xl border border-slate-100 p-10 w-full max-w-2xl">
            <h1 class="text-2xl font-black text-slate-800 mb-8 italic">Ajouter au stock</h1>

            <?php if($message): ?>
                <div class="bg-red-100 text-red-600 p-4 rounded-xl mb-6"><?= $message ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-6">
                <div>
                    <input type="text" name="designation" placeholder="Désignation (ex: Papier A4 80g)" required
                           class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                </div>

                <div>
                    <select name="category_id" required
                            class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all appearance-none">
                        <option value="">Sélectionner une catégorie</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <input type="number" name="quantite" placeholder="Quantité initiale" required
                           class="bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                    <input type="text" name="unite" placeholder="Unité (ex: Rames, Rouleaux)" required
                           class="bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <input type="number" step="0.01" name="prix_achat" placeholder="Prix d'achat" required
                           class="bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                    <input type="number" name="seuil" placeholder="Seuil d'alerte" required
                           class="bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                </div>

                <button type="submit" class="w-full bg-[#007bff] hover:bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-lg shadow-blue-100 transition-all transform hover:scale-[1.02]">
                    Enregistrer le produit
                </button>
            </form>
        </div>

    </main>

    <script>lucide.createIcons();</script>
</body>
</html>