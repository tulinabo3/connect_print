<?php
session_start();
require_once '../../config/db.php';

$message = "";

// Traitement de l'enregistrement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_conso'])) {
    $job_id = $_POST['job_id'];
    $produit_id = $_POST['produit_id'];
    $quantite = floatval($_POST['quantite']);

    try {
        $pdo->beginTransaction();

        // 1. Déduire du stock (Table: produits_stock)
        $update = $pdo->prepare("UPDATE produits_stock SET quantite_actuelle = quantite_actuelle - ? WHERE id_stock = ?");
        $update->execute([$quantite, $produit_id]);

        // 2. Enregistrer dans l'historique (Table: consommation_log)
        $log = $pdo->prepare("INSERT INTO consommation_log (id_job, id_stock, quantite_consommee) VALUES (?, ?, ?)");
        $log->execute([$job_id, $produit_id, $quantite]);

        $pdo->commit();
        $message = "Consommation enregistrée ! Le stock a été mis à jour.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupérer les commandes terminées pour la liste
$commandes = $pdo->query("SELECT pj.id_job, f.client_nom, f.numero_facture 
                         FROM production_jobs pj 
                         JOIN factures f ON pj.facture_id = f.id 
                         WHERE pj.statut = 'pret' 
                         ORDER BY pj.id_job DESC LIMIT 15")->fetchAll();

// Récupérer les articles en stock
$produits = $pdo->query("SELECT id_stock, designation, unite_mesure, quantite_actuelle FROM produits_stock ORDER BY designation ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Consommation Technique | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10 flex flex-col items-center">
        
        <div class="bg-white rounded-[3rem] shadow-xl border border-slate-100 p-12 w-full max-w-2xl">
            <header class="mb-10 text-center">
                <div class="bg-indigo-50 w-20 h-20 rounded-[2rem] flex items-center justify-center mx-auto mb-6 text-indigo-600">
                    <i data-lucide="layers" class="w-10 h-10"></i>
                </div>
                <h1 class="text-3xl font-black text-slate-800 italic">Consommation Matière</h1>
                <p class="text-slate-400 font-medium">Liez les consommables utilisés à un travail terminé.</p>
            </header>

            <?php if($message): ?>
                <div class="bg-green-500 text-white p-4 rounded-2xl mb-8 text-center font-bold shadow-lg shadow-green-100">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-8">
                <div class="space-y-3">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-2">Sélectionner le Travail</label>
                    <select name="job_id" required class="w-full bg-slate-50 border-2 border-transparent focus:border-indigo-500 rounded-2xl p-5 outline-none transition-all appearance-none font-bold text-slate-700">
                        <option value="">-- Choisir une commande terminée --</option>
                        <?php foreach($commandes as $c): ?>
                            <option value="<?= $c['id_job'] ?>">FAC #<?= $c['numero_facture'] ?> — <?= $c['client_nom'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-3">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-2">Matière consommée</label>
                    <select name="produit_id" required class="w-full bg-slate-50 border-2 border-transparent focus:border-indigo-500 rounded-2xl p-5 outline-none transition-all appearance-none font-bold text-slate-700">
                        <option value="">-- Choisir dans le stock --</option>
                        <?php foreach($produits as $p): ?>
                            <option value="<?= $p['id_stock'] ?>"><?= $p['designation'] ?> (<?= $p['quantite_actuelle'] ?> <?= $p['unite_mesure'] ?> dispo)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-3">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-2">Quantité réelle utilisée</label>
                    <div class="relative">
                        <input type="number" step="0.01" name="quantite" placeholder="0.00" required
                               class="w-full bg-slate-50 border-2 border-transparent focus:border-indigo-500 rounded-2xl p-6 text-3xl font-black text-indigo-600 outline-none transition-all">
                    </div>
                </div>

                <button type="submit" name="enregistrer_conso" class="w-full bg-slate-900 hover:bg-indigo-600 text-white font-black py-6 rounded-[2rem] shadow-2xl transition-all transform hover:scale-[1.02] flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 mr-3"></i> VALIDER LA SORTIE STOCK
                </button>
            </form>
        </div>

    </main>

    <script>lucide.createIcons();</script>
</body>
</html>