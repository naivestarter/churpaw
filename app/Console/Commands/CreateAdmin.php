<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {--name=Admin} {--password= : Leave empty to generate one}';

    protected $description = 'Create an administrator (or reset the password of an existing one)';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(14, symbols: false);
        if (strlen($password) < 8) {
            $this->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->exists ? $user->name : $this->option('name');
        $user->password = $password;     // hashed by the model cast
        $user->forceFill(['is_admin' => true])->save();

        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated').' administrator '.$email);
        if (! $this->option('password')) {
            $this->line('Generated password: '.$password);
        }

        return self::SUCCESS;
    }
}
