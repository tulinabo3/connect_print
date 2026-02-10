    <?php
session_start();
require_once '../../config/db.php';
require_once '../../core/auth.php';
checkRole('superadmin'); // Seul le superadmin peut créer des comptes

$message = "";

// Traitement de l'ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hachage aux normes

    try {
        $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nom, $email, $password, $role]);
        $message = "Utilisateur ajouté avec succès !";
    } catch (PDOException $e) {
        $message = "Erreur : " . $e->getMessage();
    }
}

// Récupération des utilisateurs existants
$users = $pdo->query("SELECT id, nom, email, role FROM users")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Utilisateurs | Connect-Print</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { 'print-blue': '#077bec', 'print-orange': '#ff6c00' } } }
        }
    </script>
</head>
<body class="bg-slate-50 flex">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="flex-1 ml-72 p-10">
        <header class="flex justify-between items-center mb-10">
            <div>
                <h1 class="text-3xl font-black text-slate-800">Gestion d'Équipe</h1>
                <p class="text-slate-500">Créez et gérez les accès de vos collaborateurs.</p>
            </div>
            <img src="../../assets/img/logo.png" alt="Logo" class="h-10 opacity-20">
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-100">
                <h3 class="text-lg font-bold mb-6 flex items-center text-print-blue">
                    <i data-lucide="user-plus" class="mr-2"></i> Nouvel Utilisateur
                </h3>

                <?php if($message): ?>
                    <div class="bg-blue-50 text-print-blue p-4 rounded-2xl mb-6 text-xs font-bold border border-blue-100 italic">
                        <?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="add_user" value="1">
                    
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1 ml-1">Nom Complet</label>
                        <input type="text" name="nom" required class="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl focus:border-print-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1 ml-1">Email</label>
                        <input type="email" name="email" required class="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl focus:border-print-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1 ml-1">Rôle</label>
                        <select name="role" class="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl focus:border-print-blue outline-none transition-all">
                            <option value="user">Utilisateur Simple (Atelier)</option>
                            <option value="admin">Administrateur</option>
                            <option value="superadmin">Superadmin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1 ml-1">Mot de passe</label>
                        <input type="password" name="password" required class="w-full px-4 py-3 bg-slate-50 border border-slate-100 rounded-xl focus:border-print-blue outline-none transition-all">
                    </div>

                    <button type="submit" class="w-full bg-print-orange text-white font-bold py-4 rounded-2xl shadow-lg shadow-orange-100 hover:scale-[1.02] active:scale-95 transition-all mt-4">
                        Créer le compte
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50">
                    <h3 class="font-bold text-slate-800">Liste des accès</h3>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50">
                        <tr>
                            <th class="p-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Collaborateur</th>
                            <th class="p-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Rôle</th>
                            <th class="p-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach($users as $u): ?>
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-6">
                                <p class="font-bold text-slate-700"><?= $u['nom'] ?></p>
                                <p class="text-xs text-slate-400"><?= $u['email'] ?></p>
                            </td>
                            <td class="p-6">
                                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase <?= $u['role'] === 'superadmin' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-print-blue' ?>">
                                    <?= $u['role'] ?>
                                </span>
                            </td>
                            <td class="p-6 text-right">
                                <button class="text-slate-300 hover:text-red-500 transition"><i data-lucide="trash-2" class="w-5 h-5"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>