@extends('layout.public')

@section('title', 'Ticket '.$ticket['number'])
@section('subtitle', 'Suivi de ticket')

@section('content')
<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card">
      <div class="card-body text-center">
        <p class="text-body-secondary mb-1">Votre numéro</p>
        <div class="display-3 fw-bold text-primary mb-2" id="ticket-number">{{ $ticket['number'] }}</div>
        <p class="mb-3">
          <span class="badge bg-label-info" id="ticket-status">{{ $ticket['status_label'] }}</span>
          @if($ticket['priority'])
            <span class="badge bg-label-warning">Prioritaire</span>
          @endif
        </p>
        <p class="mb-1" id="ticket-service">{{ $ticket['service']['name'] ?? '' }} · {{ $ticket['prestation']['name'] ?? '' }}</p>
        <p class="mb-4" id="ticket-counter">
          @if($ticket['counter'])
            Guichet : {{ $ticket['counter']['name'] }}
          @else
            En attente d'appel
          @endif
        </p>
        <div class="row text-start">
          <div class="col-4">
            <small class="text-body-secondary">Position</small>
            <div class="fw-semibold" id="ticket-position">{{ $ticket['position'] ?: '—' }}</div>
          </div>
          <div class="col-4">
            <small class="text-body-secondary">Devant vous</small>
            <div class="fw-semibold" id="ticket-ahead">{{ $ticket['waiting_ahead'] }}</div>
          </div>
          <div class="col-4">
            <small class="text-body-secondary">Attente estimée</small>
            <div class="fw-semibold" id="ticket-wait">{{ $ticket['estimated_wait_minutes'] }} min</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
  const token = @json($ticket['public_token']);
  const url = @json(url('/api/tickets/'.$ticket['public_token']));

  async function refresh() {
    try {
      const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
      if (!response.ok) return;
      const payload = await response.json();
      const ticket = payload.data;
      document.getElementById('ticket-status').textContent = ticket.status_label;
      document.getElementById('ticket-position').textContent = ticket.position || '—';
      document.getElementById('ticket-ahead').textContent = ticket.waiting_ahead;
      document.getElementById('ticket-wait').textContent = ticket.estimated_wait_minutes + ' min';
      document.getElementById('ticket-counter').textContent = ticket.counter
        ? 'Guichet : ' + ticket.counter.name
        : 'En attente d\'appel';
    } catch (e) {}
  }

  setInterval(refresh, 4000);
</script>
@endsection
