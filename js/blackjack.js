/**
 * ブラックジャック JavaScript
 */

class BlackjackGame {
    constructor(config) {
        this.config = config;
        this.currentBet = 0;
        this.currentHandId = null;
        this.gameState = null;
        this.isMyTurn = false;

        this.init();
    }

    init() {
        // 部屋選択タブ
        document.querySelectorAll('.room-menu-btn').forEach(btn => {
            btn.addEventListener('click', () => this.switchTab(btn.dataset.tab));
        });

        // 部屋作成フォーム
        const createForm = document.getElementById('create-room-form');
        if (createForm) {
            createForm.addEventListener('submit', (e) => this.handleCreateRoom(e));
        }

        // 部屋一覧を取得
        if (document.getElementById('room-list')) {
            this.loadRooms();
        }

        // チップセレクター
        document.querySelectorAll('.chip').forEach(chip => {
            chip.addEventListener('click', () => this.addBet(parseInt(chip.dataset.value)));
        });

        // ベットボタン
        const clearBtn = document.getElementById('btn-clear-bet');
        const confirmBtn = document.getElementById('btn-confirm-bet');
        if (clearBtn) clearBtn.addEventListener('click', () => this.clearBet());
        if (confirmBtn) confirmBtn.addEventListener('click', () => this.confirmBet());

        // アクションボタン
        const hitBtn = document.getElementById('btn-hit');
        const standBtn = document.getElementById('btn-stand');
        const doubleBtn = document.getElementById('btn-double');
        const splitBtn = document.getElementById('btn-split');
        const surrenderBtn = document.getElementById('btn-surrender');

        if (hitBtn) hitBtn.addEventListener('click', () => this.hit());
        if (standBtn) standBtn.addEventListener('click', () => this.stand());
        if (doubleBtn) doubleBtn.addEventListener('click', () => this.double());
        if (splitBtn) splitBtn.addEventListener('click', () => this.split());
        if (surrenderBtn) surrenderBtn.addEventListener('click', () => this.surrender());

        // ゲームコントロール
        const dealBtn = document.getElementById('btn-deal');
        const newGameBtn = document.getElementById('btn-new-game');
        const continueBtn = document.getElementById('btn-continue');

        if (dealBtn) dealBtn.addEventListener('click', () => this.deal());
        if (newGameBtn) newGameBtn.addEventListener('click', () => this.startNewGame());
        if (continueBtn) continueBtn.addEventListener('click', () => this.hideResults());

        // 部屋に入っている場合はゲーム状態を取得
        if (this.config.roomId > 0) {
            this.loadGameState();
        }
    }

