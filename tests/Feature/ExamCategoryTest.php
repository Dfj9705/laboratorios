<?php

namespace Tests\Feature;

use App\Filament\Resources\ExamCategories\ExamCategoryResource;
use App\Filament\Resources\ExamCategories\Pages\CreateExamCategory;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\ExamCategory;
use App\Models\Module;
use App\Models\Organization;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ExamCategorySeeder;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExamCategoryTest extends TestCase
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
            'exam_categories.view',
            'exam_categories.create',
            'exam_categories.update',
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

    public function test_exam_categories_are_shared_between_branches(): void
    {
        $category = ExamCategory::factory()
            ->for($this->organization)
            ->create();

        app(BranchContext::class)->select(
            $this->user,
            $this->secondBranch->id
        );

        $this->assertTrue(
            ExamCategoryResource::getEloquentQuery()
                ->whereKey($category->id)
                ->exists()
        );
    }

    public function test_exam_categories_from_other_organizations_are_inaccessible(): void
    {
        $category = ExamCategory::factory()
            ->for($this->otherOrganization)
            ->create();

        $this->assertFalse(
            $this->user->can('view', $category)
        );

        $this->assertFalse(
            ExamCategoryResource::getEloquentQuery()
                ->whereKey($category->id)
                ->exists()
        );

        $this->get(ExamCategoryResource::getUrl(
            'edit',
            ['record' => $category->id],
            panel: 'admin'
        ))->assertNotFound();
    }

    public function test_disabled_module_prevents_category_access(): void
    {
        $this->branch->modules()->detach();

        $this->assertFalse(
            $this->user->can('viewAny', ExamCategory::class)
        );

        $this->get(ExamCategoryResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_user_without_permission_cannot_access_exam_categories(): void
    {
        $this->user->revokePermissionTo('exam_categories.view');

        $this->get(ExamCategoryResource::getUrl(
            panel: 'admin'
        ))->assertForbidden();
    }

    public function test_organization_is_assigned_from_active_branch(): void
    {
        Livewire::test(CreateExamCategory::class)
            ->fillForm([
                'name' => 'Categoría de prueba',
                'sort_order' => 10,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('exam_categories', [
            'organization_id' => $this->organization->id,
            'name' => 'Categoría de prueba',
            'sort_order' => 10,
        ]);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        ExamCategory::factory()
            ->for($this->organization)
            ->create([
                'name' => 'Hematología',
            ]);

        Livewire::test(CreateExamCategory::class)
            ->fillForm([
                'name' => 'Hematología',
                'sort_order' => 10,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
            ]);

        $this->assertDatabaseCount('exam_categories', 1);
    }

    public function test_category_seeder_does_not_create_duplicates(): void
    {
        $this->seed(ExamCategorySeeder::class);
        $this->assertDatabaseCount('exam_categories', 14);

        $this->seed(ExamCategorySeeder::class);
        $this->assertDatabaseCount('exam_categories', 14);

        $this->assertFalse(
            ExamCategory::where(
                'organization_id',
                $this->otherOrganization->id
            )->exists()
        );
    }
}
