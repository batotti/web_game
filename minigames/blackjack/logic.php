<?php
/**
 * ブラックジャック ゲームロジック
 */

class BlackjackGame
{
    private const SUITS = ['♠', '♥', '♦', '♣'];
    private const RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

    private array $rules;

    public function __construct()
    {
        $rulesPath = __DIR__ . '/rules.json';
        $this->rules = json_decode(file_get_contents($rulesPath), true)['settings'];
    }

    /**
     * 新しいデッキを生成（シャッフル済み）
     */
    public function createDeck(): array
    {
        $deck = [];
        $numDecks = $this->rules['decks'] ?? 6;

        for ($d = 0; $d < $numDecks; $d++) {
            foreach (self::SUITS as $suit) {
                foreach (self::RANKS as $rank) {
                    $deck[] = [
                        'suit' => $suit,
                        'rank' => $rank,
                        'value' => $this->getCardValue($rank)
                    ];
                }
            }
        }

        shuffle($deck);
        return $deck;
    }

    /**
     * カードの基本値を取得
     */
    private function getCardValue(string $rank): int
    {
        if ($rank === 'A')
            return 11;
        if (in_array($rank, ['K', 'Q', 'J']))
            return 10;
        return (int) $rank;
    }

    /**
     * デッキからカードを引く
     */
    public function drawCard(array &$deck): ?array
    {
        if (empty($deck)) {
            $deck = $this->createDeck();
        }
        return array_shift($deck);
    }

    /**
     * 手札の合計値を計算（Aの最適化含む）
     */
    public function calculateHandValue(array $cards): int
    {
        $total = 0;
        $aces = 0;

        foreach ($cards as $card) {
            if ($card['rank'] === 'A') {
                $aces++;
                $total += 11;
            } else {
                $total += $card['value'];
            }
        }

        // Aを1として計算し直す（バーストを避ける）
        while ($total > 21 && $aces > 0) {
            $total -= 10;
            $aces--;
        }

        return $total;
    }

    /**
     * ソフトハンドかどうか（Aを11として使用中）
     */
    public function isSoftHand(array $cards): bool
    {
        $total = 0;
        $aces = 0;

        foreach ($cards as $card) {
            if ($card['rank'] === 'A') {
                $aces++;
                $total += 11;
            } else {
                $total += $card['value'];
            }
        }

        // Aを11として使っても21以下ならソフト
        return $aces > 0 && $total <= 21;
    }

    /**
     * ブラックジャックかどうか
     */
    public function isBlackjack(array $cards): bool
    {
        return count($cards) === 2 && $this->calculateHandValue($cards) === 21;
    }

    /**
     * バーストかどうか
     */
    public function isBust(array $cards): bool
    {
        return $this->calculateHandValue($cards) > 21;
    }

    /**
     * スプリット可能かどうか
     */
    public function canSplit(array $cards, int $currentSplits = 0): bool
    {
        if (!$this->rules['split_allowed'])
            return false;
        if (count($cards) !== 2)
            return false;
        if ($currentSplits >= ($this->rules['max_splits'] ?? 3))
            return false;

        return $cards[0]['rank'] === $cards[1]['rank'];
    }

    /**
     * ダブルダウン可能かどうか
     */
    public function canDoubleDown(array $cards): bool
    {
        if (!$this->rules['double_down_allowed'])
            return false;
        return count($cards) === 2;
    }

    /**
     * サレンダー可能かどうか
     */
    public function canSurrender(array $cards): bool
    {
        if (!$this->rules['surrender_allowed'])
            return false;
        return count($cards) === 2;
    }

    /**
     * ディーラーがヒットすべきかどうか
     */
    public function dealerShouldHit(array $cards): bool
    {
        $value = $this->calculateHandValue($cards);
        $standOn = $this->rules['dealer_stand_on'] ?? 17;
        return $value < $standOn;
    }

