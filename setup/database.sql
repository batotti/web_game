-- ============================================
-- ミニゲームプラットフォーム データベース構築SQL
-- ============================================

-- データベース作成
CREATE DATABASE IF NOT EXISTS minigame_platform 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_general_ci;

USE minigame_platform;

-- ============================================
-- テーブル作成
-- ============================================

-- ユーザーテーブル
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    chips INT DEFAULT 1000,
    is_admin TINYINT(1) DEFAULT 0,
    total_plays INT DEFAULT 0,
    wins INT DEFAULT 0,
    losses INT DEFAULT 0,
    blackjacks INT DEFAULT 0,
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ミニゲーム定義テーブル
CREATE TABLE IF NOT EXISTS minigames (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    folder_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    is_enabled TINYINT(1) DEFAULT 1,
    min_players INT DEFAULT 1,
    max_players INT DEFAULT 10,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_folder (folder_name),
    INDEX idx_enabled (is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ゲーム部屋テーブル
CREATE TABLE IF NOT EXISTS game_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id INT NOT NULL,
    room_name VARCHAR(100) NOT NULL,
    host_user_id INT NOT NULL,
    min_bet INT DEFAULT 10,
    max_bet INT DEFAULT 500,
    max_players INT DEFAULT 6,
    status ENUM('waiting', 'playing', 'finished') DEFAULT 'waiting',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES minigames(id) ON DELETE CASCADE,
    FOREIGN KEY (host_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_game_status (game_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 部屋参加者テーブル
CREATE TABLE IF NOT EXISTS room_players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    seat_position INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_room_user (room_id, user_id),
    INDEX idx_room_active (room_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ブラックジャックゲーム状態テーブル
CREATE TABLE IF NOT EXISTS blackjack_games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    deck TEXT NOT NULL,
    dealer_hand TEXT,
    current_player_index INT DEFAULT 0,
    status ENUM('betting', 'dealing', 'playing', 'dealer_turn', 'finished') DEFAULT 'betting',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE CASCADE,
    INDEX idx_room_status (room_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- プレイヤーハンドテーブル
CREATE TABLE IF NOT EXISTS blackjack_hands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id INT NOT NULL,
    user_id INT NOT NULL,
    hand_index INT DEFAULT 0,
    cards TEXT NOT NULL,
    bet_amount INT NOT NULL,
    status ENUM('active', 'stand', 'bust', 'blackjack', 'surrender', 'win', 'lose', 'push') DEFAULT 'active',
    is_doubled TINYINT(1) DEFAULT 0,
    is_split TINYINT(1) DEFAULT 0,
    FOREIGN KEY (game_id) REFERENCES blackjack_games(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_game_user (game_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- セッション管理テーブル
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL UNIQUE,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 初期データ挿入
-- ============================================

-- 管理者ユーザー作成（パスワード: admin123）
INSERT INTO users (username, password_hash, chips, is_admin) VALUES 
('admin', '$2y$10$7ahEU3ZWGgpSwqJRsBY8oOuE.nHY7LRPA.v6y82zsNUSq3g7RE8u', 99999, 1);

-- 管理者ユーザー2（パスワード: pass123）
INSERT INTO users (username, password_hash, chips, is_admin) VALUES 
('admin2', '$2y$10$XyMkX1NRne3AkY6ZzWzyTeJEmDS4YwZ13UVrtD3.WkM6TN9OgrRJ', 99999, 1);

-- ブラックジャックゲーム登録
INSERT INTO minigames (name, folder_name, description, is_enabled, min_players, max_players) VALUES 
('ブラックジャック', 'blackjack', 'カジノの定番カードゲーム。21を目指してディーラーと勝負！', 1, 1, 6);
