<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_role'])) { header("Location: ../../index.php"); exit(); }

// RÉCUPÉRATION DYNAMIQUE DEPUIS LA TABLE produits_stock
$query = $pdo->query("SELECT id_stock, designation, prix_achat_unitaire, quantite_actuelle FROM produits_stock");
$produits = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Caisse POS | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { 'print-blue': '#077bec', 'print-orange': '#ff6c00', 'print-dark': '#1e293b' } } }
        }
    </script>
</head>
<body class="bg-slate-100 flex overflow-hidden">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-6 h-screen flex flex-col">
        
        <header class="flex justify-between items-center mb-6 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <div class="flex items-center space-x-4">
                <div class="bg-print-blue/10 p-2 rounded-lg text-print-blue">
                    <i data-lucide="shopping-cart" class="w-6 h-6"></i>
                </div>
                <h1 class="text-xl font-black text-print-dark">Caisse / Nouvelle vente</h1>
            </div>
            <input type="text" id="search" placeholder="Rechercher un produit..." class="bg-slate-100 border-none rounded-xl px-4 py-2 text-sm focus:ring-2 focus:ring-print-blue outline-none w-64">
        </header>

        <div class="flex flex-1 gap-6 overflow-hidden">
            
            <div class="flex-[2] overflow-y-auto pr-2">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="product-grid">
                    <?php foreach ($produits as $p): ?>
                    <button onclick="addToCart(<?= $p['id_stock'] ?>, '<?= addslashes($p['designation']) ?>', <?= $p['prix_achat_unitaire'] ?>)" 
                            class="bg-white p-5 rounded-[2rem] border border-white hover:border-print-blue hover:shadow-md transition-all text-left group">
                        <div class="flex justify-between items-start mb-1">
                            <p class="text-[10px] font-bold text-print-orange uppercase">Stock: <?= number_format($p['quantite_actuelle'], 2, ',', ' ') ?></p>
                            <i data-lucide="shield-check" class="w-4 h-4 text-slate-200 group-hover:text-green-500"></i>
                        </div>
                        <p class="font-bold text-print-dark mb-3 text-sm h-10 overflow-hidden"><?= $p['designation'] ?></p>
                        <div class="flex justify-between items-center">
                            <span class="font-black text-print-blue"><?= number_format($p['prix_achat_unitaire'], 2, ',', ' ') ?> FC</span>
                            <div class="bg-slate-100 group-hover:bg-print-blue group-hover:text-white p-2 rounded-xl transition-colors">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                            </div>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex-1 bg-white rounded-[2.5rem] shadow-xl border border-slate-100 flex flex-col overflow-hidden">
                <div class="p-6 border-b border-slate-50 flex justify-between items-center">
                    <h3 class="font-black text-print-dark flex items-center">
                        <i data-lucide="list-ordered" class="w-5 h-5 mr-2 text-print-blue"></i>
                        Panier actuel
                    </h3>
                    <span id="cart-count" class="bg-print-blue text-white text-xs px-2 py-1 rounded-full font-bold">0</span>
                </div>

                <div id="cart-items" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <p class="text-slate-400 text-center text-sm mt-10 italic">Votre panier est vide</p>
                </div>

                <div class="p-8 bg-slate-50 border-t border-slate-100">
                    <div class="space-y-2 mb-6">
                        <div class="flex justify-between text-print-dark font-black text-2xl pt-2">
                            <span>Total</span>
                            <span id="total-price" class="text-print-blue">0,00 FC</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <button onclick="clearCart()" class="py-4 bg-white border border-slate-200 text-slate-500 font-bold rounded-2xl hover:bg-slate-100 transition-all">Vider</button>
                        <button onclick="submitSale()" class="py-4 bg-print-orange text-white font-black rounded-2xl shadow-lg shadow-orange-200 hover:scale-105 transition-all">Payer</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let cart = [];

        function addToCart(id, name, price) {
            const item = cart.find(i => i.id === id);
            if (item) { item.qty++; } else { cart.push({ id, name, price, qty: 1 }); }
            updateUI();
        }

        function removeFromCart(id) {
            cart = cart.filter(i => i.id !== id);
            updateUI();
        }

        function clearCart() { cart = []; updateUI(); }

        function updateUI() {
            const container = document.getElementById('cart-items');
            const totalEl = document.getElementById('total-price');
            const countEl = document.getElementById('cart-count');
            
            if (cart.length === 0) {
                container.innerHTML = '<p class="text-slate-400 text-center text-sm mt-10 italic">Votre panier est vide</p>';
                totalEl.innerText = '0,00 FC';
                countEl.innerText = '0';
                return;
            }

            let total = 0;
            container.innerHTML = cart.map(item => {
                total += item.price * item.qty;
                return `
                <div class="flex justify-between items-center bg-white p-3 rounded-2xl border border-slate-100 shadow-sm">
                    <div class="flex-1">
                        <p class="text-xs font-bold text-print-dark">${item.name}</p>
                        <p class="text-[10px] text-slate-400">${item.price.toLocaleString()} FC x ${item.qty}</p>
                    </div>
                    <p class="text-sm font-black text-print-dark mr-4">${(item.price * item.qty).toLocaleString()} FC</p>
                    <button onclick="removeFromCart(${item.id})" class="text-red-400 hover:text-red-600"><i data-lucide="x-circle" class="w-4 h-4"></i></button>
                </div>`;
            }).join('');
            
            totalEl.innerText = total.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' FC';
            countEl.innerText = cart.reduce((acc, item) => acc + item.qty, 0);
            lucide.createIcons();
        }

        async function submitSale() {
            if (cart.length === 0) return alert("Le panier est vide");

            const response = await fetch('process_pos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart })
            });

            const result = await response.json();
            if (result.success) {
                alert("Vente enregistrée et consommation_log mis à jour !");
                window.location.reload();
            } else {
                alert("Erreur: " + result.message);
            }
        }

        lucide.createIcons();
    </script>
</body>
</html>