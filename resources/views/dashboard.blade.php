@extends('layout.main')

@section('title', 'Tableau de bord')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Tableau de bord</h4>
      <a href="{{ route('tickets.index', ['tous' => 1]) }}" class="btn btn-outline-primary">Voir les tickets</a>
    </div>

    <div class="row">
      <div class="col-xxl-8 mb-4">
        <div class="card">
          <div class="d-flex align-items-start row">
            <div class="col-sm-7">
              <div class="card-body">
                <h5 class="card-title text-primary mb-2">Nombre de tickets total</h5>
                <h2 class="mb-2">{{ number_format($nombreTicketsTotal, 0, ',', ' ') }}</h2>
                <p class="mb-4 text-muted">Tous les tickets enregistrés, tous services confondus.</p>
                <a href="{{ route('tickets.index', ['tous' => 1]) }}" class="btn btn-primary">Liste des tickets</a>
              </div>
            </div>
            <div class="col-sm-5 text-center text-sm-left">
              <div class="card-body pb-0 px-0 px-md-6">
                <img
                  src="{{ asset('assets/img/illustrations/man-with-laptop.png') }}"
                  height="175"
                  alt="Tickets" />
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xxl-4 col-lg-12 mb-4">
        <div class="row">
          <div class="col-lg-6 col-md-6 col-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <p class="mb-1">Aujourd'hui</p>
                <h4 class="card-title mb-1">{{ number_format($nombreTicketsAujourdhui, 0, ',', ' ') }}</h4>
                <small class="text-muted">Tickets du jour</small>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-md-6 col-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <p class="mb-1">En attente</p>
                <h4 class="card-title mb-1 text-warning">{{ number_format($nombreTicketsEnAttente, 0, ',', ' ') }}</h4>
                <small class="text-muted">File du jour</small>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-md-6 col-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <p class="mb-1">En cours</p>
                <h4 class="card-title mb-1 text-primary">{{ number_format($nombreTicketsEnCours, 0, ',', ' ') }}</h4>
                <small class="text-muted">Appelés ou en traitement</small>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-md-6 col-6 mb-4">
            <div class="card h-100">
              <div class="card-body">
                <p class="mb-1">Traités</p>
                <h4 class="card-title mb-1 text-success">{{ number_format($nombreTicketsTraites, 0, ',', ' ') }}</h4>
                <small class="text-muted">Terminés aujourd'hui</small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-3 col-sm-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="card-title d-flex align-items-start justify-content-between mb-4">
              <div class="avatar flex-shrink-0">
                <span class="avatar-initial rounded bg-label-success">
                  <i class="bx bx-group"></i>
                </span>
              </div>
            </div>
            <p class="mb-1">Nombre d'agents</p>
            <h4 class="card-title mb-3">{{ number_format($nombreAgents, 0, ',', ' ') }}</h4>
            <a href="{{ route('utilisateurs.agents') }}" class="text-muted">Voir les agents</a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="card-title d-flex align-items-start justify-content-between mb-4">
              <div class="avatar flex-shrink-0">
                <span class="avatar-initial rounded bg-label-primary">
                  <i class="bx bx-desktop"></i>
                </span>
              </div>
            </div>
            <p class="mb-1">Nombre de caisses</p>
            <h4 class="card-title mb-3">{{ number_format($nombreCaisses, 0, ',', ' ') }}</h4>
            <a href="{{ route('utilisateurs.index') }}" class="text-muted">Voir les utilisateurs</a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="card-title d-flex align-items-start justify-content-between mb-4">
              <div class="avatar flex-shrink-0">
                <span class="avatar-initial rounded bg-label-success">
                  <i class="bx bx-check-circle"></i>
                </span>
              </div>
            </div>
            <p class="mb-1">Nombre de tickets traités</p>
            <h4 class="card-title mb-3">{{ number_format($nombreTicketsTraitesTotal, 0, ',', ' ') }}</h4>
            <a href="{{ route('tickets.traites', ['tous' => 1]) }}" class="text-muted">Voir les tickets traités</a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="card-title d-flex align-items-start justify-content-between mb-4">
              <div class="avatar flex-shrink-0">
                <span class="avatar-initial rounded bg-label-warning">
                  <i class="bx bx-buildings"></i>
                </span>
              </div>
            </div>
            <p class="mb-1">Nombre de services</p>
            <h4 class="card-title mb-3">{{ number_format($nombreServices, 0, ',', ' ') }}</h4>
            <a href="{{ route('services.index') }}" class="text-muted">Voir les services</a>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <p class="mb-1">Temps moyen d'attente</p>
            <h4 class="card-title mb-1">{{ number_format($tempsMoyenAttente, 1, ',', ' ') }} min</h4>
            <small class="text-muted">Entre la création et l'appel, aujourd'hui</small>
          </div>
        </div>
      </div>
      <div class="col-md-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <p class="mb-1">Temps moyen de traitement</p>
            <h4 class="card-title mb-1">{{ number_format($tempsMoyenTraitement, 1, ',', ' ') }} min</h4>
            <small class="text-muted">Entre le démarrage et la fin, aujourd'hui</small>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header">
            <h5 class="mb-1">Agents les plus performants</h5>
            <small class="text-muted">Tickets traités</small>
          </div>
          <div class="card-body">
            @if($agentsPerformants->sum('total') > 0)
              <div id="chartAgentsPerformants"></div>
            @else
              <p class="text-muted mb-0">Aucun ticket traité par un agent pour le moment.</p>
            @endif
          </div>
        </div>
      </div>
      <div class="col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header">
            <h5 class="mb-1">Tickets par service</h5>
            <small class="text-muted">Volume de tickets enregistrés</small>
          </div>
          <div class="card-body">
            @if($ticketsParService->sum('total') > 0)
              <div id="chartTicketsServices"></div>
            @else
              <p class="text-muted mb-0">Aucun ticket enregistré par service.</p>
            @endif
          </div>
        </div>
      </div>
      <div class="col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header">
            <h5 class="mb-1">Tickets par prestation</h5>
            <small class="text-muted">Prestations les plus demandées</small>
          </div>
          <div class="card-body">
            @if($ticketsParPrestation->sum('total') > 0)
              <div id="chartTicketsPrestations"></div>
            @else
              <p class="text-muted mb-0">Aucun ticket enregistré par prestation.</p>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
  window.dashboardCharts = {
    agents: @json($agentsPerformants),
    services: @json($ticketsParService),
    prestations: @json($ticketsParPrestation),
  };
</script>
<script src="{{ asset('assets/js/dashboard-mairie.js') }}?v=1"></script>
@endsection

