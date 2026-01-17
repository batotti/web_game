<?php
/**
 * ブラックジャック API エンドポイント
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/logic.php';

header('Content-Type: application/json');

// ログイン必須
if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = getCurrentUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// CSRFチェック（POST時）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$gameState = new BlackjackGameState();

try {
    switch ($action) {
        case 'get_rooms':
            $gameId = (int) ($_GET['game_id'] ?? 0);
            $rooms = RoomManager::getRooms($gameId);
            echo json_encode(['success' => true, 'rooms' => $rooms]);
            break;

        case 'create_room':
            $gameId = (int) ($_POST['game_id'] ?? 0);
            $roomName = trim($_POST['room_name'] ?? '');
            $minBet = (int) ($_POST['min_bet'] ?? 10);
            $maxBet = (int) ($_POST['max_bet'] ?? 500);

            if (!$roomName) {
                echo json_encode(['error' => '部屋名を入力してください']);
                break;
            }

            $roomId = RoomManager::createRoom($gameId, $userId, $roomName, $minBet, $maxBet);
            echo json_encode(['success' => true, 'room_id' => $roomId]);
            break;

        case 'join_room':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $result = RoomManager::joinRoom($roomId, $userId);
            if ($result) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => '部屋が満員です']);
            }
            break;

        case 'leave_room':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            RoomManager::leaveRoom($roomId, $userId);
            echo json_encode(['success' => true]);
            break;

        case 'get_room':
            $roomId = (int) ($_GET['room_id'] ?? 0);
            $room = RoomManager::getRoom($roomId);
            $players = RoomManager::getPlayers($roomId);
            $currentGame = $gameState->getCurrentGame($roomId);

            $state = null;
            if ($currentGame) {
                $state = $gameState->getGameState($currentGame['id'], $userId);
            }

            echo json_encode([
                'success' => true,
                'room' => $room,
                'players' => $players,
                'game_state' => $state
            ]);
            break;

        case 'start_game':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $gameId = $gameState->startNewGame($roomId);
            dbExecute('UPDATE game_rooms SET status = "playing" WHERE id = ?', [$roomId]);
            echo json_encode(['success' => true, 'game_id' => $gameId]);
            break;

        case 'place_bet':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $amount = (int) ($_POST['amount'] ?? 0);

            // チップチェック
            $user = getUserById($userId);
            if ($user['chips'] < $amount) {
                echo json_encode(['error' => 'チップが不足しています']);
                break;
            }

            // 部屋のベット範囲チェック
            $room = RoomManager::getRoom($roomId);
            if ($amount < $room['min_bet'] || $amount > $room['max_bet']) {
                echo json_encode(['error' => 'ベット額が範囲外です']);
                break;
            }

            // チップを引く
            updateUserChips($userId, -$amount);

            $currentGame = $gameState->getCurrentGame($roomId);
            if (!$currentGame) {
                $currentGame = ['id' => $gameState->startNewGame($roomId)];
            }

            $gameState->placeBet($currentGame['id'], $userId, $amount);
            echo json_encode(['success' => true]);
            break;

        case 'deal':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $currentGame = $gameState->getCurrentGame($roomId);

            if ($currentGame) {
                $gameState->dealCards($currentGame['id']);
                $state = $gameState->getGameState($currentGame['id'], $userId);
                echo json_encode(['success' => true, 'state' => $state]);
            } else {
                echo json_encode(['error' => 'No active game']);
            }
            break;

        case 'hit':
            $handId = (int) ($_POST['hand_id'] ?? 0);
            $result = $gameState->hit($handId);

            // 手札情報を取得
            $hand = dbFetchOne('SELECT game_id FROM blackjack_hands WHERE id = ?', [$handId]);
            $state = $gameState->getGameState($hand['game_id'], $userId);

            echo json_encode(['success' => true, 'result' => $result, 'state' => $state]);
            break;

        case 'stand':
            $handId = (int) ($_POST['hand_id'] ?? 0);
            $gameState->stand($handId);

            $hand = dbFetchOne('SELECT game_id FROM blackjack_hands WHERE id = ?', [$handId]);
            $state = $gameState->getGameState($hand['game_id'], $userId);

            echo json_encode(['success' => true, 'state' => $state]);
            break;

        case 'double':
            $handId = (int) ($_POST['hand_id'] ?? 0);

            // ダブルダウン用のチップチェック
            $hand = dbFetchOne('SELECT * FROM blackjack_hands WHERE id = ?', [$handId]);
            $user = getUserById($userId);

            if ($user['chips'] < $hand['bet_amount']) {
                echo json_encode(['error' => 'チップが不足しています']);
                break;
            }

            // 追加のベットを引く
            updateUserChips($userId, -$hand['bet_amount']);

            $result = $gameState->doubleDown($handId);
            $state = $gameState->getGameState($hand['game_id'], $userId);

            echo json_encode(['success' => true, 'result' => $result, 'state' => $state]);
            break;

        case 'split':
            $handId = (int) ($_POST['hand_id'] ?? 0);

            // スプリット用のチップチェック
            $hand = dbFetchOne('SELECT * FROM blackjack_hands WHERE id = ?', [$handId]);
            $user = getUserById($userId);

            if ($user['chips'] < $hand['bet_amount']) {
                echo json_encode(['error' => 'チップが不足しています']);
                break;
            }

            // 追加のベットを引く
            updateUserChips($userId, -$hand['bet_amount']);

            $result = $gameState->split($handId);
            $state = $gameState->getGameState($hand['game_id'], $userId);

            echo json_encode(['success' => true, 'result' => $result, 'state' => $state]);
            break;

        case 'surrender':
            $handId = (int) ($_POST['hand_id'] ?? 0);
            $gameState->surrender($handId);

            $hand = dbFetchOne('SELECT game_id FROM blackjack_hands WHERE id = ?', [$handId]);
            $state = $gameState->getGameState($hand['game_id'], $userId);

            echo json_encode(['success' => true, 'state' => $state]);
            break;

        case 'dealer_turn':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $currentGame = $gameState->getCurrentGame($roomId);

            if ($currentGame) {
                $result = $gameState->dealerTurn($currentGame['id']);
                $state = $gameState->getGameState($currentGame['id'], $userId);
                echo json_encode(['success' => true, 'dealer' => $result, 'state' => $state]);
            } else {
                echo json_encode(['error' => 'No active game']);
            }
            break;

        case 'finish':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            $currentGame = $gameState->getCurrentGame($roomId);

            if ($currentGame) {
                $results = $gameState->finishGame($currentGame['id']);

                // 新しいチップ残高を取得
                refreshCurrentUser();
                $user = getUserById($userId);

                echo json_encode([
                    'success' => true,
                    'results' => $results,
                    'chips' => $user['chips']
                ]);
            } else {
                echo json_encode(['error' => 'No active game']);
            }
            break;

        case 'get_state':
            $roomId = (int) ($_GET['room_id'] ?? 0);
            $currentGame = $gameState->getCurrentGame($roomId);

            if ($currentGame) {
                $state = $gameState->getGameState($currentGame['id'], $userId);
                echo json_encode(['success' => true, 'state' => $state]);
            } else {
                echo json_encode(['success' => true, 'state' => null]);
            }
            break;

        default:
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    error_log('Blackjack API Error: ' . $e->getMessage());
    echo json_encode(['error' => 'サーバーエラーが発生しました']);
}
