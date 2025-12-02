<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'utilisateur connecté
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer tous les employés
    $stmt = $pdo->query("SELECT * FROM employees ORDER BY name");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les contrats
    try {
        $stmt = $pdo->query("SELECT c.*, e.name as employee_name FROM contracts c 
                            LEFT JOIN employees e ON c.employee_id = e.id 
                            ORDER BY c.start_date DESC");
        $contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $contracts = [];
    }
    
    // Récupérer les congés
    try {
        $stmt = $pdo->query("SELECT l.*, e.name as employee_name FROM leaves l 
                            LEFT JOIN employees e ON l.employee_id = e.id 
                            ORDER BY l.created_at DESC");
        $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM leaves WHERE status = 'En attente'");
        $pendingLeavesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        $pendingLeaves = $pendingLeavesCount > 0 ? array_fill(0, $pendingLeavesCount, 1) : [];
    } catch(PDOException $e) {
        $leaves = [];
        $pendingLeaves = [];
    }
    
    // Récupérer les fiches de paie
    try {
        $stmt = $pdo->query("SELECT p.*, e.name as employee_name FROM payslips p 
                            LEFT JOIN employees e ON p.employee_id = e.id 
                            ORDER BY p.created_at DESC");
        $payslips = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $payslips = [];
    }
    
    // Calculer la masse salariale
    $totalSalary = 0;
    foreach ($employees as $emp) {
        $totalSalary += isset($emp['salary']) ? $emp['salary'] : 0;
    }
    
} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RH Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50" x-data="{ activeSection: 'dashboard' }">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-slate-900">
            <div class="p-6 border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center">
                        <i class="fas fa-briefcase text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-white font-bold">RH Manager</h1>
                        <p class="text-slate-400 text-xs"><?php echo htmlspecialchars($user['name'] ?? 'Utilisateur'); ?></p>
                    </div>
                </div>
            </div>

            <nav class="p-4">
                <ul class="space-y-2">
                    <li>
                        <button @click="activeSection = 'dashboard'" 
                                :class="activeSection === 'dashboard' ? 'bg-emerald-500 bg-opacity-10 border-l-4 border-emerald-500 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
                                class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-all">
                            <i class="fas fa-th-large"></i>
                            <span>Tableau de bord</span>
                        </button>
                    </li>
                    <li>
                        <button @click="activeSection = 'employees'" 
                                :class="activeSection === 'employees' ? 'bg-emerald-500 bg-opacity-10 border-l-4 border-emerald-500 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
                                class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-all">
                            <i class="fas fa-users"></i>
                            <span>Employés (<?php echo count($employees); ?>)</span>
                        </button>
                    </li>
                    <li>
                        <button @click="activeSection = 'contracts'" 
                                :class="activeSection === 'contracts' ? 'bg-emerald-500 bg-opacity-10 border-l-4 border-emerald-500 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
                                class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-all">
                            <i class="fas fa-file-contract"></i>
                            <span>Contrats (<?php echo count($contracts); ?>)</span>
                        </button>
                    </li>
                    <li>
                        <button @click="activeSection = 'leaves'" 
                                :class="activeSection === 'leaves' ? 'bg-emerald-500 bg-opacity-10 border-l-4 border-emerald-500 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
                                class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-all relative">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Congés</span>
                            <?php if (count($pendingLeaves) > 0): ?>
                                <span class="absolute right-2 bg-red-500 text-white text-xs rounded-full px-2 py-1">
                                    <?php echo count($pendingLeaves); ?>
                                </span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <li>
                        <button @click="activeSection = 'payroll'" 
                                :class="activeSection === 'payroll' ? 'bg-emerald-500 bg-opacity-10 border-l-4 border-emerald-500 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
                                class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-all">
                            <i class="fas fa-money-check-alt"></i>
                            <span>Paie (<?php echo count($payslips); ?>)</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <div class="absolute bottom-0 w-full p-4 border-t border-slate-800">
                <a href="logout.php" class="w-full flex items-center justify-center space-x-3 bg-red-600 bg-opacity-10 text-red-400 px-4 py-3 rounded-lg hover:bg-opacity-20 transition-all">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 overflow-auto">
            <div class="p-6">
                <!-- Dashboard Section -->
                <div x-show="activeSection === 'dashboard'">
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">Tableau de bord</h2>
                    
                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-users text-blue-600"></i>
                                </div>
                            </div>
                            <p class="text-2xl font-bold"><?php echo count($employees); ?></p>
                            <p class="text-gray-600">Employés</p>
                        </div>
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-file-contract text-green-600"></i>
                                </div>
                            </div>
                            <p class="text-2xl font-bold"><?php echo count($contracts); ?></p>
                            <p class="text-gray-600">Contrats</p>
                        </div>
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-clock text-yellow-600"></i>
                                </div>
                            </div>
                            <p class="text-2xl font-bold"><?php echo count($pendingLeaves); ?></p>
                            <p class="text-gray-600">Congés en attente</p>
                        </div>
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-euro-sign text-purple-600"></i>
                                </div>
                            </div>
                            <p class="text-2xl font-bold"><?php echo number_format($totalSalary, 0, ',', ' '); ?>€</p>
                            <p class="text-gray-600">Masse salariale</p>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white rounded-xl p-6 shadow-sm">
                        <h3 class="text-lg font-bold mb-4">Actions rapides</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <a href="add_employee.php" class="bg-blue-500 text-white p-4 rounded-lg text-center hover:bg-blue-600">
                                <i class="fas fa-user-plus mb-2"></i>
                                <p>Ajouter employé</p>
                            </a>
                            <a href="add_contract.php" class="bg-green-500 text-white p-4 rounded-lg text-center hover:bg-green-600">
                                <i class="fas fa-file-signature mb-2"></i>
                                <p>Nouveau contrat</p>
                            </a>
                            <a href="add_leave.php" class="bg-yellow-500 text-white p-4 rounded-lg text-center hover:bg-yellow-600">
                                <i class="fas fa-calendar-plus mb-2"></i>
                                <p>Demande congé</p>
                            </a>
                            <a href="generate_payslip.php" class="bg-purple-500 text-white p-4 rounded-lg text-center hover:bg-purple-600">
                                <i class="fas fa-receipt mb-2"></i>
                                <p>Fiche de paie</p>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Employees Section -->
                <div x-show="activeSection === 'employees'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">Employés</h2>
                        <a href="add_employee.php" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600">
                            <i class="fas fa-plus mr-2"></i>Ajouter
                        </a>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <?php if (count($employees) > 0): ?>
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Nom</th>
                                        <th class="px-6 py-3 text-left">Poste</th>
                                        <th class="px-6 py-3 text-left">Département</th>
                                        <th class="px-6 py-3 text-left">Salaire</th>
                                        <th class="px-6 py-3 text-left">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $employee): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div>
                                                    <p class="font-medium"><?php echo htmlspecialchars($employee['name']); ?></p>
                                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($employee['email'] ?? ''); ?></p>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($employee['position'] ?? ''); ?></td>
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($employee['department'] ?? ''); ?></td>
                                            <td class="px-6 py-4"><?php echo number_format($employee['salary'] ?? 0, 0, ',', ' '); ?> €</td>
                                            <td class="px-6 py-4">
                                                <a href="edit_employee.php?id=<?php echo $employee['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_employee.php?id=<?php echo $employee['id']; ?>" 
                                                   onclick="return confirm('Supprimer cet employé ?')" 
                                                   class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <p class="text-gray-500">Aucun employé</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Contracts Section -->
                <div x-show="activeSection === 'contracts'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">Contrats</h2>
                        <a href="add_contract.php" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600">
                            <i class="fas fa-plus mr-2"></i>Nouveau
                        </a>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <?php if (count($contracts) > 0): ?>
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Employé</th>
                                        <th class="px-6 py-3 text-left">Type</th>
                                        <th class="px-6 py-3 text-left">Début</th>
                                        <th class="px-6 py-3 text-left">Fin</th>
                                        <th class="px-6 py-3 text-left">Salaire</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contracts as $contract): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($contract['employee_name'] ?? ''); ?></td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo ($contract['type'] ?? '') === 'CDI' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                    <?php echo htmlspecialchars($contract['type'] ?? ''); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4"><?php echo date('d/m/Y', strtotime($contract['start_date'] ?? 'now')); ?></td>
                                            <td class="px-6 py-4"><?php echo isset($contract['end_date']) ? date('d/m/Y', strtotime($contract['end_date'])) : '-'; ?></td>
                                            <td class="px-6 py-4"><?php echo number_format($contract['salary'] ?? 0, 0, ',', ' '); ?> €</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <p class="text-gray-500">Aucun contrat</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Leaves Section -->
                <div x-show="activeSection === 'leaves'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">Congés</h2>
                        <a href="add_leave.php" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600">
                            <i class="fas fa-plus mr-2"></i>Nouvelle demande
                        </a>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <?php if (count($leaves) > 0): ?>
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Employé</th>
                                        <th class="px-6 py-3 text-left">Type</th>
                                        <th class="px-6 py-3 text-left">Période</th>
                                        <th class="px-6 py-3 text-left">Statut</th>
                                        <th class="px-6 py-3 text-left">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($leaves as $leave): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($leave['employee_name'] ?? ''); ?></td>
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($leave['type'] ?? ''); ?></td>
                                            <td class="px-6 py-4">
                                                <?php echo date('d/m/Y', strtotime($leave['start_date'] ?? 'now')); ?> - 
                                                <?php echo date('d/m/Y', strtotime($leave['end_date'] ?? 'now')); ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php 
                                                $status = $leave['status'] ?? 'En attente';
                                                $statusClass = $status == 'Approuvé' ? 'bg-green-100 text-green-800' : 
                                                              ($status == 'Refusé' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800');
                                                ?>
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo $statusClass; ?>">
                                                    <?php echo htmlspecialchars($status); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if (($leave['status'] ?? 'En attente') == 'En attente'): ?>
                                                    <a href="approve_leave.php?id=<?php echo $leave['id']; ?>" class="text-green-600 hover:text-green-900 mr-2">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="reject_leave.php?id=<?php echo $leave['id']; ?>" class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <p class="text-gray-500">Aucune demande de congé</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Payroll Section -->
                <div x-show="activeSection === 'payroll'" style="display: none;">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">Paie</h2>
                        <a href="generate_payslip.php" class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600">
                            <i class="fas fa-plus mr-2"></i>Générer fiche
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <h3 class="text-sm text-gray-600 mb-2">Masse salariale</h3>
                            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($totalSalary, 0, ',', ' '); ?> €</p>
                        </div>
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <h3 class="text-sm text-gray-600 mb-2">Charges (23%)</h3>
                            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($totalSalary * 0.23, 0, ',', ' '); ?> €</p>
                        </div>
                        <div class="bg-white rounded-xl p-6 shadow-sm">
                            <h3 class="text-sm text-gray-600 mb-2">Coût total</h3>
                            <p class="text-2xl font-bold text-red-600"><?php echo number_format($totalSalary * 1.23, 0, ',', ' '); ?> €</p>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <?php if (count($payslips) > 0): ?>
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Employé</th>
                                        <th class="px-6 py-3 text-left">Période</th>
                                        <th class="px-6 py-3 text-left">Net à payer</th>
                                        <th class="px-6 py-3 text-left">Date</th>
                                        <th class="px-6 py-3 text-left">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payslips as $payslip): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="px-6 py-4"><?php echo htmlspecialchars($payslip['employee_name'] ?? ''); ?></td>
                                            <td class="px-6 py-4">
                                                <?php 
                                                $months = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
                                                          'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
                                                echo $months[$payslip['month'] ?? 1] . ' ' . ($payslip['year'] ?? date('Y'));
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 font-bold text-green-600">
                                                <?php echo number_format($payslip['net_salary'] ?? 0, 0, ',', ' '); ?> €
                                            </td>
                                            <td class="px-6 py-4"><?php echo date('d/m/Y', strtotime($payslip['created_at'] ?? 'now')); ?></td>
                                            <td class="px-6 py-4">
                                                <a href="view_payslip.php?id=<?php echo $payslip['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <p class="text-gray-500">Aucune fiche de paie</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>