<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'login') {
                $email = $_POST['email'];
                $password = $_POST['password'];
                
                $stmt = $pdo->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['verification_code'] = sprintf('%06d', rand(0, 999999));
                    $_SESSION['temp_user_id'] = $user['id'];
                    $_SESSION['temp_email'] = $email;
                    header('Location: verify.php?type=login');
                    exit();
                } else {
                    $error = 'Email ou mot de passe incorrect';
                }
            } elseif ($_POST['action'] === 'register') {
                $name = $_POST['name'];
                $email = $_POST['email'];
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                
                if ($password !== $confirm_password) {
                    $error = 'Les mots de passe ne correspondent pas';
                } else {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    
                    if ($stmt->fetch()) {
                        $error = 'Cet email existe déjà';
                    } else {
                        $_SESSION['verification_code'] = sprintf('%06d', rand(0, 999999));
                        $_SESSION['temp_user_data'] = [
                            'name' => $name,
                            'email' => $email,
                            'password' => $password
                        ];
                        header('Location: verify.php?type=register');
                        exit();
                    }
                }
            }
        }
    } catch(PDOException $e) {
        $error = 'Erreur de base de données : ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RH Manager - Connexion</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-600 via-purple-600 to-indigo-800">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">RH Manager</h1>
                <p class="text-gray-600">Système de gestion des ressources humaines</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="flex mb-6">
                <button onclick="showTab('login')" id="loginTab" class="flex-1 py-2 px-4 text-center border-b-2 border-blue-600 text-blue-600 font-semibold">
                    Connexion
                </button>
                <button onclick="showTab('register')" id="registerTab" class="flex-1 py-2 px-4 text-center border-b-2 border-gray-300 text-gray-600 font-semibold">
                    Inscription
                </button>
            </div>

            <div id="loginForm" class="tab-content">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="login">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Mot de passe</label>
                        <input type="password" name="password" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold">
                        Se connecter
                    </button>
                </form>
            </div>

            <div id="registerForm" class="tab-content hidden">
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="register">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nom</label>
                        <input type="text" name="name" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Mot de passe</label>
                        <input type="password" name="password" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirmer</label>
                        <input type="password" name="confirm_password" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold">
                        Créer le compte
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('[id$="Tab"]').forEach(el => {
                el.classList.remove('border-blue-600', 'text-blue-600');
                el.classList.add('border-gray-300', 'text-gray-600');
            });
            
            document.getElementById(tabName + 'Form').classList.remove('hidden');
            const selectedTab = document.getElementById(tabName + 'Tab');
            selectedTab.classList.remove('border-gray-300', 'text-gray-600');
            selectedTab.classList.add('border-blue-600', 'text-blue-600');
        }
    </script>
</body>
</html>
