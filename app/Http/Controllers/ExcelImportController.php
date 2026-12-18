<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use App\Models\Counterparty;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class ExcelImportController extends Controller
{
    /**
     * Excelインポート画面を表示する
     *
     * 引数: なし
     * 戻り値: View
     */
    public function create(): View
    {
        return view('import.excel', [
            'defaultYear' => (int) now()->format('Y'),
        ]);
    }

    /**
     * JavaScriptで解析された行データから Counterparty と Transaction を登録する
     *
     * 引数: Request $request
     * 戻り値: JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'base_year'        => ['required', 'integer', 'min:1900', 'max:2100'],
            'rows'             => ['required', 'array'],
            'rows.*.col_b'     => ['nullable', 'string'],
            'rows.*.col_c'     => ['nullable', 'string'],
            'rows.*.col_d'     => ['nullable', 'string'],
            'rows.*.col_e'     => ['nullable', 'string'],
            'rows.*.col_f'     => ['nullable', 'string'],
            'rows.*.col_g'     => ['nullable', 'string'],
            'rows.*.col_h'     => ['nullable', 'string'],
        ]);

        $baseYear = (int) $validated['base_year'];
        $rows = $validated['rows'];

        $counterpartyCount = 0;
        $transactionCount = 0;

        DB::transaction(function () use (
            $rows,
            $baseYear,
            &$counterpartyCount,
            &$transactionCount
        ) {
            $userId = (int) Auth::id();

            /** @var Counterparty|null $currentCounterparty */
            $currentCounterparty = null;

            foreach ($rows as $row) {
                $colB = trim((string) ($row['col_b'] ?? ''));   // 日付		
                $colC = $this->normalizeFullwidthSpaces((string) ($row['col_c'] ?? ''));   // お名前
                $colD = trim((string) ($row['col_d'] ?? ''));   // 関係性
                $colE = trim((string) ($row['col_e'] ?? ''));   // お通夜金額
                $colF = trim((string) ($row['col_f'] ?? ''));   // お通夜物品
                $colG = trim((string) ($row['col_g'] ?? ''));   // 葬儀金額
                $colH = trim((string) ($row['col_h'] ?? ''));   // お斎

                if (
                    $colC === '' 
                ) {
                    continue;
                }

                $parenItem = $this->extractParentheses($colC);
                $hasParentheses = $parenItem !== null;

                // C列に () が含まれない場合は新規 Counterparty を作成
                if (!$hasParentheses && $colC !== '') {
                    $currentCounterparty = Counterparty::create([
                        'user_id'        => $userId,
                        'name'           => $colC,
                        'name_kana'      => null,
                        'category'       => $colD !== '' ? $colD : null,
                        'postal_code'    => null,
                        'prefecture'     => null,
                        'city'           => null,
                        'district'       => null,
                        'street_address' => null,
                        'phone1'         => null,
                        'phone2'         => null,
                        'phone3'         => null,
                        'memo'           => null,
                    ]);
                    $counterpartyCount++;
                }

                if (!$currentCounterparty) {
                    continue;
                }

                // B列の日付を優先し、空欄の場合のみ規定日（12/2, G列は12/3）を使用
                $customDate = $this->parseMonthDay($colB, $baseYear);
                $dateFor1202 = $customDate ?? $this->buildDate($baseYear, 12, 2);
                $dateFor1203 = $customDate ?? $this->buildDate($baseYear, 12, 3);

                // 1) C列に () がある場合 -> 受領(1), お供え, item=()内の文字
                if ($hasParentheses) {
                    Transaction::create([
                        'counterparty_id'  => $currentCounterparty->id,
                        'transaction_date' => $dateFor1202,
                        'direction'        => '1',
                        'occasion'         => 'お供え',
                        'amount'           => ($colG ? $colG:0),
                        'item'             => $parenItem !== '' ? $parenItem : null,
                        'memo'             => null,
                    ]);
                    $transactionCount++;
                }

                // 2) E列(お通夜金額)に数字が入っていれば -> 受領(1), 通夜 香料, amount=E列の金額
                $amountE = $this->parseNumber($colE);
                if ($amountE !== null) {
                    Transaction::create([
                        'counterparty_id'  => $currentCounterparty->id,
                        'transaction_date' => $dateFor1202,
                        'direction'        => '1',
                        'occasion'         => '通夜 香料',
                        'amount'           => $amountE,
                        'item'             => $colF,
                        'memo'             => null,
                    ]);
                    $transactionCount++;
                }

                // 3) F列(お通夜物品)が空欄でなく、お通夜金額が無い場合 -> 受領(1), お供え, item=F列の文字
                if (($amountE === null) && ($colF !== '')) {
                    Transaction::create([
                        'counterparty_id'  => $currentCounterparty->id,
                        'transaction_date' => $dateFor1202,
                        'direction'        => '1',
                        'occasion'         => 'お供え',
                        'amount'           => null,
                        'item'             => $colF,
                        'memo'             => null,
                    ]);
                    $transactionCount++;
                }

                // 4) G列(葬儀金額)が空欄でない場合 -> 香典, amount=G列の数字, H列が1なら memo='お斎'
                if ((!$hasParentheses) && ($colG !== '')) {
                    $amountG = $this->parseNumber($colG);
                    $memoH = ($this->normalizeDigits($colH) === '1') ? 'お斎' : null;

                    Transaction::create([
                        'counterparty_id'  => $currentCounterparty->id,
                        'transaction_date' => $dateFor1203,
                        'direction'        => '1',
                        'occasion'         => '香典',
                        'amount'           => $amountG,
                        'item'             => null,
                        'memo'             => $memoH,
                    ]);
                    $transactionCount++;
                }
            }
        });

        return response()->json([
            'ok'                 => true,
            'message'            => "Excel取込が完了しました（付き合い先: {$counterpartyCount}件 / やり取り: {$transactionCount}件）。",
            'counterparty_count' => $counterpartyCount,
            'transaction_count'  => $transactionCount,
        ]);
    }

    /**
     * 半角・全角スペースや連続空白を全角スペース（ ）1つに揃える
     *
     * 引数: string $text
     * 戻り値: string
     */
    private function normalizeFullwidthSpaces(string $text): string
    {
        $replaced = preg_replace('/[\s ]+/u', ' ', trim($text));

        return $replaced ?? trim($text);
    }

    /**
     * 文字列内の () または （） 内の文字を抽出する
     *
     * 引数: string $text
     * 戻り値: ?string
     */
    private function extractParentheses(string $text): ?string
    {
        if (preg_match('/[（(]([^（）()]*)[）)]/u', $text, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * B列の日付文字列（例: "12月 01日", "12/2", "2026-12-01"）から YYYY-MM-DD を生成する
     *
     * 引数: string $raw, int $baseYear
     * 戻り値: ?string
     */
    private function parseMonthDay(string $raw, int $baseYear): ?string
    {
        if ($raw === '') {
            return null;
        }

        $normalized = mb_convert_kana($raw, 'n', 'UTF-8');

        // 「12月 01日」「12月1日」形式
        if (preg_match('/(\d{1,2})\s*月\s*(\d{1,2})\s*日?/u', $normalized, $m) === 1) {
            $month = (int) $m[1];
            $day = (int) $m[2];
            if (checkdate($month, $day, $baseYear)) {
                return $this->buildDate($baseYear, $month, $day);
            }
        }

        // 「12/2」「12-02」形式
        if (preg_match('/(\d{1,2})[\/\-](\d{1,2})/', $normalized, $m) === 1) {
            $month = (int) $m[1];
            $day = (int) $m[2];
            if (checkdate($month, $day, $baseYear)) {
                return $this->buildDate($baseYear, $month, $day);
            }
        }

        return null;
    }

    /**
     * 数字文字列を整数に変換する
     *
     * 引数: string $raw
     * 戻り値: ?int
     */
    private function parseNumber(string $raw): ?int
    {
        $normalized = mb_convert_kana($raw, 'n', 'UTF-8');
        $cleaned = preg_replace('/[,、\s 円]+/u', '', $normalized);

        if ($cleaned === '' || !preg_match('/^-?\d+$/', $cleaned)) {
            return null;
        }

        return (int) $cleaned;
    }

    /**
     * 全角数字を半角へ変換する
     *
     * 引数: string $raw
     * 戻り値: string
     */
    private function normalizeDigits(string $raw): string
    {
        return trim(mb_convert_kana($raw, 'n', 'UTF-8'));
    }

    /**
     * 年・月・日から日付文字列を生成する
     *
     * 引数: int $year, int $month, int $day
     * 戻り値: string
     */
    private function buildDate(int $year, int $month, int $day): string
    {
        return CarbonImmutable::create($year, $month, $day)->format('Y-m-d');
    }
}