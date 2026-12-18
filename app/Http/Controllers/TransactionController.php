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
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    /**
     * ログインユーザーのやり取り履歴一覧・登録・編集画面を表示する
     */
    public function index(Request $request): View
    {
        $userId = (int) Auth::id();
        $selectedCounterpartyId = $request->input('counterparty_id');
        $keyword = trim((string) $request->input('q', ''));
        $directionFilter = (string) $request->input('direction', '');
        $editingTransactionId = $request->input('edit_id');

        $counterparties = Counterparty::query()
            ->where('user_id', $userId)
            ->orderByRaw("CASE WHEN name_kana IS NULL OR name_kana = '' THEN 1 ELSE 0 END")
            ->orderBy('name_kana')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $familyEvents = FamilyEvent::query()
            ->where('user_id', $userId)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        $query = Transaction::query()
            ->whereHas('counterparty', function (Builder $cpQuery) use ($userId) {
                $cpQuery->where('user_id', $userId);
            })
            ->with(['counterparty', 'familyEvent'])
            ->orderByDesc('transaction_date')
            ->orderByRaw("CASE WHEN item IS NULL OR item = '' THEN 1 ELSE 0 END")
            ->orderBy('item')
            ->orderByDesc('id');

        if (!empty($selectedCounterpartyId)) {
            $query->where('counterparty_id', (int) $selectedCounterpartyId);
        }

        if ($directionFilter !== '') {
            $query->where('direction', $directionFilter);
        }

        if ($keyword !== '') {
            $query->where(function (Builder $sub) use ($keyword) {
                $like = '%' . $keyword . '%';

                $sub->where('occasion', 'like', $like)
                    ->orWhere('item', 'like', $like)
                    ->orWhere('memo', 'like', $like)
                    ->orWhereHas('counterparty', function (Builder $cpQuery) use ($like) {
                        $cpQuery->where('name', 'like', $like)
                            ->orWhere('name_kana', 'like', $like);
                    });
            });
        }

        $transactions = $query->paginate(30)->withQueryString();

        $editingTransaction = null;
        if (!empty($editingTransactionId)) {
            $editingTransaction = Transaction::query()
                ->whereHas('counterparty', function (Builder $cpQuery) use ($userId) {
                    $cpQuery->where('user_id', $userId);
                })
                ->with(['counterparty', 'familyEvent'])
                ->find($editingTransactionId);
        }

        return view('transactions.index', [
            'transactions'           => $transactions,
            'counterparties'         => $counterparties,
            'familyEvents'           => $familyEvents,
            'selectedCounterpartyId' => $selectedCounterpartyId ? (int) $selectedCounterpartyId : null,
            'keyword'                => $keyword,
            'directionFilter'        => $directionFilter,
            'defaultDate'            => now()->format('Y-m-d'),
            'editingTransaction'     => $editingTransaction,
        ]);
    }

    /**
     * ログインユーザーの相手先に対してやり取り履歴を新規登録する
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        $validated = $request->validate([
            'counterparty_id'  => [
                'required',
                Rule::exists('counterparties', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'family_event_id'  => [
                'nullable',
                Rule::exists('family_events', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'transaction_date' => ['required', 'date'],
            'direction'        => ['required', 'string', 'max:20'],
            'occasion'         => ['nullable', 'string', 'max:100'],
            'amount'           => ['nullable', 'integer'],
            'item'             => ['nullable', 'string', 'max:255'],
            'memo'             => ['nullable', 'string', 'max:1000'],
        ]);

        Transaction::create([
            'counterparty_id'  => (int) $validated['counterparty_id'],
            'family_event_id'  => !empty($validated['family_event_id']) ? (int) $validated['family_event_id'] : null,
            'transaction_date' => $validated['transaction_date'],
            'direction'        => $validated['direction'],
            'occasion'         => $validated['occasion'] ?? null,
            'amount'           => $validated['amount'] ?? null,
            'item'             => $validated['item'] ?? null,
            'memo'             => $validated['memo'] ?? null,
        ]);

        return redirect()
            ->route('transactions.index', ['counterparty_id' => $validated['counterparty_id']])
            ->with('status', 'やり取り履歴を登録しました。');
    }

    /**
     * ログインユーザーのやり取り履歴を更新する（相手先は変更不可）
     */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $userId = (int) Auth::id();

        $transaction->loadMissing('counterparty');
        if ((int) ($transaction->counterparty?->user_id) !== $userId) {
            abort(403);
        }

        $validated = $request->validate([
            'family_event_id'  => [
                'nullable',
                Rule::exists('family_events', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'transaction_date' => ['required', 'date'],
            'direction'        => ['required', 'string', 'max:20'],
            'occasion'         => ['nullable', 'string', 'max:100'],
            'amount'           => ['nullable', 'integer'],
            'item'             => ['nullable', 'string', 'max:255'],
            'memo'             => ['nullable', 'string', 'max:1000'],
        ]);

        $transaction->update([
            // counterparty_id は意図的に更新しない（相手先変更不可）
            'family_event_id'  => !empty($validated['family_event_id']) ? (int) $validated['family_event_id'] : null,
            'transaction_date' => $validated['transaction_date'],
            'direction'        => $validated['direction'],
            'occasion'         => $validated['occasion'] ?? null,
            'amount'           => $validated['amount'] ?? null,
            'item'             => $validated['item'] ?? null,
            'memo'             => $validated['memo'] ?? null,
        ]);

        return redirect()
            ->route('transactions.index', ['counterparty_id' => $transaction->counterparty_id])
            ->with('status', 'やり取り履歴を更新しました。');
    }

    /**
     * ログインユーザーのやり取り履歴を削除する
     */
    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->loadMissing('counterparty');
        if ((int) ($transaction->counterparty?->user_id) !== (int) Auth::id()) {
            abort(403);
        }

        $counterpartyId = $transaction->counterparty_id;
        $transaction->delete();

        return redirect()
            ->route('transactions.index', ['counterparty_id' => $counterpartyId])
            ->with('status', 'やり取り履歴を削除しました。');
    }
}
