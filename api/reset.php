<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$init = [
    'southPits' => [5,5,5,5,5,5,5],
    'northPits' => [5,5,5,5,5,5,5],
    'southScore' => 0,
    'northScore' => 0,
    'currentPlayer' => 'south',
    'winner' => null,
    'gameActive' => true,
    'southJoined' => false,
    'northJoined' => false
];

file_put_contents('../game_state.json', json_encode($init));
echo json_encode(['success' => true]);
?>
