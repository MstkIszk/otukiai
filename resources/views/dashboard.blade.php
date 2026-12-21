<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ダッシュボード - お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 960px;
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
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
        }
        h1 {
            margin: 0;
            font-size: 1.35rem;
        }
        .header-nav {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .shortcut-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 16px 18px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        .shortcut-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1e3a8a;
        }
        .shortcut-sub {
            font-size: 0.86rem;
            color: #475569;
            margin-top: 2px;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        h2 {
            margin: 0;
            font-size: 1.1rem;
            border-left: 4px solid #2563eb;
            padding-left: 8px;
        }
        .btn {
            padding: 8px 15px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-block;
            white-space: nowrap;
        }
        .btn-secondary {
            border-color: #94a3b8;
            background: #fff;
            color: #334155;
        }
        .btn-sm {
            padding: 4px 10px;
            font-size: 0.8rem;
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
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.78rem;
            background: #e2e8f0;
            color: #334155;
        }
        .muted {
            color: #64748b;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1>ダッシュボード</h1>
        <div class="header-nav">
            <a href="{{ route('counterparties.index') }}" class="btn btn-secondary">お付き合いリスト</a>
            <a href="{{ route('transactions.index') }}" class="btn btn-secondary">やり取り履歴</a>
            <a href="{{ route('profile') }}" class="btn btn-secondary">プロフィール</a>
        </div>
    </div>

    {{-- お付き合いリストへのリンク --}}
    <div class="shortcut-card">
        <div>
            <div class="shortcut-title">お付き合いリスト（登録件数: {{ $counterpartyCount }} 件）</div>
            <div class="shortcut-sub">付き合い先の検索・新規登録・編集や、やり取り履歴の確認を行います。</div>
        </div>
        <a href="{{ route('counterparties.index') }}" class="btn">お付き合いリストを開く →</a>
    </div>

    {{-- 自分の家族イベントリスト --}}
    <div class="section-header">
        <h2>自分の家族イベントリスト</h2>
        <a href="{{ route('family-events.create') }}" class="btn btn-sm">+ 家族イベント登録</a>
    </div>

    {{-- 自分の家族イベントリスト --}}
    <form method="GET" action="{{ route('dashboard.export-list') }}" target="_blank">
        <div class="section-header">
            <h2>自分の家族イベントリスト</h2>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-secondary btn-sm">一覧作成（PDF出力）</button>
                <a href="{{ route('family-events.create') }}" class="btn btn-sm">+ 家族イベント登録</a>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th style="width: 36px; text-align: center;">
                    <input type="checkbox" id="check-all-events" title="すべて選択">
                </th>
                <th>日付</th>
                <th>種別</th>
                <th>イベント名</th>
                <th>メモ</th>
                <th>操作</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($familyEvents as $ev)
                <tr>
                    <td style="text-align: center;">
                        <input type="checkbox" name="event_ids[]" value="{{ $ev->id }}" class="event-checkbox">
                    </td>

                    <td style="white-space: nowrap;">
                        {{ \Illuminate\Support\Carbon::parse($ev->event_date)->format('Y-m-d') }}
                    </td>
                    <td>
                        @if (!empty($ev->event_type))
                            <span class="badge">{{ $ev->event_type }}</span>
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td><strong>{{ $ev->title }}</strong></td>
                    <td>{{ $ev->memo ?: '-' }}</td>
                    <td style="white-space: nowrap;">
                        <a href="{{ route('family-events.edit', $ev) }}" class="btn btn-secondary btn-sm">編集</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted" style="text-align: center; padding: 20px;">
                        登録されている家族イベントはありません。
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </form>
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const checkAll = document.getElementById('check-all-events');
        if (!checkAll) return;

        checkAll.addEventListener('change', () => {
            document.querySelectorAll('.event-checkbox').forEach((cb) => {
                cb.checked = checkAll.checked;
            });
        });
    });
    </script>

</body>
</html>