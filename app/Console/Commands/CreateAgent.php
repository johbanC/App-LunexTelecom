<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAgent extends Command
{
    protected $signature = 'agents:create {name : Nombre del agente} {email : Correo con el que inicia sesión} {--password= : Contraseña temporal (si se omite, se pregunta)} {--final : La contraseña es definitiva: no obliga a cambiarla al primer ingreso} {--admin : Crearlo como administrador}';

    protected $description = 'Crea un agente (con contraseña temporal que debe cambiar al primer ingreso)';

    public function handle(): int
    {
        $password = $this->option('password') ?: $this->secret('Contraseña (mínimo 8 caracteres)');

        $validator = Validator::make(
            ['name' => $this->argument('name'), 'email' => $this->argument('email'), 'password' => $password],
            ['name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:8'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $password,
            'must_change_password' => ! $this->option('final'),
            'is_admin' => (bool) $this->option('admin'),
        ]);

        $this->info('Agente creado: '.$this->argument('email'));
        if (! $this->option('final')) {
            $this->line('Deberá cambiar la contraseña al iniciar sesión por primera vez.');
        }

        return self::SUCCESS;
    }
}
