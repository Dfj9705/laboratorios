<?php

namespace Tests\Feature;

use App\Filament\Resources\Doctors\Pages\CreateDoctor;
use App\Filament\Resources\Doctors\DoctorResource;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Doctor;
use App\Models\Module;
use App\Models\Organization;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DoctorTest extends TestCase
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
            'doctors.view',
            'doctors.create',
            'doctors.update',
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

    public function test_doctors_are_shared_between_branches(): void
    {
        $doctor = Doctor::factory()
            ->for($this->organization)
            ->create();

        app(BranchContext::class)->select(
            $this->user,
            $this->secondBranch->id
        );

        $this->assertTrue(
            DoctorResource::getEloquentQuery()
                ->whereKey($doctor->id)
                ->exists()
        );
    }

    public function test_doctors_from_other_organizations_are_inaccessible(): void
    {
        $doctor = Doctor::factory()
            ->for($this->otherOrganization)
            ->create();

        $this->assertFalse(
            $this->user->can('view', $doctor)
        );

        $this->assertFalse(
            DoctorResource::getEloquentQuery()
                ->whereKey($doctor->id)
                ->exists()
        );

        $this->get(DoctorResource::getUrl(
            'edit',
            ['record' => $doctor->id],
            panel: 'admin'
        ))->assertNotFound();
    }

    public function test_disabled_module_prevents_doctor_access(): void
    {
        $this->branch->modules()->detach();

        $this->assertFalse(
            $this->user->can('viewAny', Doctor::class)
        );

        $this->get(DoctorResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_user_without_permission_cannot_access_doctors(): void
    {
        $this->user->revokePermissionTo('doctors.view');

        $this->get(DoctorResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_organization_is_assigned_from_active_branch(): void
    {
        Livewire::test(CreateDoctor::class)
            ->fillForm([
                'first_names' => 'Doctor',
                'last_names' => 'Prueba',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('doctors', [
            'organization_id' => $this->organization->id,
            'first_names' => 'Doctor',
            'last_names' => 'Prueba',
        ]);
    }

    public function test_duplicate_license_number_is_rejected(): void
    {
        Doctor::factory()
            ->for($this->organization)
            ->create([
                'license_number' => '12345',
            ]);

        Livewire::test(CreateDoctor::class)
            ->fillForm([
                'first_names' => 'Medico',
                'last_names' => 'Duplicado',
                'license_number' => '12345',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'license_number' => 'unique',
            ]);

        $this->assertDatabaseCount('doctors', 1);
    }
}
