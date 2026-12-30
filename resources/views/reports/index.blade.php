@extends('layout.main')

@section('title', 'Rapports')

@section('content')
<div class="content-wrapper">
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="mb-0">Rapports</h4>
      <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="btn btn-outline-primary">Exporter CSV</a>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 mb-4">
      <div class="col-md-3">
        <input type="date" name="from" class="form-control" value="{{ $from }}" />
      </div>
      <div class="col-md-3">
        <input type="date" name="to" class="form-control" value="{{ $to }}" />
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100" type="submit">Filtrer</button>
      </div>
    </form>

    <div class="row">
      <div class="col-md-3 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Tickets</p><h4>{{ $total }}</h4></div></div></div>
      <div class="col-md-3 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Traités</p><h4 class="text-success">{{ $treated }}</h4></div></div></div>
      <div class="col-md-3 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Absents</p><h4>{{ $absent }}</h4></div></div></div>
      <div class="col-md-3 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Annulés</p><h4>{{ $cancelled }}</h4></div></div></div>
      <div class="col-md-6 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Temps moyen d'attente</p><h4>{{ $avg_wait }} min</h4></div></div></div>
      <div class="col-md-6 mb-4"><div class="card"><div class="card-body"><p class="mb-1">Temps moyen de traitement</p><h4>{{ $avg_service }} min</h4></div></div></div>
    </div>

    <div class="card">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Service</th>
              <th>Tickets</th>
              <th>Traités</th>
            </tr>
          </thead>
          <tbody>
            @foreach($byService as $row)
              <tr>
                <td>{{ $row['label'] }}</td>
                <td>{{ $row['total'] }}</td>
                <td>{{ $row['treated'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
