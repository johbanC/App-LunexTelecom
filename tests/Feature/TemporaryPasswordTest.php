<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function agentWithTemporaryPassword(): User
    {
        return User::factory()->create([
            'password' => 'Temporal-123',
            'must_change_password' => true,
        ]);
    }

    public function test_agent_with_temporary_password_is_sent_to_change_it_after_login(): void
    {
        $agent = $this->agentWithTemporaryPassword();

        $this->post('/login', ['email' => $agent->email, 'password' => 'Temporal-123'])
            ->assertRedirect(route('admin.requests.index'));

        $this->get('/admin/solicitudes')->assertRedirect(route('password.change'));
        $this->get('/admin/solicitudes/crear')->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk()->assertSee('contraseña temporal');
    }

    public function test_changing_the_password_unlocks_the_panel(): void
    {
        $agent = $this->agentWithTemporaryPassword();

        $this->actingAs($agent)->put(route('password.update'), [
            'current_password' => 'Temporal-123',
            'password' => 'MiClaveNueva9',
            'password_confirmation' => 'MiClaveNueva9',
        ])->assertRedirect(route('admin.requests.index'));

        $agent->refresh();
        $this->assertFalse($agent->must_change_password);
        $this->assertTrue(Hash::check('MiClaveNueva9', $agent->password));

        $this->get('/admin/solicitudes')->assertOk();
    }

    public function test_change_is_rejected_with_wrong_current_weak_or_same_password(): void
    {
        $agent = $this->agentWithTemporaryPassword();

        $this->actingAs($agent)->put(route('password.update'), [
            'current_password' => 'incorrecta',
            'password' => 'MiClaveNueva9', 'password_confirmation' => 'MiClaveNueva9',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('password.update'), [
            'current_password' => 'Temporal-123',
            'password' => 'corta1', 'password_confirmation' => 'corta1',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'Temporal-123',
            'password' => 'soloLetrasAqui', 'password_confirmation' => 'soloLetrasAqui',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'Temporal-123',
            'password' => 'Temporal-123', 'password_confirmation' => 'Temporal-123',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'Temporal-123',
            'password' => 'MiClaveNueva9', 'password_confirmation' => 'otra-distinta1',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($agent->fresh()->must_change_password);
        $this->get('/admin/solicitudes')->assertRedirect(route('password.change'));
    }

    public function test_agent_can_still_log_out_while_password_is_temporary(): void
    {
        $this->actingAs($this->agentWithTemporaryPassword())
            ->post('/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_normal_agent_is_not_forced_but_can_change_voluntarily(): void
    {
        $agent = User::factory()->create(['password' => 'Definitiva-1']);

        $this->actingAs($agent)->get('/admin/solicitudes')->assertOk();
        $this->get(route('password.change'))->assertOk()->assertDontSee('contraseña temporal');
    }

    public function test_public_upload_page_is_not_affected(): void
    {
        $agent = $this->agentWithTemporaryPassword();
        $request = \App\Models\ImageRequest::create([
            'customer_id' => 'C-1', 'ticket_number' => 'T-1', 'locale' => 'en',
            'status' => 'pending', 'expires_at' => now()->addDay(), 'created_by' => $agent->id,
        ]);

        $this->get($request->publicUrl())->assertOk();
    }

    public function test_commands_mark_the_password_as_temporary_unless_final(): void
    {
        $this->artisan('agents:create', ['name' => 'A Uno', 'email' => 'uno@example.test', '--password' => 'Temporal-123'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'uno@example.test')->first()->must_change_password);

        $this->artisan('agents:create', ['name' => 'B Dos', 'email' => 'dos@example.test', '--password' => 'Definitiva-1', '--final' => true])->assertSuccessful();
        $this->assertFalse(User::where('email', 'dos@example.test')->first()->must_change_password);

        $this->artisan('agents:password', ['email' => 'dos@example.test', '--password' => 'Reset-12345'])->assertSuccessful();
        $this->assertTrue(User::where('email', 'dos@example.test')->first()->must_change_password);
    }
}
