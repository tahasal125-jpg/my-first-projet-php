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
    
    // Récupérer la liste de tous les employés avec salaire
    $stmt = $pdo->query("SELECT id, name, salary FROM employees ORDER BY name");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $employee_id = intval($_POST['employee_id'] ?? 0);
        $month = intval($_POST['month'] ?? date('n'));
        $year = intval($_POST['year'] ?? date('Y'));
        
        if ($employee_id <= 0) {
            $error = "Veuillez sélectionner un employé.";
        } elseif ($month < 1 || $month > 12) {
            $error = "Mois invalide.";
        } elseif ($year < 2020 || $year > date('Y')) {
            $error = "Année invalide.";
        } else {
            // Vérifier si une fiche existe déjà pour ce mois
            $stmt = $pdo->prepare("SELECT id FROM payslips WHERE employee_id = ? AND month = ? AND year = ?");
            $stmt->execute([$employee_id, $month, $year]);
            
            if ($stmt->fetch()) {
                $error = "Une fiche de paie existe déjà pour cet employé et cette période.";
            } else {
                // Récupérer les informations de l'employé
                $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
                $stmt->execute([$employee_id]);
                $employee = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$employee) {
                    $error = "Employé non trouvé.";
                } else {
                    $gross_salary = $employee['salary'];
                    
                    // Si le salaire est 0, essayer de trouver dans les contrats
                    if ($gross_salary == 0 || $gross_salary == null) {
                        try {
                            $stmt = $pdo->prepare("SELECT salary FROM contracts WHERE employee_id = ? ORDER BY start_date DESC LIMIT 1");
                            $stmt->execute([$employee_id]);
                            $contract = $stmt->fetch(PDO::FETCH_ASSOC);
                            if ($contract && $contract['salary'] > 0) {
                                $gross_salary = $contract['salary'];
                            }
                        } catch(PDOException $e) {
                            // Pas de table contracts ou erreur
                        }
                    }
                    
                    if ($gross_salary == 0 || $gross_salary == null) {
                        $error = "Aucun salaire défini pour cet employé.";
                    } else {
                        // Calculer les cotisations
                        $social_security = $gross_salary * 0.0840;
                        $retirement = $gross_salary * 0.0675;
                        $unemployment = $gross_salary * 0.0240;
                        $complementary_retirement = $gross_salary * 0.0381;
                        $csg_crds = $gross_salary * 0.0980;
                        
                        $total_deductions = $social_security + $retirement + $unemployment + $complementary_retirement + $csg_crds;
                        $net_salary = $gross_salary - $total_deductions;
                        
                        // Supprimer l'ancienne table si elle existe et la recréer avec la bonne structure
                        try {
                            $pdo->exec("DROP TABLE IF EXISTS payslips");
                            $pdo->exec("CREATE TABLE payslips (
                                id INT AUTO_INCREMENT PRIMARY KEY,
                                employee_id INT NOT NULL,
                                month INT NOT NULL,
                                year INT NOT NULL,
                                gross_salary DECIMAL(10, 2) NOT NULL,
                                net_salary DECIMAL(10, 2) NOT NULL,
                                social_security DECIMAL(10, 2) DEFAULT 0,
                                retirement DECIMAL(10, 2) DEFAULT 0,
                                unemployment DECIMAL(10, 2) DEFAULT 0,
                                complementary_retirement DECIMAL(10, 2) DEFAULT 0,
                                csg_crds DECIMAL(10, 2) DEFAULT 0,
                                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
                            )");
                        } catch(PDOException $e) {
                            // Ignorer si la table existe déjà
                        }
                        
                        // Insérer la fiche de paie
                        $stmt = $pdo->prepare("INSERT INTO payslips (employee_id, month, year, gross_salary, net_salary, 
                                              social_security, retirement, unemployment, complementary_retirement, csg_crds) 
                                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$employee_id, $month, $year, $gross_salary, $net_salary,
                                       $social_security, $retirement, $unemployment, $complementary_retirement, $csg_crds]);
                        
                        $payslip_id = $pdo->lastInsertId();
                        $message = "Fiche de paie générée avec succès!";
                        
                        // Redirection vers la visualisation
                        header("refresh:2;url=view_payslip.php?id=" . $payslip_id);
                    }
                }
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
    <title>Générer fiche de paie - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Générer une fiche de paie</h1>
                    <p class="text-gray-600 mt-2">Créer une nouvelle fiche de paie mensuelle</p>
                </div>

                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employé *</label>
                        <select name="employee_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Sélectionner un employé...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo $employee['id']; ?>" 
                                        <?php echo (isset($_POST['employee_id']) && $_POST['employee_id'] == $employee['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($employee['name']); ?> 
                                    (<?php echo number_format($employee['salary'] ?? 0, 0, ',', ' '); ?> €)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Mois *</label>
                            <select name="month" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <?php 
                                $months = [
                                    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                                    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                                    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
                                ];
                                $current_month = isset($_POST['month']) ? $_POST['month'] : date('n');
                                foreach ($months as $num => $name): ?>
                                    <option value="<?php echo $num; ?>" <?php echo $num == $current_month ? 'selected' : ''; ?>>
                                        <?php echo $name; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Année *</label>
                            <select name="year" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <?php 
                                $current_year = isset($_POST['year']) ? $_POST['year'] : date('Y');
                                for ($y = date('Y'); $y >= 2020; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $y == $current_year ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h3 class="font-semibold text-blue-900 mb-2">Informations sur le calcul</h3>
                        <p class="text-sm text-blue-700 mb-2">Les cotisations suivantes seront automatiquement calculées :</p>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Sécurité sociale : 8.40% du salaire brut</li>
                            <li>• Retraite de base : 6.75% du salaire brut</li>
                            <li>• Chômage : 2.40% du salaire brut</li>
                            <li>• Retraite complémentaire : 3.81% du salaire brut</li>
                            <li>• CSG/CRDS : 9.80% du salaire brut</li>
                        </ul>
                    </div>

                    <div class="flex justify-between pt-6">
                        <a href="dashboard.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Annuler
                        </a>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Générer la fiche
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>