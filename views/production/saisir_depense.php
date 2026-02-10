<?php
session_start();
require_once '../../config/db.php';

// Vérification de connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

$message = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motif = trim($_POST['motif']);
    $montant = floatval($_POST['montant']);
    $categorie = $_POST['categorie'];
    $user_id = $_SESSION['user_id'];

    if (!empty($motif) && $montant > 0) {
        try {
            $sql = "INSERT INTO depenses (motif, montant, categorie_depense, user_id) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$motif, $montant, $categorie, $user_id]);
            
            $message = "Demande de dépense envoyée avec succès !";
            $status = "success";
        } catch (Exception $e) {
            $message = "Erreur : " . $e->getMessage();
            $status = "error";
        }
    }
}

// Récupérer les 5 dernières dépenses de l'utilisateur pour suivi
$mes_depenses = $pdo->prepare("SELECT * FROM depenses WHERE user_id = ? ORDER BY date_depense DESC LIMIT 5");
$mes_depenses->execute([$_SESSION['user_id']]);
$recentes = $mes_depenses->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Saisir une dépense | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <header class="mb-10">
            <h1 class="text-3xl font-black text-slate-800">Gestion des Sorties</h1>
            <p class="text-slate-500 font-medium">Enregistrez vos besoins de fonds ou dépenses effectuées.</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
            <div class="bg-white rounded-[2.5rem] p-10 shadow-xl border border-slate-100">
                <h2 class="text-xl font-black text-slate-800 mb-8 italic flex items-center">
                    <i data-lucide="send" class="mr-3 text-orange-500"></i> Nouvelle Demande
                </h2>

                <?php if($message): ?>
                    <div class="<?= $status === 'success' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' ?> p-4 rounded-2xl mb-6 font-bold text-sm italic">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-6">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block tracking-widest">Motif / Description</label>
                        <input type="text" name="motif" placeholder="ex: Carburant pour livraison" required
                               class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-orange-500 transition-all font-bold">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block tracking-widest">Catégorie</label>
                            <select name="categorie" required class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none appearance-none">
                                <option value="Fonctionnement">Fonctionnement</option>
                                <option value="Logistique">Logistique</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-slate-400 uppercase ml-2 mb-2 block tracking-widest">Montant (FC)</label>
                            <input type="number" name="montant" placeholder="0" required
                                   class="w-full bg-slate-50 border-none rounded-2xl p-4 outline-none focus:ring-2 focus:ring-orange-500 transition-all font-black text-orange-600">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-black py-5 rounded-[2rem] shadow-lg shadow-orange-100 transition-all transform hover:scale-[1.01]">
                        Envoyer pour validation
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-[2.5rem] p-8 shadow-sm border border-slate-100">
                <h2 class="text-xl font-black text-slate-800 mb-8">Mes 5 derniers envois</h2>
                <div class="space-y-4">
                    <?php foreach($recentes as $r): ?>
                    <div class="flex items-center justify-between p-5 bg-slate-50 rounded-2xl">
                        <div class="flex-1">
                            <h3 class="font-bold text-slate-700"><?= htmlspecialchars($r['motif']) ?></h3>
                            <p class="text-[10px] text-slate-400 font-bold"><?= date('d/m/Y', strtotime($r['date_depense'])) ?></p>
                        </div>
                        <div class="text-right">
                            <p class="font-black text-slate-800"><?= number_format($r['montant'], 0, ',', ' ') ?> FC</p>
                            <span class="text-[9px] uppercase font-black px-2 py-1 rounded-full 
                                <?= $r['statut'] === 'approuvé' ? 'bg-green-100 text-green-600' : ($r['statut'] === 'rejeté' ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600') ?>">
                                <?= $r['statut'] ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if(empty($recentes)): ?>
                        <p class="text-center text-slate-400 py-10 italic">Aucune dépense saisie.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>