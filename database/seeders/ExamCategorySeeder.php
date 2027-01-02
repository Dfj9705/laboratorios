<?php

namespace Database\Seeders;

use App\Models\ExamCategory;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class ExamCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Hematología',
            'Inmunohematología',
            'Coagulación',
            'Urología',
            'Química urinaria',
            'Electrolitos',
            'Inmunología y serología',
            'Química sanguínea',
            'Enzimas',
            'Hormonas',
            'Marcadores tumorales',
            'Líquidos',
            'Coprología',
            'Microbiología',
        ];

        $organizations = Organization::query()
            ->where('is_active', true)
            ->whereHas(
                'brands.branches.modules',
                fn (Builder $query) => $query->where('modules.code', 'laboratory')
            )
            ->get();

        foreach ($organizations as $organization) {
            foreach ($categories as $index => $category) {
                ExamCategory::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'name' => $category,
                    ],
                    [
                        'sort_order' => ($index + 1) * 10,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
