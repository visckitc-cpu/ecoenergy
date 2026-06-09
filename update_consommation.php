<?php
// update_consommation.php
// Ce script calcule la consommation de la veille pour chaque utilisateur et l'enregistre dans historique
session_start(); // pas nécessaire pour cron, mais on peut l'exécuter en ligne de commande
require_once 'config/database.php';

$pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Pour chaque utilisateur
$users = $pdo->query("SELECT id, tarif_kWh FROM users")->fetchAll();
$date = date('Y-m-d', strtotime('-1 day'));

foreach ($users as $user) {
    // Calculer la consommation totale de la veille à partir des appareils
    $stmt = $pdo->prepare("SELECT SUM(puissance_w * heures_par_jour * quantite) / 1000 as conso_jour FROM appareils WHERE user_id = ? AND est_actif = 1");
    $stmt->execute([$user['id']]);
    $conso = $stmt->fetchColumn();
    if ($conso === null) $conso = 0;
    $cout = $conso * $user['tarif_kWh'];
    
    // Insérer ou mettre à jour
    $insert = $pdo->prepare("INSERT INTO consommation_historique (user_id, date_releve, consommation_kWh, cout_estime) VALUES (?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE consommation_kWh = VALUES(consommation_kWh), cout_estime = VALUES(cout_estime)");
    $insert->execute([$user['id'], $date, $conso, $cout]);
}
echo "Mise à jour terminée pour $date";
?>