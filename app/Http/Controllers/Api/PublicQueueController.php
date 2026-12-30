<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Support\QueueException;
use App\Support\TicketIssuer;
use App\Support\TicketPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicQueueController extends Controller
{
    public function services(): JsonResponse
    {
        $services = Service::query()
            ->where('is_active', true)
            ->with(['prestations' => function ($query) {
                $query->where('is_active', true)->ordered();
            }])
            ->ordered()
            ->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'code' => $service->code,
                'prefix' => $service->prefix,
                'description' => $service->description,
                'prestations' => $service->prestations->map(fn (Prestation $prestation) => [
                    'id' => $prestation->id,
                    'name' => $prestation->name,
                    'code' => $prestation->code,
                    'description' => $prestation->description,
                    'estimated_duration' => $prestation->estimated_duration,
                ])->values(),
            ]);

        return response()->json(['data' => $services]);
    }

    public function store(Request $request, TicketIssuer $issuer, TicketPresenter $presenter): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')],
            'prestation_id' => [
                'required',
                'integer',
                Rule::exists('prestations', 'id')->where(function ($query) {
                    $query->where('service_id', request()->integer('service_id'));
                }),
            ],
            'priority' => ['sometimes', 'boolean'],
        ]);

        $service = Service::query()->findOrFail($validated['service_id']);
        $prestation = Prestation::query()->findOrFail($validated['prestation_id']);

        try {
            $ticket = $issuer->issue(
                $service,
                $prestation,
                (bool) ($validated['priority'] ?? false)
            );
        } catch (QueueException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $presenter->toArray($ticket)], 201);
    }

    public function show(string $token, TicketPresenter $presenter): JsonResponse
    {
        $ticket = Ticket::query()
            ->where('public_token', $token)
            ->firstOrFail();

        return response()->json(['data' => $presenter->toArray($ticket)]);
    }
}
