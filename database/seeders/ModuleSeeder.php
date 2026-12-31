<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'laboratory' => 'Laboratorio',
            'sanatorium' => 'Sanatorio',
            'pharmacy' => 'Farmacia',
            'administration' => 'Administración',
        ];

        foreach ($modules as $code => $name) {
            Module::updateOrCreate(
                ['code' => $code],
                ['name' => $name],
            );
        }
    }
}
