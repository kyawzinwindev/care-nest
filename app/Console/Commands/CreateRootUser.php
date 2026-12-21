<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateRootUser extends Command
{
    protected $signature = 'clinic:create-root';

    protected $description = 'Create a root user with a password you choose';

    public function handle(): int
    {
        $data = [
            'name' => text('Name', required: true),
            'email' => text('Email', required: true),
            'password' => password('Password (at least 12 characters)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([...$data, 'role' => Role::ROOT]);
        $this->info('Root user created.');

        return self::SUCCESS;
    }
}
