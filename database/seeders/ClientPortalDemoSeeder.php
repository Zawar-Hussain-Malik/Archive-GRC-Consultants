<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Engagement;
use App\Models\Enquiry;
use Illuminate\Database\Seeder;

class ClientPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo seeders are available only in local and testing environments.');
        }

        $northstar = $this->client([
            'reference' => 'CLI-DEMO-1001',
            'company' => 'Northstar Logistics Demo',
            'contact_name' => 'Priya Nair',
            'email' => 'priya.demo@northstarlogistics.test',
            'phone' => '+61 422 771 904',
            'website' => 'northstarlogistics.test',
            'industry' => 'Transport and Logistics',
            'location' => 'Melbourne, VIC',
            'status' => 'active',
            'owner' => 'Zawar Hussain',
            'source' => 'Demo data',
            'standards' => ['ISO 45001', 'ISO 9001'],
            'tags' => ['Client portal demo', 'Safety system'],
            'notes' => 'Demo client for checking the client portal dashboard, history, and request form.',
            'last_contact_at' => now()->subDays(4),
            'next_review_at' => now()->addDays(10),
        ]);

        $brightPath = $this->client([
            'reference' => 'CLI-DEMO-1002',
            'company' => 'BrightPath Care Demo',
            'contact_name' => 'Marcus Lee',
            'email' => 'marcus.demo@brightpathcare.test',
            'phone' => '+61 401 282 442',
            'industry' => 'Aged Care',
            'location' => 'Sydney, NSW',
            'status' => 'active',
            'owner' => 'Zawar Hussain',
            'source' => 'Demo data',
            'standards' => ['Aged Care Quality Standards', 'NDIS Practice Standards'],
            'tags' => ['Client portal demo', 'Maintenance'],
            'notes' => 'Second demo client used to visually confirm client data separation.',
            'last_contact_at' => now()->subDays(8),
            'next_review_at' => now()->addDays(18),
        ]);

        $northstarUser = $this->clientUser($northstar, [
            'name' => 'Priya Nair',
            'email' => 'northstar.client@example.com',
        ]);

        $brightPathUser = $this->clientUser($brightPath, [
            'name' => 'Marcus Lee',
            'email' => 'brightpath.client@example.com',
        ]);

        $this->engagements($northstar, [
            [
                'framework' => 'ISO 45001',
                'service' => 'Gap Assessment',
                'status' => 'completed',
                'progress_percentage' => 100,
                'notes' => 'Initial safety system gap assessment completed across two depots.',
                'started_at' => now()->subDays(42),
                'completed_at' => now()->subDays(30),
            ],
            [
                'framework' => 'ISO 45001',
                'service' => 'Implementation Support',
                'status' => 'in_progress',
                'progress_percentage' => 64,
                'notes' => 'Hazard register, consultation records, and incident workflow are being aligned.',
                'started_at' => now()->subDays(26),
                'completed_at' => null,
            ],
            [
                'framework' => 'ISO 45001',
                'service' => 'Internal Audit',
                'status' => 'not_started',
                'progress_percentage' => 0,
                'notes' => 'Internal audit scheduled after implementation evidence is in place.',
                'started_at' => now()->addDays(14),
                'completed_at' => null,
            ],
            [
                'framework' => 'ISO 9001',
                'service' => 'Risk Documentation',
                'status' => 'on_hold',
                'progress_percentage' => 25,
                'notes' => 'Quality risk register refresh paused until the safety system sprint is complete.',
                'started_at' => now()->subDays(12),
                'completed_at' => null,
            ],
        ]);

        $this->engagements($brightPath, [
            [
                'framework' => 'Aged Care Quality Standards',
                'service' => 'Ongoing Maintenance',
                'status' => 'in_progress',
                'progress_percentage' => 82,
                'notes' => 'Quarterly evidence review underway, with open actions being closed before governance review.',
                'started_at' => now()->subDays(55),
                'completed_at' => null,
            ],
            [
                'framework' => 'Aged Care Quality Standards',
                'service' => 'Internal Audit',
                'status' => 'completed',
                'progress_percentage' => 100,
                'notes' => 'Internal audit completed; minor actions captured in the improvement register.',
                'started_at' => now()->subDays(75),
                'completed_at' => now()->subDays(61),
            ],
            [
                'framework' => 'NDIS Practice Standards',
                'service' => 'Certification Audit Support',
                'status' => 'not_started',
                'progress_percentage' => 0,
                'notes' => 'Readiness support planned for the next audit window.',
                'started_at' => now()->addDays(21),
                'completed_at' => null,
            ],
        ]);

        $this->portalRequest($northstar, $northstarUser, [
            'reference' => 'REQ-DEMO-2001',
            'framework' => 'ISO 45001',
            'service' => 'Certification Audit Support',
            'message' => 'Demo portal request: please help us prepare the evidence pack for certification audit support.',
            'company_size' => '51-200',
            'current_compliance_state' => 'has_system_needs_review',
            'need_driver' => 'client_requirement',
        ]);

        $this->portalRequest($brightPath, $brightPathUser, [
            'reference' => 'REQ-DEMO-2002',
            'framework' => 'Aged Care Quality Standards',
            'service' => 'Ongoing Maintenance',
            'message' => 'Demo portal request: please review the latest policy updates before our next governance meeting.',
            'company_size' => '201-500',
            'current_compliance_state' => 'certified_needs_maintenance',
            'need_driver' => 'internal_initiative',
        ]);
    }

    private function client(array $payload): Client
    {
        $client = Client::withTrashed()->firstOrCreate(
            ['reference' => $payload['reference']],
            $payload,
        );

        $client->contacts()->firstOrCreate(
            ['email' => $client->email],
            [
                'name' => $client->contact_name,
                'phone' => $client->phone,
                'is_primary' => true,
            ],
        );

        return $client;
    }

    private function clientUser(Client $client, array $payload): ClientUser
    {
        return ClientUser::firstOrCreate(
            ['email' => $payload['email']],
            [
                'client_id' => $client->id,
                'name' => $payload['name'],
                'password' => 'ClientDemo!2026',
                'is_active' => true,
            ],
        );
    }

    private function engagements(Client $client, array $engagements): void
    {
        foreach ($engagements as $engagement) {
            Engagement::firstOrCreate(
                [
                    'client_id' => $client->id,
                    'framework' => $engagement['framework'],
                    'service' => $engagement['service'],
                ],
                $engagement,
            );
        }
    }

    private function portalRequest(Client $client, ClientUser $clientUser, array $payload): void
    {
        $enquiry = Enquiry::withTrashed()->firstOrCreate(
            ['reference' => $payload['reference']],
            [
                'name' => $clientUser->name,
                'email' => $clientUser->email,
                'phone' => $client->phone,
                'company' => $client->company,
                'framework' => $payload['framework'],
                'service' => $payload['service'],
                'company_size' => $payload['company_size'],
                'current_compliance_state' => $payload['current_compliance_state'],
                'need_driver' => $payload['need_driver'],
                'message' => $payload['message'],
                'source_page' => 'client-portal',
                'source' => 'portal',
                'status' => 'new',
                'priority' => 'medium',
                'client_id' => $client->id,
                'client_user_id' => $clientUser->id,
                'tags' => ['portal', 'demo'],
            ],
        );

        $enquiry->activities()->firstOrCreate(
            ['type' => 'created', 'author' => $clientUser->name],
            ['body' => "Demo request submitted from the client portal by {$clientUser->name}."],
        );
    }
}
