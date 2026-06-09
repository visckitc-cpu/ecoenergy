<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$periode = $input['periode'] ?? '30j';

$userId = $_SESSION['user_id'];

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Déterminer la date de début
    switch ($periode) {
        case '7j':  $dateDebut = date('Y-m-d', strtotime('-7 days')); break;
        case '30j': $dateDebut = date('Y-m-d', strtotime('-30 days')); break;
        case '3m':  $dateDebut = date('Y-m-d', strtotime('-3 months')); break;
        default:    $dateDebut = date('Y-m-d', strtotime('-30 days'));
    }
    
    // Récupérer les enregistrements existants dans la période
    $stmt = $pdo->prepare("SELECT date_releve, consommation_kWh, cout_estime 
                           FROM consommation_historique 
                           WHERE user_id = ? AND date_releve >= ?
                           ORDER BY date_releve ASC");
    $stmt->execute([$userId, $dateDebut]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $rows]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>