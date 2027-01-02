<?php

namespace Tests\Feature;

use App\Filament\Resources\SampleTypes\Pages\CreateSampleType;
use App\Filament\Resources\SampleTypes\SampleTypeResource;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Module;
use App\Models\Organization;
use App\Models\SampleType;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SampleTypeSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SampleTypeTest extends TestCase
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
            'sample_types.view',
            'sample_types.create',
            'sample_types.update',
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

    public function test_sample_types_are_shared_between_branches(): void
    {
        $sampleType = SampleType::factory()
            ->for($this->organization)
            ->create();

        app(BranchContext::class)->select(
            $this->user,
            $this->secondBranch->id
        );

        $this->assertTrue(
            SampleTypeResource::getEloquentQuery()
                ->whereKey($sampleType->id)
                ->exists()
        );
    }

    public function test_sample_types_from_other_organizations_are_inaccessible(): void
    {
        $sampleType = SampleType::factory()
            ->for($this->otherOrganization)
            ->create();

        $this->assertFalse(
            $this->user->can('view', $sampleType)
        );

        $this->assertFalse(
            SampleTypeResource::getEloquentQuery()
                ->whereKey($sampleType->id)
                ->exists()
        );

        $this->get(SampleTypeResource::getUrl(
            'edit',
            ['record' => $sampleType->id],
            panel: 'admin'
        ))->assertNotFound();
    }

    public function test_disabled_module_prevents_category_access(): void
    {
        $this->branch->modules()->detach();

        $this->assertFalse(
            $this->user->can('viewAny', SampleType::class)
        );

        $this->get(SampleTypeResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_user_without_permission_cannot_access_sample_types(): void
    {
        $this->user->revokePermissionTo('sample_types.view');

        $this->get(SampleTypeResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_organization_is_assigned_from_active_branch(): void
    {
        Livewire::test(CreateSampleType::class)
            ->fillForm([
                'name' => 'Categoría de prueba',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('sample_types', [
            'organization_id' => $this->organization->id,
            'name' => 'Categoría de prueba',
        ]);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        SampleType::factory()
            ->for($this->organization)
            ->create([
                'name' => 'Suero',
            ]);

        Livewire::test(CreateSampleType::class)
            ->fillForm([
                'name' => 'Suero',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
            ]);

        $this->assertDatabaseCount('sample_types', 1);
    }

    public function test_category_seeder_does_not_create_duplicates(): void
    {
        $this->seed(SampleTypeSeeder::class);
        $this->assertDatabaseCount('sample_types', 12);

        $this->seed(SampleTypeSeeder::class);
        $this->assertDatabaseCount('sample_types', 12);

        $this->assertFalse(
            SampleType::where(
                'organization_id',
                $this->otherOrganization->id
            )->exists()
        );
    }
}
