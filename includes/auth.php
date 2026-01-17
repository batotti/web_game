<?php
/**
 * 認証関連機能
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';

/**
 * ユーザー登録
 */
function registerUser(string $username, string $password): array
{
    // バリデーション
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['success' => false, 'message' => 'ユーザー名は3〜50文字で入力してください。'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'パスワードは6文字以上で入力してください。'];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['success' => false, 'message' => 'ユーザー名は英数字とアンダースコアのみ使用できます。'];
    }

    // 重複チェック
    $existing = dbFetchOne('SELECT id FROM users WHERE username = ?', [$username]);
    if ($existing) {
        return ['success' => false, 'message' => 'このユーザー名は既に使用されています。'];
    }

    // 同時接続ユーザー数チェック（最大10人）
    $activeUsers = dbFetchOne('SELECT COUNT(*) as count FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 30 MINUTE)');
    if ($activeUsers && $activeUsers['count'] >= 10) {
        return ['success' => false, 'message' => '現在サーバーが満員です。しばらくしてからお試しください。'];
    }

    // パスワードハッシュ化
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // ユーザー作成
    try {
        dbExecute(
            'INSERT INTO users (username, password_hash, chips) VALUES (?, ?, ?)',
            [$username, $passwordHash, 1000]
        );
        return ['success' => true, 'message' => '登録が完了しました。ログインしてください。'];
    } catch (PDOException $e) {
        error_log('User registration failed: ' . $e->getMessage());
        return ['success' => false, 'message' => '登録に失敗しました。'];
    }
}

/**
 * ログイン処理
 */
function loginUser(string $username, string $password): array
{
    // ユーザー取得
    $user = dbFetchOne(
        'SELECT id, username, password_hash, chips, is_admin FROM users WHERE username = ?',
        [$username]
    );

    if (!$user) {
        return ['success' => false, 'message' => 'ユーザー名またはパスワードが正しくありません。'];
    }

    // パスワード検証
    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'ユーザー名またはパスワードが正しくありません。'];
    }

    // セッション固定攻撃対策
    regenerateSession();

    // セッションにユーザー情報を保存
    sessionSet('user_id', $user['id']);
    sessionSet('username', $user['username']);
    sessionSet('chips', $user['chips']);
    sessionSet('is_admin', $user['is_admin']);

    // 最終ログイン日時を更新
    dbExecute('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);

    return ['success' => true, 'message' => 'ログインしました。', 'is_admin' => $user['is_admin']];
}

/**
 * ログアウト処理
 */
function logoutUser(): void
{
    destroySession();
}

/**
 * ユーザー情報を取得
 */
function getUserById(int $userId): ?array
{
    return dbFetchOne(
        'SELECT id, username, chips, is_admin, total_plays, wins, losses, blackjacks, last_login, created_at 
         FROM users WHERE id = ?',
        [$userId]
    );
}

/**
 * ユーザーのチップを更新
 */
function updateUserChips(int $userId, int $amount): bool
{
    try {
        dbExecute('UPDATE users SET chips = chips + ? WHERE id = ?', [$amount, $userId]);

        // セッションも更新
        if (getCurrentUserId() === $userId) {
            $newChips = sessionGet('chips', 0) + $amount;
            sessionSet('chips', max(0, $newChips));
        }

        return true;
    } catch (PDOException $e) {
        error_log('Update chips failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * ユーザーのチップを設定（管理者用）
 */
function setUserChips(int $userId, int $chips): bool
{
    try {
        dbExecute('UPDATE users SET chips = ? WHERE id = ?', [$chips, $userId]);
        return true;
    } catch (PDOException $e) {
        error_log('Set chips failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * ユーザーの統計を更新
 */
function updateUserStats(int $userId, string $result, bool $isBlackjack = false): void
{
    $updates = ['total_plays = total_plays + 1'];

    if ($result === 'win') {
        $updates[] = 'wins = wins + 1';
    } elseif ($result === 'lose') {
        $updates[] = 'losses = losses + 1';
    }

    if ($isBlackjack) {
        $updates[] = 'blackjacks = blackjacks + 1';
    }

    $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?';
    dbExecute($sql, [$userId]);
}

/**
 * 全ユーザー取得（管理者用）
 */
function getAllUsers(): array
{
    return dbFetchAll(
        'SELECT id, username, chips, is_admin, total_plays, wins, losses, blackjacks, last_login, created_at 
         FROM users ORDER BY id ASC'
    );
}

/**
 * ユーザー削除（管理者用）
 */
function deleteUser(int $userId): bool
{
    // 自分自身は削除不可
    if (getCurrentUserId() === $userId) {
        return false;
    }

    try {
        dbExecute('DELETE FROM users WHERE id = ?', [$userId]);
        return true;
    } catch (PDOException $e) {
        error_log('Delete user failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * 現在のユーザー情報を再取得してセッションを更新
 */
function refreshCurrentUser(): void
{
    $userId = getCurrentUserId();
    if ($userId) {
        $user = getUserById($userId);
        if ($user) {
            sessionSet('chips', $user['chips']);
        }
    }
}
