<?php
// register.php - Version complète avec base de données
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Activer les erreurs pour déboguer
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur de connexion à la base de données: ' . $e->getMessage()
    ]);
    exit;
}

// Vérifier que c'est bien une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Utilisez la méthode POST']);
    exit;
}

// Lire les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides']);
    exit;
}

// Vérifier les champs requis
if (!isset($input['nom']) || !isset($input['email']) || !isset($input['password'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Tous les champs sont requis'
    ]);
    exit;
}

$nom = trim($input['nom']);
$email = trim($input['email']);
$password = $input['password'];
$confirmPassword = $input['confirm_password'] ?? '';
$tarif_kWh = isset($input['tarif_kWh']) ? floatval($input['tarif_kWh']) : 0.20;

// Validations
if (strlen($nom) < 2) {
    echo json_encode(['success' => false, 'message' => 'Le nom doit contenir au moins 2 caractères']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères']);
    exit;
}

if ($password !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas']);
    exit;
}

// Vérifier si l'email existe déjà
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé']);
    exit;
}

// Hacher le mot de passe
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Générer un UUID
$uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff), mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
);

// Insérer l'utilisateur
$sql = "INSERT INTO users (uuid, nom_complet, email, mot_de_passe, tarif_kWh, date_inscription, role) 
        VALUES (?, ?, ?, ?, ?, NOW(), 'user')";

$stmt = $pdo->prepare($sql);
$result = $stmt->execute([$uuid, $nom, $email, $hashedPassword, $tarif_kWh]);

if ($result) {
    // Succès - redirection vers la page de connexion
    echo json_encode([
        'success' => true, 
        'message' => '✅ Votre compte a été bien créé !',
        'data' => [
            'nom' => $nom,
            'email' => $email,
            'redirect' => 'connexion.html'  // Redirection vers la page de connexion
        ]
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de la création du compte'
    ]);
}
?>