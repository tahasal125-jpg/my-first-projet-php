-- 9. Créer le fichier delete_employee.php
<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin();

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$database = new Database();
$pdo = $database->connect();
$employeeModel = new Employee($pdo);

$employeeModel->delete($_GET['id']);
header('Location: dashboard.php');
exit();
?>

-- 10. Créer les autres fichiers similaires (add_contract.php, add_leave.php, etc.)
<?php
// add_contract.php
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin();

$database = new Database();
$pdo = $database->connect();
$employeeModel = new Employee($pdo);
$employees = $employeeModel->getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contractModel = new Contract($pdo);
    
    $data = [
        'employee_id' => $_POST['employee_id'],
        'type' => $_POST['type'],
        'start_date' => $_POST['start_date'],
        'end_date' => $_POST['end_date'] ?: null,
        'salary' => $_POST['salary'],
        'working_hours' => $_POST['working_hours'] ?: 35,
        'description' => $_POST['description']
    ];
    
    if ($contractModel->create($data)) {
        $employee = $employeeModel->getById($data['employee_id']);
        sendEmail($employee['email'], 'Nouveau contrat', 'Votre contrat est disponible.');
        header('Location: dashboard.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau Contrat</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-sm p-8">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-2xl font-bold">Nouveau contrat</h1>
                    <a href="dashboard.php" class="text-gray-600">← Retour</a>
                </div>

                <form method="POST" class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employé</label>
                        <select name="employee_id" required class="w-full p-3 border border-gray-300 rounded-lg">
                            <option value="">Sélectionner</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo $employee['id']; ?>"><?php echo htmlspecialchars($employee['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                        <select name="type" required class="w-full p-3 border border-gray-300 rounded-lg">
                            <option value="CDI">CDI</option>
                            <option value="CDD">CDD</option>
                            <option value="Stage">Stage</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date début</label>
                        <input type="date" name="start_date" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date fin</label>
                        <input type="date" name="end_date" class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Salaire</label>
                        <input type="number" name="salary" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Heures/semaine</label>
                        <input type="number" name="working_hours" value="35" class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="3" class="w-full p-3 border border-gray-300 rounded-lg"></textarea>
                    </div>
                    <div class="col-span-2 flex space-x-4">
                        <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg">Créer</button>
                        <a href="dashboard.php" class="bg-gray-500 text-white px-6 py-3 rounded-lg">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>