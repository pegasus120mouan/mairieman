@extends('layout.main')

@section('title', 'Liste des directions')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Liste des directions</h4>
      <div class="d-flex gap-2">
        <a href="{{ route('directions.create') }}" class="btn btn-outline-primary">Créer une direction</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouvelleDirection">Nouvelle direction</button>
      </div>
    </div>

    <form method="GET" action="{{ route('directions.index') }}" class="mb-4">
      <div class="row g-2">
        <div class="col-md-8">
          <input type="text" name="q" class="form-control" placeholder="Rechercher (nom, code, description)" value="{{ request('q') }}" />
        </div>
        <div class="col-md-2">
          <select name="statut" class="form-select">
            <option value="">Tous les statuts</option>
            <option value="actif" @selected(request('statut') === 'actif')>Actives</option>
            <option value="inactif" @selected(request('statut') === 'inactif')>Inactives</option>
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
              <th>Nom</th>
              <th>Description</th>
              <th>Statut</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="table-border-bottom-0">
            @forelse($directions as $direction)
              <tr>
                <td>{{ $direction->sort_order }}</td>
                <td><span class="badge bg-label-primary">{{ $direction->code }}</span></td>
                <td>{{ $direction->name }}</td>
                <td>{{ \Illuminate\Support\Str::limit($direction->description, 60) ?: '—' }}</td>
                <td>
                  @if($direction->is_active)
                    <span class="badge bg-label-success">Active</span>
                  @else
                    <span class="badge bg-label-secondary">Inactive</span>
                  @endif
                </td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('directions.edit', $direction) }}">Modifier</a>
                  <form class="d-inline" method="POST" action="{{ route('directions.destroy', $direction) }}" data-confirm-delete data-confirm-title="Supprimer cette direction ?" data-confirm-message="La direction « {{ $direction->name }} » sera définitivement supprimée.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center">Aucune direction</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      {{ $directions->links() }}
    </div>

    <div class="modal fade" id="modalNouvelleDirection" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Créer une direction</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <form method="POST" action="{{ route('directions.store') }}">
              @csrf
              @include('directions._form')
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
          var el = document.getElementById('modalNouvelleDirection');
          if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
          }
        });
      </script>
    @endif
  </div>
</div>
@endsection
