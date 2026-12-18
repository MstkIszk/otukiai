<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Excelインポート - お付き合いノート</title>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Hiragino Kaku Gothic ProN", "Yu Gothic", sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f6f8;
            color: #222;
        }
        .container {
            max-width: 1020px;
            margin: 0 auto;
            background: #fff;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin: 0 0 16px;
            font-size: 1.35rem;
        }
        .field {
            margin-bottom: 16px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.92rem;
        }
        input[type="file"],
        input[type="number"] {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #fff;
            font-size: 0.95rem;
        }
        .btn {
            padding: 8px 16px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-secondary {
            border-color: #94a3b8;
            background: #fff;
            color: #334155;
        }
        .status-box {
            margin-top: 14px;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 0.9rem;
            display: none;
        }
        .status-ok {
            display: block;
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }
        .status-err {
            display: block;
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            font-size: 0.85rem;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background: #f1f5f9;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Excelから一括登録（JavaScript読込・先頭タブ3行目以降）</h1>

    <div class="field">
        <label for="excel_file">Excelファイルを選択（.xlsx / .xls / .csv）</label>
        <input type="file" id="excel_file" accept=".xlsx,.xls,.csv">
    </div>

    <div class="field">
        <label for="base_year">対象年（B列が空欄の場合の 12/2・12/3 に付与する年）</label>
        <input type="number" id="base_year" value="{{ $defaultYear }}" min="1900" max="2100">
    </div>

    <div style="display: flex; gap: 10px;">
        <button type="button" id="submit-btn" class="btn" disabled>DBへ登録する</button>
        <a href="{{ route('home') }}" class="btn btn-secondary">一覧へ戻る</a>
    </div>

    <div id="status-box" class="status-box"></div>

    <div id="preview-area"></div>
</div>

<script>
let parsedRows = [];

function normalizeFullwidthSpaces(str) {
    return String(str ?? '').trim().replace(/[\s\u3000]+/g, '\u3000');
}

function setStatus(message, isError = false) {
    const box = document.getElementById('status-box');
    box.textContent = message;
    box.className = 'status-box ' + (isError ? 'status-err' : 'status-ok');
}

function renderPreview(rows) {
    const area = document.getElementById('preview-area');
    if (rows.length === 0) {
        area.innerHTML = '';
        return;
    }

    const head = `
        <p style="margin-top:16px;font-size:0.9rem;color:#475569;">
            読込行数（3行目以降）：<strong>${rows.length}</strong> 行
        </p>
        <table>
            <thead>
                <tr>
                    <th>行</th>
                    <th>B列（日付）</th>
                    <th>C列（お名前）</th>
                    <th>D列</th>
                    <th>E列</th>
                    <th>F列</th>
                    <th>G列</th>
                    <th>H列</th>
                </tr>
            </thead>
            <tbody>
    `;

    const body = rows.slice(0, 50).map((r, idx) => `
        <tr>
            <td>${idx + 3}</td>
            <td>${escapeHtml(r.col_b)}</td>
            <td>${escapeHtml(r.col_c)}</td>
            <td>${escapeHtml(r.col_d)}</td>
            <td>${escapeHtml(r.col_e)}</td>
            <td>${escapeHtml(r.col_f)}</td>
            <td>${escapeHtml(r.col_g)}</td>
            <td>${escapeHtml(r.col_h)}</td>
        </tr>
    `).join('');

    area.innerHTML = head + body + '</tbody></table>';
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.getElementById('excel_file').addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    const submitBtn = document.getElementById('submit-btn');
    parsedRows = [];
    submitBtn.disabled = true;

    if (!file) {
        renderPreview([]);
        return;
    }

    try {
        const buffer = await file.arrayBuffer();
        const workbook = XLSX.read(buffer, { type: 'array' });
        const firstSheetName = workbook.SheetNames[0];
        const sheet = workbook.Sheets[firstSheetName];

        // 0-based で row >= 2 が Excel の 3 行目以降
        const matrix = XLSX.utils.sheet_to_json(sheet, {
            header: 1,
            raw: false,
            defval: '',
        });

        const rows = [];
        for (let r = 2; r < matrix.length; r++) {
            const cols = matrix[r] || [];
            const colB = String(cols[0] ?? '').trim();                 // B列: 
            const colC = normalizeFullwidthSpaces(cols[1] ?? '');      // C列: 
            const colD = String(cols[2] ?? '').trim();                 // D列: 
            const colE = String(cols[3] ?? '').trim();                 // E列: 
            const colF = String(cols[4] ?? '').trim();                 // F列: 
            const colG = String(cols[5] ?? '').trim();                 // G列: 
            const colH = String(cols[6] ?? '').trim();                 // H列: 

            if (!colB && !colC && !colD && !colE && !colF && !colG && !colH) {
                continue;
            }

            rows.push({
                col_b: colB,
                col_c: colC,
                col_d: colD,
                col_e: colE,
                col_f: colF,
                col_g: colG,
                col_h: colH,
            });
        }

        parsedRows = rows;
        renderPreview(parsedRows);
        submitBtn.disabled = parsedRows.length === 0;
        setStatus(`シート「${firstSheetName}」から ${parsedRows.length} 行を読み込みました。内容を確認して登録してください。`);
    } catch (err) {
        setStatus('Excelファイルの読み込みに失敗しました: ' + err.message, true);
    }
});

document.getElementById('submit-btn').addEventListener('click', async () => {
    const submitBtn = document.getElementById('submit-btn');
    const baseYear = Number(document.getElementById('base_year').value);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    submitBtn.disabled = true;
    try {
        const res = await fetch(@json(route('import.excel.store')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                base_year: baseYear,
                rows: parsedRows,
            }),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
            setStatus(data.message || '登録処理に失敗しました。', true);
            submitBtn.disabled = false;
            return;
        }

        setStatus(data.message);
    } catch (err) {
        setStatus('通信エラーが発生しました: ' + err.message, true);
        submitBtn.disabled = false;
    }
});
</script>
</body>
</html>