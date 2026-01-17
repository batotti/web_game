<?php
/**
 * データベース接続管理
 * PDOを使用したシングルトンパターン
 */

class Database {
    private static ?PDO $instance = null;
    
    private const HOST = 'localhost';
    private const DBNAME = 'minigame_platform';
    private const USERNAME = 'root';
    private const PASSWORD = '';
    private const CHARSET = 'utf8mb4';
    
    /**
     * PDO接続インスタンスを取得
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    self::HOST,
                    self::DBNAME,
                    self::CHARSET
                );
                
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ];
                
                self::$instance = new PDO($dsn, self::USERNAME, self::PASSWORD, $options);
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                die('データベース接続に失敗しました。');
            }
        }
        return self::$instance;
    }
    
    /**
     * 接続をクローズ
     */
    public static function close(): void {
        self::$instance = null;
    }
    
    /**
     * クローン禁止
     */
    private function __clone() {}
    
    /**
     * コンストラクタ非公開
     */
    private function __construct() {}
}

/**
 * データベース操作ヘルパー関数
 */
function db(): PDO {
    return Database::getInstance();
}

/**
 * プリペアドステートメント実行
 */
function dbExecute(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * 1行取得
 */
function dbFetchOne(string $sql, array $params = []): ?array {
    $result = dbExecute($sql, $params)->fetch();
    return $result ?: null;
}

/**
 * 全行取得
 */
function dbFetchAll(string $sql, array $params = []): array {
    return dbExecute($sql, $params)->fetchAll();
}

/**
 * 最後に挿入したIDを取得
 */
function dbLastInsertId(): string {
    return db()->lastInsertId();
}
