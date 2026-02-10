<?php
session_start();
require_once __DIR__ . '/config/db.php'; // On respecte ton dossier /config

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

            // --- TRIPLE REDIRECTION SELON LE RÔLE ---
            switch ($user['role']) {
                case 'superadmin':
                    header("Location: views/admin/dashboard.php");
                    break;
                case 'admin':
                    header("Location: views/admin/dashboard.php"); // Ou une vue admin spécifique
                    break;
                case 'user':
                    header("Location: views/production/dashboard.php");
                    break;
                default:
                    header("Location: index.php?error=unknown_role");
            }
            exit();
        } else {
            $error = "Identifiants incorrects.";
        }
    } else {
        $error = "Veuillez remplir tous les champs.";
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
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
    <style>
        body { font-family: 'Inter', sans-serif; }
        .bg-gradient-print { background: linear-gradient(135deg, #077bec 0%, #1765bd 100%); }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col border border-white">
        <div class="bg-gradient-print p-12 text-center text-white">
            <div class="flex justify-center mb-6">
                <img src="assets/img/logo.png" alt="Connect-Print Logo" class="h-20 w-auto object-contain drop-shadow-md">
            </div>
            <p class="text-white/70 text-xs font-bold uppercase tracking-[0.2em]">Système de Gestion</p>
        </div>

        <div class="p-10">
            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-2xl mb-6 text-sm flex items-center border border-red-100 animate-pulse">
                    <i data-lucide="alert-circle" class="w-4 h-4 mr-2"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-1 tracking-wider">Email Professionnel</label>
                    <div class="relative group">
                        <i data-lucide="mail" class="w-5 h-5 absolute left-4 top-3.5 text-slate-300 group-focus-within:text-print-blue-light transition-colors"></i>
                        <input type="email" name="email" required placeholder="nom@imprimerie.com"
                               class="w-full pl-12 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:border-print-blue-light focus:ring-4 focus:ring-print-blue-light/10 outline-none transition-all text-slate-700">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-1 tracking-wider">Mot de passe</label>
                    <div class="relative group">
                        <i data-lucide="lock" class="w-5 h-5 absolute left-4 top-3.5 text-slate-300 group-focus-within:text-print-blue-light transition-colors"></i>
                        <input type="password" name="password" required placeholder="••••••••"
                               class="w-full pl-12 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:border-print-blue-light focus:ring-4 focus:ring-print-blue-light/10 outline-none transition-all text-slate-700">
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-print-orange hover:bg-orange-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-orange-200 transition-all transform active:scale-[0.98] flex items-center justify-center space-x-3">
                    <span>Accéder à l'espace</span>
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <div class="p-6 bg-slate-50 border-t border-slate-100 text-center">
            <p class="text-[10px] text-slate-400 font-medium tracking-widest uppercase">Connect-Print &bull; 2026</p>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>