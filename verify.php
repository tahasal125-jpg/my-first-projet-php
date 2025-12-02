-- FICHIER 4: verify.php
<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : 'login';
$error = '';

if (!isset($_SESSION['verification_code'])) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_code = $_POST['code'];
    
    if ($entered_code === $_SESSION['verification_code']) {
        try {
            $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            if ($type === 'login') {
                $_SESSION['user_id'] = $_SESSION['temp_user_id'];
                unset($_SESSION['temp_user_id'], $_SESSION['temp_email'], $_SESSION['verification_code']);
                header('Location: dashboard.php');
                exit();
            } elseif ($type === 'register') {
                $userData = $_SESSION['temp_user_data'];
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
                $hashed_password = password_hash($userData['password'], PASSWORD_DEFAULT);
                
                if ($stmt->execute([$userData['name'], $userData['email'], $hashed_password])) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$userData['email']]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $_SESSION['user_id'] = $user['id'];
                    unset($_SESSION['temp_user_data'], $_SESSION['verification_code']);
                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error = 'Erreur lors de la création du compte';
                }
            }
        } catch(PDOException $e) {
            $error = 'Erreur de base de données : ' . $e->getMessage();
        }
    } else {
        $error = 'Code de vérification incorrect';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-600 via-purple-600 to-indigo-800">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Vérification</h1>
                <p class="text-gray-600">Code envoyé à: <?php echo htmlspecialchars($_SESSION['temp_email'] ?? 'votre email'); ?></p>
                <p class="text-sm text-blue-600 mt-2">Code de test: <?php echo $_SESSION['verification_code']; ?></p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Code de vérification</label>
                    <input type="text" name="code" required maxlength="6" class="w-full p-4 text-center text-2xl border border-gray-300 rounded-lg font-mono">
                </div>
                <button type="submit" class="w-full bg-green-600 text-white py-3 rounded-lg font-semibold">
                    Vérifier
                </button>
                <div class="text-center">
                    <a href="index.php" class="text-gray-600 hover:text-gray-800">← Retour</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
