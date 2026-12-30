<?php

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\Direction;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketNumberGenerator;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['login' => 'admin'],
            [
                'name' => 'Admin',
                'prenom' => 'Mairie',
                'email' => 'admin@mairie-man.test',
                'contact' => '0700000000',
                'matricule' => 'ADM-0001',
                'role' => User::ROLE_ADMIN,
                'password' => 'password',
            ]
        );

        $caisse = User::query()->updateOrCreate(
            ['login' => 'caisse'],
            [
                'name' => 'Kouassi',
                'prenom' => 'Awa',
                'email' => 'caisse@mairie-man.test',
                'contact' => '0700000001',
                'matricule' => 'CAI-0001',
                'role' => User::ROLE_CAISSE,
                'password' => 'password',
            ]
        );

        $agent = User::query()->updateOrCreate(
            ['login' => 'agent'],
            [
                'name' => 'Yao',
                'prenom' => 'Koffi',
                'email' => 'agent@mairie-man.test',
                'contact' => '0700000002',
                'matricule' => 'AGT-0001',
                'role' => User::ROLE_AGENT,
                'password' => 'password',
            ]
        );

        $directions = [
            ['name' => 'Direction Générale', 'code' => 'DG', 'sort_order' => 1],
            ['name' => 'Direction des Ressources Humaines', 'code' => 'DRH', 'sort_order' => 2],
            ['name' => 'Direction Financière', 'code' => 'DFI', 'sort_order' => 3],
            ['name' => 'Direction Technique', 'code' => 'DT', 'sort_order' => 4],
        ];

        foreach ($directions as $direction) {
            Direction::query()->updateOrCreate(
                ['code' => $direction['code']],
                [
                    'name' => $direction['name'],
                    'description' => null,
                    'is_active' => true,
                    'sort_order' => $direction['sort_order'],
                ]
            );
        }

        $services = [
            ['direction_code' => 'DG', 'name' => 'Secrétariat général', 'code' => 'SG', 'prefix' => 'SG', 'sort_order' => 1],
            ['direction_code' => 'DRH', 'name' => 'Service du personnel', 'code' => 'PERS', 'prefix' => 'RH', 'sort_order' => 1],
            ['direction_code' => 'DFI', 'name' => 'Service de la solde', 'code' => 'SOLDE', 'prefix' => 'SOL', 'sort_order' => 1],
            ['direction_code' => 'DT', 'name' => 'Service voirie', 'code' => 'VOIR', 'prefix' => 'VR', 'sort_order' => 1],
        ];

        foreach ($services as $service) {
            $direction = Direction::query()->where('code', $service['direction_code'])->first();

            if ($direction === null) {
                continue;
            }

            Service::query()->updateOrCreate(
                ['code' => $service['code']],
                [
                    'direction_id' => $direction->id,
                    'name' => $service['name'],
                    'prefix' => $service['prefix'],
                    'description' => null,
                    'is_active' => true,
                    'sort_order' => $service['sort_order'],
                ]
            );
        }

        $prestations = [
            ['service_code' => 'SG', 'name' => 'Dépôt de courrier', 'code' => 'COURRIER', 'estimated_duration' => 10, 'sort_order' => 1],
            ['service_code' => 'PERS', 'name' => 'Attestation de travail', 'code' => 'ATT-TRAV', 'estimated_duration' => 15, 'sort_order' => 1],
            ['service_code' => 'SOLDE', 'name' => 'Demande de bulletin de paie', 'code' => 'BULL-PAIE', 'estimated_duration' => 20, 'sort_order' => 1],
            ['service_code' => 'VOIR', 'name' => 'Autorisation de voirie', 'code' => 'AUT-VOIR', 'estimated_duration' => 30, 'sort_order' => 1],
            ['service_code' => 'NAIS', 'name' => 'Copie d\'acte de naissance', 'code' => 'ACTE-NAIS', 'estimated_duration' => 15, 'sort_order' => 1],
        ];

        foreach ($prestations as $prestation) {
            $service = Service::query()->where('code', $prestation['service_code'])->first();

            if ($service === null) {
                continue;
            }

            Prestation::query()->updateOrCreate(
                ['code' => $prestation['code']],
                [
                    'service_id' => $service->id,
                    'name' => $prestation['name'],
                    'description' => null,
                    'estimated_duration' => $prestation['estimated_duration'],
                    'is_active' => true,
                    'sort_order' => $prestation['sort_order'],
                ]
            );
        }

        $counters = [
            ['service_code' => 'SG', 'name' => 'Guichet secrétariat 1', 'code' => 'SG-G1', 'user_id' => $agent->id, 'sort_order' => 1],
            ['service_code' => 'PERS', 'name' => 'Guichet personnel 1', 'code' => 'RH-G1', 'user_id' => $caisse->id, 'sort_order' => 1],
            ['service_code' => 'SOLDE', 'name' => 'Guichet solde 1', 'code' => 'SOL-G1', 'user_id' => null, 'sort_order' => 1],
            ['service_code' => 'VOIR', 'name' => 'Guichet voirie 1', 'code' => 'VR-G1', 'user_id' => null, 'sort_order' => 1],
        ];

        foreach ($counters as $counter) {
            $service = Service::query()->where('code', $counter['service_code'])->first();

            if ($service === null) {
                continue;
            }

            Counter::query()->updateOrCreate(
                ['code' => $counter['code']],
                [
                    'service_id' => $service->id,
                    'user_id' => $counter['user_id'],
                    'name' => $counter['name'],
                    'is_active' => true,
                    'is_open' => true,
                    'sort_order' => $counter['sort_order'],
                ]
            );
        }

        if (Ticket::query()->exists()) {
            return;
        }

        $generator = app(TicketNumberGenerator::class);
        $seedTickets = [
            ['prestation_code' => 'COURRIER', 'priority' => false, 'status' => Ticket::STATUS_EN_ATTENTE],
            ['prestation_code' => 'COURRIER', 'priority' => true, 'status' => Ticket::STATUS_EN_ATTENTE],
            ['prestation_code' => 'ATT-TRAV', 'priority' => false, 'status' => Ticket::STATUS_TRAITE],
        ];

        foreach ($seedTickets as $seedTicket) {
            $prestation = Prestation::query()->where('code', $seedTicket['prestation_code'])->first();

            if ($prestation === null) {
                continue;
            }

            Ticket::query()->create([
                'service_id' => $prestation->service_id,
                'prestation_id' => $prestation->id,
                'counter_id' => null,
                'number' => $generator->next($prestation->service),
                'status' => $seedTicket['status'],
                'priority' => $seedTicket['priority'],
                'public_token' => Str::lower(Str::random(40)),
            ]);
        }
    }
}
