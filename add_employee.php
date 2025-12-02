<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $hire_date = $_POST['hire_date'] ?? date('Y-m-d');
        $date_of_birth = $_POST['date_of_birth'] ?? '';
        
        if (empty($name)) {
            $error = "Le nom est requis.";
        } elseif (!$email) {
            $error = "Email invalide.";
        } elseif ($salary < 0) {
            $error = "Le salaire doit être positif.";
        } else {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = "Un employé avec cet email existe déjà.";
            } else {
                // Vérifier quelles colonnes existent dans la table
                $columns = $pdo->query("SHOW COLUMNS FROM employees")->fetchAll(PDO::FETCH_COLUMN);
                
                // Construire la requête en fonction des colonnes existantes
                $insertColumns = ['name', 'email'];
                $insertValues = [$name, $email];
                $placeholders = ['?', '?'];
                
                // Ajouter les colonnes optionnelles si elles existent
                if (in_array('phone', $columns)) {
                    $insertColumns[] = 'phone';
                    $insertValues[] = $phone;
                    $placeholders[] = '?';
                }
                if (in_array('address', $columns)) {
                    $insertColumns[] = 'address';
                    $insertValues[] = $address;
                    $placeholders[] = '?';
                }
                if (in_array('position', $columns)) {
                    $insertColumns[] = 'position';
                    $insertValues[] = $position;
                    $placeholders[] = '?';
                }
                if (in_array('department', $columns)) {
                    $insertColumns[] = 'department';
                    $insertValues[] = $department;
                    $placeholders[] = '?';
                }
                if (in_array('salary', $columns)) {
                    $insertColumns[] = 'salary';
                    $insertValues[] = $salary;
                    $placeholders[] = '?';
                }
                if (in_array('hire_date', $columns)) {
                    $insertColumns[] = 'hire_date';
                    $insertValues[] = $hire_date;
                    $placeholders[] = '?';
                }
                if (in_array('date_of_birth', $columns)) {
                    $insertColumns[] = 'date_of_birth';
                    $insertValues[] = $date_of_birth;
                    $placeholders[] = '?';
                }
                
                $sql = "INSERT INTO employees (" . implode(', ', $insertColumns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($insertValues);
                
                $message = "Employé ajouté avec succès!";
                // Redirection après 2 secondes
                header("refresh:2;url=dashboard.php");
            }
        }
    }
} catch(PDOException $e) {
    $error = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un employé - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Ajouter un employé</h1>
                    <p class="text-gray-600 mt-2">Remplissez les informations de l'employé</p>
                </div>

                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet *</label>
                            <input type="text" name="name" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                            <input type="tel" name="phone"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance</label>
                            <input type="date" name="date_of_birth"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Poste</label>
                            <input type="text" name="position"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['position'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Département</label>
                            <select name="department" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Sélectionner...</option>
                                <option value="RH">Ressources Humaines</option>
                                <option value="IT">Informatique</option>
                                <option value="Finance">Finance</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Commercial">Commercial</option>
                                <option value="Production">Production</option>
                                <option value="Logistique">Logistique</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salaire (€)</label>
                            <input type="number" name="salary" step="0.01" min="0"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['salary'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date d'embauche</label>
                            <input type="date" name="hire_date"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['hire_date'] ?? date('Y-m-d')); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                        <textarea name="address" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </a>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Ajouter l'employé
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>