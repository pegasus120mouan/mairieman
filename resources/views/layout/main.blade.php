<!doctype html>

<html
  lang="fr"
  class="layout-menu-fixed layout-compact"
  data-assets-path="{{ asset('assets/') }}"
  data-template="vertical-menu-template-free">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Mairie de Man')</title>

    <meta name="description" content="" />

    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/img/logo/logo.jpg') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
      rel="stylesheet" />

    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}" />

    <!-- Core CSS -->
    <!-- build:css assets/vendor/css/theme.css  -->

    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}?v=logo" />
    <link rel="stylesheet" href="{{ asset('assets/css/theme-mairie.css') }}?v=3" />
    <style>
      .menu .app-brand.demo { height: 88px; }
      .app-brand-logo.demo img { width: 72px; height: 72px; object-fit: contain; }
    </style>

    <!-- Vendors CSS -->

    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />

    <!-- endbuild -->

    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />

    <!-- Page CSS -->

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->

    <!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->

    <script src="{{ asset('assets/js/config.js') }}"></script>
  </head>

  <body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
      <div class="layout-container">
        <!-- Menu -->

        <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
          <div class="app-brand demo">
            <a href="{{ route(auth()->user()?->homeRouteName() ?? 'dashboard') }}" class="app-brand-link">
              <span class="app-brand-logo demo">
                <img src="{{ asset('assets/img/logo/logo.jpg') }}" alt="Commune de Man" width="72" height="72" />
              </span>
            </a>

            <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
              <i class="bx bx-chevron-left d-block d-xl-none align-middle"></i>
            </a>
          </div>

          <div class="menu-divider mt-0"></div>

          <div class="menu-inner-shadow"></div>

          <ul class="menu-inner py-1">
            @if(auth()->user()?->isAdmin())
            <!-- Dashboards -->
            <li class="menu-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
              <a href="{{ route('dashboard') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-smile"></i>
                <div class="text-truncate" data-i18n="Dashboards">Tableau de bord</div>
              </a>
            </li>
            @endif

            @if(auth()->user()?->canCallTickets())
            <li class="menu-item {{ request()->routeIs('caisse.*') || request()->routeIs('guichets.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-desktop"></i>
                <div class="text-truncate" data-i18n="Caisse">{{ auth()->user()?->isAgent() ? 'Espace agent' : 'Caisse' }}</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('caisse.*') ? 'active' : '' }}">
                  <a href="{{ route('caisse.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-phone-call"></i>
                    <div class="text-truncate">{{ auth()->user()?->isAgent() ? 'Mes tickets' : 'Appel des tickets' }}</div>
                  </a>
                </li>
                @if(auth()->user()?->isAdmin())
                <li class="menu-item {{ request()->routeIs('guichets.*') ? 'active' : '' }}">
                  <a href="{{ route('guichets.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-store"></i>
                    <div class="text-truncate">Liste des guichets</div>
                  </a>
                </li>
                @endif
              </ul>
            </li>
            @endif

            @if(auth()->user()?->isAdmin())
            <!-- Pages -->
            <li class="menu-item {{ request()->routeIs('utilisateurs.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-dock-top"></i>
                <div class="text-truncate" data-i18n="Account Settings">Utilisateurs</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('utilisateurs.index') || request()->routeIs('utilisateurs.create') || request()->routeIs('utilisateurs.edit') ? 'active' : '' }}">
                  <a href="{{ route('utilisateurs.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div class="text-truncate" data-i18n="Account">Liste des utilisateurs</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('utilisateurs.admins') ? 'active' : '' }}">
                  <a href="{{ route('utilisateurs.admins') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-shield"></i>
                    <div class="text-truncate" data-i18n="Notifications">Administrateurs</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('utilisateurs.agents') ? 'active' : '' }}">
                  <a href="{{ route('utilisateurs.agents') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-id-card"></i>
                    <div class="text-truncate">Agents</div>
                  </a>
                </li>
              </ul>
            </li>




            <li class="menu-item {{ request()->routeIs('directions.*') || request()->routeIs('services.*') || request()->routeIs('prestations.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-buildings"></i>
                <div class="text-truncate" data-i18n="Directions">Directions</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('directions.*') ? 'active' : '' }}">
                  <a href="{{ route('directions.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-sitemap"></i>
                    <div class="text-truncate" data-i18n="Directions">Liste des directions</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('services.*') ? 'active' : '' }}">
                  <a href="{{ route('services.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-briefcase"></i>
                    <div class="text-truncate" data-i18n="Services">Liste des services</div>
                  </a>
                </li>

                <li class="menu-item {{ request()->routeIs('prestations.*') ? 'active' : '' }}">
                  <a href="{{ route('prestations.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-list-check"></i>
                    <div class="text-truncate" data-i18n="Prestations">Prestations</div>
                  </a>
                </li>
              </ul>
            </li>



            <li class="menu-item {{ request()->routeIs('tickets.*') ? 'active open' : '' }}">
              <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-receipt"></i>
                <div class="text-truncate" data-i18n="Tickets">Tickets</div>
              </a>
              <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('tickets.index') || request()->routeIs('tickets.create') || request()->routeIs('tickets.edit') ? 'active' : '' }}">
                  <a href="{{ route('tickets.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-list-ul"></i>
                    <div class="text-truncate" data-i18n="Tickets">Liste des tickets</div>
                  </a>
                </li>
                <li class="menu-item {{ request()->routeIs('tickets.en-cours') ? 'active' : '' }}">
                  <a href="{{ route('tickets.en-cours') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-time-five"></i>
                    <div class="text-truncate" data-i18n="Tickets">Tickets en cours</div>
                  </a>
                </li>

                <li class="menu-item {{ request()->routeIs('tickets.traites') ? 'active' : '' }}">
                  <a href="{{ route('tickets.traites') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-check-circle"></i>
                    <div class="text-truncate" data-i18n="Tickets">Tickets traités</div>
                  </a>
                </li>
              </ul>
            </li>

            <li class="menu-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
              <a href="{{ route('reports.index') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
                <div class="text-truncate">Rapports</div>
              </a>
            </li>
            <li class="menu-item">
              <a href="{{ route('display.index') }}" class="menu-link" target="_blank">
                <i class="menu-icon tf-icons bx bx-tv"></i>
                <div class="text-truncate">Écran d'appel</div>
              </a>
            </li>
            @endif
          </ul>
        </aside>
        <!-- / Menu -->

        <!-- Layout container -->
        <div class="layout-page">
          <!-- Navbar -->

          <nav
            class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme"
            id="layout-navbar">
            <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
              <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
                <i class="icon-base bx bx-menu icon-md"></i>
              </a>
            </div>

            <div class="navbar-nav-right d-flex align-items-center justify-content-end" id="navbar-collapse">
              <ul class="navbar-nav flex-row align-items-center ms-auto">
                <!-- User -->
                <li class="nav-item navbar-dropdown dropdown-user dropdown">
                  <a
                    class="nav-link dropdown-toggle hide-arrow p-0"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                      <img src="{{ auth()->user()?->avatar_url ?? asset('assets/img/avatars/1.png') }}" alt class="w-px-40 h-auto rounded-circle" />
                    </div>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <a class="dropdown-item" href="#">
                        <div class="d-flex">
                          <div class="flex-shrink-0 me-3">
                            <div class="avatar avatar-online">
                              <img src="{{ auth()->user()?->avatar_url ?? asset('assets/img/avatars/1.png') }}" alt class="w-px-40 h-auto rounded-circle" />
                            </div>
                          </div>
                          <div class="flex-grow-1">
                            <h6 class="mb-0">{{ auth()->user()?->full_name ?? 'Utilisateur' }}</h6>
                            <small class="text-body-secondary">{{ auth()->user()?->role_label ?? '' }}</small>
                          </div>
                        </div>
                      </a>
                    </li>
                    <li>
                      <div class="dropdown-divider my-1"></div>
                    </li>
                    <li>
                      <a class="dropdown-item" href="{{ route('profile.edit') }}">
                        <i class="icon-base bx bx-user icon-md me-3"></i><span>Mon profil</span>
                      </a>
                    </li>
                    <li>
                      <div class="dropdown-divider my-1"></div>
                    </li>
                    <li>
                      <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                          <i class="icon-base bx bx-power-off icon-md me-3"></i><span>Déconnexion</span>
                        </button>
                      </form>
                    </li>
                  </ul>
                </li>
                <!--/ User -->
              </ul>
            </div>
          </nav>

          <!-- / Navbar -->

          <!-- Content wrapper -->
            @yield('content')
          <!-- / Content wrapper -->
        </div>
        <!-- / Layout page -->
      </div>

      <!-- Overlay -->
      <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <!-- / Layout wrapper -->



    <!-- Core JS -->

    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>

    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>

    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>

    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>

    <!-- Main JS -->

    <script src="{{ asset('assets/js/main.js') }}"></script>

    @include('layout._confirm-delete')

    <!-- Page JS -->
    @yield('scripts')
  </body>
</html>
