<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $_SESSION['user_id'],
            'uuid' => $_SESSION['user_uuid'] ?? '',
            'nom' => $_SESSION['user_nom'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
            'role' => $_SESSION['user_role'] ?? 'user',
            'tarif_kWh' => $_SESSION['user_tarif'] ?? 0.20
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
}
?>