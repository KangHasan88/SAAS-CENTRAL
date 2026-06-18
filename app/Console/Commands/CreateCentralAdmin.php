<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateCentralAdmin extends Command
{
    protected $signature = 'central:admin-create {email? : Central administrator email}';

    protected $description = 'Create or promote a Central administrator without default credentials';

    public function handle(): int
    {
        $email = strtolower((string) ($this->argument('email') ?: $this->ask('Email')));
        $name = (string) $this->ask('Name');
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(compact('email', 'name', 'password', 'confirmation'), [
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'same:confirmation'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password]);
        $user->forceFill([
            'is_central_admin' => true,
            'central_role' => 'super_admin',
            'central_permissions' => ['*'],
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $this->info('Central administrator is ready.');

        return self::SUCCESS;
    }
}
