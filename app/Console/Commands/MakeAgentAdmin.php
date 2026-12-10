<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAgentAdmin extends Command
{
    protected $signature = 'agents:admin {email : Correo del agente} {--remove : Quitar el rol de administrador}';

    protected $description = 'Convierte a un agente en administrador (o le quita el rol con --remove)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe un agente con ese correo.');

            return self::FAILURE;
        }

        if ($this->option('remove') && $user->is_admin && User::where('is_admin', true)->count() === 1) {
            $this->error('No puedes quitar el último administrador: nadie podría crear usuarios.');

            return self::FAILURE;
        }

        $user->update(['is_admin' => ! $this->option('remove')]);

        $this->info($user->email.($user->is_admin ? ' ahora es administrador.' : ' ya no es administrador.'));

        return self::SUCCESS;
    }
}
