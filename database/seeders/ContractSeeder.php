<?php

namespace Database\Seeders;

use App\Models\Contract;
use Illuminate\Database\Seeder;

class ContractSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Contract::query()->firstOrCreate(
            ['number' => 'DEMO-001'],
            ['title' => 'Contrato de demonstração'],
        );
    }
}
