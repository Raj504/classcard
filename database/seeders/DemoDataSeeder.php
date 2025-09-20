<?php

namespace Database\Seeders;

use App\Models\FormData;
use App\Models\FormOption;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Tenants 1..3
        foreach ([1,2,3] as $tenant) {
            // Users
            $users = User::factory()->count(200)->create([
                'tenant_id' => $tenant,
            ]);

            // Options
            $labels = collect(['math', 'science', 'english', 'history', 'physics', 'chemistry', 'biology', 'algebra', 'geometry', 'calculus'])
                ->map(fn ($l) => FormOption::create(['tenant_id' => $tenant, 'label' => $l]));

            foreach ($users as $u) {
                $pick = $labels->random(rand(1, 4));
                foreach ($pick as $opt) {
                    FormData::firstOrCreate([
                        'tenant_id' => $tenant,
                        'user_id' => $u->id,
                        'option_id' => $opt->id,
                    ]);
                }
            }
        }
    }
}
