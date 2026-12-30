<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <title>Ticket {{ $ticket->number }}</title>
    <style>
      body { font-family: Arial, sans-serif; width: 280px; margin: 1rem auto; text-align: center; }
      img { width: 72px; height: 72px; object-fit: contain; }
      h1 { font-size: 2.4rem; margin: .4rem 0; }
      .muted { color: #555; font-size: .9rem; }
      @media print { button { display: none; } }
    </style>
  </head>
  <body>
    <img src="{{ asset('assets/img/logo/logo.jpg') }}" alt="Commune de Man" />
    <div>Mairie de Man</div>
    <h1>{{ $ticket->number }}</h1>
    <div>{{ $ticket->service?->name }}</div>
    <div class="muted">{{ $ticket->prestation?->name }}</div>
    @if($ticket->counter)
      <div>{{ $ticket->counter->name }}</div>
    @endif
    <p class="muted">{{ $ticket->created_at?->format('d/m/Y H:i') }}</p>
    @if($ticket->priority)
      <p><strong>Prioritaire</strong></p>
    @endif
    <p class="muted">Suivi : {{ $ticket->public_token }}</p>
    <p class="muted">{{ route('suivi.show', $ticket->public_token) }}</p>
    <button type="button" onclick="window.print()">Imprimer</button>
    <script>window.addEventListener('load', function () { window.print(); });</script>
  </body>
</html>
