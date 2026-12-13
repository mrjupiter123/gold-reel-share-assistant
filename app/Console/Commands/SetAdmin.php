<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class SetAdmin extends Command
{
    protected $signature = 'admin:set {email : Email address used to sign in}';

    protected $description = 'Create or replace the private dashboard administrator credentials';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $password = $this->secret('Password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $validator->after(function ($validator) use ($password) {
            if (is_string($password) && strlen($password) > 72) {
                $validator->errors()->add('password', 'The password must be at most 72 bytes.');
            }
        });

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::findOrNew(User::ADMIN_ID);
        $admin->id = User::ADMIN_ID;
        $admin->fill(['name' => 'Administrator', 'email' => $email, 'password' => $password])->save();

        $this->info('Administrator credentials saved.');

        return self::SUCCESS;
    }
}
