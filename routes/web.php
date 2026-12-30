<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaisseController;
use App\Http\Controllers\CounterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\PrestationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Middleware\EnsureUserCanCallTickets;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/ecran', [DisplayController::class, 'index'])->name('display.index');
Route::get('/ecran/etat', [DisplayController::class, 'state'])->name('display.state');
Route::get('/suivi', [TrackingController::class, 'form'])->name('suivi.form');
Route::post('/suivi', [TrackingController::class, 'lookup'])->name('suivi.lookup');
Route::get('/suivi/{token}', [TrackingController::class, 'show'])->name('suivi.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware(EnsureUserCanCallTickets::class)->group(function () {
        Route::get('/caisse', [CaisseController::class, 'index'])->name('caisse.index');
        Route::get('/caisse/{counter}', [CaisseController::class, 'show'])->name('caisse.show');
        Route::get('/caisse/{counter}/etat', [CaisseController::class, 'state'])->name('caisse.state');
        Route::post('/caisse/{counter}/ouvrir', [CaisseController::class, 'open'])->name('caisse.open');
        Route::post('/caisse/{counter}/fermer', [CaisseController::class, 'close'])->name('caisse.close');
        Route::post('/caisse/{counter}/appeler', [CaisseController::class, 'callNext'])->name('caisse.call-next');
        Route::post('/caisse/{counter}/rappeler', [CaisseController::class, 'recall'])->name('caisse.recall');
        Route::post('/caisse/{counter}/demarrer', [CaisseController::class, 'start'])->name('caisse.start');
        Route::post('/caisse/{counter}/terminer', [CaisseController::class, 'finish'])->name('caisse.finish');
        Route::post('/caisse/{counter}/absent', [CaisseController::class, 'absent'])->name('caisse.absent');
        Route::post('/caisse/{counter}/remettre', [CaisseController::class, 'requeue'])->name('caisse.requeue');
        Route::post('/caisse/{counter}/annuler', [CaisseController::class, 'cancelCurrent'])->name('caisse.cancel');
        Route::post('/caisse/{counter}/transferer', [CaisseController::class, 'transfer'])->name('caisse.transfer');
        Route::post('/caisse/{counter}/tickets/{ticket}/appeler', [CaisseController::class, 'callTicket'])->name('caisse.call-ticket');
        Route::post('/caisse/{counter}/tickets/{ticket}/annuler', [CaisseController::class, 'cancelWaiting'])->name('caisse.cancel-waiting');
    });

    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/utilisateurs/admins', [UtilisateurController::class, 'admins'])->name('utilisateurs.admins');
        Route::get('/utilisateurs/agents', [UtilisateurController::class, 'agents'])->name('utilisateurs.agents');
        Route::put('/utilisateurs/{utilisateur}/guichet', [UtilisateurController::class, 'assignCounter'])->name('utilisateurs.assign-counter');
        Route::resource('utilisateurs', UtilisateurController::class)->except(['show']);
        Route::resource('directions', DirectionController::class)->except(['show']);
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::resource('prestations', PrestationController::class)->except(['show']);
        Route::put('/guichets/{guichet}/attribuer', [CounterController::class, 'assign'])->name('guichets.assign');
        Route::resource('guichets', CounterController::class)->except(['show']);
        Route::get('/tickets/en-cours', [TicketController::class, 'enCours'])->name('tickets.en-cours');
        Route::get('/tickets/traites', [TicketController::class, 'traites'])->name('tickets.traites');
        Route::get('/tickets/{ticket}/imprimer', [TicketController::class, 'print'])->name('tickets.print');
        Route::resource('tickets', TicketController::class)->except(['show']);
        Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/rapports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});