    /**
     * 勝敗判定
     * @return string 'win', 'lose', 'push', 'blackjack'
     */
    public function determineOutcome(array $playerCards, array $dealerCards, bool $playerBust, bool $surrendered = false): string
    {
        if ($surrendered) {
            return 'surrender';
        }

        if ($playerBust) {
            return 'lose';
        }

        $playerValue = $this->calculateHandValue($playerCards);
        $dealerValue = $this->calculateHandValue($dealerCards);
        $dealerBust = $this->isBust($dealerCards);

        $playerBJ = $this->isBlackjack($playerCards);
        $dealerBJ = $this->isBlackjack($dealerCards);

        if ($playerBJ && !$dealerBJ) {
            return 'blackjack';
        }

        if ($playerBJ && $dealerBJ) {
            return 'push';
        }

        if ($dealerBust) {
            return 'win';
        }

        if ($playerValue > $dealerValue) {
            return 'win';
        } elseif ($playerValue < $dealerValue) {
            return 'lose';
        } else {
            return 'push';
        }
    }

    /**
     * 配当計算
     * ベット時にチップは既に引かれているため、戻ってくる額を計算
     * - 勝利: ベット額 + 利益（= ベット額 x 2）
     * - ブラックジャック: ベット額 + 1.5倍利益（= ベット額 x 2.5）
     * - 引き分け: ベット額返却
     * - サレンダー: ベット額の半分返却
     * - 敗北: 0（既に引かれている）
     */
    public function calculatePayout(int $bet, string $outcome, bool $isDoubled = false): int
    {
        $multiplier = $isDoubled ? 2 : 1;
        $baseBet = $bet * $multiplier;

        switch ($outcome) {
            case 'blackjack':
                // 元のベット + 1.5倍の利益 = 2.5倍
                return (int) ($baseBet + $baseBet * ($this->rules['blackjack_payout'] ?? 1.5));
            case 'win':
                // 元のベット + 同額の利益 = 2倍
                return $baseBet * 2;
            case 'push':
                // 元のベットを返却
                return $baseBet;
            case 'surrender':
                // ベットの半分を返却
                return (int) ($baseBet / 2);
            case 'lose':
            default:
                // 既にベット時に引かれているので0
                return 0;
        }
    }

    /**
     * カード情報をJSON用に整形
     */
    public function formatCard(array $card, bool $faceDown = false): array
    {
        if ($faceDown) {
            return ['hidden' => true];
        }

        $isRed = in_array($card['suit'], ['♥', '♦']);
        return [
            'suit' => $card['suit'],
            'rank' => $card['rank'],
            'value' => $card['value'],
            'color' => $isRed ? 'red' : 'black'
        ];
    }

    /**
     * 手札をJSON用に整形
     */
    public function formatHand(array $cards, bool $hideFirst = false): array
    {
        $formatted = [];
        foreach ($cards as $i => $card) {
            $formatted[] = $this->formatCard($card, $hideFirst && $i === 0);
        }
        return $formatted;
    }
}

/**
 * 部屋管理クラス
 */
