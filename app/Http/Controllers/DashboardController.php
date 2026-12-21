<?php

namespace App\Http\Controllers;

use App\Models\Counterparty;
use App\Models\FamilyEvent;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View
    {
        $userId = (int) Auth::id();

        $familyEvents = FamilyEvent::query()
            ->where('user_id', $userId)
            ->orderBy('event_date')
            ->orderBy('id')
            ->get();

        $counterpartyCount = Counterparty::query()
            ->where('user_id', $userId)
            ->count();

        return view('dashboard', [
            'familyEvents'     => $familyEvents,
            'counterpartyCount' => $counterpartyCount,
        ]);
    }

/**
     * 選択された家族イベントに紐付くお付き合い一覧（印刷・PDF保存用）を表示する
     */
    public function exportList(Request $request): View|RedirectResponse
    {
        $userId = (int) Auth::id();

        $eventIds = collect((array) $request->input('event_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($eventIds->isEmpty()) {
            return redirect()
                ->route('dashboard')
                ->with('error', '一覧作成する家族イベントを1つ以上選択してください。');
        }

        // ログインユーザー自身のイベントのみ取得
        $selectedEvents = FamilyEvent::query()
            ->where('user_id', $userId)
            ->whereIn('id', $eventIds)
            ->orderBy('event_date')
            ->orderBy('id')
            ->get();

        if ($selectedEvents->isEmpty()) {
            return redirect()
                ->route('dashboard')
                ->with('error', '有効な家族イベントが見つかりませんでした。');
        }

        $validEventIds = $selectedEvents->pluck('id')->all();

        // 該当イベントのやり取り履歴を取得
        $transactions = Transaction::query()
            ->whereIn('family_event_id', $validEventIds)
            ->whereHas('counterparty', function (Builder $q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with(['counterparty', 'familyEvent'])
            ->get();

        // 関係の分類ルール（1.親族・2.近所・3.職場・4.その他）
        $groupOrder = [
            '親族'   => '1. 親族',
            '近所'   => '2. 近所',
            '職場'   => '3. 職場',
            'その他' => '4. その他',
        ];

        $grouped = [
            '親族'   => collect(),
            '近所'   => collect(),
            '職場'   => collect(),
            'その他' => collect(),
        ];

        foreach ($transactions as $tx) {
            $category = trim((string) ($tx->counterparty?->category ?? ''));
            $key = match (true) {
                str_contains($category, '親族') || str_contains($category, '親戚') => '親族',
                str_contains($category, '近所') || str_contains($category, '隣組') => '近所',
                str_contains($category, '職場') || str_contains($category, '会社') || str_contains($category, '仕事') => '職場',
                default => 'その他',
            };
            $grouped[$key]->push($tx);
        }

        // 各グループ内をアイウエオ順（name_kana → name → イベント日付 → イベント名 → id）でソート
        foreach ($grouped as $key => $items) {
            $grouped[$key] = $items->sort(function (Transaction $a, Transaction $b): int {
                $kanaA = trim((string) ($a->counterparty?->name_kana ?? ''));
                $kanaB = trim((string) ($b->counterparty?->name_kana ?? ''));
                $nameA = trim((string) ($a->counterparty?->name ?? ''));
                $nameB = trim((string) ($b->counterparty?->name ?? ''));

                // フリガナが空のものは後ろへ
                $emptyA = $kanaA === '' ? 1 : 0;
                $emptyB = $kanaB === '' ? 1 : 0;
                if ($emptyA !== $emptyB) {
                    return $emptyA <=> $emptyB;
                }

                // カナ比較（濁点・半濁点やひらがな・カタカナを揃える）
                $cmpKana = strcmp(mb_convert_kana($kanaA, 'KVc'), mb_convert_kana($kanaB, 'KVc'));
                if ($cmpKana !== 0) {
                    return $cmpKana;
                }

                $cmpName = strcmp($nameA, $nameB);
                if ($cmpName !== 0) {
                    return $cmpName;
                }

                $dateA = (string) ($a->familyEvent?->event_date ?? '');
                $dateB = (string) ($b->familyEvent?->event_date ?? '');
                if ($dateA !== $dateB) {
                    return strcmp($dateA, $dateB);
                }

                $evA = (string) ($a->familyEvent?->title ?? '');
                $evB = (string) ($b->familyEvent?->title ?? '');
                if ($evA !== $evB) {
                    return strcmp($evA, $evB);
                }

                return $a->id <=> $b->id;
            })->values();
        }

        return view('dashboard.export-list', [
            'selectedEvents' => $selectedEvents,
            'groupOrder'     => $groupOrder,
            'grouped'        => $grouped,
            'totalCount'     => $transactions->count(),
        ]);
    }
}