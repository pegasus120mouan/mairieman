@extends('layout.main')

@section('title', 'Liste des guichets')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Liste des guichets</h4>
      <div class="d-flex gap-2">
        <a href="{{ route('caisse.index') }}" class="btn btn-outline-primary">Appel des tickets</a>
        <a href="{{ route('guichets.create') }}" class="btn btn-outline-primary">Créer un guichet</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouveauGuichet">Nouveau guichet</button>
      </div>
    </div>

    <form method="GET" action="{{ route('guichets.index') }}" class="mb-4">
      <div class="row g-2">
        <div class="col-md-5">
          <input type="text" name="q" class="form-control" placeholder="Rechercher (nom, code, service)" value="{{ request('q') }}" />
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
            <option value="actif" @selected(request('statut') === 'actif')>Actifs</option>
            <option value="inactif" @selected(request('statut') === 'inactif')>Inactifs</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-outline-secondary w-100" type="submit">Rechercher</button>
        </div>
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

    @if ($errors->any() && ! request()->boolean('create') && ! old('name'))
      <div class="alert alert-danger alert-dismissible fade show">
        {{ $errors->first() }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    <div class="card">
      <div class="table-responsive text-nowrap">
        <table class="table">
          <thead>
            <tr>
              <th>Ordre</th>
              <th>Code</th>
              <th>Nom</th>
              <th>Service</th>
              <th>Prestations</th>
              <th>Agent</th>
              <th>Statut</th>
              <th>Ouverture</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="table-border-bottom-0">
            @forelse($counters as $counter)
              <tr>
                <td>{{ $counter->sort_order }}</td>
                <td><span class="badge bg-label-primary">{{ $counter->code }}</span></td>
                <td>{{ $counter->name }}</td>
                <td>{{ $counter->service?->name ?? '—' }}</td>
                <td>
                  @if($counter->prestations->isEmpty())
                    Toutes
                  @else
                    {{ $counter->prestations->pluck('name')->join(', ') }}
                  @endif
                </td>
                <td>{{ $counter->user?->full_name ?? '—' }}</td>
                <td>
                  @if($counter->is_active)
                    <span class="badge bg-label-success">Actif</span>
                  @else
                    <span class="badge bg-label-secondary">Inactif</span>
                  @endif
                </td>
                <td>
                  @if($counter->is_open)
                    <span class="badge bg-label-warning">Ouvert</span>
                  @else
                    <span class="badge bg-label-secondary">Fermé</span>
                  @endif
                </td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAttribuerGuichet{{ $counter->id }}">Attribuer</button>
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('caisse.show', $counter) }}">Appeler</a>
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('guichets.edit', $counter) }}">Modifier</a>
                  <form class="d-inline" method="POST" action="{{ route('guichets.destroy', $counter) }}" data-confirm-delete data-confirm-title="Supprimer ce guichet ?" data-confirm-message="Le guichet « {{ $counter->name }} » sera définitivement supprimé.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center">Aucun guichet</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @foreach($counters as $counter)
      <div class="modal fade" id="modalAttribuerGuichet{{ $counter->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Attribuer {{ $counter->name }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form method="POST" action="{{ route('guichets.assign', $counter) }}">
              @csrf
              @method('PUT')
              <div class="modal-body">
                <label class="form-label" for="user_id_{{ $counter->id }}">Agent</label>
                <select id="user_id_{{ $counter->id }}" name="user_id" class="form-select">
                  <option value="">Non affecté</option>
                  @foreach($assignableAgents as $agent)
                    @if(! $agent->counter || (int) $agent->counter->id === (int) $counter->id)
                      <option value="{{ $agent->id }}" @selected((int) $counter->user_id === (int) $agent->id)>
                        {{ $agent->full_name }} ({{ $agent->login }})
                      </option>
                    @endif
                  @endforeach
                </select>
                <div class="form-text">Un agent ne peut être affecté qu'à un seul guichet.</div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach

    <div class="mt-3">
      {{ $counters->links() }}
    </div>

    <div class="modal fade" id="modalNouveauGuichet" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Créer un guichet</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <form method="POST" action="{{ route('guichets.store') }}">
              @csrf
              @include('guichets._form', ['counter' => null])
              <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    @if (request()->boolean('create') || (old('name') && $errors->any()))
      <script>
        document.addEventListener('DOMContentLoaded', function () {
          var el = document.getElementById('modalNouveauGuichet');
          if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
          }
        });
      </script>
    @endif
  </div>
</div>
@endsection
