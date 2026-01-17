<?php
/**
 * ブラックジャック メインページ
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/logic.php';
require_once __DIR__ . '/ui.php';

requireLogin();
refreshCurrentUser();

// ゲームIDを取得
$game = dbFetchOne('SELECT id FROM minigames WHERE folder_name = ?', ['blackjack']);
$gameId = $game['id'] ?? 0;

// 部屋IDがあれば部屋情報を取得
$roomId = (int) ($_GET['room'] ?? 0);
$room = null;
$players = [];

if ($roomId > 0) {
    $room = RoomManager::getRoom($roomId);
    if ($room) {
        $players = RoomManager::getPlayers($roomId);
        // 自動参加
        RoomManager::joinRoom($roomId, getCurrentUserId());
    }
}

$user = getUserById(getCurrentUserId());
$rules = json_decode(file_get_contents(__DIR__ . '/rules.json'), true);
$chipValues = $rules['chip_values'] ?? [10, 25, 50, 100, 500];

$view = $_GET['view'] ?? ($roomId > 0 ? 'game' : 'rooms');
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ブラックジャック - ミニゲームプラットフォーム</title>
    <link rel="stylesheet" href="/test_game/css/common.css">
    <link rel="stylesheet" href="/test_game/css/blackjack.css">
</head>

<body>
    <div class="blackjack-container">
        <!-- ゲーム情報バー -->
        <div class="game-info-bar">
            <div class="game-info-left">
                <a href="/test_game/public/lobby.php" class="btn btn-sm btn-secondary">← ロビー</a>
                <div class="game-info-chips">💰 <span id="user-chips">
                        <?= number_format($user['chips']) ?>
                    </span></div>
                <?php if ($room): ?>
                    <span class="game-info-room">🚪
                        <?= htmlspecialchars($room['room_name']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="game-info-right">
                <?php if ($roomId > 0): ?>
                    <a href="?view=rooms" class="btn btn-sm btn-secondary">部屋を変更</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($view === 'rooms'): ?>
            <!-- 部屋選択画面 -->
            <div class="room-selection" style="padding-top: 80px;">
                <div class="card mb-3 text-center">
                    <h2 style="color: var(--casino-gold); margin-bottom: 0.5rem;">🃏 ブラックジャック</h2>
                    <p class="text-muted">部屋を選択してゲームに参加しましょう</p>
                </div>

                <!-- 部屋メニュー -->
                <div class="room-menu">
                    <button class="room-menu-btn active" data-tab="select">部屋を選択</button>
                    <button class="room-menu-btn" data-tab="create">部屋を作成</button>
                </div>

                <!-- 部屋一覧 -->
                <div id="tab-select" class="room-tab-content">
                    <div class="room-list-container">
                        <div id="room-list">
                            <div class="loading">
                                <div class="spinner"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 部屋作成フォーム -->
                <div id="tab-create" class="room-tab-content" style="display: none;">
                    <div class="room-create-form">
                        <form id="create-room-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="game_id" value="<?= $gameId ?>">

                            <div class="form-group">
                                <label class="form-label">部屋名</label>
                                <input type="text" name="room_name" class="form-control" placeholder="例: 初心者歓迎！" required
                                    maxlength="50">
                            </div>

                            <div class="grid grid-2" style="gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">最小ベット</label>
                                    <input type="number" name="min_bet" class="form-control" value="10" min="1" max="10000">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">最大ベット</label>
                                    <input type="number" name="max_bet" class="form-control" value="500" min="1"
                                        max="10000">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success btn-block btn-lg">部屋を作成</button>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ゲーム画面 -->
            <div class="game-table" style="padding-top: 80px;">
                <div class="table-felt">
                    <!-- ディーラーエリア -->
                    <div class="dealer-area">
                        <div class="dealer-label">DEALER</div>
                        <div class="dealer-hand" id="dealer-hand"></div>
                        <div class="dealer-score" id="dealer-score"></div>
                    </div>

                    <!-- プレイヤーエリア -->
                    <div class="players-area" id="players-area">
                        <!-- 動的に生成 -->
                    </div>

                    <!-- ベッティングエリア -->
                    <div class="betting-area" id="betting-area">
                        <div class="bet-display">
                            ベット額: <span id="current-bet">0</span>
                        </div>
                        <?= renderChipSelector($chipValues) ?>
                        <div class="d-flex justify-center gap-2 mt-2">
                            <button class="btn btn-secondary" id="btn-clear-bet">クリア</button>
                            <button class="btn btn-success btn-lg" id="btn-confirm-bet">ベット確定</button>
                        </div>
                    </div>

                    <!-- アクションエリア -->
                    <div class="action-area" id="action-area" style="display: none;">
                        <?= renderActionButtons() ?>
                    </div>

                    <!-- ゲーム開始ボタン -->
                    <div class="text-center mt-3" id="game-controls">
                        <button class="btn btn-success btn-lg" id="btn-deal" style="display: none;">カードを配る</button>
                        <button class="btn btn-primary btn-lg" id="btn-new-game" style="display: none;">新しいゲーム</button>
                    </div>
                </div>
            </div>

            <!-- 結果オーバーレイ -->
            <div class="result-overlay" id="result-overlay" style="display: none;">
                <div class="result-display">
                    <div class="result-text" id="result-text"></div>
                    <div class="result-chips" id="result-chips"></div>
                    <button class="btn btn-primary btn-lg" id="btn-continue">続ける</button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // ゲーム設定
        const CONFIG = {
            gameId: <?= $gameId ?>,
            roomId: <?= $roomId ?>,
            userId: <?= getCurrentUserId() ?>,
            csrfToken: '<?= htmlspecialchars(generateCsrfToken()) ?>',
            minBet: <?= $room['min_bet'] ?? 10 ?>,
            maxBet: <?= $room['max_bet'] ?? 500 ?>,
            userChips: <?= $user['chips'] ?>
        };
    </script>
    <script src="/test_game/js/common.js"></script>
    <script src="/test_game/js/blackjack.js"></script>
</body>

</html>