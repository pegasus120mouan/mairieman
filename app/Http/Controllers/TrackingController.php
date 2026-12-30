<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function form(): View
    {
        return view('suivi.form');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:100'],
        ]);

        $token = trim($validated['token']);
        $ticket = Ticket::query()->where('public_token', $token)->first();

        if ($ticket === null) {
            return back()->withErrors(['token' => 'Aucun ticket ne correspond à ce code de suivi.']);
        }

        return redirect()->route('suivi.show', $ticket->public_token);
    }

    public function show(string $token, TicketPresenter $presenter): View
    {
        $ticket = Ticket::query()
            ->where('public_token', $token)
            ->firstOrFail();

        return view('suivi.show', [
            'ticket' => $presenter->toArray($ticket),
        ]);
    }
}
