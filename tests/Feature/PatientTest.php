<?php

namespace Tests\Feature;

use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PatientTest extends TestCase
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
            'patients.view',
            'patients.create',
            'patients.update',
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

    public function test_patients_are_shared_between_branches(): void
    {
        $patient = Patient::factory()
            ->for($this->organization)
            ->create();

        app(BranchContext::class)->select(
            $this->user,
            $this->secondBranch->id
        );

        $this->assertTrue(
            PatientResource::getEloquentQuery()
                ->whereKey($patient->id)
                ->exists()
        );
    }

    public function test_patients_from_other_organizations_are_inaccessible(): void
    {
        $patient = Patient::factory()
            ->for($this->otherOrganization)
            ->create();

        $this->assertFalse(
            $this->user->can('view', $patient)
        );

        $this->assertFalse(
            PatientResource::getEloquentQuery()
                ->whereKey($patient->id)
                ->exists()
        );

        $this->get(PatientResource::getUrl(
            'edit',
            ['record' => $patient->id],
            panel: 'admin'
        ))->assertNotFound();
    }

    public function test_disabled_module_prevents_patient_access(): void
    {
        $this->branch->modules()->detach();

        $this->assertFalse(
            $this->user->can('viewAny', Patient::class)
        );

        $this->get(PatientResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_user_without_permission_cannot_access_patients(): void
    {
        $this->user->revokePermissionTo('patients.view');

        $this->get(PatientResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_organization_is_assigned_from_active_branch(): void
    {
        Livewire::test(CreatePatient::class)
            ->fillForm([
                'first_names' => 'Paciente',
                'last_names' => 'Prueba',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('patients', [
            'organization_id' => $this->organization->id,
            'first_names' => 'Paciente',
            'last_names' => 'Prueba',
        ]);
    }

    public function test_duplicate_document_is_rejected(): void
    {
        Patient::factory()
            ->for($this->organization)
            ->create([
                'document_type' => 1,
                'document_number' => '1234567890123',
            ]);

        Livewire::test(CreatePatient::class)
            ->fillForm([
                'first_names' => 'Paciente',
                'last_names' => 'Duplicado',
                'document_type' => 1,
                'document_number' => '1234567890123',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'document_number' => 'unique',
            ]);

        $this->assertDatabaseCount('patients', 1);
    }
}
