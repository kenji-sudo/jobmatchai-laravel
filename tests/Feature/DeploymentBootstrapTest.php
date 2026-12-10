<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentBootstrapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('ADMIN_EMAIL'); putenv('ADMIN_NAME'); putenv('ADMIN_PASSWORD');
        parent::tearDown();
    }

    public function test_ensure_admin_creates_the_first_administrator_once(): void
    {
        putenv('ADMIN_EMAIL=CareerCenter@WCC.test');
        putenv('ADMIN_NAME=Career Center');
        putenv('ADMIN_PASSWORD=CareerCenter2026');

        $this->artisan('jobmatch:ensure-admin')->assertExitCode(0);
        $admin = User::where('email', 'careercenter@wcc.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);

        // A second run never changes the existing account.
        putenv('ADMIN_PASSWORD=SomethingElse2026');
        $this->artisan('jobmatch:ensure-admin')->assertExitCode(0);
        $this->assertSame(1, User::where('email', 'careercenter@wcc.test')->count());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('CareerCenter2026', $admin->fresh()->password));
    }

    public function test_ensure_admin_rejects_weak_passwords_and_does_nothing_without_settings(): void
    {
        $this->artisan('jobmatch:ensure-admin')->assertExitCode(0);
        putenv('ADMIN_EMAIL=weak@wcc.test');
        putenv('ADMIN_PASSWORD=short');
        $this->artisan('jobmatch:ensure-admin')->assertExitCode(0);
        $this->assertSame(0, User::count());
    }
}
