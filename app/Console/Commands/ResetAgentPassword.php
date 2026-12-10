<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetAgentPassword extends Command
{
    protected $signature = 'agents:password {email : Correo del agente} {--password= : Nueva contraseña (si se omite, se pregunta)} {--final : Contraseña definitiva: no obliga a cambiarla al próximo ingreso}';

    protected $description = 'Restablece la contraseña de un agente (temporal: deberá cambiarla al ingresar)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe un agente con ese correo.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Nueva contraseña (mínimo 8 caracteres)');

        if (! is_string($password) || strlen($password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        $user->update(['password' => $password, 'must_change_password' => ! $this->option('final')]);

        $this->info('Contraseña actualizada para '.$user->email);
        if (! $this->option('final')) {
            $this->line('Deberá cambiarla al iniciar sesión.');
        }

        return self::SUCCESS;
    }
}
