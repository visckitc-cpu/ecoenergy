<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $pdo = new PDO('mysql:host=localhost;dbname=ecoenergy_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les appareils actifs
    $stmt = $pdo->prepare("SELECT id, nom, puissance_w, heures_par_jour, quantite FROM appareils WHERE user_id = ? AND est_actif = 1");
    $stmt->execute([$userId]);
    $appareils = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tarif utilisateur
    $stmt = $pdo->prepare("SELECT tarif_kWh FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $tarifEuro = $user ? $user['tarif_kWh'] : 0.20;
    $TAUX_FCFA = 656;
    
    $alertes = ['critiques' => [], 'moyennes' => []];
    
    // Cas : aucun appareil
    if (count($appareils) == 0) {
        $alertes['moyennes'][] = [
            'titre' => 'Aucun appareil enregistré',
            'message' => 'Ajoutez des appareils dans "Mes appareils" pour commencer le suivi.',
            'appareil_nom' => null,
            'date' => date('Y-m-d H:i:s')
        ];
        echo json_encode(['success' => true, 'data' => $alertes]);
        exit;
    }
    
    // Calcul des consommations
    $totalConsoMois = 0;
    $appareilsDetail = [];
    foreach ($appareils as $app) {
        $consoJour = ($app['puissance_w'] * $app['heures_par_jour'] * $app['quantite']) / 1000;
        $consoMois = $consoJour * 30;
        $totalConsoMois += $consoMois;
        $appareilsDetail[] = [
            'id' => $app['id'],
            'nom' => $app['nom'],
            'puissance' => $app['puissance_w'],
            'heures' => $app['heures_par_jour'],
            'consoMois' => $consoMois,
            'coutMoisFCFA' => $consoMois * $tarifEuro * $TAUX_FCFA
        ];
    }
    
    // 🔴 Critiques
    // Règle 1 : >1500W et >12h/jour
    foreach ($appareilsDetail as $app) {
        if ($app['puissance'] > 1500 && $app['heures'] > 12) {
            $alertes['critiques'][] = [
                'titre' => 'Appareil très puissant et surutilisé',
                'message' => "{$app['nom']} dépasse 1500W et fonctionne plus de 12h/jour.",
                'appareil_nom' => $app['nom'],
                'date' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    // Règle 2 : >40% de la conso totale
    foreach ($appareilsDetail as $app) {
        if ($totalConsoMois > 0 && ($app['consoMois'] / $totalConsoMois) > 0.4) {
            $pourcent = round(($app['consoMois'] / $totalConsoMois) * 100);
            $alertes['critiques'][] = [
                'titre' => 'Appareil trop énergivore',
                'message' => "{$app['nom']} consomme {$pourcent}% de votre facture totale.",
                'appareil_nom' => $app['nom'],
                'date' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    // 🟡 Moyennes
    // Règle 3 : Coût mensuel > 50 000 FCFA
    $coutTotalFCFA = $totalConsoMois * $tarifEuro * $TAUX_FCFA;
    if ($coutTotalFCFA > 50000) {
        $alertes['moyennes'][] = [
            'titre' => 'Coût mensuel élevé',
            'message' => "Votre facture dépasse 50 000 FCFA (actuellement " . round($coutTotalFCFA) . " FCFA).",
            'appareil_nom' => 'Tous les appareils',
            'date' => date('Y-m-d H:i:s')
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $alertes]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>