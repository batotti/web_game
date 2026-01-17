<?php
/**
 * 管理画面
 */

require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$message = '';
$messageType = '';

// アクション処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'toggle_game':
            $gameId = (int) ($_POST['game_id'] ?? 0);
            $enabled = (int) ($_POST['enabled'] ?? 0);
            dbExecute('UPDATE minigames SET is_enabled = ? WHERE id = ?', [$enabled, $gameId]);
            $message = 'ゲームの状態を更新しました。';
            $messageType = 'success';
            break;

        case 'update_chips':
            $userId = (int) ($_POST['user_id'] ?? 0);
            $chips = (int) ($_POST['chips'] ?? 0);
            if ($chips >= 0) {
                setUserChips($userId, $chips);
                $message = 'チップを更新しました。';
                $messageType = 'success';
            } else {
                $message = 'チップは0以上の値を指定してください。';
                $messageType = 'danger';
            }
            break;

        case 'delete_user':
            $userId = (int) ($_POST['user_id'] ?? 0);
            if (deleteUser($userId)) {
                $message = 'ユーザーを削除しました。';
                $messageType = 'success';
            } else {
                $message = 'ユーザーの削除に失敗しました。';
                $messageType = 'danger';
            }
            break;

        case 'create_room':
            $gameId = (int) ($_POST['game_id'] ?? 0);
            $roomName = trim($_POST['room_name'] ?? '');
            $minBet = (int) ($_POST['min_bet'] ?? 10);
            $maxBet = (int) ($_POST['max_bet'] ?? 500);
            $maxPlayers = (int) ($_POST['max_players'] ?? 6);

            if ($roomName && $gameId > 0) {
                dbExecute(
                    'INSERT INTO game_rooms (game_id, room_name, host_user_id, min_bet, max_bet, max_players) VALUES (?, ?, ?, ?, ?, ?)',
                    [$gameId, $roomName, getCurrentUserId(), $minBet, $maxBet, $maxPlayers]
                );
                $message = '部屋を作成しました。';
                $messageType = 'success';
            } else {
                $message = '部屋名とゲームを指定してください。';
                $messageType = 'danger';
            }
            break;

        case 'delete_room':
            $roomId = (int) ($_POST['room_id'] ?? 0);
            dbExecute('DELETE FROM game_rooms WHERE id = ?', [$roomId]);
            $message = '部屋を削除しました。';
            $messageType = 'success';
            break;
    }
}

