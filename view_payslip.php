<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'ID de la fiche de paie
    $payslip_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($payslip_id <= 0) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Déterminer quelles colonnes existent dans la table employees
    $columns = $pdo->query("SHOW COLUMNS FROM employees")->fetchAll(PDO::FETCH_COLUMN);
    
    // Construire la requête SELECT en fonction des colonnes disponibles
    $selectFields = ['p.*', 'e.name', 'e.email'];
    
    if (in_array('position', $columns)) {
        $selectFields[] = 'e.position';
    }
    if (in_array('department', $columns)) {
        $selectFields[] = 'e.department';
    }
    if (in_array('address', $columns)) {
        $selectFields[] = 'e.address';
    }
    
    $sql = "SELECT " . implode(', ', $selectFields) . " 
            FROM payslips p 
            LEFT JOIN employees e ON p.employee_id = e.id 
            WHERE p.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$payslip_id]);
    $payslip = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$payslip) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Mois en français
    $months = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
              'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    
    // Calculs des cotisations (si elles ne sont pas stockées)
    $gross_salary = $payslip['gross_salary'];
    $social_security = isset($payslip['social_security']) ? $payslip['social_security'] : $gross_salary * 0.0840;
    $retirement = isset($payslip['retirement']) ? $payslip['retirement'] : $gross_salary * 0.0675;
    $unemployment = isset($payslip['unemployment']) ? $payslip['unemployment'] : $gross_salary * 0.0240;
    $complementary_retirement = isset($payslip['complementary_retirement']) ? $payslip['complementary_retirement'] : $gross_salary * 0.0381;
    $csg_crds = isset($payslip['csg_crds']) ? $payslip['csg_crds'] : $gross_salary * 0.0980;
    
} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche de paie - <?php echo htmlspecialchars($payslip['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
            .page-break { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="max-w-4xl mx-auto py-8 px-4">
        <!-- Boutons d'action -->
        <div class="mb-6 flex justify-between no-print">
            <a href="dashboard.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">
                <i class="fas fa-arrow-left mr-2"></i>Retour
            </a>
            <button onclick="window.print()" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600">
                <i class="fas fa-print mr-2"></i>Imprimer
            </button>
        </div>

        <!-- Fiche de paie -->
        <div class="bg-white rounded-xl shadow-lg p-8 page-break">
            <!-- En-tête -->
            <div class="border-b pb-6 mb-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">BULLETIN DE PAIE</h1>
                        <p class="text-gray-600 mt-2">
                            Période : <?php echo $months[$payslip['month']]; ?> <?php echo $payslip['year']; ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <h2 class="text-xl font-bold text-gray-800">RH Manager</h2>
                        <p class="text-gray-600">123 Rue de l'Entreprise</p>
                        <p class="text-gray-600">75000 Paris</p>
                    </div>
                </div>
            </div>

            <!-- Informations employé -->
            <div class="grid grid-cols-2 gap-6 mb-8">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="font-bold text-gray-700 mb-3">SALARIÉ</h3>
                    <p class="text-gray-800 font-medium"><?php echo htmlspecialchars($payslip['name']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($payslip['position'] ?? 'Non défini'); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($payslip['department'] ?? 'Non défini'); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($payslip['email'] ?? ''); ?></p>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="font-bold text-gray-700 mb-3">INFORMATIONS</h3>
                    <div class="space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-600">N° Bulletin :</span>
                            <span class="font-medium"><?php echo str_pad($payslip['id'], 6, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Date :</span>
                            <span class="font-medium"><?php echo date('d/m/Y', strtotime($payslip['created_at'])); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Période :</span>
                            <span class="font-medium"><?php echo $months[$payslip['month']]; ?> <?php echo $payslip['year']; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Détail des cotisations -->
            <div class="mb-8">
                <h3 class="font-bold text-gray-700 mb-4">DÉTAIL DU SALAIRE</h3>
                <table class="w-full">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">Libellé</th>
                            <th class="px-4 py-2 text-right">Base</th>
                            <th class="px-4 py-2 text-right">Taux</th>
                            <th class="px-4 py-2 text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Salaire brut -->
                        <tr class="border-b">
                            <td class="px-4 py-3 font-medium">Salaire de base</td>
                            <td class="px-4 py-3 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-3 text-right">-</td>
                            <td class="px-4 py-3 text-right font-medium"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                        </tr>
                        
                        <!-- Cotisations -->
                        <tr class="bg-gray-50">
                            <td colspan="4" class="px-4 py-2 font-bold text-gray-700">COTISATIONS SALARIALES</td>
                        </tr>
                        
                        <tr class="border-b">
                            <td class="px-4 py-2">Sécurité sociale</td>
                            <td class="px-4 py-2 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-2 text-right">8.40%</td>
                            <td class="px-4 py-2 text-right text-red-600">-<?php echo number_format($social_security, 2, ',', ' '); ?> €</td>
                        </tr>
                        
                        <tr class="border-b">
                            <td class="px-4 py-2">Retraite de base</td>
                            <td class="px-4 py-2 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-2 text-right">6.75%</td>
                            <td class="px-4 py-2 text-right text-red-600">-<?php echo number_format($retirement, 2, ',', ' '); ?> €</td>
                        </tr>
                        
                        <tr class="border-b">
                            <td class="px-4 py-2">Chômage</td>
                            <td class="px-4 py-2 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-2 text-right">2.40%</td>
                            <td class="px-4 py-2 text-right text-red-600">-<?php echo number_format($unemployment, 2, ',', ' '); ?> €</td>
                        </tr>
                        
                        <tr class="border-b">
                            <td class="px-4 py-2">Retraite complémentaire</td>
                            <td class="px-4 py-2 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-2 text-right">3.81%</td>
                            <td class="px-4 py-2 text-right text-red-600">-<?php echo number_format($complementary_retirement, 2, ',', ' '); ?> €</td>
                        </tr>
                        
                        <tr class="border-b">
                            <td class="px-4 py-2">CSG/CRDS</td>
                            <td class="px-4 py-2 text-right"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</td>
                            <td class="px-4 py-2 text-right">9.80%</td>
                            <td class="px-4 py-2 text-right text-red-600">-<?php echo number_format($csg_crds, 2, ',', ' '); ?> €</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Totaux -->
            <div class="bg-emerald-50 p-6 rounded-lg">
                <div class="space-y-3">
                    <div class="flex justify-between text-lg">
                        <span class="font-medium">Salaire brut :</span>
                        <span class="font-bold"><?php echo number_format($gross_salary, 2, ',', ' '); ?> €</span>
                    </div>
                    <div class="flex justify-between text-lg">
                        <span class="font-medium">Total des cotisations :</span>
                        <span class="font-bold text-red-600">
                            -<?php echo number_format($social_security + $retirement + $unemployment + $complementary_retirement + $csg_crds, 2, ',', ' '); ?> €
                        </span>
                    </div>
                    <div class="border-t pt-3">
                        <div class="flex justify-between text-xl">
                            <span class="font-bold text-emerald-700">NET À PAYER :</span>
                            <span class="font-bold text-emerald-700">
                                <?php echo number_format($payslip['net_salary'], 2, ',', ' '); ?> €
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pied de page -->
            <div class="mt-8 pt-6 border-t text-center text-gray-500 text-sm">
                <p>Document généré le <?php echo date('d/m/Y à H:i'); ?></p>
                <p>Conservez ce bulletin de paie sans limitation de durée.</p>
            </div>
        </div>
    </div>
</body>
</html>
