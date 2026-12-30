@extends('layout.main')

@section('title', auth()->user()?->isAgent() ? 'Mes tickets' : 'Poste '.$counter->name)

@section('content')
@php
  $fingerprint = implode(':', [
      $counter->is_open ? '1' : '0',
      $currentTicket?->id ?? '0',
      $currentTicket?->status ?? '',
      $currentTicket?->called_at?->timestamp ?? '0',
      $waitingTickets->count(),
      $todayTickets->max('id') ?? '0',
  ]);
@endphp
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y" id="caisse-desk" data-state-url="{{ route('caisse.state', $counter) }}" data-fingerprint="{{ $fingerprint }}">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1">{{ auth()->user()?->isAgent() ? 'Mes tickets' : $counter->name }}</h4>
        <p class="mb-0 text-body-secondary">{{ $counter->name }} · {{ $counter->service?->name }} · {{ $counter->code }}</p>
      </div>
      <div class="d-flex gap-2">
        @if(auth()->user()?->isAdmin())
          <a href="{{ route('caisse.index') }}" class="btn btn-outline-secondary">Tous les guichets</a>
        @endif
        @if($counter->is_open)
          <form method="POST" action="{{ route('caisse.close', $counter) }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Fermer le guichet</button>
          </form>
        @else
          <form method="POST" action="{{ route('caisse.open', $counter) }}">
            @csrf
            <button type="submit" class="btn btn-primary">Ouvrir le guichet</button>
          </form>
        @endif
      </div>
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @if (session('error'))
      <div class="alert alert-danger alert-dismissible fade show">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    <div class="row">
      <div class="col-lg-7 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h5 class="mb-0">Ticket en cours</h5>
              @if($counter->is_open)
                <span class="badge bg-label-success">Guichet ouvert</span>
              @else
                <span class="badge bg-label-secondary">Guichet fermé</span>
              @endif
            </div>

            @if($currentTicket)
              <div class="text-center py-4">
                <div class="display-4 text-primary fw-bold mb-2">{{ $currentTicket->number }}</div>
                <p class="mb-1">{{ $currentTicket->prestation?->name }}</p>
                <p class="mb-3">
                  <span class="badge bg-label-info">{{ $currentTicket->status_label }}</span>
                  @if($currentTicket->priority)
                    <span class="badge bg-label-warning">Prioritaire</span>
                  @endif
                </p>
              </div>
              <div class="d-flex flex-wrap justify-content-center gap-2">
                <form method="POST" action="{{ route('caisse.recall', $counter) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline-primary">Rappeler</button>
                </form>
                @if($currentTicket->status === \App\Models\Ticket::STATUS_APPELE)
                  <form method="POST" action="{{ route('caisse.start', $counter) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Démarrer</button>
                  </form>
                  <form method="POST" action="{{ route('caisse.absent', $counter) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning">Absent</button>
                  </form>
                @endif
                <form method="POST" action="{{ route('caisse.finish', $counter) }}">
                  @csrf
                  <button type="submit" class="btn btn-success">Terminer</button>
                </form>
                <form method="POST" action="{{ route('caisse.requeue', $counter) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline-secondary">Remettre en file</button>
                </form>
                <form method="POST" action="{{ route('caisse.cancel', $counter) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline-danger">Annuler</button>
                </form>
              </div>
              @if($transferCounters->isNotEmpty())
                <form method="POST" action="{{ route('caisse.transfer', $counter) }}" class="d-flex justify-content-center gap-2 mt-3">
                  @csrf
                  <select name="counter_id" class="form-select" style="max-width: 240px;" required>
                    <option value="">Transférer vers...</option>
                    @foreach($transferCounters as $target)
                      <option value="{{ $target->id }}">{{ $target->name }}</option>
                    @endforeach
                  </select>
                  <button type="submit" class="btn btn-outline-primary">Transférer</button>
                </form>
              @endif
            @else
              <div class="text-center py-5">
                <p class="text-body-secondary mb-2">Aucun ticket appelé sur ce guichet.</p>
                @if($nextWait)
                  <p class="mb-4">Prochain ticket : position {{ $nextWait['position'] }} · attente estimée {{ $nextWait['estimated_wait_minutes'] }} min</p>
                @endif
                <form method="POST" action="{{ route('caisse.call-next', $counter) }}">
                  @csrf
                  <button type="submit" class="btn btn-primary btn-lg" @disabled(! $counter->is_open)>Appeler le suivant</button>
                </form>
              </div>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-5 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h5 class="mb-0">{{ auth()->user()?->isAgent() ? 'Tickets à appeler' : 'File d\'attente' }}</h5>
              <span class="badge bg-label-primary">{{ $waitingTickets->count() }}</span>
            </div>
            <div class="table-responsive">
              <table class="table">
                <thead>
                  <tr>
                    <th>Numéro</th>
                    <th>Prestation</th>
                    <th>Priorité</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($waitingTickets as $ticket)
                    <tr>
                      <td><span class="badge bg-label-primary">{{ $ticket->number }}</span></td>
                      <td>{{ $ticket->prestation?->name ?? '—' }}</td>
                      <td>
                        @if($ticket->priority)
                          <span class="badge bg-label-warning">Prioritaire</span>
                        @else
                          Normale
                        @endif
                      </td>
                      <td class="text-end">
                        @if(! $currentTicket)
                          <form method="POST" action="{{ route('caisse.call-ticket', [$counter, $ticket]) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary" @disabled(! $counter->is_open)>Appeler</button>
                          </form>
                        @endif
                        <form method="POST" action="{{ route('caisse.cancel-waiting', [$counter, $ticket]) }}" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-outline-danger">Annuler</button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="4" class="text-center">Aucun ticket en attente</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="mb-0">Tickets du jour</h5>
          <span class="badge bg-label-primary">{{ $todayTickets->count() }}</span>
        </div>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>Numéro</th>
                <th>Prestation</th>
                <th>Statut</th>
                <th>Priorité</th>
              </tr>
            </thead>
            <tbody>
              @forelse($todayTickets as $ticket)
                <tr>
                  <td><span class="badge bg-label-primary">{{ $ticket->number }}</span></td>
                  <td>{{ $ticket->prestation?->name ?? '—' }}</td>
                  <td><span class="badge bg-label-info">{{ $ticket->status_label }}</span></td>
                  <td>
                    @if($ticket->priority)
                      <span class="badge bg-label-warning">Prioritaire</span>
                    @else
                      Normale
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center">Aucun ticket pour ce service aujourd'hui</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('assets/js/caisse-desk.js') }}?v=1"></script>
@endsection
