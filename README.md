# ミニゲームプラットフォーム

Webブラウザで動作するミニゲームプラットフォームです。最大10人で同時プレイ可能。

## 🎮 特徴

- **ブラックジャック** - カジノ風デザインで本格的なゲーム体験
- **部屋システム** - 複数の部屋を作成・参加可能
- **仮想チップ** - ゲーム内通貨でベッティング
- **ユーザー管理** - ログイン制で統計を記録
- **レスポンシブ** - スマートフォン対応
- **拡張可能** - 新しいミニゲームを簡単に追加

## 📁 ディレクトリ構成

```
test_game/
├── public/
│   ├── index.php       # ログイン画面
│   ├── lobby.php       # ゲーム選択
│   ├── admin.php       # 管理画面
│   └── logout.php      # ログアウト
├── minigames/
│   └── blackjack/      # ブラックジャック
│       ├── index.php
│       ├── logic.php
│       ├── api.php
│       ├── ui.php
│       └── rules.json
├── includes/
│   ├── db.php          # DB接続
│   ├── auth.php        # 認証
│   └── session.php     # セッション
├── css/
│   ├── common.css
│   ├── lobby.css
│   ├── admin.css
│   └── blackjack.css
├── js/
│   ├── common.js
│   └── blackjack.js
└── setup/
    └── database.sql    # DB構築
```

## 🚀 セットアップ手順

### 1. XAMPPの準備

1. XAMPPをインストール（https://www.apachefriends.org/）
2. XAMPP Control Panelを起動
3. **Apache** と **MySQL** を Start

### 2. ファイルの配置

`test_game` フォルダを `C:\xampp\htdocs\` に配置：
```
C:\xampp\htdocs\test_game\
```

### 3. データベースの構築

1. ブラウザで `http://localhost/phpmyadmin` にアクセス
2. 「SQL」タブをクリック
3. `setup/database.sql` の内容をコピーして貼り付け
4. 「実行」をクリック

または、コマンドラインから：
```bash
cd C:\xampp\htdocs\test_game\setup
C:\xampp\mysql\bin\mysql -u root < database.sql
```

### 4. 動作確認

1. ブラウザで `http://localhost/test_game/public/` にアクセス
2. 新規ユーザーを登録
3. ログインしてロビー画面へ
4. ブラックジャックを選択してプレイ！

## 👤 デフォルトアカウント

| ユーザー名 | パスワード | 権限 |
|-----------|-----------|------|
| admin | admin123 | 管理者 |

## 🎰 ブラックジャック ルール

- **デッキ数**: 6デッキ
- **ディーラー**: 17でスタンド
- **ブラックジャック配当**: 3:2

### アクション

| アクション | 説明 |
|-----------|------|
| ヒット | カードを1枚引く |
| スタンド | ターンを終了 |
| ダブルダウン | ベット2倍、1枚だけ引いて終了 |
| スプリット | 同じカードで手を分割 |
| サレンダー | ベットの半額を返却して降参 |

## 🔧 管理機能

管理者アカウントでログイン後、「管理画面」にアクセス：

- **ユーザー管理** - ユーザー一覧、チップ編集、削除
- **ゲーム管理** - ミニゲームの有効/無効切替
- **部屋管理** - 部屋の作成・削除

## ➕ 新しいミニゲームの追加方法

### 1. フォルダ作成

```
minigames/
└── your_game/
    ├── index.php    # メイン画面
    ├── logic.php    # ゲームロジック
    ├── api.php      # AJAX API（必要に応じて）
    ├── ui.php       # UI関数（必要に応じて）
    └── rules.json   # ゲーム設定
```

### 2. rules.json の作成

```json
{
    "name": "ゲーム名",
    "version": "1.0.0",
    "min_players": 1,
    "max_players": 10,
    "description": "ゲームの説明"
}
```

### 3. データベースに登録

```sql
INSERT INTO minigames (name, folder_name, description, min_players, max_players)
VALUES ('ゲーム名', 'your_game', '説明', 1, 10);
```

### 4. index.php の雛形

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$user = getUserById(getCurrentUserId());
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ゲーム名</title>
    <link rel="stylesheet" href="/test_game/css/common.css">
</head>
<body>
    <!-- ゲーム画面 -->
</body>
</html>
```

## 🔒 セキュリティ

- **SQLインジェクション対策** - PDOプリペアドステートメント
- **XSS対策** - `htmlspecialchars()` によるエスケープ
- **CSRF対策** - トークン検証
- **セッション固定対策** - ログイン時にセッションID再生成
- **パスワード** - `password_hash()` でハッシュ化

## 📱 ブラウザ対応

- Chrome 最新版 ✅
- Firefox 最新版 ✅
- Safari 最新版 ✅
- Edge 最新版 ✅
- スマートフォン ✅（レスポンシブ対応）

## 📝 ライセンス

MIT License
