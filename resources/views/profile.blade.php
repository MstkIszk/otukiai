<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>プロフィール・家族イベント - お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 900px;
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
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
        }
        h1 {
            margin: 0;
            font-size: 1.3rem;
        }
        h2 {
            margin: 20px 0 12px;
            font-size: 1.05rem;
            border-left: 4px solid #2563eb;
            padding-left: 8px;
        }
        .section-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            margin-bottom: 12px;
        }
        .section-top h2 {
            margin: 0;
        }
        .flash-status {
            padding: 10px 14px;
            margin-bottom: 16px;
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        .profile-box {
            padding: 14px 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .btn {
            padding: 7px 14px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.88rem;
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
        .muted {
            color: #64748b;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1>プロフィール</h1>
        <a href="{{ route('counterparties.index') }}" class="btn btn-secondary">相手先一覧へ戻る</a>
    </div>

    @if (session('status'))
        <div class="flash-status">{{ session('status') }}</div>
    @endif

    <div class="profile-box">
        <div><span class="muted">氏名・表示名：</span><strong>{{ $user->name }}</strong></div>
        @if (!empty($user->email))
            <div style="margin-top:4px;"><span class="muted">メールアドレス：</span>{{ $user->email }}</div>
        @endif
    </div>

    <div class="section-top">
        <h2>自分の家族イベント一覧</h2>
        <a href="{{ route('family-events.create') }}" class="btn">+ 登録する</a>
    </div>

    <table>
        <thead>
        <tr>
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
                <td style="white-space: nowrap;">
                    {{ \Illuminate\Support\Carbon::parse($ev->event_date)->format('Y-m-d') }}
                </td>
                <td>{{ $ev->event_type }}</td>
                <td><strong>{{ $ev->title }}</strong></td>
                <td>{{ $ev->memo ?: '-' }}</td>
                <td style="white-space: nowrap;">
                    <a href="{{ route('family-events.edit', $ev) }}" class="btn btn-secondary btn-sm">編集</a>

                    <form
                        method="POST"
                        action="{{ route('family-events.destroy', $ev) }}"
                        onsubmit="return confirm('この家族イベントを削除しますか？');"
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
                <td colspan="4" class="muted" style="text-align: center; padding: 20px;">
                    登録されている家族イベントはありません。
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
</body>
</html>