<?php

namespace App\Http\Controllers;

use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin()) {
            return redirect()->route($user->homeRouteName());
        }

        return view('dashboard', [
            'nombreTicketsTotal' => Ticket::query()->count(),
            'nombreTicketsAujourdhui' => Ticket::query()->today()->count(),
            'nombreTicketsEnAttente' => Ticket::query()->today()->where('status', Ticket::STATUS_EN_ATTENTE)->count(),
            'nombreTicketsEnCours' => Ticket::query()->today()->whereIn('status', [
                Ticket::STATUS_APPELE,
                Ticket::STATUS_EN_COURS,
            ])->count(),
            'nombreTicketsTraites' => Ticket::query()->today()->where('status', Ticket::STATUS_TRAITE)->count(),
            'nombreAgents' => User::query()->where('role', User::ROLE_AGENT)->count(),
            'nombreCaisses' => User::query()->where('role', User::ROLE_CAISSE)->count(),
            'nombreTicketsTraitesTotal' => Ticket::query()->where('status', Ticket::STATUS_TRAITE)->count(),
            'nombreServices' => Service::query()->count(),
            'agentsPerformants' => $this->agentsPerformants(),
            'ticketsParService' => $this->ticketsParService(),
            'ticketsParPrestation' => $this->ticketsParPrestation(),
            'tempsMoyenAttente' => $this->averageMinutes(
                Ticket::query()->today()->whereNotNull('called_at')->get(),
                'created_at',
                'called_at'
            ),
            'tempsMoyenTraitement' => $this->averageMinutes(
                Ticket::query()->today()->where('status', Ticket::STATUS_TRAITE)->whereNotNull('started_at')->whereNotNull('finished_at')->get(),
                'started_at',
                'finished_at'
            ),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Ticket>  $tickets
     */
    private function averageMinutes($tickets, string $from, string $to): float
    {
        if ($tickets->isEmpty()) {
            return 0;
        }

        return round((float) $tickets->avg(fn (Ticket $ticket) => $ticket->{$from}->diffInMinutes($ticket->{$to})), 1);
    }

    /**
     * @return Collection<int, array{label: string, total: int}>
     */
    private function agentsPerformants(): Collection
    {
        $totaux = Ticket::query()
            ->selectRaw('called_by_user_id, count(*) as total')
            ->where('status', Ticket::STATUS_TRAITE)
            ->whereNotNull('called_by_user_id')
            ->groupBy('called_by_user_id')
            ->pluck('total', 'called_by_user_id');

        return User::query()
            ->whereIn('role', [User::ROLE_AGENT, User::ROLE_CAISSE])
            ->orderBy('name')
            ->orderBy('prenom')
            ->get()
            ->map(fn (User $user) => [
                'label' => $user->full_name,
                'total' => (int) ($totaux[$user->id] ?? 0),
            ])
            ->filter(fn (array $row) => $row['total'] > 0)
            ->sortByDesc('total')
            ->values()
            ->take(8);
    }

    /**
     * @return Collection<int, array{label: string, total: int}>
     */
    private function ticketsParService(): Collection
    {
        return Service::query()
            ->withCount('tickets')
            ->ordered()
            ->get()
            ->map(fn (Service $service) => [
                'label' => $service->name,
                'total' => (int) $service->tickets_count,
            ])
            ->values();
    }

    /**
     * @return Collection<int, array{label: string, total: int}>
     */
    private function ticketsParPrestation(): Collection
    {
        return Prestation::query()
            ->withCount('tickets')
            ->ordered()
            ->get()
            ->map(fn (Prestation $prestation) => [
                'label' => $prestation->name,
                'total' => (int) $prestation->tickets_count,
            ])
            ->sortByDesc('total')
            ->values()
            ->take(8);
    }
}