class RoomManager
{
    /**
     * 部屋一覧を取得
     */
    public static function getRooms(int $gameId): array
    {
        return dbFetchAll('
            SELECT r.*, u.username as host_name,
                   (SELECT COUNT(*) FROM room_players WHERE room_id = r.id AND is_active = 1) as player_count
            FROM game_rooms r
            JOIN users u ON r.host_user_id = u.id
            WHERE r.game_id = ? AND r.status != "finished"
            ORDER BY r.created_at DESC
        ', [$gameId]);
    }

    /**
     * 部屋を作成
     */
    public static function createRoom(int $gameId, int $hostId, string $name, int $minBet = 10, int $maxBet = 500): int
    {
        dbExecute('
            INSERT INTO game_rooms (game_id, room_name, host_user_id, min_bet, max_bet)
            VALUES (?, ?, ?, ?, ?)
        ', [$gameId, $name, $hostId, $minBet, $maxBet]);

        $roomId = (int) dbLastInsertId();

        // ホストを参加者として追加
        self::joinRoom($roomId, $hostId);

        return $roomId;
    }

    /**
     * 部屋に参加
     */
    public static function joinRoom(int $roomId, int $userId): bool
    {
        // 既に参加しているか確認
        $existing = dbFetchOne('SELECT id FROM room_players WHERE room_id = ? AND user_id = ?', [$roomId, $userId]);
        if ($existing) {
            // 再アクティブ化
            dbExecute('UPDATE room_players SET is_active = 1 WHERE room_id = ? AND user_id = ?', [$roomId, $userId]);
            return true;
        }

        // 空いている席を探す
        $room = dbFetchOne('SELECT max_players FROM game_rooms WHERE id = ?', [$roomId]);
        $players = dbFetchAll('SELECT seat_position FROM room_players WHERE room_id = ? AND is_active = 1', [$roomId]);
        $takenSeats = array_column($players, 'seat_position');

        for ($seat = 1; $seat <= ($room['max_players'] ?? 6); $seat++) {
            if (!in_array($seat, $takenSeats)) {
                dbExecute('INSERT INTO room_players (room_id, user_id, seat_position) VALUES (?, ?, ?)', [$roomId, $userId, $seat]);
                return true;
            }
        }

        return false; // 満席
    }

    /**
     * 部屋から退出
     */
    public static function leaveRoom(int $roomId, int $userId): void
    {
        dbExecute('UPDATE room_players SET is_active = 0 WHERE room_id = ? AND user_id = ?', [$roomId, $userId]);
    }

    /**
     * 部屋情報を取得
     */
    public static function getRoom(int $roomId): ?array
    {
        return dbFetchOne('
            SELECT r.*, u.username as host_name, g.name as game_name
            FROM game_rooms r
            JOIN users u ON r.host_user_id = u.id
            JOIN minigames g ON r.game_id = g.id
            WHERE r.id = ?
        ', [$roomId]);
    }

    /**
     * 部屋のプレイヤー一覧を取得
     */
    public static function getPlayers(int $roomId): array
    {
        return dbFetchAll('
            SELECT rp.*, u.username, u.chips
            FROM room_players rp
            JOIN users u ON rp.user_id = u.id
            WHERE rp.room_id = ? AND rp.is_active = 1
            ORDER BY rp.seat_position ASC
        ', [$roomId]);
    }
}

/**
 * ブラックジャックゲーム状態管理
 */
class BlackjackGameState
{
    private BlackjackGame $game;

    public function __construct()
    {
        $this->game = new BlackjackGame();
    }

    /**
     * 新しいゲームを開始
     */
    public function startNewGame(int $roomId): int
    {
        $deck = $this->game->createDeck();

        dbExecute('
            INSERT INTO blackjack_games (room_id, deck, status)
            VALUES (?, ?, "betting")
        ', [$roomId, json_encode($deck)]);

        return (int) dbLastInsertId();
    }

    /**
     * 現在のゲーム状態を取得
     */
    public function getCurrentGame(int $roomId): ?array
    {
        return dbFetchOne('
            SELECT * FROM blackjack_games 
            WHERE room_id = ? AND status != "finished"
            ORDER BY id DESC LIMIT 1
        ', [$roomId]);
    }

    /**
     * プレイヤーのベットを記録
     */
    public function placeBet(int $gameId, int $userId, int $amount): bool
    {
        // 既存のハンドがあれば削除
        dbExecute('DELETE FROM blackjack_hands WHERE game_id = ? AND user_id = ?', [$gameId, $userId]);

        // 新しいハンドを作成
        dbExecute('
            INSERT INTO blackjack_hands (game_id, user_id, hand_index, cards, bet_amount)
            VALUES (?, ?, 0, "[]", ?)
        ', [$gameId, $userId, $amount]);

        return true;
    }

    /**
     * カードを配る
     */
    public function dealCards(int $gameId): void
    {
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$gameId]);
        $deck = json_decode($game['deck'], true);
        $hands = dbFetchAll('SELECT * FROM blackjack_hands WHERE game_id = ?', [$gameId]);

        // 各プレイヤーに2枚ずつ配る
        foreach ($hands as $hand) {
            $cards = [];
            $cards[] = $this->game->drawCard($deck);
            $cards[] = $this->game->drawCard($deck);

            dbExecute('UPDATE blackjack_hands SET cards = ? WHERE id = ?', [json_encode($cards), $hand['id']]);
        }

        // ディーラーに2枚配る
        $dealerHand = [];
        $dealerHand[] = $this->game->drawCard($deck);
        $dealerHand[] = $this->game->drawCard($deck);

        // デッキとディーラーハンドを更新
        dbExecute('
            UPDATE blackjack_games 
            SET deck = ?, dealer_hand = ?, status = "playing", current_player_index = 0
            WHERE id = ?
        ', [json_encode($deck), json_encode($dealerHand), $gameId]);
    }

    /**
     * ヒット
     */
    public function hit(int $handId): array
    {
        $hand = dbFetchOne('SELECT * FROM blackjack_hands WHERE id = ?', [$handId]);
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$hand['game_id']]);

        $deck = json_decode($game['deck'], true);
        $cards = json_decode($hand['cards'], true);

        $newCard = $this->game->drawCard($deck);
        $cards[] = $newCard;

        $status = 'active';
        if ($this->game->isBust($cards)) {
            $status = 'bust';
        }

        dbExecute('UPDATE blackjack_hands SET cards = ?, status = ? WHERE id = ?', [json_encode($cards), $status, $handId]);
        dbExecute('UPDATE blackjack_games SET deck = ? WHERE id = ?', [json_encode($deck), $game['id']]);

        return [
            'card' => $newCard,
            'cards' => $cards,
            'value' => $this->game->calculateHandValue($cards),
            'bust' => $status === 'bust'
        ];
    }

    /**
     * スタンド
     */
    public function stand(int $handId): void
    {
        dbExecute('UPDATE blackjack_hands SET status = "stand" WHERE id = ?', [$handId]);
    }

    /**
     * ダブルダウン
     */
    public function doubleDown(int $handId): array
    {
        $hand = dbFetchOne('SELECT * FROM blackjack_hands WHERE id = ?', [$handId]);
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$hand['game_id']]);

        $deck = json_decode($game['deck'], true);
        $cards = json_decode($hand['cards'], true);

        $newCard = $this->game->drawCard($deck);
        $cards[] = $newCard;

        $status = $this->game->isBust($cards) ? 'bust' : 'stand';

        dbExecute('UPDATE blackjack_hands SET cards = ?, status = ?, is_doubled = 1 WHERE id = ?', [json_encode($cards), $status, $handId]);
        dbExecute('UPDATE blackjack_games SET deck = ? WHERE id = ?', [json_encode($deck), $game['id']]);

        return [
            'card' => $newCard,
            'cards' => $cards,
            'value' => $this->game->calculateHandValue($cards),
            'bust' => $status === 'bust'
        ];
    }

    /**
     * スプリット
     */
    public function split(int $handId): array
    {
        $hand = dbFetchOne('SELECT * FROM blackjack_hands WHERE id = ?', [$handId]);
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$hand['game_id']]);

        $deck = json_decode($game['deck'], true);
        $cards = json_decode($hand['cards'], true);

        // 2つのハンドに分ける
        $card1 = $cards[0];
        $card2 = $cards[1];

        // 新しいカードを配る
        $newCard1 = $this->game->drawCard($deck);
        $newCard2 = $this->game->drawCard($deck);

        $hand1Cards = [$card1, $newCard1];
        $hand2Cards = [$card2, $newCard2];

        // 元のハンドを更新
        dbExecute('UPDATE blackjack_hands SET cards = ?, is_split = 1 WHERE id = ?', [json_encode($hand1Cards), $handId]);

        // 新しいハンドを作成
        $maxHandIndex = dbFetchOne(
            'SELECT MAX(hand_index) as max_idx FROM blackjack_hands WHERE game_id = ? AND user_id = ?',
            [$hand['game_id'], $hand['user_id']]
        );
        $newIndex = ($maxHandIndex['max_idx'] ?? 0) + 1;

        dbExecute('
            INSERT INTO blackjack_hands (game_id, user_id, hand_index, cards, bet_amount, is_split)
            VALUES (?, ?, ?, ?, ?, 1)
        ', [$hand['game_id'], $hand['user_id'], $newIndex, json_encode($hand2Cards), $hand['bet_amount']]);

        dbExecute('UPDATE blackjack_games SET deck = ? WHERE id = ?', [json_encode($deck), $game['id']]);

        return [
            'hand1' => $hand1Cards,
            'hand2' => $hand2Cards
        ];
    }

    /**
     * サレンダー
     */
    public function surrender(int $handId): void
    {
        dbExecute('UPDATE blackjack_hands SET status = "surrender" WHERE id = ?', [$handId]);
    }

    /**
     * ディーラーのターン
     */
    public function dealerTurn(int $gameId): array
    {
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$gameId]);
        $deck = json_decode($game['deck'], true);
        $dealerCards = json_decode($game['dealer_hand'], true);

