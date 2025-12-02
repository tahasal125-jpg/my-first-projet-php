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
        $end_date = $_POST['end_date'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        
        if ($employee_id <= 0) {
            $error = "Veuillez sélectionner un employé.";
        } elseif (empty($type)) {
            $error = "Le type de congé est requis.";
        } elseif (empty($start_date) || empty($end_date)) {
            $error = "Les dates de début et de fin sont requises.";
        } elseif (strtotime($start_date) > strtotime($end_date)) {
            $error = "La date de fin doit être après la date de début.";
        } else {
            // Vérifier s'il n'y a pas de chevauchement avec d'autres congés
            $stmt = $pdo->prepare("SELECT id FROM leaves 
                                  WHERE employee_id = ? 
                                  AND status != 'Refusé'
                                  AND ((start_date <= ? AND end_date >= ?) 
                                       OR (start_date <= ? AND end_date >= ?)
                                       OR (start_date >= ? AND end_date <= ?))");
            $stmt->execute([$employee_id, $start_date, $start_date, $end_date, $end_date, $start_date, $end_date]);
            
            if ($stmt->fetch()) {
                $error = "Il y a un chevauchement avec une autre demande de congé.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO leaves (employee_id, type, start_date, end_date, reason, status) 
                                      VALUES (?, ?, ?, ?, ?, 'En attente')");
                $stmt->execute([$employee_id, $type, $start_date, $end_date, $reason]);
                
                $message = "Demande de congé créée avec succès!";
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
    <title>Demande de congé - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Demande de congé</h1>
                    <p class="text-gray-600 mt-2">Créer une nouvelle demande de congé</p>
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

                <form method="POST" class="space-y-6" x-data="{ 
                    startDate: '<?php echo $_POST['start_date'] ?? ''; ?>', 
                    endDate: '<?php echo $_POST['end_date'] ?? ''; ?>',
                    calculateDays() {
                        if (this.startDate && this.endDate) {
                            const start = new Date(this.startDate);
                            const end = new Date(this.endDate);
                            const diffTime = Math.abs(end - start);
                            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                            return diffDays > 0 ? diffDays : 0;
                        }
                        return 0;
                    }
                }">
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
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type de congé *</label>
                        <select name="type" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Sélectionner...</option>
                            <option value="Congés payés" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Congés payés') ? 'selected' : ''; ?>>
                                Congés payés
                            </option>
                            <option value="RTT" <?php echo (isset($_POST['type']) && $_POST['type'] == 'RTT') ? 'selected' : ''; ?>>
                                RTT
                            </option>
                            <option value="Maladie" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Maladie') ? 'selected' : ''; ?>>
                                Congé maladie
                            </option>
                            <option value="Maternité" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Maternité') ? 'selected' : ''; ?>>
                                Congé maternité
                            </option>
                            <option value="Paternité" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Paternité') ? 'selected' : ''; ?>>
                                Congé paternité
                            </option>
                            <option value="Sans solde" <?php echo (isset($_POST['type']) && $_POST['type'] == 'Sans solde') ? 'selected' : ''; ?>>
                                Congé sans solde
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de début *</label>
                            <input type="date" name="start_date" required x-model="startDate"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de fin *</label>
                            <input type="date" name="end_date" required x-model="endDate"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   :min="startDate || '<?php echo date('Y-m-d'); ?>'">
                        </div>
                    </div>

                    <div x-show="startDate && endDate" class="bg-blue-50 p-4 rounded-lg">
                        <p class="text-blue-900 font-semibold">
                            Durée: <span x-text="calculateDays()"></span> jour(s)
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Motif / Commentaire</label>
                        <textarea name="reason" rows="4"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Précisez le motif de votre demande..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                    </div>

                    <div class="bg-amber-50 p-4 rounded-lg">
                        <h3 class="font-semibold text-amber-900 mb-2">Information</h3>
                        <p class="text-sm text-amber-700">
                            Votre demande sera soumise pour validation. Vous serez notifié une fois qu'elle aura été traitée.
                        </p>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </a>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Soumettre la demande
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>