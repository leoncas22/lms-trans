<?php

namespace App\Console\Commands;

use App\Actions\Platform\CreateSuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'platform:create-super-admin';

    protected $description = 'Create an account that operates the platform. Asks for the password and never shows it.';

    /** The password is never an option or argument: those end up in the command history. */
    public function handle(CreateSuperAdmin $createSuperAdmin): int
    {
        $this->line(__('platform.create_admin.intro'));

        $input = [
            'name' => trim((string) $this->ask(__('platform.create_admin.name'))),
            'email' => Str::lower(trim((string) $this->ask(__('platform.create_admin.email')))),
            'password' => $this->secret(__('platform.create_admin.password')),
            'password_confirmation' => $this->secret(__('platform.create_admin.password_confirmation')),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $createSuperAdmin->handle($input['name'], $input['email'], $input['password']);
        $this->info(__('platform.create_admin.done'));

        return self::SUCCESS;
    }
}
