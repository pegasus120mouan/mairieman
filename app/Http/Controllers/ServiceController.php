<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Service::query()->with('direction')->ordered();

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('prefix', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('direction', function ($directionQuery) use ($q) {
                        $directionQuery->where('name', 'like', "%{$q}%")
                            ->orWhere('code', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('statut')) {
            $query->where('is_active', $request->string('statut')->toString() === 'actif');
        }

        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }

        return view('services.index', [
            'services' => $query->paginate(20)->withQueryString(),
            'directions' => Direction::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('services.create', [
            'directions' => Direction::query()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules());

        Service::query()->create($validated);

        return redirect()
            ->route('services.index')
            ->with('success', 'Service créé avec succès.');
    }

    public function edit(Service $service): View
    {
        return view('services.edit', [
            'service' => $service,
            'directions' => Direction::query()->ordered()->get(),
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules($service));

        $service->update($validated);

        return redirect()
            ->route('services.index')
            ->with('success', 'Service mis à jour avec succès.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        if ($service->prestations()->exists()) {
            return redirect()
                ->route('services.index')
                ->with('error', 'Impossible de supprimer ce service car il contient des prestations.');
        }

        if ($service->tickets()->exists()) {
            return redirect()
                ->route('services.index')
                ->with('error', 'Impossible de supprimer ce service car il contient des tickets.');
        }

        if ($service->counters()->exists()) {
            return redirect()
                ->route('services.index')
                ->with('error', 'Impossible de supprimer ce service car il contient des guichets.');
        }

        $service->delete();

        return redirect()
            ->route('services.index')
            ->with('success', 'Service supprimé avec succès.');
    }

    private function normalizeOptionalFields(Request $request): void
    {
        if ($request->exists('description') && trim((string) $request->input('description')) === '') {
            $request->merge(['description' => null]);
        }

        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'code' => strtoupper(trim((string) $request->input('code'))),
            'prefix' => strtoupper(trim((string) $request->input('prefix'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?Service $service = null): array
    {
        return [
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('services', 'code')->ignore($service?->id),
            ],
            'prefix' => [
                'required',
                'string',
                'max:10',
                Rule::unique('services', 'prefix')->ignore($service?->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
