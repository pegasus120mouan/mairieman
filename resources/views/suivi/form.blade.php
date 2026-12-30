@extends('layout.public')

@section('title', 'Suivi de ticket')
@section('subtitle', 'Suivi de ticket')

@section('content')
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h4 class="mb-3">Suivre mon ticket</h4>
        <p class="text-body-secondary">Saisissez le code de suivi reçu lors de la création du ticket.</p>
        @if ($errors->any())
          <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('suivi.lookup') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label" for="token">Code de suivi</label>
            <input type="text" name="token" id="token" class="form-control" value="{{ old('token') }}" required />
          </div>
          <button type="submit" class="btn btn-primary">Voir mon ticket</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
