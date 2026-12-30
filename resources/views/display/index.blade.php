<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Écran d'appel — Mairie de Man</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/img/logo/logo.jpg') }}" />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700;800&display=swap" rel="stylesheet" />
    <style>
      :root { --green: #11770a; --orange: #f9580a; }
      * { box-sizing: border-box; }
      html, body { height: 100%; }
      body {
        margin: 0;
        font-family: 'Public Sans', sans-serif;
        background: #0d1f0c;
        color: #fff;
        min-height: 100vh;
        overflow: hidden;
      }
      body.hide-cursor { cursor: none; }
      header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.2rem 2.2rem;
        background: var(--green);
      }
      header img { width: 72px; height: 72px; object-fit: contain; background: #fff; border-radius: 8px; }
      .clock { font-size: clamp(1.4rem, 2.4vw, 2.2rem); font-weight: 700; }
      .toolbar { display: flex; align-items: center; gap: 1rem; }
      .toolbar button {
        border: 1px solid rgba(255,255,255,.35);
        background: transparent;
        color: #fff;
        border-radius: 8px;
        padding: .45rem .8rem;
        font: inherit;
        cursor: pointer;
      }
      body.kiosk .toolbar button { display: none; }
      main {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 1.5rem;
        padding: 1.5rem 2.2rem 2rem;
        height: calc(100vh - 104px);
      }
      .hero {
        background: #143612;
        border-radius: 16px;
        padding: 2rem 2.4rem;
        min-height: 42vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
      }
      .hero.flash { animation: pulse 1.2s ease; }
      .hero .label { color: #c5e0c3; text-transform: uppercase; letter-spacing: .08em; font-size: clamp(.9rem, 1.4vw, 1.2rem); }
      .hero .number { font-size: clamp(4.5rem, 12vw, 9rem); font-weight: 800; line-height: .95; color: #fff; margin: .4rem 0; }
      .hero .counter { font-size: clamp(1.8rem, 4vw, 3.2rem); color: var(--orange); font-weight: 700; }
      .panel { background: #143612; border-radius: 16px; padding: 1.25rem 1.5rem; overflow: auto; }
      table { width: 100%; border-collapse: collapse; font-size: clamp(1rem, 1.6vw, 1.4rem); }
      th, td { text-align: left; padding: .75rem 0; border-bottom: 1px solid rgba(255,255,255,.08); }
      .waiting { display: flex; justify-content: space-between; padding: .7rem 0; border-bottom: 1px solid rgba(255,255,255,.08); font-size: clamp(1rem, 1.6vw, 1.4rem); }
      .muted { color: #c5e0c3; }
      h2 { font-size: clamp(1.2rem, 2vw, 1.8rem); }
      @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(249, 88, 10, .7); }
        100% { box-shadow: 0 0 0 24px rgba(249, 88, 10, 0); }
      }
      @media (max-width: 900px) {
        body { overflow: auto; }
        main { grid-template-columns: 1fr; height: auto; }
      }
    </style>
  </head>
  <body>
    <header>
      <div style="display:flex;align-items:center;gap:1rem;">
        <img src="{{ asset('assets/img/logo/logo.jpg') }}" alt="Commune de Man" />
        <div>
          <div style="font-size:clamp(1.3rem, 2.2vw, 2rem);font-weight:700;">Mairie de Man</div>
          <div class="muted">Écran d'appel</div>
        </div>
      </div>
      <div class="toolbar">
        <button type="button" id="fullscreen-btn">Plein écran</button>
        <div class="clock" id="clock">{{ $now }}</div>
      </div>
    </header>
    <main>
      <section>
        <div class="hero" id="hero">
          @if($latest)
            <div class="label">Ticket appelé</div>
            <div class="number">{{ $latest['number'] }}</div>
            <div class="counter">{{ $latest['counter'] }}</div>
            <div class="muted">{{ $latest['service'] }}</div>
          @else
            <div class="label">En attente d'appel</div>
            <div class="number">—</div>
            <div class="muted">Aucun ticket appelé pour le moment.</div>
          @endif
        </div>
        <div class="panel" style="margin-top:1.5rem;">
          <h2 style="margin-top:0;">Appels en cours</h2>
          <table>
            <thead>
              <tr><th>Ticket</th><th>Guichet</th><th>Service</th><th>Heure</th></tr>
            </thead>
            <tbody id="called-body">
              @forelse($called as $item)
                <tr>
                  <td><strong>{{ $item['number'] }}</strong></td>
                  <td>{{ $item['counter'] }}</td>
                  <td>{{ $item['service'] }}</td>
                  <td>{{ $item['called_at'] }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="muted">Aucun appel en cours</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
      <aside class="panel">
        <h2 style="margin-top:0;">Files d'attente</h2>
        <div id="waiting-list">
          @foreach($waiting as $row)
            <div class="waiting">
              <span>
                {{ $row['name'] }}
                @if(! empty($row['next']))
                  <div class="muted">Prochains : {{ implode(', ', $row['next']) }}</div>
                @endif
              </span>
              <strong>{{ $row['waiting'] }}</strong>
            </div>
          @endforeach
        </div>
      </aside>
    </main>
    <script>
      const stateUrl = @json(route('display.state'));
      let lastCallKey = @json(($latest['number'] ?? '').'|'.($latest['counter'] ?? ''));
      let audioContext = null;
      let cursorTimer = null;

      function unlockAudio() {
        if (!audioContext) {
          audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioContext.state === 'suspended') {
          audioContext.resume();
        }
      }

      function beep() {
        if (!audioContext) return;
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.value = 880;
        gain.gain.value = 0.08;
        oscillator.connect(gain);
        gain.connect(audioContext.destination);
        oscillator.start();
        oscillator.stop(audioContext.currentTime + 0.25);
      }

      function enterFullscreen() {
        unlockAudio();
        const root = document.documentElement;
        if (root.requestFullscreen) {
          root.requestFullscreen();
        }
      }

      function render(data) {
        document.getElementById('clock').textContent = data.now;
        const hero = document.getElementById('hero');
        const callKey = data.latest ? (data.latest.number + '|' + (data.latest.counter || '')) : '';

        if (data.latest) {
          hero.innerHTML = '<div class="label">Ticket appelé</div>'
            + '<div class="number">' + data.latest.number + '</div>'
            + '<div class="counter">' + (data.latest.counter || '') + '</div>'
            + '<div class="muted">' + (data.latest.service || '') + '</div>';
        } else {
          hero.innerHTML = '<div class="label">En attente d\'appel</div><div class="number">—</div><div class="muted">Aucun ticket appelé pour le moment.</div>';
        }

        if (callKey && callKey !== lastCallKey) {
          hero.classList.remove('flash');
          void hero.offsetWidth;
          hero.classList.add('flash');
          beep();
        }
        lastCallKey = callKey;

        const body = document.getElementById('called-body');
        if (!data.called.length) {
          body.innerHTML = '<tr><td colspan="4" class="muted">Aucun appel en cours</td></tr>';
        } else {
          body.innerHTML = data.called.map(function (item) {
            return '<tr><td><strong>' + item.number + '</strong></td><td>' + (item.counter || '') + '</td><td>' + (item.service || '') + '</td><td>' + (item.called_at || '') + '</td></tr>';
          }).join('');
        }

        document.getElementById('waiting-list').innerHTML = data.waiting.map(function (row) {
          var next = row.next && row.next.length ? '<div class="muted">Prochains : ' + row.next.join(', ') + '</div>' : '';
          return '<div class="waiting"><span>' + row.name + next + '</span><strong>' + row.waiting + '</strong></div>';
        }).join('');
      }

      async function refresh() {
        try {
          const response = await fetch(stateUrl, { headers: { 'Accept': 'application/json' } });
          if (response.ok) {
            render(await response.json());
          }
        } catch (e) {}
      }

      function hideCursorLater() {
        document.body.classList.remove('hide-cursor');
        clearTimeout(cursorTimer);
        cursorTimer = setTimeout(function () {
          document.body.classList.add('hide-cursor');
        }, 2500);
      }

      document.getElementById('fullscreen-btn').addEventListener('click', enterFullscreen);
      document.addEventListener('fullscreenchange', function () {
        document.body.classList.toggle('kiosk', Boolean(document.fullscreenElement));
      });
      document.addEventListener('mousemove', hideCursorLater);
      document.addEventListener('keydown', function (event) {
        if (event.key === 'f' || event.key === 'F') {
          enterFullscreen();
        }
      });

      hideCursorLater();
      setInterval(refresh, 3000);
    </script>
  </body>
</html>