    // タブ切り替え
    switchTab(tab) {
        document.querySelectorAll('.room-menu-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });

        document.querySelectorAll('.room-tab-content').forEach(content => {
            content.style.display = 'none';
        });

        const tabContent = document.getElementById('tab-' + tab);
        if (tabContent) tabContent.style.display = 'block';
    }

    // 部屋一覧を取得
    async loadRooms() {
        const roomList = document.getElementById('room-list');

        try {
            const response = await fetch(`api.php?action=get_rooms&game_id=${this.config.gameId}`);
            const data = await response.json();

            if (data.success) {
                if (data.rooms.length === 0) {
                    roomList.innerHTML = '<div class="text-center text-muted p-3">部屋がありません。新しい部屋を作成してください。</div>';
                } else {
                    roomList.innerHTML = data.rooms.map(room => `
                        <div class="room-list-item">
                            <div class="room-info-left">
                                <h4>${this.escapeHtml(room.room_name)}</h4>
                                <span>ホスト: ${this.escapeHtml(room.host_name)} | ベット: ${room.min_bet}〜${room.max_bet}</span>
                            </div>
                            <div class="room-info-right">
                                <span class="room-players-count">👥 ${room.player_count}/${room.max_players || 6}</span>
                                <button class="btn btn-success btn-sm" onclick="game.joinRoom(${room.id})">参加</button>
                            </div>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Failed to load rooms:', error);
            roomList.innerHTML = '<div class="text-center text-danger p-3">部屋の取得に失敗しました</div>';
        }
    }

    // 部屋作成
    async handleCreateRoom(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        formData.append('action', 'create_room');

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                window.location.href = `?room=${data.room_id}`;
            } else {
                showNotification(data.error || '部屋の作成に失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Failed to create room:', error);
            showNotification('エラーが発生しました', 'danger');
        }
    }

    // 部屋に参加
    async joinRoom(roomId) {
        const formData = new FormData();
        formData.append('action', 'join_room');
        formData.append('room_id', roomId);
        formData.append('csrf_token', this.config.csrfToken);

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                window.location.href = `?room=${roomId}`;
            } else {
                showNotification(data.error || '参加に失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Failed to join room:', error);
        }
    }

    // ゲーム状態を取得
    async loadGameState() {
        try {
            const response = await fetch(`api.php?action=get_state&room_id=${this.config.roomId}`);
            const data = await response.json();

            if (data.success && data.state) {
                this.gameState = data.state;
                this.renderGameState();
            } else {
                this.showBettingArea();
            }
        } catch (error) {
            console.error('Failed to load game state:', error);
        }
    }

    // ベットを追加
    addBet(amount) {
        if (this.currentBet + amount > this.config.userChips) {
            showNotification('チップが不足しています', 'warning');
            return;
        }
        if (this.currentBet + amount > this.config.maxBet) {
            showNotification(`最大ベット額は${this.config.maxBet}です`, 'warning');
            return;
        }

        this.currentBet += amount;
        this.updateBetDisplay();

        // チップのアニメーション
        document.querySelectorAll('.chip').forEach(c => c.classList.remove('selected'));
        event.target.classList.add('selected');
    }

    // ベットをクリア
    clearBet() {
        this.currentBet = 0;
        this.updateBetDisplay();
        document.querySelectorAll('.chip').forEach(c => c.classList.remove('selected'));
    }

    // ベット表示を更新
    updateBetDisplay() {
        const display = document.getElementById('current-bet');
        if (display) display.textContent = formatNumber(this.currentBet);
    }

    // ベット確定
    async confirmBet() {
        if (this.currentBet < this.config.minBet) {
            showNotification(`最小ベット額は${this.config.minBet}です`, 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'place_bet');
        formData.append('room_id', this.config.roomId);
        formData.append('amount', this.currentBet);
        formData.append('csrf_token', this.config.csrfToken);

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                this.config.userChips -= this.currentBet;
                this.updateChipsDisplay();
                this.showDealButton();
            } else {
                showNotification(data.error || 'ベットに失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Failed to place bet:', error);
        }
    }

    // カードを配る
    async deal() {
        const formData = new FormData();
        formData.append('action', 'deal');
        formData.append('room_id', this.config.roomId);
        formData.append('csrf_token', this.config.csrfToken);

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                this.gameState = data.state;
                this.renderGameState();
            } else {
                showNotification(data.error || 'カードの配布に失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Failed to deal:', error);
        }
    }

    // ヒット
    async hit() {
        if (!this.currentHandId) return;
        await this.performAction('hit', { hand_id: this.currentHandId });
    }

    // スタンド
    async stand() {
        if (!this.currentHandId) return;
        await this.performAction('stand', { hand_id: this.currentHandId });
    }

    // ダブルダウン
    async double() {
        if (!this.currentHandId) return;

        // 追加ベット分のチップチェック
        const hand = this.gameState.hands.find(h => h.id == this.currentHandId);
        if (hand && hand.bet > this.config.userChips) {
            showNotification('チップが不足しています', 'warning');
            return;
        }

        await this.performAction('double', { hand_id: this.currentHandId });
    }

    // スプリット
    async split() {
        if (!this.currentHandId) return;

        const hand = this.gameState.hands.find(h => h.id == this.currentHandId);
        if (hand && hand.bet > this.config.userChips) {
            showNotification('チップが不足しています', 'warning');
            return;
        }

        await this.performAction('split', { hand_id: this.currentHandId });
    }

    // サレンダー
    async surrender() {
        if (!this.currentHandId) return;
        await this.performAction('surrender', { hand_id: this.currentHandId });
    }

    // アクション実行
    async performAction(action, params) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('csrf_token', this.config.csrfToken);

        for (const key in params) {
            formData.append(key, params[key]);
        }

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                this.gameState = data.state;
                this.renderGameState();
                this.checkGameProgress();
            } else {
                showNotification(data.error || 'アクションに失敗しました', 'danger');
            }
        } catch (error) {
            console.error('Failed to perform action:', error);
        }
    }

    // ゲーム進行チェック
    async checkGameProgress() {
        if (!this.gameState) return;

        // 全員のターンが終わったかチェック
        const activeHands = this.gameState.hands.filter(h => h.status === 'active');

        if (activeHands.length === 0 && this.gameState.status === 'playing') {
            // ディーラーのターン
            await this.dealerTurn();
        }
    }

    // ディーラーのターン
    async dealerTurn() {
        const formData = new FormData();
        formData.append('action', 'dealer_turn');
        formData.append('room_id', this.config.roomId);
        formData.append('csrf_token', this.config.csrfToken);

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                this.gameState = data.state;
                this.renderGameState();

                // 結果を表示
                setTimeout(() => this.finishGame(), 1000);
            }
        } catch (error) {
            console.error('Failed to dealer turn:', error);
        }
    }

    // ゲーム終了
    async finishGame() {
        const formData = new FormData();
        formData.append('action', 'finish');
        formData.append('room_id', this.config.roomId);
        formData.append('csrf_token', this.config.csrfToken);

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                this.config.userChips = data.chips;
                this.updateChipsDisplay();
                this.showResults(data.results);
            }
        } catch (error) {
            console.error('Failed to finish game:', error);
        }
    }

    // ゲーム状態を描画
    renderGameState() {
        if (!this.gameState) return;

        // ディーラーの手
        const dealerHand = document.getElementById('dealer-hand');
        const dealerScore = document.getElementById('dealer-score');

        if (dealerHand && this.gameState.dealer) {
            dealerHand.innerHTML = this.gameState.dealer.cards.map(card => this.renderCard(card)).join('');
            if (dealerScore) {
                dealerScore.textContent = this.gameState.dealer.value !== null ? this.gameState.dealer.value : '';
            }
        }

        // プレイヤーの手
        const playersArea = document.getElementById('players-area');
        if (playersArea) {
            playersArea.innerHTML = this.gameState.hands.map(hand => {
                const isCurrentTurn = hand.status === 'active' && hand.is_mine;
                const statusInfo = this.getStatusInfo(hand.status);

                return `
                    <div class="player-spot ${isCurrentTurn ? 'current-turn' : ''} ${hand.is_mine ? 'is-me' : ''}" data-hand-id="${hand.id}">
                        <div class="player-name">${this.escapeHtml(hand.username)}${hand.hand_index > 0 ? ` #${hand.hand_index + 1}` : ''}</div>
                        <div class="player-bet">💰 ${formatNumber(hand.bet)}${hand.is_doubled ? ' (x2)' : ''}</div>
                        <div class="player-hand">
                            ${hand.cards.map(card => this.renderCard(card)).join('')}
                        </div>
                        <div class="player-score">${hand.value}</div>
                        ${statusInfo.label ? `<div class="player-status ${statusInfo.class}">${statusInfo.label}</div>` : ''}
                    </div>
                `;
            }).join('');
        }

        // 自分のアクティブなハンドを探す
        const myActiveHand = this.gameState.hands.find(h => h.is_mine && h.status === 'active');
        this.currentHandId = myActiveHand ? myActiveHand.id : null;

        // UIの表示切り替え
        this.updateUI();
    }

    // UI更新
    updateUI() {
        const bettingArea = document.getElementById('betting-area');
        const actionArea = document.getElementById('action-area');
        const dealBtn = document.getElementById('btn-deal');
        const newGameBtn = document.getElementById('btn-new-game');

        if (!this.gameState) {
            // ゲームなし - ベッティング表示
            if (bettingArea) bettingArea.style.display = 'block';
            if (actionArea) actionArea.style.display = 'none';
            if (dealBtn) dealBtn.style.display = 'none';
            if (newGameBtn) newGameBtn.style.display = 'none';
            return;
        }

        switch (this.gameState.status) {
            case 'betting':
                if (bettingArea) bettingArea.style.display = 'block';
                if (actionArea) actionArea.style.display = 'none';
                if (dealBtn) dealBtn.style.display = 'inline-block';
                if (newGameBtn) newGameBtn.style.display = 'none';
                break;

            case 'playing':
                if (bettingArea) bettingArea.style.display = 'none';
                if (actionArea) actionArea.style.display = this.currentHandId ? 'block' : 'none';
                if (dealBtn) dealBtn.style.display = 'none';
                if (newGameBtn) newGameBtn.style.display = 'none';
                this.updateActionButtons();
                break;

            case 'dealer_turn':
            case 'finished':
                if (bettingArea) bettingArea.style.display = 'none';
                if (actionArea) actionArea.style.display = 'none';
                if (dealBtn) dealBtn.style.display = 'none';
                if (newGameBtn) newGameBtn.style.display = 'inline-block';
                break;
        }
    }

    // アクションボタン更新
    updateActionButtons() {
        if (!this.currentHandId || !this.gameState) return;

        const hand = this.gameState.hands.find(h => h.id == this.currentHandId);
        if (!hand) return;

        document.getElementById('btn-hit').disabled = !hand.can_hit;
        document.getElementById('btn-stand').disabled = !hand.can_hit;
        document.getElementById('btn-double').disabled = !hand.can_double;
        document.getElementById('btn-split').disabled = !hand.can_split;
        document.getElementById('btn-surrender').disabled = !hand.can_surrender;
    }

    // カードを描画
    renderCard(card) {
        if (card.hidden) {
            return '<div class="card-container"><div class="playing-card face-down"></div></div>';
        }

        return `
            <div class="card-container">
                <div class="playing-card ${card.color}">
                    <div class="card-top">${card.rank}<br>${card.suit}</div>
                    <div class="card-center">${card.suit}</div>
                    <div class="card-bottom">${card.rank}<br>${card.suit}</div>
                </div>
            </div>
        `;
    }

    // ステータス情報を取得
    getStatusInfo(status) {
        const statusMap = {
            'active': { label: '', class: '' },
            'stand': { label: 'スタンド', class: '' },
            'bust': { label: 'バスト!', class: 'bust' },
            'blackjack': { label: 'ブラックジャック!', class: 'blackjack' },
            'win': { label: '勝利!', class: 'win' },
            'lose': { label: '敗北', class: 'lose' },
            'push': { label: '引き分け', class: 'push' },
            'surrender': { label: 'サレンダー', class: 'lose' }
        };
        return statusMap[status] || { label: '', class: '' };
    }

    // 結果表示
    showResults(results) {
        const overlay = document.getElementById('result-overlay');
        const resultText = document.getElementById('result-text');
        const resultChips = document.getElementById('result-chips');

        if (!overlay || !results.results) return;

        // 自分の結果を取得
        const myResults = results.results.filter(r => r.user_id == this.config.userId);
        if (myResults.length === 0) return;

        let totalPayout = myResults.reduce((sum, r) => sum + r.payout, 0);
        let mainOutcome = myResults[0].outcome;

        // 複数ハンドの場合は合計で判定
        if (totalPayout > 0) {
            if (myResults.some(r => r.is_blackjack)) {
                mainOutcome = 'blackjack';
            } else {
                mainOutcome = 'win';
            }
        } else if (totalPayout < 0) {
            mainOutcome = 'lose';
        } else {
            mainOutcome = 'push';
        }

        // 表示
        const outcomeLabels = {
            'win': '勝利!',
            'lose': '敗北...',
            'push': '引き分け',
            'blackjack': 'ブラックジャック!',
            'surrender': 'サレンダー'
        };

        resultText.textContent = outcomeLabels[mainOutcome] || '';
        resultText.className = 'result-text ' + mainOutcome;

        if (totalPayout > 0) {
            resultChips.textContent = `+${formatNumber(totalPayout)} チップ獲得!`;
            resultChips.style.color = 'var(--casino-gold)';
        } else if (totalPayout < 0) {
            resultChips.textContent = `${formatNumber(totalPayout)} チップ`;
            resultChips.style.color = 'var(--danger)';
        } else {
            resultChips.textContent = 'ベット返却';
            resultChips.style.color = 'white';
        }

        overlay.style.display = 'flex';
    }

    // 結果を隠す
    hideResults() {
        const overlay = document.getElementById('result-overlay');
        if (overlay) overlay.style.display = 'none';
        this.startNewGame();
    }

    // 新しいゲーム
    startNewGame() {
        this.gameState = null;
        this.currentBet = 0;
        this.currentHandId = null;

        this.updateBetDisplay();
        this.clearGameDisplay();
        this.showBettingArea();
    }

    // ゲーム表示をクリア
    clearGameDisplay() {
        const dealerHand = document.getElementById('dealer-hand');
        const dealerScore = document.getElementById('dealer-score');
        const playersArea = document.getElementById('players-area');

        if (dealerHand) dealerHand.innerHTML = '';
        if (dealerScore) dealerScore.textContent = '';
        if (playersArea) playersArea.innerHTML = '';
    }

    // ベッティングエリアを表示
    showBettingArea() {
        const bettingArea = document.getElementById('betting-area');
        const actionArea = document.getElementById('action-area');
        const dealBtn = document.getElementById('btn-deal');
        const newGameBtn = document.getElementById('btn-new-game');

        if (bettingArea) bettingArea.style.display = 'block';
        if (actionArea) actionArea.style.display = 'none';
        if (dealBtn) dealBtn.style.display = 'none';
        if (newGameBtn) newGameBtn.style.display = 'none';
    }

    // Dealボタンを表示
    showDealButton() {
        const bettingArea = document.getElementById('betting-area');
        const dealBtn = document.getElementById('btn-deal');

        if (bettingArea) bettingArea.style.display = 'none';
        if (dealBtn) dealBtn.style.display = 'inline-block';
    }

    // チップ表示を更新
    updateChipsDisplay() {
        const chipsEl = document.getElementById('user-chips');
        if (chipsEl) chipsEl.textContent = formatNumber(this.config.userChips);
    }

    // HTMLエスケープ
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// ゲームインスタンス
let game;

document.addEventListener('DOMContentLoaded', () => {
    if (typeof CONFIG !== 'undefined') {
        game = new BlackjackGame(CONFIG);
    }
});
