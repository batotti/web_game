<?php
/**
 * ロビー画面 - ミニゲーム選択
 */

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
refreshCurrentUser();

// 有効なミニゲーム一覧を取得
$games = dbFetchAll('SELECT * FROM minigames WHERE is_enabled = 1 ORDER BY name ASC');

// ユーザー情報取得
$user = getUserById(getCurrentUserId());
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ロビー - ミニゲームプラットフォーム</title>
    <link rel="stylesheet" href="/test_game/css/common.css">
    <link rel="stylesheet" href="/test_game/css/lobby.css">
</head>

<body>
    <header class="header">
        <div class="container header-content">
            <a href="lobby.php" class="header-logo">🎮 ミニゲーム</a>
            <div class="header-nav">
                <div class="user-chips">
                    <?= number_format($user['chips']) ?>
                </div>
                <span style="color: var(--text-secondary);">
                    <?= htmlspecialchars($user['username']) ?>
                </span>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" class="btn btn-sm btn-warning">管理画面</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-sm btn-secondary">ログアウト</a>
            </div>
        </div>
    </header>

    <main class="lobby-container">
        <div class="container">
            <div class="lobby-header">
                <h1 class="lobby-title">ゲームを選ぼう！</h1>
                <p class="lobby-subtitle">遊びたいゲームを選択してください</p>
            </div>

            <!-- ユーザーステータス -->
            <div class="user-status-bar">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h3>
                            <?= htmlspecialchars($user['username']) ?>
                        </h3>
                        <p>最終ログイン:
                            <?= $user['last_login'] ? date('Y/m/d H:i', strtotime($user['last_login'])) : '初回' ?>
                        </p>
                    </div>
                </div>
                <div class="user-stats">
                    <div class="stat-item">
                        <div class="stat-value">
                            <?= number_format($user['chips']) ?>
                        </div>
                        <div class="stat-label">チップ</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?= number_format($user['total_plays']) ?>
                        </div>
                        <div class="stat-label">プレイ回数</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?= number_format($user['wins']) ?>
                        </div>
                        <div class="stat-label">勝利</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">
                            <?= number_format($user['blackjacks']) ?>
                        </div>
                        <div class="stat-label">BJ</div>
                    </div>
                </div>
            </div>

            <!-- ゲーム一覧 -->
            <?php if (empty($games)): ?>
                <div class="alert alert-info text-center">
                    現在プレイ可能なゲームはありません。
                </div>
            <?php else: ?>
                <div class="games-grid">
                    <?php foreach ($games as $game): ?>
                        <a href="/test_game/minigames/<?= htmlspecialchars($game['folder_name']) ?>/" class="game-card">
                            <div class="game-card-image">
                                <?php
                                // ゲームアイコンを表示
                                $icons = [
                                    'blackjack' => '🃏',
                                    'poker' => '♠️',
                                    'roulette' => '🎰',
                                    'slots' => '🎲'
                                ];
                                echo $icons[$game['folder_name']] ?? '🎮';
                                ?>
                            </div>
                            <div class="game-card-body">
                                <h3 class="game-card-title">
                                    <?= htmlspecialchars($game['name']) ?>
                                </h3>
                                <p class="game-card-description">
                                    <?= htmlspecialchars($game['description']) ?>
                                </p>
                                <div class="game-card-meta">
                                    <span class="game-card-players">
                                        👥
                                        <?= $game['min_players'] ?>〜
                                        <?= $game['max_players'] ?>人
                                    </span>
                                    <span class="game-card-status">
                                        <span class="status-dot"></span>
                                        プレイ可能
                                    </span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="/test_game/js/common.js"></script>
</body>

</html>