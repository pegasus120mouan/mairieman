@extends('layout.main')

@section('title', $title)

@section('content')
@php
  $indexRoute = match ($scope) {
      'open' => 'tickets.en-cours',
      'closed' => 'tickets.traites',
      default => 'tickets.index',
  };
@endphp
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">{{ $title }}</h4>
      <div class="d-flex gap-2">
        <a href="{{ route('tickets.create') }}" class="btn btn-outline-primary">Créer un ticket</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouveauTicket">Nouveau ticket</button>
      </div>
    </div>

    <form method="GET" action="{{ route($indexRoute) }}" class="mb-4">
      <div class="row g-2">
        <div class="col-md-3">
          <input type="text" name="q" class="form-control" placeholder="Rechercher (numéro, service, prestation)" value="{{ request('q') }}" />
        </div>
        <div class="col-md-3">
          <select name="service_id" class="form-select">
            <option value="">Tous les services</option>
            @foreach($services as $service)
              <option value="{{ $service->id }}" @selected((int) request('service_id') === (int) $service->id)>{{ $service->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="statut" class="form-select">
            <option value="">Tous les statuts</option>
            @foreach(\App\Models\Ticket::STATUSES as $status)
              <option value="{{ $status }}" @selected(request('statut') === $status)>{{ (new \App\Models\Ticket(['status' => $status]))->status_label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <input type="date" name="jour" class="form-control" value="{{ request('jour', request()->boolean('tous') ? '' : now()->toDateString()) }}" />
        </div>
        <div class="col-md-2">
          <button class="btn btn-outline-secondary w-100" type="submit">Rechercher</button>
        </div>
      </div>
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" name="tous" value="1" id="tous" @checked(request()->boolean('tous')) />
        <label class="form-check-label" for="tous">Afficher tous les jours</label>
      </div>
    </form>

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

    <div class="card">
      <div class="table-responsive text-nowrap">
        <table class="table">
          <thead>
            <tr>
              <th>Numéro</th>
              <th>Service</th>
              <th>Prestation</th>
              <th>Guichet</th>
              <th>Priorité</th>
              <th>Statut</th>
              <th>Créé le</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="table-border-bottom-0">
            @forelse($tickets as $ticket)
              <tr>
                <td><span class="badge bg-label-primary">{{ $ticket->number }}</span></td>
                <td>{{ $ticket->service?->name ?? '—' }}</td>
                <td>{{ $ticket->prestation?->name ?? '—' }}</td>
                <td>{{ $ticket->counter?->name ?? '—' }}</td>
                <td>
                  @if($ticket->priority)
                    <span class="badge bg-label-warning">Prioritaire</span>
                  @else
                    <span class="text-body-secondary">Normale</span>
                  @endif
                </td>
                <td><span class="badge bg-label-info">{{ $ticket->status_label }}</span></td>
                <td>{{ $ticket->created_at?->format('d/m/Y H:i') }}</td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-secondary" href="{{ route('tickets.print', $ticket) }}" target="_blank">Imprimer</a>
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('tickets.edit', $ticket) }}">Modifier</a>
                  <form class="d-inline" method="POST" action="{{ route('tickets.destroy', $ticket) }}" data-confirm-delete data-confirm-title="Supprimer ce ticket ?" data-confirm-message="Le ticket « {{ $ticket->number }} » sera définitivement supprimé.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="text-center">Aucun ticket</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      {{ $tickets->links() }}
    </div>

    <div class="modal fade" id="modalNouveauTicket" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Créer un ticket</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <form method="POST" action="{{ route('tickets.store') }}">
              @csrf
              @include('tickets._form', ['ticket' => null])
              <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    @if ($errors->any() || request()->boolean('create'))
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var el = document.getElementById('modalNouveauTicket');
          if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
          }
        });
      </script>
    @endif
  </div>
</div>
@endsection
