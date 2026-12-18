<?php

namespace App\Http\Controllers;

use App\Models\Counterparty;
use App\Models\FamilyEvent;
use Illuminate\Contracts\View\View;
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
}