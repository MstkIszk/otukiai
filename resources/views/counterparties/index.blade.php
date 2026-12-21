<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px 24px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        .header-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        h1 {
            margin: 0;
            font-size: 1.4rem;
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
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 16px;
            padding: 12px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
        }
        .toolbar input[type="text"],
        .toolbar select {
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 0.95rem;
            background: #fff;
        }
        .toolbar input[type="text"] {
            min-width: 240px;
            flex: 1;
        }
        .btn {
            padding: 7px 14px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.92rem;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
        }
        .btn-secondary {
            border-color: #94a3b8;
            background: #fff;
            color: #334155;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.82rem;
        }
        .summary {
            margin-bottom: 12px;
            font-size: 0.9rem;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }
        th, td {
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            white-space: nowrap;
        }
        .kana {
            font-size: 0.78rem;
            color: #64748b;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 0.75rem;
            border-radius: 4px;
            background: #e2e8f0;
            color: #334155;
            margin-right: 4px;
        }
        .sub-list {
            margin: 4px 0 0;
            padding-left: 16px;
            font-size: 0.84rem;
            color: #475569;
        }
        .tx-link {
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
        }
        .tx-link:hover {
            text-decoration: underline;
        }
        .pagination-wrap {
            margin-top: 16px;
        }
        .pagination-wrap svg {
            width: 16px;
            height: 16px;
        }        
    </style>
</head>
<body>
<div class="container">
    <x-home-link class="btn btn-secondary" />
    <div class="page-header">
        <h1>お付き合いノート</h1>
        <div class="header-actions">
            <a href="{{ route('transactions.index') }}" class="btn btn-secondary">やり取り履歴</a>
            <a href="{{ route('import.excel.create') }}" class="btn btn-secondary">Excel取込</a>
            <a href="{{ route('counterparties.create') }}" class="btn">＋ 新規登録</a>
        </div>
    </div>

    @if (session('status'))
        <div class="flash-status">{{ session('status') }}</div>
    @endif

    {{-- 検索・並び替え・表示件数フォーム --}}
    <form method="GET" action="{{ route('counterparties.index') }}" class="toolbar">
        <input
            type="text"
            name="q"
            value="{{ $keyword }}"
            placeholder="相手先名・よみがな・代理人名・家族名・住所・メモで検索"
        >

        <label>
            並び順：
            <select name="sort" onchange="this.form.submit()">
                <option value="kana_asc" @selected($sort === 'kana_asc')>よみがな順</option>
                <option value="name_asc" @selected($sort === 'name_asc')>名称順</option>
                <option value="updated" @selected($sort === 'updated')>更新が新しい順</option>
                <option value="newest" @selected($sort === 'newest')>登録が新しい順</option>
            </select>
        </label>

        <label>
            表示件数：
            <select name="per_page" onchange="this.form.submit()">
                @foreach ($allowedPerPage as $num)
                    <option value="{{ $num }}" @selected($perPage === $num)>{{ $num }}件</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="btn">検索・適用</button>
        @if ($keyword !== '' || $sort !== 'kana_asc' || $perPage !== 20)
            <a href="{{ route('counterparties.index') }}" class="btn btn-secondary">リセット</a>
        @endif
    </form>

    <div class="summary">
        全 {{ $counterparties->total() }} 件中
        {{ $counterparties->firstItem() ?? 0 }} 〜 {{ $counterparties->lastItem() ?? 0 }} 件を表示
    </div>

    <table>
        <thead>
        <tr>
            <th>相手先</th>
            <th>代変わり・代理人・別名義</th>
            <th>関係</th>
            <th>住所・連絡先</th>
            <th>やり取り件数</th>
            <th>操作</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($counterparties as $counterparty)
            <tr>
                <td>
                    @if ($counterparty->name_kana)
                        <div class="kana">{{ $counterparty->name_kana }}</div>
                    @endif
                    <strong>{{ $counterparty->name }}</strong>
                    @if ($counterparty->category)
                        <div><span class="badge">{{ $counterparty->category }}</span></div>
                    @endif
                    @if ($counterparty->memo)
                        <div class="kana">{{ \Illuminate\Support\Str::limit($counterparty->memo, 60) }}</div>
                    @endif
                </td>
                <td>
                    @if ($counterparty->relations?->isNotEmpty())
                        <ul class="sub-list">
                            @foreach ($counterparty->relations as $rel)
                                <li>
                                    @if ($rel->relation_type)
                                        <span class="badge">{{ $rel->relation_type }}</span>
                                    @endif
                                    <strong>{{ $rel->relatedCounterparty?->name ?? '不明' }}</strong>
                                    @if ($rel->relatedCounterparty?->name_kana)
                                        <span class="kana">({{ $rel->relatedCounterparty->name_kana }})</span>
                                    @endif
                                    @if ($rel->note)
                                        <div class="kana">メモ: {{ $rel->note }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <span class="kana">関連先なし</span>
                    @endif
                </td>
                <td>
                    @php
                        $family = $counterparty->family;
                        $relatives = is_object($family) && method_exists($family, 'getAttribute')
                            ? $family->relatives
                            : null;
                    @endphp

                    @if (is_object($family))
                        <div><strong>{{ $family->family_name ?? '（世帯名未設定）' }}</strong></div>
                        @if (!empty($family->phone1))
                            <div class="kana">世帯TEL: {{ $family->phone1 }}</div>
                        @endif
                        @if ($relatives instanceof \Illuminate\Support\Collection && $relatives->isNotEmpty())
                            <div class="kana">
                                親族:
                                {{ $relatives->map(fn ($r) => $r->name . (!empty($r->relationship) ? "({$r->relationship})" : ''))->implode('、') }}
                            </div>
                        @endif
                    @else
                        <span class="kana">未設定</span>
                    @endif
                </td>
                <td>
                    @if ($counterparty->postal_code)
                        <div class="kana">〒{{ $counterparty->postal_code }}</div>
                    @endif
                    <div>{{ $counterparty->full_address ?: '住所未登録' }}</div>
                    @if ($counterparty->phone1)
                        <div class="kana">TEL: {{ $counterparty->phone1 }}</div>
                    @endif
                    @if ($counterparty->phone2)
                        <div class="kana">TEL: {{ $counterparty->phone2 }}</div>
                    @endif
                    @if ($counterparty->phone3)
                        <div class="kana">TEL: {{ $counterparty->phone3 }}</div>
                    @endif
                </td>
                <td>
                    <a
                        href="{{ route('transactions.index', ['counterparty_id' => $counterparty->id]) }}"
                        class="tx-link"
                    >
                        {{ $counterparty->transactions_count }} 件
                    </a>
                </td>
                <td>
                    <a href="{{ route('counterparties.edit', $counterparty) }}" class="btn btn-secondary btn-sm">編集</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" style="text-align: center; padding: 24px; color: #64748b;">
                    該当する付き合い先データがありません。
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="pagination-wrap">
        {{ $counterparties->links() }}
    </div>
</div>
</body>
</html>