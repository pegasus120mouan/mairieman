<!doctype html>
<html lang="fr">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'Mairie de Man')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/img/logo/logo.jpg') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/theme-mairie.css') }}?v=2" />
    <style>
      body { background: #f4f7f3; font-family: 'Public Sans', sans-serif; }
      .public-header { background: #11770a; color: #fff; }
      .public-header img { width: 56px; height: 56px; object-fit: contain; background: #fff; border-radius: 8px; }
    </style>
    @yield('styles')
  </head>
  <body>
    <header class="public-header py-3 mb-4">
      <div class="container d-flex align-items-center gap-3">
        <img src="{{ asset('assets/img/logo/logo.jpg') }}" alt="Commune de Man" />
        <div>
          <div class="fw-semibold">Commune de Man</div>
          <small>@yield('subtitle', 'File d\'attente')</small>
        </div>
      </div>
    </header>
    <main class="container pb-5">
      @yield('content')
    </main>
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    @yield('scripts')
  </body>
</html>
