<?php
// 1. Sécurité : On s'assure que la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

// 2. Récupération sécurisée des données de session
// On utilise l'opérateur ?? pour donner une valeur par défaut et éviter l'erreur "Undefined index"
$role = $_SESSION['user_role'] ?? ''; 
$user_nom = $_SESSION['user_nom'] ?? 'Utilisateur';

// Si aucun rôle n'est trouvé, on peut forcer une reconnexion (optionnel)
if (empty($role)) {
     header('Location: ../../login.php'); exit(); 
}
?>

<aside class="w-72 h-screen bg-white flex flex-col fixed left-0 top-0 shadow-xl z-50 border-r border-slate-100">
    
    <div class="p-8 text-center mb-4">
        <?php
        $logo_path = (file_exists('assets/img/logo.png')) ? 'assets/img/logo.png' : '../../assets/img/logo.png';
        if(!file_exists($logo_path)) $logo_path = '../../../assets/img/logo.png';
        ?>
        <img src="<?= $logo_path ?>" alt="Logo" class="h-16 mx-auto object-contain">
    </div>

    <nav class="flex-1 px-4 space-y-2 overflow-y-auto">
        <?php
        function nav_item($page, $url, $icon, $label, $current_page) {
            $isActive = ($current_page == $page);
            $itemStyle = $isActive ? 'bg-white shadow-md border-r-[6px] border-[#ff6c00] text-[#077bec]' : 'text-[#1e293b] hover:bg-slate-50 hover:text-[#077bec]';
            $iconStyle = $isActive ? 'text-[#077bec]' : 'text-[#64748b] group-hover:text-[#077bec]';
            $fontWeight = $isActive ? 'font-bold' : 'font-medium';

            echo "
            <a href='$url' class='flex items-center space-x-4 p-4 rounded-xl transition-all duration-200 group $itemStyle'>
                <i data-lucide='$icon' class='w-5 h-5 $iconStyle'></i>
                <span class='text-[15px] $fontWeight'>$label</span>
            </a>";
        }

        // --- FILTRAGE PAR RÔLE ---

        // 1. Menu pour l'UTILISATEUR SIMPLE (Production)
        if ($role === 'user') {
            nav_item('dashboard.php', '../production/dashboard.php', 'layout-dashboard', 'Tableau de bord', $current_page);
            nav_item('nouvelle_commande.php', '../production/nouvelle_commande.php', 'plus-circle', 'Nouvelle commande', $current_page);
            nav_item('clients_non_soldes.php', '../production/clients_non_soldes.php', 'users-2', 'Clients non soldés', $current_page);
            nav_item('commandes_encours.php', '../production/commandes_encours.php', 'clock', 'Commandes en cours', $current_page);
            nav_item('stock_view.php', '../production/stock_view.php', 'package', 'Consulter Stock', $current_page);
            nav_item('saisir_depense.php', '../production/saisir_depense.php', 'package', 'Saisir dépense', $current_page);
        }

        // 2. Menu pour l'ADMIN et SUPERADMIN
        if ($role === 'admin' || $role === 'superadmin') {
            nav_item('dashboard.php', '../admin/dashboard.php', 'pie-chart', 'Statistiques Admin', $current_page);
            nav_item('stock.php', '../admin/stock.php', 'package-plus', 'Gestion Stock', $current_page);
           // nav_item('pos.php', '../caissier/pos.php', 'shopping-cart', 'Caisse & Ventes', $current_page);
            nav_item('production_dashboard.php', '../production/dashboard.php', 'printer', 'Suivi Production', $current_page);
        }

        // 3. Menu exclusif SUPERADMIN
        if ($role === 'superadmin') {
            nav_item('users.php', '../admin/users.php', 'shield-check', 'Gestion équipe', $current_page);
            nav_item('ajouter_categorie.php', '../admin/ajouter_categorie.php', 'package-plus', 'Gestion catégories', $current_page);
            nav_item('admin_depenses.php', '../admin/admin_depenses.php', 'package-plus', 'Validation Dépenses', $current_page);
            nav_item('historique_finance.php', '../admin/historique_finance.php', 'package-plus', 'Historique Finance', $current_page);
        }
        ?>
    </nav>

    <div class="m-6 p-5 bg-slate-50 rounded-3xl border border-slate-100">
        <div class="flex items-center space-x-3 mb-4">
            <div class="w-10 h-10 rounded-xl bg-[#077bec] flex items-center justify-center font-bold text-white shadow-sm">
                <?= strtoupper(substr($user_nom, 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold truncate text-[#1e293b]"><?= $user_nom ?></p>
                <p class="text-xs text-[#ff6c00] font-medium italic"><?= $role ?></p>
            </div>
        </div>
        
        <a href="../../logout.php" class="flex items-center justify-center space-x-2 w-full py-2.5 bg-white hover:bg-red-50 text-slate-500 hover:text-red-600 rounded-xl transition-all text-sm font-semibold border border-slate-200">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span>Déconnexion</span>
        </a>
    </div>
</aside>