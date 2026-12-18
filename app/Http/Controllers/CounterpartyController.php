<?php

namespace App\Http\Controllers;

use App\Models\Counterparty;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CounterpartyController extends Controller
{
    private const ALLOWED_PER_PAGE = [20, 50, 100];

    /**
     * ログインユーザーの付き合い先一覧を表示する
     */
    public function index(Request $request): View
    {
        $userId = (int) Auth::id();
        $keyword = trim((string) $request->input('q', ''));
        $sort = (string) $request->input('sort', 'kana_asc');
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = 20;
        }

        $query = Counterparty::query()
            ->where('user_id', $userId)
            ->with([
                'user',
                'relations.relatedCounterparty',
            ])
            ->withCount('transactions');

        if ($keyword !== '') {
            $query->where(function (Builder $sub) use ($keyword) {
                $like = '%' . $keyword . '%';

                $sub->where('name', 'like', $like)
                    ->orWhere('name_kana', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('relationship', 'like', $like)
                    ->orWhere('prefecture', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('district', 'like', $like)
                    ->orWhere('street_address', 'like', $like)
                    ->orWhere('phone1', 'like', $like)
                    ->orWhere('phone2', 'like', $like)
                    ->orWhere('phone3', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('memo', 'like', $like)
                    ->orWhereHas('relations.relatedCounterparty', function (Builder $relQuery) use ($like) {
                        $relQuery->where('name', 'like', $like)
                            ->orWhere('name_kana', 'like', $like);
                    });
            });
        }

        match ($sort) {
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            'newest'   => $query->orderByDesc('id'),
            'updated'  => $query->orderByDesc('updated_at')->orderByDesc('id'),
            default    => $query->orderByRaw("CASE WHEN name_kana IS NULL OR name_kana = '' THEN 1 ELSE 0 END")
                              ->orderBy('name_kana')
                              ->orderBy('name')
                              ->orderBy('id'),
        };

        $counterparties = $query->paginate($perPage)->withQueryString();

        // 直前に表示していた一覧条件・ページ番号を保存（更新後の復帰用）
        $request->session()->put('counterparties.index_state', [
            'q'        => $keyword !== '' ? $keyword : null,
            'sort'     => $sort !== 'kana_asc' ? $sort : null,
            'per_page' => $perPage !== 20 ? $perPage : null,
            'page'     => $counterparties->currentPage() > 1 ? $counterparties->currentPage() : null,
        ]);
        
        return view('counterparties.index', [
            'counterparties' => $counterparties,
            'keyword'        => $keyword,
            'sort'           => $sort,
            'perPage'        => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
    }

    /**
     * 付き合い先の新規登録画面を表示する
     */
    public function create(): View
    {
        $userId = (int) Auth::id();
        $selectableCounterparties = Counterparty::query()
            ->where('user_id', $userId)
            ->orderByRaw("CASE WHEN name_kana IS NULL OR name_kana = '' THEN 1 ELSE 0 END")
            ->orderBy('name_kana')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('counterparties.form', [
            'counterparty'             => new Counterparty(),
            'isEdit'                   => false,
            'selectableCounterparties' => $selectableCounterparties,
        ]);
    }

    /**
     * 付き合い先および関連相手先をログインユーザー配下に新規登録する
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();
        $validated = $this->validateCounterparty($request, $userId);

        DB::transaction(function () use ($validated, $userId) {
            $counterparty = Counterparty::create([
                'user_id'        => $userId,
                'name'           => $validated['name'],
                'name_kana'      => $validated['name_kana'] ?? null,
                'category'       => $validated['category'] ?? null,
                'relationship'   => $validated['relationship'] ?? null,
                'postal_code'    => $this->normalizePostalCode($validated['postal_code'] ?? null),
                'prefecture'     => $validated['prefecture'] ?? null,
                'city'           => $validated['city'] ?? null,
                'district'       => $validated['district'] ?? null,
                'street_address' => $validated['street_address'] ?? null,
                'phone1'         => $validated['phone1'] ?? null,
                'phone2'         => $validated['phone2'] ?? null,
                'phone3'         => $validated['phone3'] ?? null,
                'email'          => $validated['email'] ?? null,
                'memo'           => $validated['memo'] ?? null,
            ]);

            $this->syncCounterpartyRelations($counterparty, $validated['relations'] ?? []);
        });

        return redirect()->route('counterparties.index')->with('status', '付き合い先を登録しました。');
    }

    /**
     * 付き合い先の編集画面を表示する
     */
    public function edit(Counterparty $counterparty): View
    {
        $this->authorizeOwner($counterparty);
        $counterparty->load('relations');

        $selectableCounterparties = Counterparty::query()
            ->where('user_id', (int) Auth::id())
            ->where('id', '!=', $counterparty->id)
            ->orderByRaw("CASE WHEN name_kana IS NULL OR name_kana = '' THEN 1 ELSE 0 END")
            ->orderBy('name_kana')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('counterparties.form', [
            'counterparty'             => $counterparty,
            'isEdit'                   => true,
            'selectableCounterparties' => $selectableCounterparties,
        ]);
    }

    /**
     * 付き合い先および関連相手先を更新する
     */
    public function update(Request $request, Counterparty $counterparty): RedirectResponse
    {
        $this->authorizeOwner($counterparty);
        $userId = (int) Auth::id();
        $validated = $this->validateCounterparty($request, $userId, $counterparty->id);

        DB::transaction(function () use ($validated, $counterparty) {
            $counterparty->update([
                'name'           => $validated['name'],
                'name_kana'      => $validated['name_kana'] ?? null,
                'category'       => $validated['category'] ?? null,
                'relationship'   => $validated['relationship'] ?? null,
                'postal_code'    => $this->normalizePostalCode($validated['postal_code'] ?? null),
                'prefecture'     => $validated['prefecture'] ?? null,
                'city'           => $validated['city'] ?? null,
                'district'       => $validated['district'] ?? null,
                'street_address' => $validated['street_address'] ?? null,
                'phone1'         => $validated['phone1'] ?? null,
                'phone2'         => $validated['phone2'] ?? null,
                'phone3'         => $validated['phone3'] ?? null,
                'email'          => $validated['email'] ?? null,
                'memo'           => $validated['memo'] ?? null,
            ]);

            $this->syncCounterpartyRelations($counterparty, $validated['relations'] ?? []);
        });

        $savedState = array_filter(
            $request->session()->get('counterparties.index_state', []),
            fn ($v) => !is_null($v) && $v !== ''
        );

        return redirect()
            ->route('home', $savedState)
            ->with('status', '付き合い先を更新しました。');
    }

    /**
     * ログインユーザーが所有者か検証する
     */
    private function authorizeOwner(Counterparty $counterparty): void
    {
        if ((int) $counterparty->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }

    private function validateCounterparty(Request $request, int $userId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'                          => ['required', 'string', 'max:100'],
            'name_kana'                     => ['nullable', 'string', 'max:100'],
            'category'                      => ['nullable', 'string', 'max:50'],
            'relationship'                  => ['nullable', 'string', 'max:50'],
            'postal_code'                   => ['nullable', 'string', 'max:20'],
            'prefecture'                    => ['nullable', 'string', 'max:20'],
            'city'                          => ['nullable', 'string', 'max:50'],
            'district'                      => ['nullable', 'string', 'max:100'],
            'street_address'                => ['nullable', 'string', 'max:100'],
            'phone1'                        => ['nullable', 'string', 'max:50'],
            'phone2'                        => ['nullable', 'string', 'max:50'],
            'phone3'                        => ['nullable', 'string', 'max:50'],
            'email'                         => ['nullable', 'email', 'max:255'],
            'memo'                          => ['nullable', 'string'],
            'relations'                     => ['nullable', 'array'],
            'relations.*.related_counterparty_id' => [
                'nullable',
                Rule::exists('counterparties', 'id')->where(function ($q) use ($userId, $ignoreId) {
                    $q->where('user_id', $userId);
                    if ($ignoreId !== null) {
                        $q->where('id', '!=', $ignoreId);
                    }
                }),
            ],
            'relations.*.relation_type' => ['nullable', 'string', 'max:50'],
            'relations.*.note'          => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function syncCounterpartyRelations(Counterparty $counterparty, array $relationsInput): void
    {
        $counterparty->relations()->delete();

        $seenIds = [];
        foreach ($relationsInput as $row) {
            $relatedId = (int) ($row['related_counterparty_id'] ?? 0);
            if ($relatedId <= 0 || $relatedId === (int) $counterparty->id || isset($seenIds[$relatedId])) {
                continue;
            }
            $seenIds[$relatedId] = true;

            $counterparty->relations()->create([
                'related_counterparty_id' => $relatedId,
                'relation_type'         => trim((string) ($row['relation_type'] ?? '')) ?: null,
                'note'                  => trim((string) ($row['note'] ?? '')) ?: null,
            ]);
        }
    }

    private function normalizePostalCode(?string $postalCode): ?string
    {
        if ($postalCode === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $postalCode);

        return $digits !== '' ? $digits : null;
    }
}