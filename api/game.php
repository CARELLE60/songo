<?php
header('Content-Type: application/json');//reponse en JSON
header('Access-Control-Allow-Origin: *');//accepte les requetes de n'importe quelle origine

$file = '../game_state.json';
if (file_exists($file)) {
    echo file_get_contents($file);//envoie le contenu du fichier
} else {
    echo json_encode([//si e fichier n'existe pas,renvoie un etat par defaut
        'southPits' => [5,5,5,5,5,5,5],
        'northPits' => [5,5,5,5,5,5,5],
        'southScore' => 0,
        'northScore' => 0,
        'currentPlayer' => 'south',
        'winner' => null,
        'gameActive' => true,
        'southJoined' => false,
        'northJoined' => false
    ]);
}
?>
