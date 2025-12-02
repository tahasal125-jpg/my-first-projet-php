<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'ID du congé
    $leave_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($leave_id <= 0) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Vérifier que le congé existe et est en attente
    $stmt = $pdo->prepare("SELECT id FROM leaves WHERE id = ? AND status = 'En attente'");
    $stmt->execute([$leave_id]);
    
    if ($stmt->fetch()) {
        // Vérifier quelles colonnes existent dans la table
        $columns = $pdo->query("SHOW COLUMNS FROM leaves")->fetchAll(PDO::FETCH_COLUMN);
        
        // Préparer la mise à jour
        $updateFields = ["status = 'Approuvé'"];
        $updateValues = [];
        
        if (in_array('approved_by', $columns)) {
            $updateFields[] = "approved_by = ?";
            $updateValues[] = $_SESSION['user_id'];
        }
        
        if (in_array('approved_date', $columns)) {
            $updateFields[] = "approved_date = NOW()";
        }
        
        $updateValues[] = $leave_id;
        
        $sql = "UPDATE leaves SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($updateValues);
        
        $_SESSION['success_message'] = "La demande de congé a été approuvée.";
    }
    
} catch(PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de l'approbation : " . $e->getMessage();
}

// Rediriger vers le dashboard
header('Location: dashboard.php');
exit();
?>