<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeLandoSuperadmin extends Command
{
    protected $signature = 'lando:make-superadmin {email : Email address of the existing admin account}';
    protected $description = 'Promote an existing Lando admin account to superadmin';

    public function handle(): int
    {
        $user = User::where('email', strtolower(trim($this->argument('email'))))->first();
        if (!$user) {
            $this->error('No user account was found with that email.');
            return self::FAILURE;
        }

        if (!in_array($user->role, ['admin', 'superadmin', 'super_admin'], true)) {
            $this->error('Only an existing admin account can be promoted.');
            return self::FAILURE;
        }

        $user->forceFill([
            'role' => 'superadmin',
            'admin_permissions' => null,
            'is_active' => true,
        ])->save();

        $user->tokens()->delete();
        $this->info('Superadmin access granted. The user must sign in again.');
        return self::SUCCESS;
    }
}
