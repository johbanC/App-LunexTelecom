<?php

namespace Tests\Feature;

use App\Models\AllowedIp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkRestrictionTest extends TestCase
{
    use RefreshDatabase;

    private const OFFICE = '203.0.113.7';

    private const HOME = '198.51.100.9';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fromIp(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    private function agent(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_with_an_empty_list_nobody_is_restricted(): void
    {
        $this->actingAs($this->agent())->fromIp(self::HOME)->get(route('admin.requests.index'))->assertOk();
    }

    public function test_agents_are_blocked_outside_the_listed_ips_but_allowed_inside(): void
    {
        AllowedIp::create(['ip' => self::OFFICE, 'label' => 'Oficina']);
        $agent = $this->agent();

        $this->actingAs($agent)->fromIp(self::OFFICE)->get(route('admin.requests.index'))->assertOk();
        $this->actingAs($agent)->fromIp(self::HOME)->get(route('admin.requests.index'))
            ->assertForbidden()->assertSee('Acceso solo desde la oficina');
        $this->actingAs($agent)->fromIp(self::HOME)->post(route('admin.requests.store'), [
            'customer_id' => 'C-1', 'ticket_number' => 'T-1', 'expires_in_days' => 7,
        ])->assertForbidden();
    }

    public function test_a_cidr_range_covers_every_address_inside_it(): void
    {
        AllowedIp::create(['ip' => '203.0.113.0/24']);
        $agent = $this->agent();

        $this->actingAs($agent)->fromIp('203.0.113.200')->get(route('admin.requests.index'))->assertOk();
        $this->actingAs($agent)->fromIp('203.0.114.1')->get(route('admin.requests.index'))->assertForbidden();
    }

    public function test_administrators_can_work_from_anywhere(): void
    {
        AllowedIp::create(['ip' => self::OFFICE]);

        $this->actingAs($this->admin())->fromIp(self::HOME)->get(route('admin.requests.index'))->assertOk();
    }

    public function test_the_customer_upload_page_is_never_restricted(): void
    {
        AllowedIp::create(['ip' => self::OFFICE]);
        $req = \App\Models\ImageRequest::create([
            'customer_id' => 'C-1', 'ticket_number' => 'T-1', 'status' => 'pending',
            'expires_at' => now()->addDay(), 'created_by' => $this->agent()->id,
        ]);

        $this->fromIp(self::HOME)->get($req->publicUrl())->assertOk();
    }

    public function test_an_agent_cannot_sign_in_from_outside_but_can_from_the_office(): void
    {
        AllowedIp::create(['ip' => self::OFFICE]);
        $agent = User::factory()->create(['is_admin' => false, 'password' => 'Clave-segura-1']);

        $this->fromIp(self::HOME)->post('/login', ['email' => $agent->email, 'password' => 'Clave-segura-1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->fromIp(self::OFFICE)->post('/login', ['email' => $agent->email, 'password' => 'Clave-segura-1'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($agent);
    }

    public function test_an_administrator_can_sign_in_from_anywhere(): void
    {
        AllowedIp::create(['ip' => self::OFFICE]);
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'Clave-segura-1']);

        $this->fromIp(self::HOME)->post('/login', ['email' => $admin->email, 'password' => 'Clave-segura-1'])->assertRedirect();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_only_administrators_can_manage_the_list(): void
    {
        $this->actingAs($this->agent())->get(route('admin.security.index'))->assertForbidden();
        $this->actingAs($this->agent())->post(route('admin.security.store'), ['ip' => self::OFFICE])->assertForbidden();
        $this->assertSame(0, AllowedIp::count());
    }

    public function test_admin_can_add_validate_and_remove_entries(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.security.index'))->assertOk()->assertSee('Restricción desactivada');

        $this->actingAs($admin)->post(route('admin.security.store'), ['ip' => self::OFFICE, 'label' => 'Oficina'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.security.store'), ['ip' => '10.1.2.0/24'])->assertSessionHasNoErrors();
        $this->assertSame(2, AllowedIp::count());

        foreach (['not-an-ip', '999.1.1.1', '10.0.0.0/33', '10.0.0.0/0', '10.0.0.0/abc', '/24'] as $bad) {
            $this->actingAs($admin)->post(route('admin.security.store'), ['ip' => $bad])->assertSessionHasErrors('ip');
        }
        $this->actingAs($admin)->post(route('admin.security.store'), ['ip' => self::OFFICE])->assertSessionHasErrors('ip'); // duplicate
        $this->assertSame(2, AllowedIp::count());

        $this->actingAs($admin)->get(route('admin.security.index'))->assertSee('Restricción activa')->assertSee('Oficina');

        $this->actingAs($admin)->delete(route('admin.security.destroy', AllowedIp::first()))->assertRedirect();
        $this->assertSame(1, AllowedIp::count());
    }

    public function test_sessions_last_a_working_day(): void
    {
        $this->assertSame(480, (int) config('session.lifetime'));
    }
}
