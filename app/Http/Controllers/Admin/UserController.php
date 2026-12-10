<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'is_admin' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Ya existe un usuario con ese correo.',
        ]);

        $password = $this->temporaryPassword();

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => $password,
            'must_change_password' => true,
            'is_admin' => $request->boolean('is_admin'),
        ]);

        // Shown straight in this response (not flashed to the session) so the temporary
        // password is never stored anywhere readable.
        return view('admin.users.credentials', ['user' => $user, 'password' => $password, 'created' => true]);
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Cambia tu propia contraseña desde tu perfil.');

        $password = $this->temporaryPassword();
        $user->update(['password' => $password, 'must_change_password' => true]);

        // Close any session the agent still had open with the old password.
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return view('admin.users.credentials', ['user' => $user, 'password' => $password, 'created' => false]);
    }

    private function temporaryPassword(): string
    {
        // 10 characters, letters and digits only, leaving out look-alikes (0/O, 1/l/I) so it can be
        // read out loud or retyped without mistakes. Always includes at least one digit and one letter,
        // which is what the "choose your own password" screen will later require of the new one.
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $chars = [$digits[random_int(0, 7)], $letters[random_int(0, strlen($letters) - 1)]];

        for ($i = count($chars); $i < 10; $i++) {
            $pool = $letters.$digits;
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }
        shuffle($chars);

        return implode('', $chars);
    }
}
