@extends('layout.main')

@section('title', 'Modifier un utilisateur')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Modifier l'utilisateur</h4>
      <a href="{{ route('utilisateurs.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>

    <div class="card">
      <div class="card-body">
        <form method="POST" action="{{ route('utilisateurs.update', $utilisateur) }}" enctype="multipart/form-data">
          @csrf
          @method('PUT')
          @include('utilisateurs._form')
          <div class="mt-3">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
