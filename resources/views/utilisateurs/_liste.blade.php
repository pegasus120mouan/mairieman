<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">{{ $title }}</h4>
      <div class="d-flex gap-2">
        <a href="{{ route('utilisateurs.create') }}" class="btn btn-outline-primary">Créer un utilisateur</a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNouvelUtilisateur">Nouvel utilisateur</button>
      </div>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="mb-4">
      <div class="input-group">
        <input type="text" name="q" class="form-control" placeholder="Rechercher (nom, prénom, login, contact, matricule)" value="{{ request('q') }}" />
        <button class="btn btn-outline-secondary" type="submit">Rechercher</button>
      </div>
    </form>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @if (session('code_pin_clair'))
      <div class="alert alert-success">
        Code PIN généré : <strong>{{ session('code_pin_clair') }}</strong>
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
              <th>Avatar</th>
              <th>Nom</th>
              <th>Prénom</th>
              <th>Login</th>
              <th>Contact</th>
              <th>Matricule</th>
              <th>Rôle</th>
              @if(($title ?? '') === 'Agents')
                <th>Guichet</th>
              @endif
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="table-border-bottom-0">
            @forelse($utilisateurs as $u)
              <tr>
                <td>
                  <div class="avatar">
                    <img src="{{ $u->avatar_url }}" alt="" class="w-px-40 h-auto rounded-circle" />
                  </div>
                </td>
                <td>{{ $u->name }}</td>
                <td>{{ $u->prenom }}</td>
                <td>{{ $u->login }}</td>
                <td>{{ $u->contact }}</td>
                <td>{{ $u->matricule }}</td>
                <td><span class="badge bg-label-primary">{{ $u->role_label }}</span></td>
                @if(($title ?? '') === 'Agents')
                  <td>{{ $u->counter?->name ?? '—' }}</td>
                @endif
                <td class="text-end">
                  @if(($title ?? '') === 'Agents')
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAttribuerAgent{{ $u->id }}">Attribuer</button>
                  @endif
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('utilisateurs.edit', $u) }}">Modifier</a>
                  @if(auth()->id() !== $u->id)
                    <form class="d-inline" method="POST" action="{{ route('utilisateurs.destroy', $u) }}" data-confirm-delete data-confirm-title="Supprimer cet utilisateur ?" data-confirm-message="L'utilisateur « {{ $u->full_name }} » sera définitivement supprimé.">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ ($title ?? '') === 'Agents' ? 9 : 8 }}" class="text-center">Aucun utilisateur</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      {{ $utilisateurs->links() }}
    </div>

    @if(($title ?? '') === 'Agents')
      @foreach($utilisateurs as $u)
        <div class="modal fade" id="modalAttribuerAgent{{ $u->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Attribuer un guichet à {{ $u->full_name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
              </div>
              <form method="POST" action="{{ route('utilisateurs.assign-counter', $u) }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                  <label class="form-label" for="counter_id_{{ $u->id }}">Guichet</label>
                  <select id="counter_id_{{ $u->id }}" name="counter_id" class="form-select">
                    <option value="">Aucun guichet</option>
                    @foreach(($counters ?? []) as $counter)
                      @if(! $counter->user_id || (int) $counter->user_id === (int) $u->id)
                        <option value="{{ $counter->id }}" @selected((int) $u->counter?->id === (int) $counter->id)>
                          {{ $counter->name }} ({{ $counter->code }})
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
    @endif

    <div class="modal fade" id="modalNouvelUtilisateur" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Créer un utilisateur</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
          </div>
          <div class="modal-body">
            <form method="POST" action="{{ route('utilisateurs.store') }}" enctype="multipart/form-data">
              @csrf
              @include('utilisateurs._form')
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
          var el = document.getElementById('modalNouvelUtilisateur');
          if (el && window.bootstrap) {
            new bootstrap.Modal(el).show();
          }
        });
      </script>
    @endif
  </div>
</div>
