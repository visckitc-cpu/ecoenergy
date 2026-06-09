<?php
session_start();
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides']);
    exit;
}

$nom = trim($input['nom'] ?? '');
$type = $input['type'] ?? 'divers';
$puissance_w = intval($input['puissance_w'] ?? 0);
$heures_par_jour = floatval($input['heures_par_jour'] ?? 0);
$quantite = intval($input['quantite'] ?? 1);

// Validation
if (empty($nom)) {
    echo json_encode(['success' => false, 'message' => 'Le nom de l\'appareil est requis']);
    exit;
}
if ($puissance_w <= 0) {
    echo json_encode(['success' => false, 'message' => 'La puissance doit être > 0']);
    exit;
}
if ($heures_par_jour < 0 || $heures_par_jour > 24) {
    echo json_encode(['success' => false, 'message' => 'Les heures/jour doivent être entre 0 et 24']);
    exit;
}
if ($quantite <= 0) {
    echo json_encode(['success' => false, 'message' => 'La quantité doit être > 0']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Insérer l'appareil
    $sql = "INSERT INTO appareils (user_id, nom, type, puissance_w, heures_par_jour, quantite) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id'], $nom, $type, $puissance_w, $heures_par_jour, $quantite]);
    
    // Mettre à jour l'historique du jour
    $stmt = $pdo->prepare("SELECT SUM((puissance_w * heures_par_jour * quantite) / 1000) as consoJour FROM appareils WHERE user_id = ? AND est_actif = 1");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    $consoJour = $row['consoJour'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT tarif_kWh FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $tarifEuro = $user['tarif_kWh'] ?? 0.20;
    $coutEuro = $consoJour * $tarifEuro;
    $date = date('Y-m-d');
    
    $stmt = $pdo->prepare("INSERT INTO consommation_historique (user_id, date_releve, consommation_kWh, cout_estime) 
                           VALUES (?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE consommation_kWh = ?, cout_estime = ?");
    $stmt->execute([$_SESSION['user_id'], $date, $consoJour, $coutEuro, $consoJour, $coutEuro]);
    
    echo json_encode(['success' => true, 'message' => 'Appareil ajouté avec succès']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
}
?>