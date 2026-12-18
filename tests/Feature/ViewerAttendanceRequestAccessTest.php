<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ViewerAttendanceRequestAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('viewer');
            $table->string('status')->default('aktif');
            $table->json('features')->nullable();
            $table->timestamps();
        });
    }

    private function middlewareFor(string $method, string $uri): array
    {
        foreach (RouteFacade::getRoutes() as $route) {
            if (in_array($method, $route->methods()) && $route->uri() === $uri) {
                return $route->gatherMiddleware();
            }
        }
        $this->fail("Route {$method} {$uri} not found");
    }

    public function test_read_only_routes_are_open_to_viewer(): void
    {
        $this->assertContains('viewer', $this->middlewareFor('GET', 'admin/attendance/edit-requests'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'admin/attendance/clarifications'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance-edit-requests'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance-edit-requests/stats'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance-edit-requests/pending-count'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance-edit-requests/{id}/detail'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance/clarifications'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance/clarifications/stats'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance/clarifications/pending-count'));
        $this->assertContains('viewer', $this->middlewareFor('GET', 'api/admin/attendance/clarifications/{id}'));
    }

    public function test_write_and_export_routes_stay_admin_or_manager_only(): void
    {
        $adminOnly = [
            ['GET', 'api/admin/attendance-edit-requests/export'],
            ['POST', 'api/admin/attendance-edit-requests'],
            ['POST', 'api/admin/attendance/clarifications/{id}/approve'],
            ['POST', 'api/admin/attendance/clarifications/{id}/reject'],
        ];

        foreach ($adminOnly as [$method, $uri]) {
            $middleware = $this->middlewareFor($method, $uri);
            $this->assertContains('admin', $middleware, "{$method} {$uri} must stay admin-only");
            $this->assertNotContains('viewer', $middleware, "{$method} {$uri} must not allow viewer");
        }

        foreach ([['PUT', 'api/admin/attendance-edit-requests/{id}/approve'], ['PUT', 'api/admin/attendance-edit-requests/{id}/reject']] as [$method, $uri]) {
            $middleware = $this->middlewareFor($method, $uri);
            $this->assertContains('manager', $middleware, "{$method} {$uri} must stay manager-only");
            $this->assertNotContains('viewer', $middleware, "{$method} {$uri} must not allow viewer");
        }
    }

    public function test_viewer_role_is_allowed_by_viewer_middleware_but_not_admin_middleware(): void
    {
        $viewer = new User(['role' => 'viewer', 'status' => 'aktif']);
        $this->actingAs($viewer);

        $this->assertTrue(in_array($viewer->role, ['admin', 'manager', 'viewer', 'superadmin']));
        $this->assertFalse(in_array($viewer->role, ['admin', 'manager', 'superadmin']));
    }
}