@extends('layout.main')

@section('title', 'Liste des services')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Liste des services</h4>
      <div class="d-flex gap-2">
        <a href="{{ route('services.create') }}" class="btn btn-outline-primary">Créer un service</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouveauService">Nouveau service</button>
      </div>
    </div>

    <form method="GET" action="{{ route('services.index') }}" class="mb-4">
      <div class="row g-2">
        <div class="col-md-5">
          <input type="text" name="q" class="form-control" placeholder="Rechercher (nom, code, préfixe, direction)" value="{{ request('q') }}" />
        </div>
        <div class="col-md-3">
          <select name="direction_id" class="form-select">
            <option value="">Toutes les directions</option>
            @foreach($directions as $direction)
              <option value="{{ $direction->id }}" @selected((int) request('direction_id') === (int) $direction->id)>{{ $direction->name }}</option>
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

    <div class="card">
      <div class="table-responsive text-nowrap">
        <table class="table">
          <thead>
            <tr>
              <th>Ordre</th>
              <th>Code</th>
              <th>Préfixe</th>
              <th>Nom</th>
              <th>Direction</th>
              <th>Statut</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="table-border-bottom-0">
            @forelse($services as $service)
              <tr>
                <td>{{ $service->sort_order }}</td>
                <td><span class="badge bg-label-primary">{{ $service->code }}</span></td>
                <td>{{ $service->prefix }}</td>
                <td>{{ $service->name }}</td>
                <td>{{ $service->direction?->name ?? '—' }}</td>
                <td>
                  @if($service->is_active)
                    <span class="badge bg-label-success">Actif</span>
                  @else
                    <span class="badge bg-label-secondary">Inactif</span>
                  @endif
                </td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('services.edit', $service) }}">Modifier</a>
                  <form class="d-inline" method="POST" action="{{ route('services.destroy', $service) }}" data-confirm-delete data-confirm-title="Supprimer ce service ?" data-confirm-message="Le service « {{ $service->name }} » sera définitivement supprimé.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center">Aucun service</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      {{ $services->links() }}
    </div>

    <div class="modal fade" id="modalNouveauService" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Créer un service</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <form method="POST" action="{{ route('services.store') }}">
              @csrf
              @include('services._form')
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
          var el = document.getElementById('modalNouveauService');
          if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
          }
        });
      </script>
    @endif
  </div>
</div>
@endsection
