<?php

/**
 * Creates the first root user from ROOT_NAME / ROOT_EMAIL / ROOT_PASSWORD when no root
 * user exists yet. Used by docker/start.sh because a free Render instance has no shell
 * for the interactive `php artisan clinic:create-root`. Remove ROOT_PASSWORD afterwards.
 */

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$name = getenv('ROOT_NAME') ?: 'Root User';
$email = (string) getenv('ROOT_EMAIL');
$password = (string) getenv('ROOT_PASSWORD');

if (User::where('role', Role::ROOT)->exists()) {
    fwrite(STDOUT, "A root user already exists; ROOT_EMAIL/ROOT_PASSWORD ignored. You can delete them now.\n");
    exit(0);
}

if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
    fwrite(STDERR, "ROOT_EMAIL must be an email address and ROOT_PASSWORD at least 12 characters; no root user created.\n");
    exit(0);
}

if (User::where('email', $email)->exists()) {
    fwrite(STDERR, "A user with ROOT_EMAIL already exists; no root user created.\n");
    exit(0);
}

User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => Role::ROOT]);
fwrite(STDOUT, "Root user {$email} created.\n");
