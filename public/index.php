<?php
/**
 * ログイン・ユーザー登録画面
 */

require_once __DIR__ . '/../includes/auth.php';

// 既にログイン済みならロビーへ
if (isLoggedIn()) {
    header('Location: lobby.php');
    exit;
}

$error = '';
$success = '';
$mode = isset($_GET['mode']) && $_GET['mode'] === 'register' ? 'register' : 'login';

// フォーム送信処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF検証
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = '不正なリクエストです。';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($mode === 'register') {
            $passwordConfirm = $_POST['password_confirm'] ?? '';

            if ($password !== $passwordConfirm) {
                $error = 'パスワードが一致しません。';
            } else {
                $result = registerUser($username, $password);
                if ($result['success']) {
                    $success = $result['message'];
                    $mode = 'login';
                } else {
                    $error = $result['message'];
                }
            }
        } else {
            $result = loginUser($username, $password);
            if ($result['success']) {
                header('Location: lobby.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $mode === 'register' ? '新規登録' : 'ログイン' ?> - ミニゲームプラットフォーム
    </title>
    <link rel="stylesheet" href="/test_game/css/common.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-logo {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .login-title {
            font-size: 1.75rem;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .login-subtitle {
            color: var(--text-muted);
            margin-top: 0.5rem;
        }

        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .login-footer a {
            color: var(--primary-light);
            text-decoration: none;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="card login-card fade-in">
            <div class="login-header">
                <div class="login-logo">🎮</div>
                <h1 class="login-title">ミニゲームプラットフォーム</h1>
                <p class="login-subtitle">
                    <?= $mode === 'register' ? '新しいアカウントを作成' : 'アカウントにログイン' ?>
                </p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label" for="username">ユーザー名</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="英数字とアンダースコア"
                        required autocomplete="username" maxlength="50"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">パスワード</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="6文字以上"
                        required autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>"
                        minlength="6">
                </div>

                <?php if ($mode === 'register'): ?>
                    <div class="form-group">
                        <label class="form-label" for="password_confirm">パスワード（確認）</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control"
                            placeholder="パスワードを再入力" required autocomplete="new-password" minlength="6">
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <?= $mode === 'register' ? '登録する' : 'ログイン' ?>
                </button>
            </form>

            <div class="login-footer">
                <?php if ($mode === 'register'): ?>
                    アカウントをお持ちですか？
                    <a href="?mode=login">ログイン</a>
                <?php else: ?>
                    アカウントをお持ちでないですか？
                    <a href="?mode=register">新規登録</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>