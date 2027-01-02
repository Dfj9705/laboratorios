<?php

namespace Tests\Feature;

use App\Filament\Resources\MeasurementUnits\Pages\CreateMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\MeasurementUnitResource;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Module;
use App\Models\Organization;
use App\Models\MeasurementUnit;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\MeasurementUnitSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MeasurementUnitTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected Organization $otherOrganization;

    protected Branch $branch;

    protected Branch $secondBranch;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            ModuleSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $this->organization = Organization::create([
            'name' => 'Organización A',
        ]);

        $this->otherOrganization = Organization::create([
            'name' => 'Organización B',
        ]);

        $this->branch = $this->createBranch(
            $this->organization,
            'TEST01'
        );

        $this->secondBranch = $this->createBranch(
            $this->organization,
            'TEST02'
        );

        $this->user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->user->givePermissionTo([
            'measurement_units.view',
            'measurement_units.create',
            'measurement_units.update',
        ]);

        $this->user->branches()->attach([
            $this->branch->id,
            $this->secondBranch->id,
        ]);

        $this->actingAs($this->user);

        Filament::setCurrentPanel(
            Filament::getPanel('admin')
        );

        app(BranchContext::class)->select(
            $this->user,
            $this->branch->id
        );
    }

    private function createBranch(
        Organization $organization,
        string $code
    ): Branch {
        $brand = Brand::create([
            'organization_id' => $organization->id,
            'name' => "Marca {$code}",
        ]);

        $branch = Branch::create([
            'brand_id' => $brand->id,
            'code' => $code,
            'name' => "Sucursal {$code}",
        ]);

        $branch->modules()->attach(
            Module::where('code', 'laboratory')->firstOrFail()
        );

        return $branch;
    }

    public function test_measurement_units_are_shared_between_branches(): void
    {
        $measurementUnit = MeasurementUnit::factory()
            ->for($this->organization)
            ->create();

        app(BranchContext::class)->select(
            $this->user,
            $this->secondBranch->id
        );

        $this->assertTrue(
            MeasurementUnitResource::getEloquentQuery()
                ->whereKey($measurementUnit->id)
                ->exists()
        );
    }

    public function test_measurement_units_from_other_organizations_are_inaccessible(): void
    {
        $measurementUnit = MeasurementUnit::factory()
            ->for($this->otherOrganization)
            ->create();

        $this->assertFalse(
            $this->user->can('view', $measurementUnit)
        );

        $this->assertFalse(
            MeasurementUnitResource::getEloquentQuery()
                ->whereKey($measurementUnit->id)
                ->exists()
        );

        $this->get(MeasurementUnitResource::getUrl(
            'edit',
            ['record' => $measurementUnit->id],
            panel: 'admin'
        ))->assertNotFound();
    }

    public function test_disabled_module_prevents_category_access(): void
    {
        $this->branch->modules()->detach();

        $this->assertFalse(
            $this->user->can('viewAny', MeasurementUnit::class)
        );

        $this->get(MeasurementUnitResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_user_without_permission_cannot_access_measurement_units(): void
    {
        $this->user->revokePermissionTo('measurement_units.view');

        $this->get(MeasurementUnitResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_organization_is_assigned_from_active_branch(): void
    {
        Livewire::test(CreateMeasurementUnit::class)
            ->fillForm([
                'name' => 'Miligramos por decilitro',
                'symbol' => 'mg/dL',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('measurement_units', [
            'organization_id' => $this->organization->id,
            'name' => 'Miligramos por decilitro',
            'symbol' => 'mg/dL',
        ]);
    }
    public function test_duplicate_symbol_is_rejected(): void
    {
        MeasurementUnit::factory()
            ->for($this->organization)
            ->create([
                'symbol' => 'mg/dL',
            ]);

        Livewire::test(CreateMeasurementUnit::class)
            ->fillForm([
                'name' => 'Miligramos por decilitro',
                'symbol' => 'mg/dL',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'symbol' => 'unique',
            ]);

        $this->assertDatabaseCount('measurement_units', 1);
    }

    public function test_category_seeder_does_not_create_duplicates(): void
    {
        $this->seed(MeasurementUnitSeeder::class);
        $this->assertDatabaseCount('measurement_units', 16);

        $this->seed(MeasurementUnitSeeder::class);
        $this->assertDatabaseCount('measurement_units', 16);

        $this->assertFalse(
            MeasurementUnit::where(
                'organization_id',
                $this->otherOrganization->id
            )->exists()
        );
    }
}
