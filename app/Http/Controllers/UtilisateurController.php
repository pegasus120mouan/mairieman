<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UtilisateurController extends Controller
{
    public function index(Request $request): View
    {
        return $this->renderListe($request, null, 'utilisateurs.index', 'Liste des utilisateurs');
    }

    public function admins(Request $request): View
    {
        return $this->renderListe($request, User::ROLE_ADMIN, 'utilisateurs.admins', 'Administrateurs', User::ROLE_ADMIN);
    }

    public function agents(Request $request): View
    {
        return $this->renderListe($request, User::ROLE_AGENT, 'utilisateurs.agents', 'Agents', User::ROLE_AGENT);
    }

    public function create(): View
    {
        return view('utilisateurs.create', [
            'roles' => $this->roleOptions(),
            'defaultRole' => old('role', User::ROLE_AGENT),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules());

        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $user = new User;
        $user->name = $validated['name'];
        $user->prenom = $validated['prenom'] ?? null;
        $user->login = $validated['login'];
        $user->email = $validated['email'] ?? null;
        $user->contact = $validated['contact'] ?? null;
        $user->matricule = $validated['matricule'] ?? null;
        $user->role = $validated['role'];
        $user->password = $validated['password'];
        $user->code_pin = $pin;

        if ($request->hasFile('avatar')) {
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        $redirect = $validated['role'] === User::ROLE_ADMIN
            ? redirect()->route('utilisateurs.admins')
            : redirect()->route('utilisateurs.index');

        return $redirect
            ->with('code_pin_clair', $pin)
            ->with('success', 'Utilisateur créé avec succès.');
    }

    public function edit(User $utilisateur): View
    {
        return view('utilisateurs.edit', [
            'utilisateur' => $utilisateur,
            'roles' => $this->roleOptions(),
        ]);
    }

    public function update(Request $request, User $utilisateur): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules($utilisateur));

        $utilisateur->name = $validated['name'];
        $utilisateur->prenom = $validated['prenom'] ?? null;
        $utilisateur->login = $validated['login'];
        $utilisateur->email = $validated['email'] ?? null;
        $utilisateur->contact = $validated['contact'] ?? null;
        $utilisateur->matricule = $validated['matricule'] ?? null;
        $utilisateur->role = $validated['role'];

        if ($request->hasFile('avatar')) {
            $utilisateur->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        if (! empty($validated['password'])) {
            $utilisateur->password = $validated['password'];
        }

        $utilisateur->save();

        return redirect()
            ->route($utilisateur->role === User::ROLE_ADMIN ? 'utilisateurs.admins' : 'utilisateurs.index')
            ->with('success', 'Utilisateur mis à jour avec succès.');
    }

    public function destroy(Request $request, User $utilisateur): RedirectResponse
    {
        if ($utilisateur->id === $request->user()?->id) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $utilisateur->delete();

        return back()->with('success', 'Utilisateur supprimé avec succès.');
    }

    public function assignCounter(Request $request, User $utilisateur): RedirectResponse
    {
        abort_unless($utilisateur->canBeAssignedToCounter(), 403);

        if ($request->exists('counter_id') && trim((string) $request->input('counter_id')) === '') {
            $request->merge(['counter_id' => null]);
        }

        $validated = $request->validate([
            'counter_id' => ['nullable', 'integer', Rule::exists('counters', 'id')],
        ]);

        if (! empty($validated['counter_id'])) {
            $counter = Counter::query()->findOrFail($validated['counter_id']);

            if ($counter->user_id && (int) $counter->user_id !== (int) $utilisateur->id) {
                return redirect()
                    ->route('utilisateurs.agents')
                    ->with('error', 'Ce guichet est déjà attribué à un autre agent.');
            }
        }

        Counter::query()
            ->where('user_id', $utilisateur->id)
            ->update(['user_id' => null]);

        if (! empty($validated['counter_id'])) {
            Counter::query()
                ->whereKey($validated['counter_id'])
                ->update(['user_id' => $utilisateur->id]);
        }

        return redirect()
            ->route('utilisateurs.agents')
            ->with('success', 'Guichet attribué avec succès.');
    }

    private function renderListe(
        Request $request,
        ?string $role,
        string $view,
        string $title,
        ?string $defaultRole = null
    ): View {
        $query = User::query()->with('counter')->orderBy('name');

        if (! is_null($role)) {
            $query->where('role', $role);
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('prenom', 'like', "%{$q}%")
                    ->orWhere('login', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('contact', 'like', "%{$q}%")
                    ->orWhere('matricule', 'like', "%{$q}%");
            });
        }

        return view($view, [
            'title' => $title,
            'utilisateurs' => $query->paginate(20)->withQueryString(),
            'roles' => $this->roleOptions(),
            'defaultRole' => old('role', $defaultRole ?? User::ROLE_AGENT),
            'counters' => Counter::query()->with(['service', 'user'])->ordered()->get(),
        ]);
    }

    private function normalizeOptionalFields(Request $request): void
    {
        foreach (['prenom', 'email', 'contact', 'matricule'] as $field) {
            if ($request->exists($field) && trim((string) $request->input($field)) === '') {
                $request->merge([$field => null]);
            }
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?User $utilisateur = null): array
    {
        $passwordRules = $utilisateur
            ? ['nullable', 'string', 'min:6', 'confirmed']
            : ['required', 'string', 'min:6', 'confirmed'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'prenom' => ['nullable', 'string', 'max:255'],
            'login' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'login')->ignore($utilisateur?->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($utilisateur?->id),
            ],
            'contact' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'contact')->ignore($utilisateur?->id),
            ],
            'matricule' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'matricule')->ignore($utilisateur?->id),
            ],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => $passwordRules,
            'avatar' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function roleOptions(): array
    {
        return [
            User::ROLE_ADMIN => 'Administrateur',
            User::ROLE_CAISSE => 'Caisse',
            User::ROLE_AGENT => 'Agent',
        ];
    }
}
