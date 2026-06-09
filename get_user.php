<?php
// get_user.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("SELECT id, nom_complet, email, tarif_kWh, role, date_inscription FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $user['id'],
            'nom' => $user['nom_complet'],
            'email' => $user['email'],
            'tarif_kWh' => $user['tarif_kWh'],
            'role' => $user['role'],
            'date_inscription' => $user['date_inscription']
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur BD']);
}
?>