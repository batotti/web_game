<?php
/**
 * ブラックジャック UI生成関数
 */

/**
 * カードのHTMLを生成
 */
function renderCard(array $card, bool $dealing = false): string
{
    if (isset($card['hidden']) && $card['hidden']) {
        return '<div class="card-container' . ($dealing ? ' dealing' : '') . '">
            <div class="playing-card face-down"></div>
        </div>';
    }

    $colorClass = $card['color'] ?? 'black';
    $suit = htmlspecialchars($card['suit']);
    $rank = htmlspecialchars($card['rank']);

    return '<div class="card-container' . ($dealing ? ' dealing' : '') . '">
        <div class="playing-card ' . $colorClass . '">
            <div class="card-top">' . $rank . '<br>' . $suit . '</div>
            <div class="card-center">' . $suit . '</div>
            <div class="card-bottom">' . $rank . '<br>' . $suit . '</div>
        </div>
    </div>';
}

/**
 * 手札のHTMLを生成
 */
function renderHand(array $cards): string
{
    $html = '';
    foreach ($cards as $card) {
        $html .= renderCard($card);
    }
    return $html;
}

/**
 * チップセレクターのHTMLを生成
 */
function renderChipSelector(array $chipValues = [10, 25, 50, 100, 500]): string
{
    $html = '<div class="chip-selector">';
    foreach ($chipValues as $value) {
        $html .= '<div class="chip chip-' . $value . '" data-value="' . $value . '">' . $value . '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * アクションボタンのHTMLを生成
 */
function renderActionButtons(): string
{
    return '
    <div class="action-buttons">
        <button class="action-btn action-btn-hit" id="btn-hit" disabled>
            ヒット
        </button>
        <button class="action-btn action-btn-stand" id="btn-stand" disabled>
            スタンド
        </button>
        <button class="action-btn action-btn-double" id="btn-double" disabled>
            ダブル
        </button>
        <button class="action-btn action-btn-split" id="btn-split" disabled>
            スプリット
        </button>
        <button class="action-btn action-btn-surrender" id="btn-surrender" disabled>
            サレンダー
        </button>
    </div>';
}

/**
 * プレイヤーステータスラベル
 */
function getStatusLabel(string $status): array
{
    $labels = [
        'active' => ['プレイ中', ''],
        'stand' => ['スタンド', ''],
        'bust' => ['バスト!', 'bust'],
        'blackjack' => ['ブラックジャック!', 'blackjack'],
        'win' => ['勝利!', 'win'],
        'lose' => ['敗北', 'lose'],
        'push' => ['引き分け', 'push'],
        'surrender' => ['サレンダー', 'lose']
    ];
    return $labels[$status] ?? ['', ''];
}
