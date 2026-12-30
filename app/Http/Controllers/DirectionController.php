<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DirectionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Direction::query()->ordered();

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        if ($request->filled('statut')) {
            $query->where('is_active', $request->string('statut')->toString() === 'actif');
        }

        return view('directions.index', [
            'directions' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('directions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules());

        Direction::query()->create($validated);

        return redirect()
            ->route('directions.index')
            ->with('success', 'Direction créée avec succès.');
    }

    public function edit(Direction $direction): View
    {
        return view('directions.edit', [
            'direction' => $direction,
        ]);
    }

    public function update(Request $request, Direction $direction): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->rules($direction));

        $direction->update($validated);

        return redirect()
            ->route('directions.index')
            ->with('success', 'Direction mise à jour avec succès.');
    }

    public function destroy(Direction $direction): RedirectResponse
    {
        if ($direction->services()->exists()) {
            return redirect()
                ->route('directions.index')
                ->with('error', 'Impossible de supprimer cette direction car elle contient des services.');
        }

        $direction->delete();

        return redirect()
            ->route('directions.index')
            ->with('success', 'Direction supprimée avec succès.');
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
    private function rules(?Direction $direction = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('directions', 'code')->ignore($direction?->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
