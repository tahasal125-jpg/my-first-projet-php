<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$error = '';
$employee = null;

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'ID de l'employé
    $employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($employee_id <= 0) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Récupérer les informations de l'employé
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$employee) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Traitement du formulaire de modification
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $hire_date = $_POST['hire_date'] ?? '';
        $date_of_birth = $_POST['date_of_birth'] ?? '';
        
        if (empty($name)) {
            $error = "Le nom est requis.";
        } elseif (!$email) {
            $error = "Email invalide.";
        } elseif ($salary < 0) {
            $error = "Le salaire doit être positif.";
        } else {
            // Vérifier si l'email existe déjà (sauf pour cet employé)
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ? AND id != ?");
            $stmt->execute([$email, $employee_id]);
            
            if ($stmt->fetch()) {
                $error = "Un autre employé utilise déjà cet email.";
            } else {
                // Déterminer quelles colonnes existent dans la table
                $columns = $pdo->query("SHOW COLUMNS FROM employees")->fetchAll(PDO::FETCH_COLUMN);
                
                // Construire la requête UPDATE dynamiquement
                $updateFields = ['name = ?', 'email = ?'];
                $updateValues = [$name, $email];
                
                if (in_array('phone', $columns)) {
                    $updateFields[] = 'phone = ?';
                    $updateValues[] = $phone;
                }
                if (in_array('address', $columns)) {
                    $updateFields[] = 'address = ?';
                    $updateValues[] = $address;
                }
                if (in_array('position', $columns)) {
                    $updateFields[] = 'position = ?';
                    $updateValues[] = $position;
                }
                if (in_array('department', $columns)) {
                    $updateFields[] = 'department = ?';
                    $updateValues[] = $department;
                }
                if (in_array('salary', $columns)) {
                    $updateFields[] = 'salary = ?';
                    $updateValues[] = $salary;
                }
                if (in_array('hire_date', $columns) && !empty($hire_date)) {
                    $updateFields[] = 'hire_date = ?';
                    $updateValues[] = $hire_date;
                }
                if (in_array('date_of_birth', $columns) && !empty($date_of_birth)) {
                    $updateFields[] = 'date_of_birth = ?';
                    $updateValues[] = $date_of_birth;
                }
                
                // Ajouter l'ID à la fin pour la clause WHERE
                $updateValues[] = $employee_id;
                
                $sql = "UPDATE employees SET " . implode(', ', $updateFields) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($updateValues);
                
                $message = "Employé modifié avec succès!";
                
                // Recharger les données de l'employé
                $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
                $stmt->execute([$employee_id]);
                $employee = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Modifier employé - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Modifier l'employé</h1>
                    <p class="text-gray-600 mt-2">Modifiez les informations de l'employé</p>
                </div>

                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet *</label>
                            <input type="text" name="name" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['name'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['email'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                            <input type="tel" name="phone"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['phone'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance</label>
                            <input type="date" name="date_of_birth"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['date_of_birth'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Poste</label>
                            <input type="text" name="position"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['position'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Département</label>
                            <select name="department" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                                <option value="">Sélectionner...</option>
                                <?php 
                                $departments = ['RH', 'IT', 'Finance', 'Marketing', 'Commercial', 'Production', 'Logistique'];
                                $currentDept = $employee['department'] ?? '';
                                foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept; ?>" <?php echo $currentDept == $dept ? 'selected' : ''; ?>>
                                        <?php echo $dept; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salaire (€)</label>
                            <input type="number" name="salary" step="0.01" min="0"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['salary'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date d'embauche</label>
                            <input type="date" name="hire_date"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($employee['hire_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                        <textarea name="address" rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent"><?php echo htmlspecialchars($employee['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Retour
                        </a>
                        <button type="submit" class="px-6 py-3 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors">
                            <i class="fas fa-save mr-2"></i>
                            Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>