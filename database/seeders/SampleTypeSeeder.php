<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\SampleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class SampleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $sampleTypes = [
            'Sangre total',
            'Suero',
            'Plasma',
            'Orina',
            'Heces',
            'Hisopado',
            'Esputo',
            'Secreción',
            'Líquido cefalorraquídeo',
            'Líquido pleural',
            'Líquido sinovial',
            'Líquido ascítico',
        ];

        $organizations = Organization::query()
            ->where('is_active', true)
            ->whereHas(
                'brands.branches.modules',
                fn (Builder $query) => $query->where('modules.code', 'laboratory')
            )
            ->get();

        foreach ($organizations as $organization) {
            foreach ($sampleTypes as $sampleType) {
                SampleType::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'name' => $sampleType,
                    ],
                    [
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
