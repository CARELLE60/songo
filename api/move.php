<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
//lire la requete
$input = json_decode(file_get_contents('php://input'), true);
$player = $input['player'];
$pitIndex = $input['pitIndex'];

//lire l'etat

$file = '../game_state.json';
$state = json_decode(file_get_contents($file), true);

function captureSeeds($isSouthTurn, $lastSide, $lastIdx, &$state) {
    if ($lastSide === null || $lastIdx === null) return 0;
    
    $isLastInEnemy = ($isSouthTurn && $lastSide === 'north') || (!$isSouthTurn && $lastSide === 'south');
    if (!$isLastInEnemy) return 0;
    
    $enemyPits = ($lastSide === 'north') ? $state['northPits'] : $state['southPits'];
    $capturingPlayer = $isSouthTurn ? 'south' : 'north';
    $lastValue = $enemyPits[$lastIdx];
    
    if ($lastIdx !== 0 && $lastValue >= 1 && $lastValue <= 3) {
        $totalCaptured = 0;
        for ($i = $lastIdx; $i >= 0; $i--) {
            $val = $enemyPits[$i];
            if ($val >= 2 && $val <= 4) {
                $totalCaptured += $val;
                $enemyPits[$i] = 0;
            } else break;
        }
        if ($capturingPlayer === 'south') $state['southScore'] += $totalCaptured;
        else $state['northScore'] += $totalCaptured;
        if ($lastSide === 'north') $state['northPits'] = $enemyPits;
        else $state['southPits'] = $enemyPits;
        return $totalCaptured;
    }
    return 0;
}

if (!$state['gameActive'] || $state['winner']) {
    echo json_encode(['success' => false, 'message' => 'Partie terminée']);
    exit;
}
if ($state['currentPlayer'] !== $player) {
    echo json_encode(['success' => false, 'message' => 'Pas ton tour']);
    exit;
}

$isSouth = ($player === 'south');
$myPits = $isSouth ? $state['southPits'] : $state['northPits'];

if ($myPits[$pitIndex] == 0) {
    echo json_encode(['success' => false, 'message' => 'Case vide']);
    exit;
}

$seedsToSow = $myPits[$pitIndex];

// Interdit case 7 avec 1 ou 2 graines
if ($pitIndex == 6 && ($seedsToSow == 1 || $seedsToSow == 2)) {
    if ($isSouth) $state['northScore'] += $seedsToSow;
    else $state['southScore'] += $seedsToSow;
    $myPits[$pitIndex] = 0;
    if ($isSouth) $state['southPits'] = $myPits;
    else $state['northPits'] = $myPits;
    $state['currentPlayer'] = $isSouth ? 'north' : 'south';
    file_put_contents($file, json_encode($state));
    echo json_encode(['success' => true]);
    exit;
}

$myPits[$pitIndex] = 0;
if ($isSouth) $state['southPits'] = $myPits;
else $state['northPits'] = $myPits;

// Semis
$remaining = $seedsToSow;
$currentSide = $isSouth ? 'south' : 'north';
$currentIdx = $pitIndex;
$lastSide = null;
$lastIdx = null;

while ($remaining > 0) {
    if ($currentSide === 'south') {
        if ($isSouth) {
            for ($i = $currentIdx - 1; $i >= 0 && $remaining > 0; $i--) {
                $state['southPits'][$i]++;
                $remaining--;
                if ($remaining == 0) { $lastSide = 'south'; $lastIdx = $i; }
            }
            if ($remaining > 0) { $currentSide = 'north'; $currentIdx = 0; }
        } else {
            for ($i = $currentIdx; $i < 7 && $remaining > 0; $i++) {
                $state['southPits'][$i]++;
                $remaining--;
                if ($remaining == 0) { $lastSide = 'south'; $lastIdx = $i; }
            }
            if ($remaining > 0) { $currentSide = 'north'; $currentIdx = 6; }
        }
    } else {
        if ($isSouth) {
            for ($i = $currentIdx; $i < 7 && $remaining > 0; $i++) {
                $state['northPits'][$i]++;
                $remaining--;
                if ($remaining == 0) { $lastSide = 'north'; $lastIdx = $i; }
            }
            if ($remaining > 0) { $currentSide = 'south'; $currentIdx = 6; }
        } else {
            for ($i = $currentIdx - 1; $i >= 0 && $remaining > 0; $i--) {
                $state['northPits'][$i]++;
                $remaining--;
                if ($remaining == 0) { $lastSide = 'north'; $lastIdx = $i; }
            }
            if ($remaining > 0) { $currentSide = 'south'; $currentIdx = 0; }
        }
    }
}

captureSeeds($isSouth, $lastSide, $lastIdx, $state);

$state['currentPlayer'] = $isSouth ? 'north' : 'south';

// Vérifier fin de partie
if ($state['southScore'] >= 40) {
    $state['winner'] = 'south';
    $state['gameActive'] = false;
} elseif ($state['northScore'] >= 40) {
    $state['winner'] = 'north';
    $state['gameActive'] = false;
}

$totalOnBoard = array_sum($state['southPits']) + array_sum($state['northPits']);
if ($totalOnBoard < 10 && ($state['southScore'] + $state['northScore'] + $totalOnBoard) > 0) {
    $state['gameActive'] = false;
    if ($state['southScore'] > $state['northScore']) $state['winner'] = 'south';
    elseif ($state['northScore'] > $state['southScore']) $state['winner'] = 'north';
}

file_put_contents($file, json_encode($state));
echo json_encode(['success' => true]);
?>
