<?php
/**
 * セッション管理
 * セキュリティ対策含む
 */

// セッション設定
function initSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // セッションセキュリティ設定
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Strict');

        // HTTPS環境ならSecure属性を有効化
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            ini_set('session.cookie_secure', 1);
        }

        session_start();
    }
}

/**
 * セッション固定攻撃対策
 * ログイン成功時に呼び出す
 */
function regenerateSession(): void
{
    session_regenerate_id(true);
}

/**
 * CSRFトークン生成
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRFトークン検証
 */
function validateCsrfToken(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * CSRFトークンを含むhiddenフィールド生成
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken()) . '">';
}

/**
 * セッション変数を安全に取得
 */
function sessionGet(string $key, $default = null)
{
    return $_SESSION[$key] ?? $default;
}

/**
 * セッション変数を設定
 */
function sessionSet(string $key, $value): void
{
    $_SESSION[$key] = $value;
}

/**
 * セッション変数を削除
 */
function sessionDelete(string $key): void
{
    unset($_SESSION[$key]);
}

/**
 * セッションを完全に破棄
 */
function destroySession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * ログイン済みかチェック
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * 管理者かチェック
 */
function isAdmin(): bool
{
    return !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

/**
 * ログインしていない場合リダイレクト
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /test_game/public/index.php');
        exit;
    }
}

/**
 * 管理者でない場合リダイレクト
 */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        header('Location: /test_game/public/lobby.php');
        exit;
    }
}

/**
 * 現在のユーザーIDを取得
 */
function getCurrentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * 現在のユーザー名を取得
 */
function getCurrentUsername(): ?string
{
    return $_SESSION['username'] ?? null;
}

// セッション初期化を自動実行
initSession();
