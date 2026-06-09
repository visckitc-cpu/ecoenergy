<?php
// update_appareil.php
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

if (!$input || !isset($input['id'])) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

$id = intval($input['id']);
$nom = trim($input['nom'] ?? '');
$type = trim($input['type'] ?? 'divers');
$puissance_w = intval($input['puissance_w'] ?? 0);
$heures_par_jour = floatval($input['heures_par_jour'] ?? 0);
$quantite = intval($input['quantite'] ?? 1);

if (empty($nom) || $puissance_w <= 0 || $heures_par_jour <= 0) {
    echo json_encode(['success' => false, 'message' => 'Champs invalides']);
    exit;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = "UPDATE appareils SET nom = ?, type = ?, puissance_w = ?, heures_par_jour = ?, quantite = ? WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nom, $type, $puissance_w, $heures_par_jour, $quantite, $id, $_SESSION['user_id']]);
    // --- Enregistrer la consommation du jour dans l'historique ---
try {
    // 1. Calculer la consommation totale du jour (kWh)
    $stmt = $pdo->prepare("SELECT SUM((puissance_w * heures_par_jour * quantite) / 1000) as consoJour FROM appareils WHERE user_id = ? AND est_actif = 1");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    $consoJour = $row['consoJour'] ?? 0;
    
    // 2. Récupérer ton tarif (en euros)
    $stmt = $pdo->prepare("SELECT tarif_kWh FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $tarifEuro = $user['tarif_kWh'] ?? 0.20;
    $coutEuro = $consoJour * $tarifEuro;
    
    // 3. Date du jour
    $date = date('Y-m-d');
    
    // 4. Insérer ou mettre à jour l'enregistrement du jour
    $stmt = $pdo->prepare("INSERT INTO consommation_historique (user_id, date_releve, consommation_kWh, cout_estime) 
                           VALUES (?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE consommation_kWh = ?, cout_estime = ?");
    $stmt->execute([$_SESSION['user_id'], $date, $consoJour, $coutEuro, $consoJour, $coutEuro]);
} catch (PDOException $e) {
    // On ignore l'erreur pour ne pas bloquer l'ajout de l'appareil
    error_log("Erreur historique: " . $e->getMessage());
}
    echo json_encode(['success' => true, 'message' => 'Appareil modifié']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>