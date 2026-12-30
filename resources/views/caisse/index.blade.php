@extends('layout.main')

@section('title', auth()->user()?->isAgent() ? 'Mes tickets' : 'Appel des tickets')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">{{ auth()->user()?->isAgent() ? 'Espace agent' : 'Choisir un guichet' }}</h4>
    </div>

    <div class="row">
      @if(!empty($unassignedAgent))
        <div class="col-12">
          <div class="alert alert-warning mb-0">Aucun guichet ne vous est attribué. Contactez un administrateur.</div>
        </div>
      @else
      @forelse($counters as $counter)
        <div class="col-md-4 mb-4">
          <div class="card h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="badge bg-label-primary">{{ $counter->code }}</span>
                @if($counter->is_open)
                  <span class="badge bg-label-success">Ouvert</span>
                @else
                  <span class="badge bg-label-secondary">Fermé</span>
                @endif
              </div>
              <h5 class="mb-1">{{ $counter->name }}</h5>
              <p class="text-body-secondary mb-3">{{ $counter->service?->name }}</p>
              <p class="mb-4">Agent : {{ $counter->user?->full_name ?? 'Non affecté' }}</p>
              <a href="{{ route('caisse.show', $counter) }}" class="btn btn-primary">Ouvrir le poste</a>
            </div>
          </div>
        </div>
      @empty
        <div class="col-12">
          <div class="alert alert-warning mb-0">Aucun guichet disponible.</div>
        </div>
      @endforelse
      @endif
    </div>
  </div>
</div>
@endsection
