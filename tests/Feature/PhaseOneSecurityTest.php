<?php

namespace Tests\Feature;

use App\Filament\Resources\Branches\BranchResource;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Module;
use App\Models\Organization;
use App\Models\User;
use App\Services\BranchContext;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PhaseOneSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Branch $assignedBranch;

    protected Branch $otherBranch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            ModuleSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $organization = Organization::create([
            'name' => 'Organización de prueba',
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'organization_id' => $organization->id,
            'name' => 'Marca de prueba',
            'is_active' => true,
        ]);

        $this->assignedBranch = Branch::create([
            'brand_id' => $brand->id,
            'code' => 'TEST01',
            'name' => 'Sucursal asignada',
            'is_active' => true,
        ]);

        $this->otherBranch = Branch::create([
            'brand_id' => $brand->id,
            'code' => 'TEST02',
            'name' => 'Sucursal no asignada',
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'tester',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([
            'branches.view',
            'branches.update',
        ]);

        $this->user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->user->assignRole($role);
        $this->user->branches()->attach($this->assignedBranch);
    }

    public function test_user_can_only_access_assigned_branches(): void
    {
        $this->assertTrue(
            $this->user->canAccessBranch($this->assignedBranch->id)
        );

        $this->assertFalse(
            $this->user->canAccessBranch($this->otherBranch->id)
        );

        $this->actingAs($this->user);

        $this->assertEquals(
            [$this->assignedBranch->id],
            BranchResource::getEloquentQuery()->pluck('id')->all()
        );
    }

    public function test_branch_policy_prevents_unauthorized_updates(): void
    {
        $this->assertTrue(
            $this->user->can('update', $this->assignedBranch)
        );

        $this->assertFalse(
            $this->user->can('update', $this->otherBranch)
        );
    }

    public function test_user_without_permissions_cannot_view_branches(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $user->branches()->attach($this->assignedBranch);

        $this->assertFalse(
            $user->can('viewAny', Branch::class)
        );
    }

    public function test_unauthorized_branch_cannot_be_selected(): void
    {
        $this->expectException(HttpException::class);

        app(BranchContext::class)->select(
            $this->user,
            $this->otherBranch->id
        );
    }

    public function test_module_availability_depends_on_active_branch(): void
    {
        $module = Module::where('code', 'laboratory')->firstOrFail();

        $this->assignedBranch->modules()->attach($module);

        $context = app(BranchContext::class);

        $context->select($this->user, $this->assignedBranch->id);

        $this->assertTrue(
            $context->allowsModule($this->user, 'laboratory')
        );

        $this->assertFalse(
            $context->allowsModule($this->user, 'pharmacy')
        );
    }

    public function test_inactive_branch_is_removed_from_context(): void
    {
        $context = app(BranchContext::class);

        $context->select($this->user, $this->assignedBranch->id);

        $this->assignedBranch->update(['is_active' => false]);

        $this->assertNull($context->current($this->user));
    }

    public function test_super_admin_can_access_all_active_branches(): void
    {
        $admin = User::factory()->create(['is_active' => true]);

        $admin->assignRole('super_admin');

        $this->assertTrue(
            $admin->canAccessBranch($this->assignedBranch->id)
        );

        $this->assertTrue(
            $admin->canAccessBranch($this->otherBranch->id)
        );
    }

    public function test_direct_url_does_not_allow_cross_branch_access(): void
    {
        $this->actingAs($this->user);

        $this->get(BranchResource::getUrl(
            'edit',
            ['record' => $this->assignedBranch->id],
            panel: 'admin'
        ))->assertOk();

        $response = $this->get(BranchResource::getUrl(
            'edit',
            ['record' => $this->otherBranch->id],
            panel: 'admin'
        ));

        $this->assertContains($response->status(), [403, 404]);
    }
}
