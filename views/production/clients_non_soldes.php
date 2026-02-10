<?php
session_start();
require_once '../../config/db.php';

$show_modal = false;
$facture_data = null;

// 1. GESTION DU PAIEMENT (BOÎTE DE DIALOGUE)
if (isset($_POST['solder_id'])) {
    $id = intval($_POST['solder_id']);
    $nouveau_paiement = floatval($_POST['montant_verse']);

    try {
        $pdo->beginTransaction();
        
        // Récupérer la facture actuelle
        $stmt = $pdo->prepare("SELECT * FROM factures WHERE id = ?");
        $stmt->execute([$id]);
        $f = $stmt->fetch();

        if ($f) {
            $total_paye_cumule = $f['montant_paye'] + $nouveau_paiement;
            $nouveau_statut = ($total_paye_cumule >= $f['total_ttc']) ? 'payé' : 'en attente';

            // Mise à jour de la facture
            $update = $pdo->prepare("UPDATE factures SET montant_paye = ?, statut_paiement = ? WHERE id = ?");
            $update->execute([$total_paye_cumule, $nouveau_statut, $id]);

            $pdo->commit();

            // Préparation des données pour le Ticket POS
            $facture_data = [
                'numero' => $f['numero_facture'],
                'client' => $f['client_nom'],
                'total' => $f['total_ttc'],
                'deja_paye' => $f['montant_paye'],
                'versement' => $nouveau_paiement,
                'reste' => $f['total_ttc'] - $total_paye_cumule,
                'date' => date('d/m/Y H:i')
            ];
            $show_modal = true;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Erreur : " . $e->getMessage());
    }
}

// 2. RÉCUPÉRATION DES DETTES
$sql = "SELECT *, (total_ttc - montant_paye) as reste_a_payer 
        FROM factures 
        WHERE montant_paye < total_ttc 
        ORDER BY date_facture DESC";
$dettes = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dettes Clients | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @media print {
            body * { visibility: hidden; }
            #pos-ticket, #pos-ticket * { visibility: visible; }
            #pos-ticket { position: absolute; left: 0; top: 0; width: 80mm; }
        }
    </style>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-8">
        <header class="mb-10">
            <h1 class="text-2xl font-black text-slate-800 flex items-center">
                <i data-lucide="alert-circle" class="mr-3 text-red-500"></i> Clients non soldés
            </h1>
            <p class="text-slate-500">Liste des factures avec solde restant.</p>
        </header>

        <div class="grid gap-4">
            <?php foreach ($dettes as $d): ?>
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-800 text-lg"><?= htmlspecialchars($d['client_nom']) ?></h3>
                    <p class="text-xs font-mono text-slate-400">#<?= $d['numero_facture'] ?> | <?= date('d/m/Y', strtotime($d['date_facture'])) ?></p>
                    <div class="mt-4 flex space-x-4">
                        <span class="text-xs font-bold text-slate-400 uppercase">Total: <span class="text-slate-800"><?= number_format($d['total_ttc'], 0) ?> FC</span></span>
                        <span class="text-xs font-bold text-green-500 uppercase">Payé: <?= number_format($d['montant_paye'], 0) ?> FC</span>
                    </div>
                </div>

                <div class="text-right">
                    <p class="text-xl font-black text-red-600 mb-3"><?= number_format($d['reste_a_payer'], 0) ?> FC</p>
                    <button onclick="ouvrirPaiement(<?= $d['id'] ?>, '<?= addslashes($d['client_nom']) ?>', <?= $d['reste_a_payer'] ?>)" 
                            class="bg-[#077bec] text-white px-6 py-3 rounded-2xl font-bold hover:bg-blue-600 transition-all">
                        Encaisser
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="modal-pay" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-[60]">
            <div class="bg-white rounded-[2.5rem] p-10 w-full max-w-md shadow-2xl">
                <h2 class="text-xl font-black mb-6 italic" id="modal-title">Solder la dette</h2>
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="solder_id" id="solder_id">
                    <div>
                        <label class="text-xs font-bold text-slate-400 uppercase ml-2">Montant à verser (FC)</label>
                        <input type="number" name="montant_verse" id="montant_verse" required
                               class="w-full bg-slate-50 rounded-2xl p-5 text-2xl font-black text-[#077bec] outline-none border-2 border-transparent focus:border-blue-500 transition-all">
                    </div>
                    <div class="flex space-x-3">
                        <button type="button" onclick="document.getElementById('modal-pay').classList.add('hidden')" 
                                class="flex-1 py-4 font-bold text-slate-400 bg-slate-100 rounded-2xl">Annuler</button>
                        <button type="submit" class="flex-1 py-4 font-bold text-white bg-green-500 rounded-2xl shadow-lg shadow-green-100">Valider</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($show_modal): ?>
        <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-[100] p-4">
            <div class="bg-white rounded-[2rem] p-8 max-w-sm w-full">
                <div id="pos-ticket" class="bg-white p-4 font-mono text-[12px] text-slate-800">
                    <div class="text-center border-b border-dashed border-slate-300 pb-4 mb-4">
                        <h1 class="font-black text-lg">CONNECT-PRINT</h1>
                        <p>Recu de Paiement: <?= $facture_data['numero'] ?></p>
                        <p><?= $facture_data['date'] ?></p>
                    </div>
                    <div class="mb-4">
                        <p>CLIENT: <strong><?= strtoupper($facture_data['client']) ?></strong></p>
                    </div>
                    <div class="space-y-1 border-t border-dashed border-slate-300 pt-4">
                        <div class="flex justify-between"><span>TOTAL FACTURE:</span><span><?= number_format($facture_data['total'], 0) ?> FC</span></div>
                        <div class="flex justify-between"><span>DÉJÀ VERSÉ:</span><span><?= number_format($facture_data['deja_paye'], 0) ?> FC</span></div>
                        <div class="flex justify-between font-bold text-blue-600"><span>VERSEMENT JOUR:</span><span>+<?= number_format($facture_data['versement'], 0) ?> FC</span></div>
                        <div class="flex justify-between font-black text-lg border-t border-slate-200 mt-2 pt-2">
                            <span>RESTE:</span><span><?= number_format($facture_data['reste'], 0) ?> FC</span>
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex flex-col space-y-3">
                    <button onclick="window.print()" class="w-full bg-[#077bec] text-white py-4 rounded-2xl font-bold">Imprimer Recu</button>
                    <button onclick="window.location.href='clients_non_soldes.php'" class="w-full bg-slate-100 text-slate-500 py-4 rounded-2xl font-bold">Fermer</button>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </main>

    <script>
        lucide.createIcons();
        function ouvrirPaiement(id, nom, reste) {
            document.getElementById('solder_id').value = id;
            document.getElementById('modal-title').innerText = "Encaisser : " + nom;
            document.getElementById('montant_verse').value = reste;
            document.getElementById('modal-pay').classList.remove('hidden');
        }
    </script>
</body>
</html>