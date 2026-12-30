<?php

namespace App\Http\Controllers;

use App\Models\Prestation;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrestationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Prestation::query()->with('service.direction')->ordered();

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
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

        return view('prestations.index', [
            'prestations' => $query->paginate(20)->withQueryString(),
            'services' => Service::query()->with('direction')->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('prestations.create', [
            'services' => Service::query()->with('direction')->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules());

        Prestation::query()->create($validated);

        return redirect()
            ->route('prestations.index')
            ->with('success', 'Prestation créée avec succès.');
    }

    public function edit(Prestation $prestation): View
    {
        return view('prestations.edit', [
            'prestation' => $prestation,
            'services' => Service::query()->with('direction')->ordered()->get(),
        ]);
    }

    public function update(Request $request, Prestation $prestation): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules($prestation));

        $prestation->update($validated);

        return redirect()
            ->route('prestations.index')
            ->with('success', 'Prestation mise à jour avec succès.');
    }

    public function destroy(Prestation $prestation): RedirectResponse
    {
        if ($prestation->tickets()->exists()) {
            return redirect()
                ->route('prestations.index')
                ->with('error', 'Impossible de supprimer cette prestation car elle contient des tickets.');
        }

        $prestation->delete();

        return redirect()
            ->route('prestations.index')
            ->with('success', 'Prestation supprimée avec succès.');
    }

    private function normalizeOptionalFields(Request $request): void
    {
        if ($request->exists('description') && trim((string) $request->input('description')) === '') {
            $request->merge(['description' => null]);
        }

        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?Prestation $prestation = null): array
    {
        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')],
            'name' => ['required', 'string', 'max:200'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('prestations', 'code')->ignore($prestation?->id),
            ],
            'description' => ['nullable', 'string'],
            'estimated_duration' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
