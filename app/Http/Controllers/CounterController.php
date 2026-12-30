<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\User;
use App\Support\CounterCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CounterController extends Controller
{
    public function index(Request $request): View
    {
        $query = Counter::query()->with(['service', 'user', 'prestations'])->ordered();

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhereHas('service', function ($serviceQuery) use ($q) {
                        $serviceQuery->where('name', 'like', "%{$q}%")
                            ->orWhere('code', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('statut')) {
            $query->where('is_active', $request->string('statut')->toString() === 'actif');
        }

        if ($request->filled('service_id')) {
            $query->where('service_id', $request->integer('service_id'));
        }

        return view('guichets.index', [
            'counters' => $query->paginate(20)->withQueryString(),
            'services' => Service::query()->ordered()->get(),
            'agents' => $this->availableUsers(),
            'assignableAgents' => $this->assignableUsers(),
            'prestations' => Prestation::query()->with('service')->ordered()->get(),
            'nextCounterCode' => app(CounterCodeGenerator::class)->next(),
        ]);
    }

    public function create(): View
    {
        return view('guichets.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules(), $this->messages());
        $validated['code'] = app(CounterCodeGenerator::class)->next();
        $counter = Counter::query()->create($this->counterAttributes($validated));
        $counter->prestations()->sync($validated['prestation_ids'] ?? []);

        return redirect()
            ->route('guichets.index')
            ->with('success', 'Guichet créé avec succès.');
    }

    public function edit(Counter $guichet): View
    {
        return view('guichets.edit', [
            'counter' => $guichet->load('prestations'),
            ...$this->formData($guichet),
        ]);
    }

    public function update(Request $request, Counter $guichet): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules($guichet), $this->messages());
        $validated['code'] = $guichet->code;
        $guichet->update($this->counterAttributes($validated));
        $guichet->prestations()->sync($validated['prestation_ids'] ?? []);

        return redirect()
            ->route('guichets.index')
            ->with('success', 'Guichet mis à jour avec succès.');
    }

    public function destroy(Counter $guichet): RedirectResponse
    {
        if ($guichet->tickets()->exists()) {
            return redirect()
                ->route('guichets.index')
                ->with('error', 'Impossible de supprimer ce guichet car il contient des tickets.');
        }

        $guichet->delete();

        return redirect()
            ->route('guichets.index')
            ->with('success', 'Guichet supprimé avec succès.');
    }

    public function assign(Request $request, Counter $guichet): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', User::counterAssignableRoles())),
                Rule::unique('counters', 'user_id')->ignore($guichet->id),
            ],
        ], $this->messages());

        $guichet->update([
            'user_id' => $validated['user_id'] ?? null,
        ]);

        return redirect()
            ->route('guichets.index')
            ->with('success', 'Guichet attribué avec succès.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Counter $counter = null): array
    {
        return [
            'services' => Service::query()->ordered()->get(),
            'prestations' => Prestation::query()->with('service')->ordered()->get(),
            'agents' => $this->availableUsers($counter),
            'nextCounterCode' => app(CounterCodeGenerator::class)->next(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function assignableUsers()
    {
        return User::query()
            ->with('counter')
            ->whereIn('role', User::counterAssignableRoles())
            ->orderBy('name')
            ->orderBy('prenom')
            ->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function availableUsers(?Counter $counter = null)
    {
        return User::query()
            ->whereIn('role', User::counterAssignableRoles())
            ->where(function ($query) use ($counter) {
                $query->whereDoesntHave('counter');

                if ($counter?->user_id) {
                    $query->orWhere('id', $counter->user_id);
                }
            })
            ->orderBy('name')
            ->orderBy('prenom')
            ->get();
    }

    private function normalizeOptionalFields(Request $request): void
    {
        if ($request->exists('user_id') && trim((string) $request->input('user_id')) === '') {
            $request->merge(['user_id' => null]);
        }

        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'is_open' => $request->boolean('is_open'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?Counter $counter = null): array
    {
        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereIn('role', User::counterAssignableRoles())),
                Rule::unique('counters', 'user_id')->ignore($counter?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
            'is_open' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'prestation_ids' => ['nullable', 'array'],
            'prestation_ids.*' => [
                'integer',
                Rule::exists('prestations', 'id')->where(function ($query) {
                    $query->where('service_id', request()->integer('service_id'));
                }),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function counterAttributes(array $validated): array
    {
        unset($validated['prestation_ids']);

        return $validated;
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'user_id.unique' => 'Cet agent est déjà affecté à un autre guichet.',
        ];
    }
}
