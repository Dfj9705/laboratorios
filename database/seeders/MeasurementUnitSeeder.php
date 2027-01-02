<?php

namespace Database\Seeders;

use App\Models\MeasurementUnit;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class MeasurementUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            'mg/dL' => 'Miligramos por decilitro',
            'g/dL' => 'Gramos por decilitro',
            'mg/L' => 'Miligramos por litro',
            'g/L' => 'Gramos por litro',
            'µg/dL' => 'Microgramos por decilitro',
            'ng/mL' => 'Nanogramos por mililitro',
            'pg/mL' => 'Picogramos por mililitro',
            'mmol/L' => 'Milimoles por litro',
            'mEq/L' => 'Miliequivalentes por litro',
            'U/L' => 'Unidades por litro',
            'UI/L' => 'Unidades internacionales por litro',
            'mUI/L' => 'Miliunidades internacionales por litro',
            '%' => 'Porcentaje',
            'mL' => 'Mililitros',
            's' => 'Segundos',
            'células/µL' => 'Células por microlitro',
        ];

        $organizations = Organization::query()
            ->where('is_active', true)
            ->whereHas(
                'brands.branches.modules',
                fn(Builder $query) =>
                    $query->where('modules.code', 'laboratory')
            )
            ->get();

        foreach ($organizations as $organization) {
            foreach ($units as $symbol => $name) {
                MeasurementUnit::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'symbol' => $symbol,
                    ],
                    [
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
