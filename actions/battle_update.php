<?php
/**
 * handles automatic adventure updates and returns JSON responses.
 * validates player sessions and request tokens before settling combat
 * and returns the latest character stats, enemies, logs, and rewards.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/assets.php';
require_once __DIR__ . '/../simulation/controller.php';
require_once __DIR__ . '/../includes/inventory.php';
function sendBattleResponse($data, $status_code = 200){
    http_response_code($status_code);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit();
}

// validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    sendBattleResponse([
        'success' => false,
        'message' => 'Invalid request method.'
    ], 405);
}

// validate player session
if (!validateSession($conn)){
    sendBattleResponse([
        'success' => false,
        'message' => 'Session expired.'
    ], 401);
}

$user_id = getUserId();

$character_id = filter_input(INPUT_POST, 'character_id', FILTER_VALIDATE_INT);
$csrf_token = filter_input(INPUT_POST, 'csrf_token');

// validate character id
if (!$character_id || $character_id < 1){
    sendBattleResponse([
        'success' => false,
        'message' => 'Invalid character.'
    ], 400);
}

// validate request token
if (!isset($_SESSION['csrf_token']) ||
    !$csrf_token ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)){

    sendBattleResponse([
        'success' => false,
        'message' => 'Invalid request token.'
    ], 403);
}

try {
    $character = getCharacter($conn, $character_id, $user_id);

    if (!$character){
        sendBattleResponse([
            'success' => false,
            'message' => 'Character not found.'
        ], 404);
    }

    // settle pending adventure progress
    $result = updateAdventure($conn, $character_id, $user_id);

    // retrieve updated character data
    $character = getCharacter($conn, $character_id, $user_id);
    $stats = getCharacterStats($conn, $character);
    $items = getInventoryItems($conn, $character_id);
    $potions = getPotionQuantities($items);

    // retrieve saved adventure state
    $sql = "SELECT *
            FROM adventure_state
            WHERE character_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $character_id);
    mysqli_stmt_execute($stmt);

    $query_result = mysqli_stmt_get_result($stmt);
    $adventure = mysqli_fetch_assoc($query_result);

    mysqli_stmt_close($stmt);

    $state = [];

    if ($adventure){
        $state = json_decode($adventure['state_data'], true, 512, JSON_THROW_ON_ERROR) ?? [];
    }

    $enemies = [];

    // prepare current monster data
    foreach ($state['battle']['enemies'] ?? [] as $enemy){
        $enemies[] = [
            'id' => $enemy['instance_id'],
            'name' => $enemy['name'],
            'sprite' => getAssetImage('monsters', $enemy['sprite'] ?? null),
            'current_hp' => $enemy['current_hp'],
            'max_hp' => $enemy['max_hp'],
            'current_mp' => $enemy['current_mp'],
            'max_mp' => $enemy['max_mp'],
            'casting' => $enemy['casting']['skill']['name'] ?? ''
        ];
    }

    $response = [
        'success' => true,

        'status' => $adventure['status'] ?? 'idle',

        'player' => [
            'id' => $character['id'],
            'name' => $character['name'],
            'level' => $character['level'],
            'exp' => $character['exp'],
            'sp' => $character['sp'],
            'gold' => $character['gold'],
            'current_hp' => $character['current_hp'],
            'max_hp' => $stats['max_hp'],
            'current_mp' => $character['current_mp'],
            'max_mp' => $stats['max_mp'],
            'attack' => $stats['attack'],
            'defense' => $stats['defense'],
            'speed' => $stats['speed']
        ],
        'inventory' => $items,
        'potions' => $potions,
        'enemies' => $enemies,
        'skill_queue' => getSkillQueueDisplay($state['player'] ?? [], $state['current_time'] ?? 0, ($adventure['status'] ?? 'idle') === 'active'),

        'total_kills' => $state['total_kills'] ?? 0,
        'total_battles' => $state['total_battles'] ?? 0,

        'logs' => $state['logs'] ?? [],

        'summary' => $result['summary'] ?? null,
        'last_summary' => $state['last_summary'] ?? null
    ];

    mysqli_close($conn);

    sendBattleResponse($response);

} catch (Throwable $e){
    error_log($e->getMessage());

    sendBattleResponse([
        'success' => false,
        'message' => 'Unable to update adventure.'
    ], 500);
}