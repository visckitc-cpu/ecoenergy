<?php
// get_consommation.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Consommation des 7 derniers jours
    $stmt = $pdo->prepare("
        SELECT DATE(date_releve) as date, consommation_kWh 
        FROM consommation_historique 
        WHERE user_id = ? AND date_releve >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ORDER BY date_releve ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $consommation = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $consommation
    ]);
} catch (PDOException $e) {
    // Si la table n'existe pas encore, retourner des données vides
    echo json_encode([
        'success' => true,
        'data' => []
    ]);
}
?>