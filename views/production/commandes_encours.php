<?php
session_start();
require_once '../../config/db.php';

// 1. Détection de l'action de validation (Via l'URL)
if (isset($_GET['action']) && $_GET['action'] === 'terminer' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    try {
        $stmt = $pdo->prepare("UPDATE production_jobs SET statut = 'pret' WHERE id_job = ?");
        $stmt->execute([$id]);
        
        // Redirection propre pour éviter de valider deux fois en rafraîchissant
        header("Location: commandes_encours.php?success=1");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// 2. Récupération des commandes
$sql = "SELECT pj.id_job as id_job, pj.statut, pj.note_technique, f.numero_facture, f.client_nom 
        FROM production_jobs pj 
        JOIN factures f ON pj.facture_id = f.id 
        WHERE pj.statut != 'pret' 
        ORDER BY pj.id_job DESC";
$commandes = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commandes en cours</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-8">
        <h1 class="text-2xl font-black text-slate-800 mb-6">Commandes en cours</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-500 text-white p-4 rounded-xl mb-6 shadow-lg">
                Commande terminée avec succès !
            </div>
        <?php endif; ?>

        <div class="space-y-4">
            <?php foreach ($commandes as $cmd): ?>
                <div class="bg-white p-6 rounded-[2rem] shadow-sm flex justify-between items-center border border-slate-100">
                    <div>
                        <p class="font-bold text-lg text-slate-800"><?= htmlspecialchars($cmd['client_nom']) ?></p>
                        <p class="text-xs text-slate-400 font-mono">#<?= $cmd['numero_facture'] ?></p>
                        <p class="text-sm text-slate-500 mt-2 italic"><?= htmlspecialchars($cmd['note_technique']) ?></p>
                    </div>

                    <a href="commandes_encours.php?action=terminer&id=<?= $cmd['id_job'] ?>" 
                       onclick="return confirm('Confirmer la fin de ce travail ?')"
                       class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-2xl font-bold flex items-center transition-all">
                        <i data-lucide="check" class="w-5 h-5 mr-2"></i> Valider la fin
                    </a>
                </div>
            <?php endforeach; ?>

            <?php if (empty($commandes)): ?>
                <p class="text-center text-slate-400 py-10">Aucune commande en cours.</p>
            <?php endif; ?>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>