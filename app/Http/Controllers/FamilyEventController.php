<?php

namespace App\Http\Controllers;

use App\Models\FamilyEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FamilyEventController extends Controller
{
    /**
     * プロフィール画面（ユーザー名＋自分の family_events 一覧）を表示
     */
    public function profile(): View
    {
        $user = Auth::user();

        $familyEvents = FamilyEvent::query()
            ->where('user_id', (int) $user->id)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        return view('profile', [
            'user'         => $user,
            'familyEvents' => $familyEvents,
        ]);
    }

    /**
     * 家族イベント一覧（必要なら流用）
     */
    public function index(): View
    {
        return $this->profile();
    }

    /**
     * 新規登録画面
     */
    public function create(): View
    {
        return view('family-events.form', [
            'event'  => new FamilyEvent(),
            'isEdit' => false,
        ]);
    }

    /**
     * 新規登録処理
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_date' => ['required', 'date'],
            'event_type' => ['required', 'string', 'max:50'],
            'title'      => ['required', 'string', 'max:100'],
            'memo'       => ['nullable', 'string', 'max:1000'],
        ]);

        FamilyEvent::create([
            'user_id'    => (int) Auth::id(),
            'event_date' => $validated['event_date'],
            'event_type' => $validated['event_type'],
            'title'      => $validated['title'],
            'memo'       => $validated['memo'] ?? null,
        ]);

        return redirect()
            ->route('profile')
            ->with('status', '家族イベントを登録しました。');
    }

    /**
     * 編集画面
     */
    public function edit(FamilyEvent $familyEvent): View
    {
        $this->authorizeOwner($familyEvent);

        return view('family-events.form', [
            'event'  => $familyEvent,
            'isEdit' => true,
        ]);
    }

    /**
     * 更新処理
     */
    public function update(Request $request, FamilyEvent $familyEvent): RedirectResponse
    {
        $this->authorizeOwner($familyEvent);

        $validated = $request->validate([
            'event_date' => ['required', 'date'],
            'event_type' => ['required', 'string', 'max:50'],
            'title'      => ['required', 'string', 'max:100'],
            'memo'       => ['nullable', 'string', 'max:1000'],
        ]);

        $familyEvent->update([
            'event_date' => $validated['event_date'],
            'event_type' => $validated['event_type'],
            'title'      => $validated['title'],
            'memo'       => $validated['memo'] ?? null,
        ]);

        return redirect()
            ->route('profile')
            ->with('status', '家族イベントを更新しました。');
    }

    /**
     * 削除処理
     */
    public function destroy(FamilyEvent $familyEvent): RedirectResponse
    {
        $this->authorizeOwner($familyEvent);

        $familyEvent->delete();

        return redirect()
            ->route('profile')
            ->with('status', '家族イベントを削除しました。');
    }

    private function authorizeOwner(FamilyEvent $familyEvent): void
    {
        if ((int) $familyEvent->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }
}