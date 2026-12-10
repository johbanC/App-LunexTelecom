<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAgent extends Command
{
    protected $signature = 'agents:create {name : Nombre del agente} {email : Correo con el que inicia sesión} {--password= : Contraseña (si se omite, se pregunta)}';

    protected $description = 'Crea un agente que puede entrar al panel de solicitudes de imágenes';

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

        User::create(['name' => $this->argument('name'), 'email' => $this->argument('email'), 'password' => $password]);

        $this->info('Agente creado: '.$this->argument('email'));

        return self::SUCCESS;
    }
}
