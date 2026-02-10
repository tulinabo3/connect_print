<?php
session_start();
require_once '../../config/db.php';

$show_modal = false;
$facture_data = null;
$items_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $numero_facture = "FAC-" . date('Ymd') . "-" . rand(100, 999);
        $client = $_POST['client_nom'];
        $total_ttc = $_POST['total_ttc_hidden'];
        $paye = $_POST['montant_paye'];
        $createur_id = $_SESSION['user_id'] ?? 1; 
        
        $statut_p = ($total_ttc <= $paye) ? 'payé' : 'en attente';

        // 1. Insertion Facture
        $sqlF = "INSERT INTO factures (numero_facture, client_nom, total_ttc, montant_paye, statut_paiement, date_facture, createur_id) 
                 VALUES (?, ?, ?, ?, ?, NOW(), ?)";
        $stmtF = $pdo->prepare($sqlF);
        $stmtF->execute([$numero_facture, $client, $total_ttc, $paye, $statut_p, $createur_id]);
        $facture_id = $pdo->lastInsertId();

        // 2. Insertion des lignes (Détails)
        $designations = $_POST['designation'];
        $quantites = $_POST['quantite'];
        $prix_unitaires = $_POST['prix_unitaire'];

        foreach ($designations as $i => $desc) {
            $qte = floatval($quantites[$i]);
            $pu = floatval($prix_unitaires[$i]);
            $pt = $qte * $pu;

            $sqlD = "INSERT INTO facture_details (facture_id, designation, quantite, prix_unitaire, prix_total) 
                     VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sqlD)->execute([$facture_id, $desc, $qte, $pu, $pt]);
            
            $items_data[] = ['desc' => $desc, 'qte' => $qte, 'pu' => $pu, 'pt' => $pt];
        }

        // 3. Job de production groupé
        $sqlJ = "INSERT INTO production_jobs (facture_id, statut, date_limite, note_technique) 
                 VALUES (?, 'en attente', NOW(), ?)";
        $pdo->prepare($sqlJ)->execute([$facture_id, "Commande multi-produits"]);

        $pdo->commit();

        $facture_data = [
            'numero' => $numero_facture,
            'client' => $client,
            'total' => $total_ttc,
            'paye' => $paye,
            'reste' => $total_ttc - $paye,
            'date' => date('d/m/Y H:i')
        ];
        $show_modal = true;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Erreur : " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle Facture | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* CSS POUR L'INTERFACE ECRAN */
        .no-print { display: flex; }

        /* CSS SPECIFIQUE IMPRIMANTE POS */
        @media print {
            body * { visibility: hidden; margin: 0; padding: 0; }
            #pos-modal-overlay { background: none !important; backdrop-filter: none !important; }
            #pos-ticket-box { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: none !important; }
            #pos-ticket, #pos-ticket * { visibility: visible; }
            
            @page { margin: 0; size: 80mm auto; }

            #pos-ticket {
                position: absolute;
                left: 0;
                top: 0;
                width: 72mm;
                padding: 2mm;
                font-family: 'Courier New', Courier, monospace;
                font-size: 10pt;
                line-height: 1.2;
                color: #000;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <div class="max-w-4xl mx-auto bg-white p-8 rounded-[3rem] shadow-xl border border-slate-100">
            <header class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-black text-slate-800 italic flex items-center">
                    <i data-lucide="shopping-cart" class="mr-3 text-blue-600"></i> Nouvelle Facture
                </h2>
                <div class="text-slate-400 font-bold text-sm">Mode: Multi-Lignes</div>
            </header>

            <form id="commande-form" method="POST">
                <div class="mb-8">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2 block mb-2">Informations Client</label>
                    <input type="text" name="client_nom" placeholder="Nom complet du client" required 
                           class="w-full bg-slate-50 rounded-2xl p-5 outline-none border-none font-bold text-lg focus:ring-2 focus:ring-blue-500 transition-all">
                </div>

                <div class="overflow-hidden mb-4">
                    <table class="w-full border-separate border-spacing-y-2">
                        <thead>
                            <tr class="text-left text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                <th class="px-4">Désignation du travail</th>
                                <th class="px-4 w-24">Qté</th>
                                <th class="px-4 w-32">P.U (FC)</th>
                                <th class="px-4 w-32">Total</th>
                                <th class="px-4 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="items-container">
                            <tr class="item-row bg-slate-50">
                                <td class="p-2 rounded-l-2xl"><input type="text" name="designation[]" placeholder="ex: Impression Bâche 2x3m" required class="w-full p-3 bg-transparent outline-none font-medium"></td>
                                <td class="p-2"><input type="number" name="quantite[]" value="1" min="1" step="0.01" required class="w-full p-3 bg-transparent outline-none qte-input font-bold text-center"></td>
                                <td class="p-2"><input type="number" name="prix_unitaire[]" placeholder="0" required class="w-full p-3 bg-transparent outline-none pu-input font-bold"></td>
                                <td class="p-2 font-black text-blue-600 row-total">0 FC</td>
                                <td class="p-2 rounded-r-2xl"><button type="button" onclick="removeRow(this)" class="text-slate-300 hover:text-red-500 transition-colors"><i data-lucide="x-circle"></i></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button type="button" onclick="addRow()" class="flex items-center text-blue-600 font-black text-xs uppercase tracking-widest mb-10 hover:opacity-70 transition-all">
                    <i data-lucide="plus-circle" class="mr-2 w-4 h-4"></i> Ajouter un article
                </button>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 border-t pt-10">
                    <div class="space-y-6">
                        <div class="bg-slate-900 p-6 rounded-[2rem] text-white flex justify-between items-center shadow-2xl">
                            <span class="font-bold text-slate-400">NET À PAYER :</span>
                            <span id="grand-total-display" class="text-3xl font-black">0 FC</span>
                            <input type="hidden" name="total_ttc_hidden" id="grand-total-input">
                        </div>
                    </div>
                    <div class="space-y-6">
                        <input type="number" name="montant_paye" placeholder="Montant versé par le client..." required 
                               class="w-full bg-orange-50 text-orange-600 rounded-[2rem] p-6 outline-none font-black text-2xl border-2 border-transparent focus:border-orange-200">
                        <button type="submit" class="w-full bg-blue-600 text-white font-black py-6 rounded-[2rem] shadow-xl hover:bg-blue-700 transition-all transform hover:scale-[1.01]">
                            Enregistrer & Imprimer Ticket
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($show_modal): ?>
        <div id="pos-modal-overlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 no-print">
            <div id="pos-ticket-box" class="bg-white rounded-[2.5rem] p-8 shadow-2xl max-w-sm w-full">
                
                <div id="pos-ticket" class="p-1 text-black font-mono">
                    <div class="text-center mb-4">
                        <div class="inline-block border-4 border-black px-2 py-1 mb-1">
                            <h1 class="font-black text-xl tracking-tighter">CONNECT-PRINT</h1>
                        </div>
                        <p class="text-[9px] uppercase font-bold tracking-widest">Imprimerie ya bana gemena</p>
                        <p class="text-[9px]">Gemena, RDC • +243 000 000 000</p>
                    </div>

                    <div class="border-b border-dashed border-black pb-2 mb-2">
                        <p class="text-[10px]">FAC: <strong><?= $facture_data['numero'] ?></strong></p>
                        <p class="text-[10px]">Date: <?= $facture_data['date'] ?></p>
                        <p class="text-[10px]">Client: <strong><?= strtoupper($facture_data['client']) ?></strong></p>
                    </div>

                    <table class="w-full text-[10px] mb-4">
                        <tr class="border-b border-black">
                            <th class="text-left pb-1">DESCRIPTION</th>
                            <th class="text-center pb-1">QTE</th>
                            <th class="text-right pb-1">TOTAL</th>
                        </tr>
                        <?php foreach($items_data as $item): ?>
                        <tr>
                            <td class="py-1 uppercase"><?= substr($item['desc'], 0, 18) ?></td>
                            <td class="text-center py-1"><?= $item['qte'] ?></td>
                            <td class="text-right py-1"><?= number_format($item['pt'], 0, '', ' ') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <div class="border-t-2 border-black pt-2 text-[11px] space-y-1">
                        <div class="flex justify-between font-black text-sm"><span>TOTAL:</span><span><?= number_format($facture_data['total'], 0, '', ' ') ?> FC</span></div>
                        <div class="flex justify-between"><span>PAYÉ:</span><span><?= number_format($facture_data['paye'], 0, '', ' ') ?> FC</span></div>
                        <div class="flex justify-between border-t border-dashed border-black pt-1 font-bold">
                            <span>RESTE:</span><span><?= number_format($facture_data['reste'], 0, '', ' ') ?> FC</span>
                        </div>
                    </div>

                    <div class="text-center mt-6 text-[9px]">
                        <p>Merci pour votre commande !</p>
                        <p class="font-bold mt-1">www.connect-print.com</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-8 no-print">
                    <button onclick="window.print()" class="bg-blue-600 text-white font-black py-4 rounded-2xl flex items-center justify-center gap-2">
                        <i data-lucide="printer" class="w-5 h-5"></i> IMPRIMER
                    </button>
                    <button onclick="window.location.href='dashboard.php'" class="bg-slate-100 text-slate-600 font-bold py-4 rounded-2xl hover:bg-slate-200">
                        QUITTER
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <script>
        lucide.createIcons();

        function addRow() {
            const container = document.getElementById('items-container');
            const row = document.createElement('tr');
            row.className = 'item-row bg-slate-50 transition-all';
            row.innerHTML = `
                <td class="p-2 rounded-l-2xl"><input type="text" name="designation[]" required class="w-full p-3 bg-transparent outline-none font-medium"></td>
                <td class="p-2"><input type="number" name="quantite[]" value="1" min="1" step="0.01" required class="w-full p-3 bg-transparent outline-none qte-input font-bold text-center"></td>
                <td class="p-2"><input type="number" name="prix_unitaire[]" placeholder="0" required class="w-full p-3 bg-transparent outline-none pu-input font-bold"></td>
                <td class="p-2 font-black text-blue-600 row-total">0 FC</td>
                <td class="p-2 rounded-r-2xl"><button type="button" onclick="removeRow(this)" class="text-slate-300 hover:text-red-500"><i data-lucide="x-circle"></i></button></td>
            `;
            container.appendChild(row);
            lucide.createIcons();
            attachListeners();
        }

        function removeRow(btn) {
            const rows = document.querySelectorAll('.item-row');
            if(rows.length > 1) {
                btn.closest('tr').remove();
                calculateTotal();
            }
        }

        function calculateTotal() {
            let grandTotal = 0;
            document.querySelectorAll('.item-row').forEach(row => {
                const qte = parseFloat(row.querySelector('.qte-input').value) || 0;
                const pu = parseFloat(row.querySelector('.pu-input').value) || 0;
                const rowTotal = qte * pu;
                row.querySelector('.row-total').innerText = rowTotal.toLocaleString('fr-FR') + ' FC';
                grandTotal += rowTotal;
            });
            document.getElementById('grand-total-display').innerText = grandTotal.toLocaleString('fr-FR') + ' FC';
            document.getElementById('grand-total-input').value = grandTotal;
        }

        function attachListeners() {
            document.querySelectorAll('.qte-input, .pu-input').forEach(input => {
                input.oninput = calculateTotal;
            });
        }

        attachListeners();
    </script>
</body>
</html>