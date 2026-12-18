<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>やり取り履歴 - お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 1180px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }
        h1 {
            margin: 0;
            font-size: 1.35rem;
        }
        h2 {
            margin: 0 0 12px;
            font-size: 1.05rem;
            color: #1e293b;
        }
        .flash-status {
            padding: 10px 14px;
            margin-bottom: 16px;
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            border-radius: 6px;
            font-size: 0.92rem;
        }
        .error-box {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .field-error {
            color: #dc2626;
            font-size: 0.8rem;
            margin-top: 3px;
        }
        .panel {
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            margin-top: 24px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .field label {
            display: block;
            margin-bottom: 4px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
        }
        input[type="text"],
        input[type="date"],
        input[type="number"],
        select {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 0.92rem;
            background: #fff;
        }
        .fixed-value {
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #e2e8f0;
            color: #1e293b;
            font-size: 0.92rem;
            font-weight: 600;
        }
        .btn {
            padding: 7px 14px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
        }
        .btn-secondary {
            border-color: #94a3b8;
            background: #fff;
            color: #334155;
        }
        .btn-danger {
            border-color: #dc2626;
            background: #fff;
            color: #dc2626;
        }
        .btn-sm {
            padding: 4px 9px;
            font-size: 0.8rem;
        }
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 14px;
        }
        .filter-bar input[type="text"],
        .filter-bar select {
            width: auto;
            min-width: 180px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        th, td {
            border-bottom: 1px solid #e2e8f0;
            padding: 9px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            white-space: nowrap;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.76rem;
            background: #e2e8f0;
            color: #334155;
        }
        .badge-in {
            background: #dbeafe;
            color: #1e40af;
        }
        .badge-out {
            background: #fef3c7;
            color: #92400e;
        }
        .sub {
            font-size: 0.78rem;
            color: #64748b;
        }
        .pagination-wrap {
            margin-top: 16px;
        }
        .pagination-wrap svg {
            width: 16px;
            height: 16px;
            vertical-align: middle;
        }
        .form-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }
    </style>
</head>
<body>
<script>
        document.addEventListener('DOMContentLoaded', () => {
            const eventSelect = document.getElementById('family_event_id');
            const dateInput = document.getElementById('transaction_date');

            if (!eventSelect || !dateInput) {
                return;
            }

            // 選択されたオプションのテキスト先頭から YYYY-MM-DD を抽出して日付欄へ反映
            const syncDateFromEvent = () => {
                const selectedOption = eventSelect.options[eventSelect.selectedIndex];
                if (!selectedOption || !selectedOption.value) {
                    return;
                }

                const text = (selectedOption.textContent || '').trim();
                const match = text.match(/^(\d{4}-\d{2}-\d{2})\b/);
                if (match) {
                    dateInput.value = match[1];
                }
            };

            eventSelect.addEventListener('change', syncDateFromEvent);
        });
</script>
<div class="container">
    <div class="page-header">
        <h1>やり取り履歴（受領・贈答・香典など）</h1>
        <a href="{{ route('counterparties.index') }}" class="btn btn-secondary">相手先一覧へ戻る</a>
    </div>

    @if (session('status'))
        <div class="flash-status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error-box">
            <strong>入力内容を確認してください：</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. 絞り込みバー＆やり取りリスト（上部） --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="filter-bar">
        <select name="counterparty_id" onchange="this.form.submit()">
            <option value="">すべての相手先</option>
            @foreach ($counterparties as $cp)
                <option
                    value="{{ $cp->id }}"
                    @selected((string) $selectedCounterpartyId === (string) $cp->id)
                >
                    {{ $cp->name }}{{ $cp->family ? " ({$cp->family->family_name})" : '' }}
                </option>
            @endforeach
        </select>

        <select name="direction" onchange="this.form.submit()">
            <option value="">すべての区分</option>
            <option value="1" @selected($directionFilter === '1')>受領（1）</option>
            <option value="2" @selected($directionFilter === '2')>贈答・支出（2）</option>
        </select>

        <input
            type="text"
            name="q"
            value="{{ $keyword }}"
            placeholder="相手先・用途・品物・メモで検索"
        >

        <button type="submit" class="btn">絞り込む</button>
        @if ($selectedCounterpartyId || $directionFilter !== '' || $keyword !== '')
            <a href="{{ route('transactions.index') }}" class="btn btn-secondary">リセット</a>
        @endif
    </form>

    <div class="sub" style="margin-bottom: 10px;">
        全 {{ $transactions->total() }} 件中
        {{ $transactions->firstItem() ?? 0 }} 〜 {{ $transactions->lastItem() ?? 0 }} 件を表示（日付・品物順）
    </div>

    <table>
        <thead>
        <tr>
            <th>日付</th>
            <th>相手先</th>
            <th>家族イベント</th>
            <th>区分</th>
            <th>用途・名目</th>
            <th class="num">金額</th>
            <th>品物・内容</th>
            <th>メモ</th>
            <th>操作</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($transactions as $tx)
            <tr>
                <td style="white-space: nowrap;">
                    {{ $tx->transaction_date?->format('Y-m-d') ?? '-' }}
                </td>
                <td>
                    <strong>{{ $tx->counterparty?->name ?? '不明' }}</strong>
                </td>
                <td>
                    @if ($tx->familyEvent)
                        <div><strong>{{ $tx->familyEvent->title }}</strong></div>
                        <div class="sub">
                            {{ \Illuminate\Support\Carbon::parse($tx->familyEvent->event_date)->format('Y-m-d') }}
                            @if (!empty($tx->familyEvent->event_type))
                                / {{ $tx->familyEvent->event_type }}
                            @endif
                        </div>
                    @else
                        <span class="sub">-</span>
                    @endif
                </td>
                <td style="white-space: nowrap;">
                    @if ((string) $tx->direction === '1')
                        <span class="badge badge-in">受領</span>
                    @elseif ((string) $tx->direction === '2')
                        <span class="badge badge-out">贈答・支出</span>
                    @else
                        <span class="badge">{{ $tx->direction }}</span>
                    @endif
                </td>
                <td>{{ $tx->occasion ?: '-' }}</td>
                <td class="num">
                    @if (!is_null($tx->amount))
                        {{ number_format($tx->amount) }} 円
                    @else
                        -
                    @endif
                </td>
                <td>{{ $tx->item ?: '-' }}</td>
                <td>{{ $tx->memo ?: '-' }}</td>
                <td style="white-space: nowrap;">
                    <a
                        href="{{ route('transactions.index', array_merge(request()->query(), ['edit_id' => $tx->id])) }}#transaction-form"
                        class="btn btn-secondary btn-sm"
                    >編集</a>

                    <form
                        method="POST"
                        action="{{ route('transactions.destroy', $tx) }}"
                        onsubmit="return confirm('このやり取り履歴を削除しますか？');"
                        style="display: inline;"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">削除</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" style="text-align: center; padding: 24px; color: #64748b;">
                    該当するやり取り履歴がありません。
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="pagination-wrap">
        {{ $transactions->links() }}
    </div>

    {{-- 2. 新規登録／編集フォーム（下部） --}}
    @php
        $isEditing = !is_null($editingTransaction);
    @endphp

    <div id="transaction-form" class="panel">
        <h2>{{ $isEditing ? 'やり取りを編集（ID: ' . $editingTransaction->id . '）' : 'やり取りを新規登録' }}</h2>

        @if ($isEditing)
            <form method="POST" action="{{ route('transactions.update', $editingTransaction) }}">
                @csrf
                @method('PUT')
        @else
            <form method="POST" action="{{ route('transactions.store') }}">
                @csrf
        @endif

            <div class="form-grid">
                <div class="field">
                    <label for="counterparty_id">相手先 {{ $isEditing ? '（変更不可）' : '*' }}</label>
                    @if ($isEditing)
                        <div class="fixed-value">
                            {{ $editingTransaction->counterparty?->name ?? '不明' }}
                        </div>
                    @else
                        <select id="counterparty_id" name="counterparty_id" required>
                            <option value="">-- 相手先を選択 --</option>
                            @foreach ($counterparties as $cp)
                                <option
                                    value="{{ $cp->id }}"
                                    @selected((string) old('counterparty_id', $selectedCounterpartyId) === (string) $cp->id)
                                >
                                    {{ $cp->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="field">
                    <label for="family_event_id">関連する家族イベント</label>
                    <select id="family_event_id" name="family_event_id">
                        <option value="">-- 選択しない --</option>
                        @foreach ($familyEvents as $ev)
                            @php
                                $dateStr = $ev->event_date
                                    ? \Illuminate\Support\Carbon::parse($ev->event_date)->format('Y-m-d')
                                    : '';
                                $label = trim(implode(' ', array_filter([
                                    $dateStr,
                                    $ev->event_type ? "[{$ev->event_type}]" : null,
                                    $ev->title,
                                ])));
                            @endphp
                            <option
                                value="{{ $ev->id }}"
                                @selected((string) old('family_event_id', $isEditing ? $editingTransaction->family_event_id : '') === (string) $ev->id)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('family_event_id')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="transaction_date">日付 *</label>
                    <input
                        type="date"
                        id="transaction_date"
                        name="transaction_date"
                        value="{{ old('transaction_date', $isEditing ? $editingTransaction->transaction_date?->format('Y-m-d') : $defaultDate) }}"
                        required
                    >
                </div>

                <div class="field">
                    <label for="direction">区分 *</label>
                    <select id="direction" name="direction" required>
                        <option value="1" @selected((string) old('direction', $isEditing ? $editingTransaction->direction : '1') === '1')>受領（1）</option>
                        <option value="2" @selected((string) old('direction', $isEditing ? $editingTransaction->direction : '1') === '2')>贈答・支出（2）</option>
                    </select>
                </div>

                <div class="field">
                    <label for="occasion">用途・名目</label>
                    <input
                        type="text"
                        id="occasion"
                        name="occasion"
                        value="{{ old('occasion', $isEditing ? $editingTransaction->occasion : '') }}"
                        placeholder="例：香典 / 通夜 香料 / お供え / お歳暮"
                    >
                </div>

                <div class="field">
                    <label for="amount">金額（円）</label>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        value="{{ old('amount', $isEditing ? $editingTransaction->amount : '') }}"
                        placeholder="例：10000"
                    >
                </div>

                <div class="field">
                    <label for="item">品物・内容</label>
                    <input
                        type="text"
                        id="item"
                        name="item"
                        value="{{ old('item', $isEditing ? $editingTransaction->item : '') }}"
                        placeholder="例：菓子箱 / 花"
                    >
                </div>

                <div class="field">
                    <label for="memo">メモ</label>
                    <input
                        type="text"
                        id="memo"
                        name="memo"
                        value="{{ old('memo', $isEditing ? $editingTransaction->memo : '') }}"
                        placeholder="例：お斎"
                    >
                </div>

                <div class="field">
                    <div class="form-actions">
                        <button type="submit" class="btn">{{ $isEditing ? '更新する' : '登録する' }}</button>
                        @if ($isEditing)
                            <a href="{{ route('transactions.index', request()->except('edit_id')) }}" class="btn btn-secondary">編集キャンセル</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
</body>
</html>
