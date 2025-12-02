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
    
    // Récupérer la liste des employés
    $stmt = $pdo->query("SELECT id, name FROM employees ORDER BY name");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $employee_id = intval($_POST['employee_id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? null;
        $salary = floatval($_POST['salary'] ?? 0);
        $hours_per_week = intval($_POST['hours_per_week'] ?? 35);
        
        if ($employee_id <= 0) {
            $error = "Veuillez sélectionner un employé.";
        } elseif (empty($type)) {
            $error = "Le type de contrat est requis.";
        } elseif (empty($start_date)) {
            $error = "La date de début est requise.";
        } elseif ($salary <= 0) {
            $error = "Le salaire doit être supérieur à 0.";
        } elseif ($type === 'CDD' && empty($end_date)) {
            $error = "La date de fin est requise pour un CDD.";
        } else {
            // Vérifier s'il n'y a pas déjà un contrat actif pour cet employé
            $stmt = $pdo->prepare("SELECT id FROM contracts WHERE employee_id = ? AND status = 'active'");
            $stmt->execute([$employee_id]);
            
            if ($stmt->fetch()) {
                $error = "Cet employé a déjà un contrat actif.";
            } else {
                // Vérifier quelles colonnes existent dans la table contracts
                $columns = $pdo->query("SHOW COLUMNS FROM contracts")->fetchAll(PDO::FETCH_COLUMN);
                
                // Construire la requête INSERT dynamiquement
                $insertColumns = ['employee_id', 'type', 'start_date', 'salary'];
                $insertValues = [$employee_id, $type, $start_date, $salary];
                
                // Ajouter les colonnes optionnelles si elles existent
                if (!empty($end_date)) {
                    $insertColumns[] = 'end_date';
                    $insertValues[] = $end_date;
                }
                
                if (in_array('hours_per_week', $columns)) {
                    $insertColumns[] = 'hours_per_week';
                    $insertValues[] = $hours_per_week;
                }
                
                if (in_array('status', $columns)) {
                    $insertColumns[] = 'status';
                    $insertValues[] = 'active';
                }
                
                $placeholders = array_fill(0, count($insertValues), '?');
                $sql = "INSERT INTO contracts (" . implode(', ', $insertColumns) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($insertValues);
                
                // Mettre à jour le salaire de l'employé
                $stmt = $pdo->prepare("UPDATE employees SET salary = ? WHERE id = ?");
                $stmt->execute([$salary, $employee_id]);
                
                $message = "Contrat créé avec succès!";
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
    <title>Nouveau contrat - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Nouveau contrat</h1>
                    <p class="text-gray-600 mt-2">Créer un contrat de travail</p>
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

                <form method="POST" class="space-y-6" x-data="{ contractType: '<?php echo $_POST['type'] ?? 'CDI'; ?>' }">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employé *</label>
                        <select name="employee_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Sélectionner un employé...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo $employee['id']; ?>" 
                                        <?php echo (isset($_POST['employee_id']) && $_POST['employee_id'] == $employee['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($employee['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type de contrat *</label>
                        <select name="type" required x-model="contractType"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="CDI">CDI - Contrat à Durée Indéterminée</option>
                            <option value="CDD">CDD - Contrat à Durée Déterminée</option>
                            <option value="Stage">Stage</option>
                            <option value="Alternance">Alternance</option>
                            <option value="Intérim">Intérim</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de début *</label>
                            <input type="date" name="start_date" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>">
                        </div>

                        <div x-show="contractType === 'CDD' || contractType === 'Stage' || contractType === 'Intérim'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Date de fin <span x-show="contractType === 'CDD'">*</span>
                            </label>
                            <input type="date" name="end_date" 
                                   :required="contractType === 'CDD'"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salaire mensuel (€) *</label>
                            <input type="number" name="salary" step="0.01" min="0" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['salary'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Heures par semaine</label>
                            <input type="number" name="hours_per_week" min="1" max="48"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo htmlspecialchars($_POST['hours_per_week'] ?? '35'); ?>">
                        </div>
                    </div>

                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h3 class="font-semibold text-blue-900 mb-2">Informations importantes</h3>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Un employé ne peut avoir qu'un seul contrat actif à la fois</li>
                            <li>• Le salaire de l'employé sera automatiquement mis à jour</li>
                            <li>• Pour un CDD, la date de fin est obligatoire</li>
                        </ul>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </a>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Créer le contrat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>