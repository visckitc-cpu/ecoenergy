<?php
// update_profil.php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

$nom = trim($input['nom'] ?? '');
$tarif_kWh = floatval($input['tarif_kWh'] ?? 0.20);

if (empty($nom)) {
    echo json_encode(['success' => false, 'message' => 'Nom requis']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("UPDATE users SET nom_complet = ?, tarif_kWh = ? WHERE id = ?");
    $stmt->execute([$nom, $tarif_kWh, $_SESSION['user_id']]);
    
    // Mettre à jour la session
    $_SESSION['user_nom'] = $nom;
    $_SESSION['user_tarif'] = $tarif_kWh;
    
    echo json_encode(['success' => true, 'message' => 'Profil mis à jour']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur BD']);
}
?>