// データ取得
$users = getAllUsers();
$games = dbFetchAll('SELECT * FROM minigames ORDER BY id ASC');
$rooms = dbFetchAll('
    SELECT r.*, g.name as game_name, u.username as host_name,
           (SELECT COUNT(*) FROM room_players WHERE room_id = r.id AND is_active = 1) as player_count
    FROM game_rooms r
    JOIN minigames g ON r.game_id = g.id
    JOIN users u ON r.host_user_id = u.id
    ORDER BY r.created_at DESC
');

$currentTab = $_GET['tab'] ?? 'users';
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理画面 - ミニゲームプラットフォーム</title>
    <link rel="stylesheet" href="/test_game/css/common.css">
    <link rel="stylesheet" href="/test_game/css/admin.css">
</head>

<body>
    <header class="header">
        <div class="container header-content">
            <a href="lobby.php" class="header-logo">🎮 ミニゲーム</a>
            <div class="header-nav">
                <a href="lobby.php" class="btn btn-sm btn-secondary">ロビーに戻る</a>
                <a href="logout.php" class="btn btn-sm btn-secondary">ログアウト</a>
            </div>
        </div>
    </header>

    <main class="admin-container">
        <div class="container">
            <div class="admin-header">
                <h1 class="admin-title">管理画面</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- 統計 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-title">総ユーザー数</div>
                    <div class="stat-card-value">
                        <?= count($users) ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-title">有効なゲーム</div>
                    <div class="stat-card-value">
                        <?= count(array_filter($games, fn($g) => $g['is_enabled'])) ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-title">アクティブな部屋</div>
                    <div class="stat-card-value">
                        <?= count(array_filter($rooms, fn($r) => $r['status'] !== 'finished')) ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-title">総チップ流通量</div>
                    <div class="stat-card-value">
                        <?= number_format(array_sum(array_column($users, 'chips'))) ?>
                    </div>
                </div>
            </div>

            <!-- タブ -->
            <div class="admin-tabs">
                <a href="?tab=users" class="admin-tab <?= $currentTab === 'users' ? 'active' : '' ?>">👥 ユーザー管理</a>
                <a href="?tab=games" class="admin-tab <?= $currentTab === 'games' ? 'active' : '' ?>">🎮 ゲーム管理</a>
                <a href="?tab=rooms" class="admin-tab <?= $currentTab === 'rooms' ? 'active' : '' ?>">🚪 部屋管理</a>
            </div>

            <!-- ユーザー管理パネル -->
            <div class="admin-panel <?= $currentTab === 'users' ? 'active' : '' ?>">
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>ユーザー名</th>
                                <th>チップ</th>
                                <th>プレイ回数</th>
                                <th>勝利/敗北</th>
                                <th>BJ</th>
                                <th>最終ログイン</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <?= $user['id'] ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($user['username']) ?>
                                        <?php if ($user['is_admin']): ?>
                                            <span class="badge badge-warning">管理者</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="chip-edit-form" style="display: inline-flex;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update_chips">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <input type="number" name="chips" value="<?= $user['chips'] ?>"
                                                class="form-control" min="0">
                                            <button type="submit" class="action-btn action-btn-edit">更新</button>
                                        </form>
                                    </td>
                                    <td>
                                        <?= number_format($user['total_plays']) ?>
                                    </td>
                                    <td>
                                        <?= $user['wins'] ?> /
                                        <?= $user['losses'] ?>
                                    </td>
                                    <td>
                                        <?= $user['blackjacks'] ?>
                                    </td>
                                    <td>
                                        <?= $user['last_login'] ? date('m/d H:i', strtotime($user['last_login'])) : '-' ?>
                                    </td>
                                    <td>
                                        <?php if (!$user['is_admin']): ?>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('本当に削除しますか？');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <button type="submit" class="action-btn action-btn-delete">削除</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ゲーム管理パネル -->
            <div class="admin-panel <?= $currentTab === 'games' ? 'active' : '' ?>">
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>ゲーム名</th>
                                <th>フォルダ</th>
                                <th>プレイヤー数</th>
                                <th>状態</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($games as $game): ?>
                                <tr>
                                    <td>
                                        <?= $game['id'] ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($game['name']) ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($game['folder_name']) ?></code></td>
                                    <td>
                                        <?= $game['min_players'] ?>〜
                                        <?= $game['max_players'] ?>人
                                    </td>
                                    <td>
                                        <?php if ($game['is_enabled']): ?>
                                            <span class="badge badge-success">有効</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">無効</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_game">
                                            <input type="hidden" name="game_id" value="<?= $game['id'] ?>">
                                            <input type="hidden" name="enabled" value="<?= $game['is_enabled'] ? 0 : 1 ?>">
                                            <button type="submit" class="action-btn action-btn-toggle">
                                                <?= $game['is_enabled'] ? '無効化' : '有効化' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 部屋管理パネル -->
            <div class="admin-panel <?= $currentTab === 'rooms' ? 'active' : '' ?>">
                <!-- 部屋作成フォーム -->
                <div class="card mb-3">
                    <h3 class="card-title mb-2">新しい部屋を作成</h3>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="create_room">
                        <div class="grid grid-4" style="gap: 1rem; align-items: end;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">ゲーム</label>
                                <select name="game_id" class="form-control" required>
                                    <?php foreach ($games as $game): ?>
                                        <option value="<?= $game['id'] ?>">
                                            <?= htmlspecialchars($game['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">部屋名</label>
                                <input type="text" name="room_name" class="form-control" placeholder="部屋名" required>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">ベット範囲</label>
                                <div style="display: flex; gap: 0.5rem;">
                                    <input type="number" name="min_bet" class="form-control" value="10" min="1"
                                        style="width: 80px;">
                                    <span style="line-height: 2.5;">〜</span>
                                    <input type="number" name="max_bet" class="form-control" value="500" min="1"
                                        style="width: 80px;">
                                </div>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-success">作成</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- 部屋一覧 -->
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>部屋名</th>
                                <th>ゲーム</th>
                                <th>ホスト</th>
                                <th>プレイヤー</th>
                                <th>ベット範囲</th>
                                <th>状態</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rooms)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">部屋がありません</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rooms as $room): ?>
                                    <tr>
                                        <td>
                                            <?= $room['id'] ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($room['room_name']) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($room['game_name']) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($room['host_name']) ?>
                                        </td>
                                        <td>
                                            <?= $room['player_count'] ?> /
                                            <?= $room['max_players'] ?>
                                        </td>
                                        <td>
                                            <?= number_format($room['min_bet']) ?> 〜
                                            <?= number_format($room['max_bet']) ?>
                                        </td>
                                        <td>
                                            <?php
                                            $statusLabels = [
                                                'waiting' => ['待機中', 'badge-info'],
                                                'playing' => ['プレイ中', 'badge-success'],
                                                'finished' => ['終了', 'badge-danger']
                                            ];
                                            $status = $statusLabels[$room['status']] ?? ['不明', 'badge-warning'];
                                            ?>
                                            <span class="badge <?= $status[1] ?>">
                                                <?= $status[0] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('この部屋を削除しますか？関連するゲームデータも削除されます。');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete_room">
                                                <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                                <button type="submit" class="action-btn action-btn-delete">削除</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="/test_game/js/common.js"></script>
</body>

</html>