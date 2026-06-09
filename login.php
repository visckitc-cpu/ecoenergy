<?php
// login.php
session_start(); // À placer tout en haut, avant toute sortie
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Utilisez la méthode POST']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides']);
    exit;
}

$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email et mot de passe requis']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

try {
    $sql = "SELECT id, uuid, nom_complet, email, mot_de_passe, role, tarif_kWh, est_actif FROM users WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect']);
        exit;
    }

    if (!$user['est_actif']) {
        echo json_encode(['success' => false, 'message' => 'Compte désactivé']);
        exit;
    }

    if (!password_verify($password, $user['mot_de_passe'])) {
        echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect']);
        exit;
    }

    // Mise à jour de la dernière connexion
    $update = $pdo->prepare("UPDATE users SET derniere_connexion = NOW() WHERE id = ?");
    $update->execute([$user['id']]);

    // Régénérer l'ID de session pour éviter la fixation de session
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_uuid'] = $user['uuid'];
    $_SESSION['user_nom'] = $user['nom_complet'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_tarif'] = $user['tarif_kWh'];

    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie',
        'data' => [
            'user_id' => $user['id'],
            'nom' => $user['nom_complet'],
            'email' => $user['email'],
            'role' => $user['role'],
            'redirect' => 'dashboard.html' // ou 'dashboard.html' selon votre structure
        ]
    ]);
} catch (PDOException $e) {
    error_log("Erreur connexion: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>