<?php
session_start();
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($_SESSION['user_id']) || !isset($input['id'])) {
    echo json_encode(['success' => false]);
    exit;
}
$id = intval($input['id']);
try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->prepare("UPDATE alertes SET est_lue = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false]);
}
?>