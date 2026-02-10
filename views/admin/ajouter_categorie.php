<?php
session_start();
require_once '../../config/db.php';

// Sécurité
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'user') {
    header("Location: ../production/dashboard.php");
    exit();
}

$message = "";
$status = "";

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'])) {
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $color_code = $_POST['color_code'];

    if (!empty($nom)) {
        try {
            // Vérification des doublons sur la colonne 'nom'
            $check = $pdo->prepare("SELECT id FROM categories WHERE nom = ?");
            $check->execute([$nom]);
            
            if ($check->rowCount() > 0) {
                $message = "Cette catégorie existe déjà.";
                $status = "error";
            } else {
                // Insertion dans les colonnes réelles : nom, description, color_code
                $stmt = $pdo->prepare("INSERT INTO categories (nom, description, color_code) VALUES (?, ?, ?)");
                $stmt->execute([$nom, $description, $color_code]);
                $message = "Catégorie créée avec succès !";
                $status = "success";
            }
        } catch (Exception $e) {
            $message = "Erreur : " . $e->getMessage();
            $status = "error";
        }
    }
}

// Récupération des catégories existantes
$all_categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramètres Catégories | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <header class="mb-10">
            <h1 class="text-3xl font-black text-slate-800">Gestion des Catégories</h1>
            <p class="text-slate-500 font-medium">Configurez les types de supports et consommables.</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-1 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8 h-fit">
                <h2 class="text-xl font-black text-slate-800 mb-6 italic">Nouvelle catégorie</h2>

                <?php if($message): ?>
                    <div class="<?= $status === 'success' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?> p-4 rounded-2xl mb-6 font-bold text-xs text-center italic">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-5">
                    <div>
                        <input type="text" name="nom" placeholder="Nom (ex: Supports rigides)" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all font-bold text-slate-700">
                    </div>

                    <div>
                        <textarea name="description" placeholder="Description courte..." rows="3"
                                  class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-blue-500 transition-all text-sm"></textarea>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block">Couleur d'identification</label>
                        <input type="color" name="color_code" value="#077bec"
                               class="w-full h-12 bg-slate-50 border-none rounded-2xl p-1 cursor-pointer outline-none">
                    </div>

                    <button type="submit" class="w-full bg-[#077bec] hover:bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-lg transition-all flex items-center justify-center transform hover:scale-[1.01]">
                        <i data-lucide="save" class="w-5 h-5 mr-2"></i> Enregistrer
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8">
                <h2 class="text-xl font-black text-slate-800 mb-6">Liste des catégories</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach($all_categories as $c): ?>
                    <div class="p-5 rounded-3xl border border-slate-100 bg-slate-50/50 flex items-center space-x-4">
                        <div class="w-3 h-10 rounded-full" style="background-color: <?= $c['color_code'] ?>;"></div>
                        <div class="flex-1">
                            <h3 class="font-bold text-slate-800"><?= htmlspecialchars($c['nom']) ?></h3>
                            <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($c['description']) ?></p>
                        </div>
                        <button class="text-slate-300 hover:text-red-500 transition-colors">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>

                    <?php if(empty($all_categories)): ?>
                        <div class="col-span-2 py-20 text-center">
                            <i data-lucide="folder-plus" class="w-12 h-12 text-slate-200 mx-auto mb-4"></i>
                            <p class="text-slate-400 italic">Aucune catégorie pour le moment.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>