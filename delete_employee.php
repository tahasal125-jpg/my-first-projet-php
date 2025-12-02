<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'ID de l'employé
    $employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($employee_id <= 0) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Vérifier que l'employé existe
    $stmt = $pdo->prepare("SELECT name FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($employee) {
        // Supprimer l'employé (les contrats, congés et fiches de paie seront supprimés automatiquement grâce à ON DELETE CASCADE)
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        
        // Message de succès (optionnel - on pourrait stocker dans session)
        $_SESSION['success_message'] = "L'employé " . $employee['name'] . " a été supprimé avec succès.";
    }
    
} catch(PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
}

// Rediriger vers le dashboard
header('Location: dashboard.php');
exit();
?>