<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        foreach ([
            route('dashboard'),
            route('student.dashboard'),
            route('operator.dashboard'),
            route('assessor.dashboard'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_each_role_can_login_and_redirects_to_its_dashboard(): void
    {
        $accounts = [
            ['role' => UserRole::Student, 'state' => 'student', 'route' => 'student.dashboard'],
            ['role' => UserRole::Operator, 'state' => 'operator', 'route' => 'operator.dashboard'],
            ['role' => UserRole::Assessor, 'state' => 'assessor', 'route' => 'assessor.dashboard'],
        ];

        foreach ($accounts as $index => $account) {
            $user = User::factory()->{$account['state']}()->create([
                'email' => "user{$index}@demo.test",
                'password' => 'password',
            ]);

            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($account['route']));

            $this->assertAuthenticatedAs($user);
            $this->assertSame($account['role'], $user->fresh()->role);
            $this->get(route($account['route']))->assertOk();

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_invalid_login_is_rejected(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'student@demo.test',
            'password' => 'password',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_student_registration_creates_student_account_and_logs_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Siswa Baru',
            'email' => 'siswa.baru@demo.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'siswa.baru@demo.test')->firstOrFail();
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_role_protected_routes_reject_other_roles(): void
    {
        $student = User::factory()->student()->create();
        $operator = User::factory()->operator()->create();
        $assessor = User::factory()->assessor()->create();

        $this->actingAs($student)->get(route('operator.applications.index'))->assertForbidden();
        $this->actingAs($student)->get(route('assessor.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $this->actingAs($operator)->get(route('student.application.show'))->assertForbidden();
        $this->actingAs($operator)->get(route('assessor.applications.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('operator.dashboard'))->assertOk();

        $this->actingAs($assessor)->get(route('operator.criteria.edit'))->assertForbidden();
        $this->actingAs($assessor)->get(route('student.dashboard'))->assertForbidden();
        $this->actingAs($assessor)->get(route('assessor.dashboard'))->assertOk();
    }
}
