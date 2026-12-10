<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /** Pulls the temporary password out of the credentials screen shown after create/reset. */
    private function shownPassword(string $html): string
    {
        $this->assertMatchesRegularExpression('/id="temp-password"[^>]*>([^<]+)</', $html);
        preg_match('/id="temp-password"[^>]*>([^<]+)</', $html, $m);

        return trim($m[1]);
    }

    public function test_only_admins_can_see_or_use_the_users_section(): void
    {
        $agent = User::factory()->create(['is_admin' => false]);
        $target = User::factory()->create();

        $this->get('/admin/usuarios')->assertRedirect('/login');

        $this->actingAs($agent)->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/usuarios/crear')->assertForbidden();
        $this->post('/admin/usuarios', ['name' => 'X', 'email' => 'x@example.test'])->assertForbidden();
        $this->post("/admin/usuarios/{$target->id}/restablecer")->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
        $this->get('/admin/solicitudes')->assertOk()->assertDontSee('/admin/usuarios');
    }

    public function test_admin_sees_the_menu_link_and_the_user_list(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Compañera Uno', 'must_change_password' => true]);

        $this->actingAs($admin)->get('/admin/solicitudes')->assertSee('/admin/usuarios');
        $this->get('/admin/usuarios')->assertOk()->assertSee('Compañera Uno')->assertSee('Temporal');
    }

    public function test_admin_creates_a_user_with_a_generated_temporary_password(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/usuarios', [
            'name' => 'Ana Pérez',
            'email' => 'Ana@Example.test',
        ]);

        $response->assertOk()->assertSee('Usuario creado')->assertSee('solo se muestra ahora');
        $password = $this->shownPassword($response->getContent());

        $this->assertSame(10, strlen($password));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $password);
        $this->assertDoesNotMatchRegularExpression('/[0O1lI]/', $password); // no look-alike characters
        $this->assertMatchesRegularExpression('/\d/', $password);
        $this->assertMatchesRegularExpression('/[A-Za-z]/', $password);

        $user = User::where('email', 'ana@example.test')->firstOrFail(); // email normalised to lowercase
        $this->assertSame('Ana Pérez', $user->name);
        $this->assertTrue($user->must_change_password);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNotSame($password, $user->password); // never stored in plain text
    }

    public function test_the_new_user_can_log_in_and_is_forced_to_change_the_password(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/usuarios', ['name' => 'Luis', 'email' => 'luis@example.test']);
        $password = $this->shownPassword($response->getContent());

        auth()->logout();
        $this->post('/login', ['email' => 'luis@example.test', 'password' => $password])->assertRedirect(route('admin.requests.index'));
        $this->get('/admin/solicitudes')->assertRedirect(route('password.change'));
    }

    public function test_admin_can_create_another_admin(): void
    {
        $this->actingAs($this->admin())->post('/admin/usuarios', ['name' => 'Jefa', 'email' => 'jefa@example.test', 'is_admin' => '1'])->assertOk();

        $this->assertTrue(User::where('email', 'jefa@example.test')->first()->is_admin);
    }

    public function test_creating_a_user_validates_the_data(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/usuarios', [])->assertSessionHasErrors(['name', 'email']);
        $this->post('/admin/usuarios', ['name' => 'X', 'email' => 'no-es-correo'])->assertSessionHasErrors('email');
        $this->post('/admin/usuarios', ['name' => 'Dup', 'email' => $admin->email])->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_reset_generates_a_new_temporary_password_and_closes_open_sessions(): void
    {
        $admin = $this->admin();
        $agent = User::factory()->create(['password' => 'ClaveVieja123', 'must_change_password' => false]);
        DB::table('sessions')->insert([
            'id' => 'abc', 'user_id' => $agent->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => time(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/usuarios/{$agent->id}/restablecer");

        $response->assertOk()->assertSee('Contraseña restablecida');
        $password = $this->shownPassword($response->getContent());

        $agent->refresh();
        $this->assertTrue($agent->must_change_password);
        $this->assertTrue(Hash::check($password, $agent->password));
        $this->assertFalse(Hash::check('ClaveVieja123', $agent->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $agent->id]);
    }

    public function test_an_admin_cannot_reset_their_own_password_from_here(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/usuarios/{$admin->id}/restablecer")->assertForbidden();
    }

    public function test_commands_manage_the_admin_role(): void
    {
        $this->artisan('agents:create', ['name' => 'Jefe', 'email' => 'jefe@example.test', '--password' => 'Temporal-123', '--admin' => true])->assertSuccessful();
        $this->assertTrue(User::where('email', 'jefe@example.test')->first()->is_admin);

        $agent = User::factory()->create(['email' => 'agente@example.test']);
        $this->artisan('agents:admin', ['email' => 'agente@example.test'])->assertSuccessful();
        $this->assertTrue($agent->fresh()->is_admin);

        $this->artisan('agents:admin', ['email' => 'agente@example.test', '--remove' => true])->assertSuccessful();
        $this->assertFalse($agent->fresh()->is_admin);

        // The last admin can't be removed.
        $this->artisan('agents:admin', ['email' => 'jefe@example.test', '--remove' => true])->assertFailed();
        $this->assertTrue(User::where('email', 'jefe@example.test')->first()->is_admin);

        $this->artisan('agents:admin', ['email' => 'nadie@example.test'])->assertFailed();
    }
}
