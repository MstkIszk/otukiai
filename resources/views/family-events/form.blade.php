<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isEdit ? '家族イベント編集' : '家族イベント登録' }} - お付き合いノート</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 640px;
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
            margin-bottom: 18px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
        }
        h1 {
            margin: 0;
            font-size: 1.25rem;
        }
        .field {
            margin-bottom: 14px;
        }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        input[type="text"],
        input[type="date"],
        textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 0.92rem;
        }
        textarea {
            min-height: 80px;
        }
        .error-box {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 14px;
            font-size: 0.88rem;
        }
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }
        .btn {
            padding: 8px 16px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-secondary {
            border-color: #94a3b8;
            background: #fff;
            color: #334155;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>{{ $isEdit ? '家族イベント編集' : '家族イベント登録' }}</h1>
        <a href="{{ route('profile') }}" class="btn btn-secondary">プロフィールへ戻る</a>
    </div>

    @if ($errors->any())
        <div class="error-box">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('family-events.update', $event) : route('family-events.store') }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="field">
            <label for="event_date">日付 *</label>
            <input
                type="date"
                id="event_date"
                name="event_date"
                value="{{ old('event_date', $isEdit && $event->event_date ? \Illuminate\Support\Carbon::parse($event->event_date)->format('Y-m-d') : now()->format('Y-m-d')) }}"
                required
            >
        </div>
        
        <div class="field">
            <label for="event_type">種別・区分 *</label>
            <input
                type="text"
                id="event_type"
                name="event_type"
                value="{{ old('event_type', $event->event_type) }}"
                placeholder="例: 命日、法事、記念日、祝い事"
                required
            >
        </div>

        <div class="field">
            <label for="title">イベント名 *</label>
            <input
                type="text"
                id="title"
                name="title"
                value="{{ old('title', $event->title) }}"
                placeholder="例: 三回忌、結婚記念日、長男入学"
                required
            >
        </div>

        <div class="field">
            <label for="memo">メモ</label>
            <textarea id="memo" name="memo">{{ old('memo', $event->memo) }}</textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn">{{ $isEdit ? '更新する' : '登録する' }}</button>
            <a href="{{ route('profile') }}" class="btn btn-secondary">キャンセル</a>
        </div>
    </form>
</div>
</body>
</html>