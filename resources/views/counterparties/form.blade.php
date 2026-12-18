<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://yubinbango.github.io/yubinbango/yubinbango.js" charset="UTF-8"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/jquery.autoKana.js') }}"></script>
    <script>
    $(function () {
        const $name = $('#name');
        const $kana = $('#name_kana');

        if ($name.length === 0 || $kana.length === 0) {
            return;
        }

        // autoKana 初期化（katakana: true でカタカナ、false でひらがな）
        if (typeof $.fn.autoKana === 'function') {
            $.fn.autoKana('#name', '#name_kana', {
                katakana: true
            });
        }

        // フリガナ欄が空欄かどうかの判定は行わず、名前変更時に autoKana の反映を促す
        let lastName = $name.val();

        function triggerAutoKana() {
            const currentName = ($name.val() || '').trim();
            if (!currentName) {
                return;
            }
            $name.trigger('input').trigger('keyup');
        }

        $name.on('input change', function () {
            const nowVal = $(this).val();
            if (nowVal !== lastName) {
                lastName = nowVal;
                triggerAutoKana();
            }
        });
    });
    </script>    
    <script src="{{ asset('js/kuromoji.js') }}"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // 相手先名とふりがな・カナの入力要素を取得
        const nameEl = document.getElementById('name');
        const kanaEl = document.getElementById('name_kana');

        // 必要な要素や kuromoji ライブラリが存在しない場合は処理を終了
        if (!nameEl || !kanaEl || typeof kuromoji === 'undefined') {
            return;
        }

        let tokenizer = null;          // 形態素解析用トークナイザのインスタンス
        let lastName = nameEl.value;     // 直前に確認した相手先名の値
        let kanaManuallyEdited = false;// ユーザーがカナ欄を手動編集したかどうかのフラグ

        // 辞書ディレクトリ（/dict/）のパスを URL から正規化して取得
        const rawDicUrl = @json(asset('dict'));
        //let dicPath = '/dict/';

        //try {
        //    // スキーム（http:// / https://）が無い場合は補ってから pathname を抽出
        //    const normalizedUrl = /^https?:\/\//i.test(rawDicUrl)
        //        ? rawDicUrl
        //        : 'http://' + rawDicUrl.replace(/^\/+/, '');
        //    const parsed = new URL(normalizedUrl);
        //    dicPath = parsed.pathname.replace(/\/?$/, '/');
        //} catch (e) {
        //    // URL 解析に失敗した場合はパス文字列として整形して利用
        //    dicPath = ('/' + rawDicUrl.replace(/^\/+/, '')).replace(/\/?$/, '/');
        //}

        // ひらがな（U+3041〜U+3096）をカタカナへ変換するフォールバック関数
        const hiraToKata = (str) => str.replace(/[\u3041-\u3096]/g, (ch) =>
            String.fromCharCode(ch.charCodeAt(0) + 0x60)
        );

        // 文字列を形態素解析し、読み（reading）を連結してカタカナ文字列を生成
        const textToKatakana = (text) => {
            if (!tokenizer || !text.trim()) {
                return '';
            }
            const tokens = tokenizer.tokenize(text);
            return tokens
                .map((token) => {
                    // 辞書に読み仮名がある場合はそれを優先し、無ければ表層形をカタカナ化
                    if (token.reading && token.reading !== '*') {
                        return token.reading;
                    }
                    return hiraToKata(token.surface_form || '');
                })
                .join('');
        };

        // 相手先名からカタカナを生成し、条件を満たす場合にカナ欄へ反映
        const applyKana = (forceOverwrite = false) => {
            const currentName = nameEl.value.trim();
            const currentKana = kanaEl.value.trim();

            // 相手先名が空、またはトークナイザ未初期化時は何もしない
            if (!currentName || !tokenizer) {
                return;
            }
            // カナ欄が空白、または強制上書き指定（blur時など）の場合のみ反映
            if (currentKana === '' || forceOverwrite) {
                const kata = textToKatakana(currentName);
                if (kata !== '') {
                    kanaEl.value = kata;
                    kanaManuallyEdited = false;
                }
            }
        };

        // カナ欄が手動入力されたらフラグを立てる（空白に戻した場合は解除）
        kanaEl.addEventListener('input', () => {
            kanaManuallyEdited = kanaEl.value.trim() !== '';
        });

        // 入力中（input）に相手先名が変わった際、未編集かつカナ空欄なら自動補完
        nameEl.addEventListener('input', () => {
            const nowName = nameEl.value;
            if (nowName !== lastName) {
                lastName = nowName;
                if (!kanaManuallyEdited && kanaEl.value.trim() === '') {
                    applyKana(false);
                }
            }
        });

        // 確定・変更時（change）にも同様に相手先名の変化を検知して補完
        nameEl.addEventListener('change', () => {
            const nowName = nameEl.value;
            if (nowName !== lastName) {
                lastName = nowName;
                if (!kanaManuallyEdited && kanaEl.value.trim() === '') {
                    applyKana(false);
                }
            }
        });

        // カナ欄からフォーカスが外れた際、空欄のままなら強制的に補完を試みる
        kanaEl.addEventListener('blur', () => {
            if (kanaEl.value.trim() === '') {
                applyKana(true);
            }
        });

        // 辞書を読み込んでトークナイザを構築
		const dicPath = 'https://hot-naniai.lix.jp/doc/dict/';
        kuromoji.builder({ dicPath }).build((err, builtTokenizer) => {
            if (err) {
                console.error('kuromoji 辞書の読み込みに失敗しました:', err);
                return;
            }
            tokenizer = builtTokenizer;
            // 初期表示時（編集画面やバリデーション戻り時）に名前がありカナが空なら補完
            if (nameEl.value.trim() !== '' && kanaEl.value.trim() === '') {
                applyKana(false);
            }
        });
    });
    </script>

    <title>{{ $isEdit ? '付き合い先編集' : '付き合い先新規登録' }} - お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
        }
        h1 {
            margin: 0;
            font-size: 1.3rem;
        }
        h2 {
            margin: 24px 0 12px;
            font-size: 1.05rem;
            border-left: 4px solid #2563eb;
            padding-left: 8px;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }
        .full {
            grid-column: 1 / -1;
        }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        input[type="text"],
        input[type="email"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 0.92rem;
            background: #fff;
        }
        textarea {
            min-height: 80px;
        }
        .relation-card {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 6px;
            padding: 14px;
            margin-bottom: 12px;
        }
        .relation-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .error-box {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 12px 14px;
            border-radius: 6px;
            margin-bottom: 16px;
            font-size: 0.88rem;
        }
        .field-error {
            color: #dc2626;
            font-size: 0.8rem;
            margin-top: 3px;
        }
        .actions {
            margin-top: 24px;
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .btn-primary {
            padding: 10px 20px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 0.95rem;
            cursor: pointer;
        }
        .btn-secondary {
            padding: 8px 14px;
            background: #e2e8f0;
            color: #1e293b;
            border: none;
            border-radius: 4px;
            font-size: 0.88rem;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-danger-sm {
            padding: 4px 10px;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 4px;
            font-size: 0.8rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>{{ $isEdit ? '付き合い先編集' : '付き合い先新規登録' }}</h1>
        <a href="{{ route('home') }}" class="btn-secondary">一覧へ戻る</a>
    </div>

    @if ($errors->any())
        <div class="error-box">
            <strong>入力内容を確認してください：</strong>
            <ul style="margin: 6px 0 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" class="h-adr" action="{{ $isEdit ? route('counterparties.update', $counterparty) : route('counterparties.store') }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <h2>基本情報</h2>
        <div class="grid">
            <div>
                <label for="name">相手先名（必須）</label>
                <input id="name" type="text" name="name" value="{{ old('name', $counterparty->name) }}" required>
                @error('name')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="name_kana">ふりがな・カナ</label>
                <input id="name_kana" type="text" name="name_kana" value="{{ old('name_kana', $counterparty->name_kana) }}">
                @error('name_kana')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="category">区分・カテゴリ</label>
                <input id="category" type="text" name="category" value="{{ old('category', $counterparty->category) }}" placeholder="例: 親族、近所、知人">
                @error('category')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="relationship">続柄・間柄</label>
                <input id="relationship" type="text" name="relationship" value="{{ old('relationship', $counterparty->relationship) }}" placeholder="例: いとこ、叔父、隣組">
                @error('relationship')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="phone1">電話番号1</label>
                <input id="phone1" type="text" name="phone1" value="{{ old('phone1', $counterparty->phone1) }}">
                @error('phone1')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="phone2">電話番号2</label>
                <input id="phone2" type="text" name="phone2" value="{{ old('phone2', $counterparty->phone2) }}">
                @error('phone2')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="phone3">電話番号3</label>
                <input id="phone3" type="text" name="phone3" value="{{ old('phone3', $counterparty->phone3) }}">
                @error('phone3')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="email">メールアドレス</label>
                <input id="email" type="email" name="email" value="{{ old('email', $counterparty->email) }}">
                @error('email')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <span class="p-country-name" style="display:none;">Japan</span>
            <div>
                <label for="postal_code">郵便番号</label>
                <input id="postal_code" type="text" name="postal_code" class="p-postal-code" value="{{ old('postal_code', $counterparty->postal_code) }}" placeholder="例: 380-0800">
            </div>

            <div>
                <label for="prefecture">都道府県</label>
                <input id="prefecture" type="text" name="prefecture" class="p-region" value="{{ old('prefecture', $counterparty->prefecture) }}" placeholder="例: 長野県">
            </div>

            <div>
                <label for="city">市区町村</label>
                <input id="city" type="text" name="city" class="p-locality" value="{{ old('city', $counterparty->city) }}" placeholder="例: 長野市">
            </div>

            <div>
                <label for="district">大字・町名</label>
                <input id="district" type="text" name="district" class="p-street-address" value="{{ old('district', $counterparty->district) }}">
            </div>

            <div class="full">
                <label for="street_address">番地・建物名</label>
                <input id="street_address" type="text" name="street_address" class="p-extended-address" value="{{ old('street_address', $counterparty->street_address) }}">
            </div>

            <div class="full">
                <label for="memo">メモ</label>
                <textarea id="memo" name="memo">{{ old('memo', $counterparty->memo) }}</textarea>
            </div>
        </div>

        <h2>関連する付き合い先（既存の相手先と結び付け）</h2>
        @php
            $initialRelations = old('relations');
            if ($initialRelations === null) {
                $initialRelations = $isEdit && $counterparty->relationLoaded('relations')
                    ? $counterparty->relations->map(fn ($rel) => [
                        'related_counterparty_id' => $rel->related_counterparty_id,
                        'relation_type'         => $rel->relation_type,
                        'note'                  => $rel->note,
                    ])->toArray()
                    : [];
            }
        @endphp

        <div id="relations-container">
            @foreach ($initialRelations as $idx => $row)
                <div class="relation-card" data-index="{{ $idx }}">
                    <div class="relation-card-header">
                        <strong>関連 #<span class="relation-num">{{ $idx + 1 }}</span></strong>
                        <button type="button" class="btn-danger-sm remove-relation-btn">削除</button>
                    </div>
                    <div class="grid">
                        <div>
                            <label>結び付ける相手先</label>
                            <select name="relations[{{ $idx }}][related_counterparty_id]">
                                <option value="">-- 既存の相手先を選択 --</option>
                                @foreach ($selectableCounterparties as $target)
                                    <option
                                        value="{{ $target->id }}"
                                        @selected((string) ($row['related_counterparty_id'] ?? '') === (string) $target->id)
                                    >
                                        {{ $target->name }}{{ $target->name_kana ? " ({$target->name_kana})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label>関連種別</label>
                            <input
                                type="text"
                                name="relations[{{ $idx }}][relation_type]"
                                value="{{ $row['relation_type'] ?? '' }}"
                                placeholder="例: 配偶者、親子、別名・旧姓、代理"
                            >
                        </div>
                        <div class="full">
                            <label>補足メモ</label>
                            <input
                                type="text"
                                name="relations[{{ $idx }}][note]"
                                value="{{ $row['note'] ?? '' }}"
                                placeholder="例: 同一世帯、旧姓名義など"
                            >
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" id="add-relation-btn" class="btn-secondary">+ 関連相手先を追加</button>

        <div class="actions">
            <button type="submit" class="btn-primary">{{ $isEdit ? '更新する' : '登録する' }}</button>
            <a href="{{ route('home') }}" class="btn-secondary">キャンセル</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('relations-container'); // 関連カードを入れる親要素
    const addBtn = document.getElementById('add-relation-btn');       // 「+ 関連相手先を追加」ボタン

    // プルダウン選択肢用の相手先リスト（ID と表示ラベルの配列）
    const targetOptions = @json(
        $selectableCounterparties->map(fn ($cp) => [
            'id'    => $cp->id,
            'label' => $cp->name . ($cp->name_kana ? " ({$cp->name_kana})" : ''),
        ])->values()
    );

    // 既存カード数を初期インデックスとし、追加ごとにインクリメントして name 属性の重複を防ぐ
    let nextIndex = container.querySelectorAll('.relation-card').length;

    // カードの表示番号（関連 #1, #2...）を現在の並び順に振り直す
    const refreshNumbers = () => {
        container.querySelectorAll('.relation-card').forEach((card, i) => {
            const numEl = card.querySelector('.relation-num');
            if (numEl) numEl.textContent = String(i + 1);
        });
    };

    // 指定インデックス用の「結び付ける相手先」セレクトボックス HTML を生成
    const buildSelectHtml = (idx) => {
        const opts = ['<option value="">-- 既存の相手先を選択 --</option>'];
        for (const item of targetOptions) {
            opts.push(`<option value="${item.id}">${escapeHtml(item.label)}</option>`);
        }
        return `<select name="relations[${idx}][related_counterparty_id]">${opts.join('')}</select>`;
    };
    // HTML 特殊文字をエスケープ（XSS 対策）
    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    // 「+ 関連相手先を追加」クリック時に新しい関連カードを生成して末尾に追加
    addBtn.addEventListener('click', () => {
        const idx = nextIndex++;
        const div = document.createElement('div');
        div.className = 'relation-card';
        div.dataset.index = String(idx);
        div.innerHTML = `
            <div class="relation-card-header">
                <strong>関連 #<span class="relation-num">${idx + 1}</span></strong>
                <button type="button" class="btn-danger-sm remove-relation-btn">削除</button>
            </div>
            <div class="grid">
                <div>
                    <label>結び付ける相手先</label>
                    ${buildSelectHtml(idx)}
                </div>
                <div>
                    <label>関連種別</label>
                    <input
                        type="text"
                        name="relations[${idx}][relation_type]"
                        value=""
                        placeholder="例: 配偶者、親子、別名・旧姓、代理"
                    >
                </div>
                <div class="full">
                    <label>補足メモ</label>
                    <input
                        type="text"
                        name="relations[${idx}][note]"
                        value=""
                        placeholder="例: 同一世帯、旧姓名義など"
                    >
                </div>
            </div>
        `;
        container.appendChild(div);
        refreshNumbers();
    });

    // イベント委譲で、各カードの「削除」ボタン押下時に該当カードを削除して連番を更新
    container.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-relation-btn')) {
            const card = e.target.closest('.relation-card');
            if (card) {
                card.remove();
                refreshNumbers();
            }
        }
    });
});
</script>
</body>
</html>
