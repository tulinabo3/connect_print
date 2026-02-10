<?php
session_start();
require_once __DIR__ . '/config/db.php'; // Chemin mis à jour selon ta structure

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_role'] = $user['role'];

            // Redirection intelligente selon la structure des dossiers
            if ($user['role'] === 'superadmin' || $user['role'] === 'admin') {
                header("Location: views/admin/dashboard.php");
            } else {
                header("Location: views/caissier/pos.php");
            }
            exit();
        } else {
            $error = "Identifiants incorrects.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'print-blue-light': '#077bec',
                        'print-blue-dark': '#1765bd',
                        'print-orange': '#ff6c00',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-[2rem] shadow-2xl overflow-hidden">
        <div class="bg-gradient-to-br from-print-blue-light to-print-blue-dark p-12 text-center">
            <div class="flex justify-center mb-4">
                <img src="assets/img/logo.png" alt="Connect-Print Logo" class="h-20 w-auto object-contain">
            </div>
            <p class="text-white/70 text-sm tracking-widest uppercase font-semibold">Gestion d'Imprimerie</p>
        </div>

        <div class="p-10">
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-2xl mb-6 text-sm flex items-center border border-red-100">
                    <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-1">Email</label>
                    <div class="relative">
                        <i data-lucide="mail" class="w-5 h-5 absolute left-4 top-3.5 text-slate-300"></i>
                        <input type="email" name="email" placeholder="nom@imprimerie.com" required
                               class="w-full pl-12 pr-4 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:border-print-blue-light focus:ring-4 focus:ring-print-blue-light/5 outline-none transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-1">Mot de passe</label>
                    <div class="relative">
                        <i data-lucide="lock" class="w-5 h-5 absolute left-4 top-3.5 text-slate-300"></i>
                        <input type="password" name="password" placeholder="••••••••" required
                               class="w-full pl-12 pr-4 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:border-print-blue-light focus:ring-4 focus:ring-print-blue-light/5 outline-none transition-all">
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-print-orange hover:bg-orange-600 text-white font-bold py-4 rounded-2xl shadow-lg shadow-orange-200 transition-all transform active:scale-[0.98] flex items-center justify-center space-x-3">
                    <span>Accéder au Système</span>
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>
            </form>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>