        // ディーラーが17以上になるまでヒット
        while ($this->game->dealerShouldHit($dealerCards)) {
            $dealerCards[] = $this->game->drawCard($deck);
        }

        dbExecute('
            UPDATE blackjack_games 
            SET deck = ?, dealer_hand = ?, status = "dealer_turn"
            WHERE id = ?
        ', [json_encode($deck), json_encode($dealerCards), $gameId]);

        return [
            'cards' => $dealerCards,
            'value' => $this->game->calculateHandValue($dealerCards),
            'bust' => $this->game->isBust($dealerCards)
        ];
    }

    /**
     * ゲーム終了・精算
     */
    public function finishGame(int $gameId): array
    {
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$gameId]);
        $dealerCards = json_decode($game['dealer_hand'], true);
        $hands = dbFetchAll('SELECT * FROM blackjack_hands WHERE game_id = ?', [$gameId]);

        $results = [];

        foreach ($hands as $hand) {
            $playerCards = json_decode($hand['cards'], true);
            $playerBust = $hand['status'] === 'bust';
            $surrendered = $hand['status'] === 'surrender';

            $outcome = $this->game->determineOutcome($playerCards, $dealerCards, $playerBust, $surrendered);
            $payout = $this->game->calculatePayout($hand['bet_amount'], $outcome, $hand['is_doubled']);

            // チップを更新
            updateUserChips($hand['user_id'], $payout);

            // 統計を更新
            $result = in_array($outcome, ['win', 'blackjack']) ? 'win' : ($outcome === 'push' ? 'push' : 'lose');
            updateUserStats($hand['user_id'], $result, $outcome === 'blackjack');

            // ハンドのステータスを更新
            dbExecute('UPDATE blackjack_hands SET status = ? WHERE id = ?', [$outcome, $hand['id']]);

            $results[] = [
                'user_id' => $hand['user_id'],
                'hand_index' => $hand['hand_index'],
                'outcome' => $outcome,
                'payout' => $payout,
                'player_value' => $this->game->calculateHandValue($playerCards),
                'is_blackjack' => $outcome === 'blackjack'
            ];
        }

        // ゲームを終了
        dbExecute('UPDATE blackjack_games SET status = "finished" WHERE id = ?', [$gameId]);

        return [
            'dealer_value' => $this->game->calculateHandValue($dealerCards),
            'dealer_bust' => $this->game->isBust($dealerCards),
            'results' => $results
        ];
    }

    /**
     * ゲーム状態を取得（JSON用）
     */
    public function getGameState(int $gameId, int $userId): array
    {
        $game = dbFetchOne('SELECT * FROM blackjack_games WHERE id = ?', [$gameId]);
        if (!$game) {
            return ['error' => 'Game not found'];
        }

        $hands = dbFetchAll('
            SELECT bh.*, u.username 
            FROM blackjack_hands bh
            JOIN users u ON bh.user_id = u.id
            WHERE bh.game_id = ?
            ORDER BY bh.user_id, bh.hand_index
        ', [$gameId]);

        $dealerCards = json_decode($game['dealer_hand'] ?? '[]', true);
        $showDealerCards = in_array($game['status'], ['dealer_turn', 'finished']);

        $formattedHands = [];
        foreach ($hands as $hand) {
            $cards = json_decode($hand['cards'], true);
            $formattedHands[] = [
                'id' => $hand['id'],
                'user_id' => $hand['user_id'],
                'username' => $hand['username'],
                'hand_index' => $hand['hand_index'],
                'cards' => $this->game->formatHand($cards),
                'value' => $this->game->calculateHandValue($cards),
                'bet' => $hand['bet_amount'],
                'status' => $hand['status'],
                'is_doubled' => (bool) $hand['is_doubled'],
                'is_split' => (bool) $hand['is_split'],
                'is_mine' => $hand['user_id'] == $userId,
                'can_hit' => $hand['status'] === 'active' && $hand['user_id'] == $userId,
                'can_double' => $hand['status'] === 'active' && $this->game->canDoubleDown($cards) && $hand['user_id'] == $userId,
                'can_split' => $hand['status'] === 'active' && $this->game->canSplit($cards) && $hand['user_id'] == $userId,
                'can_surrender' => $hand['status'] === 'active' && $this->game->canSurrender($cards) && !$hand['is_split'] && $hand['user_id'] == $userId
            ];
        }

        return [
            'game_id' => $game['id'],
            'status' => $game['status'],
            'dealer' => [
                'cards' => $this->game->formatHand($dealerCards, !$showDealerCards),
                'value' => $showDealerCards ? $this->game->calculateHandValue($dealerCards) : null
            ],
            'hands' => $formattedHands,
            'current_player_index' => $game['current_player_index']
        ];
    }
}
