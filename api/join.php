<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$file = '../game_state.json';
$state = json_decode(file_get_contents($file), true);//lis le fichier json

if (!$state['southJoined']) {
    $state['southJoined'] = true;
    file_put_contents($file, json_encode($state));
    echo json_encode(['role' => 'south']);//renvoie sud
} elseif (!$state['northJoined']) {
    $state['northJoined'] = true;
    file_put_contents($file, json_encode($state));
    echo json_encode(['role' => 'north']);//renvoie nord
} else {
    echo json_encode(['role' => 'spectator']);
}
?>
