<?php

/** Exits 0 when the users table is empty, so start.sh seeds demo data only once. */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

exit(User::query()->exists() ? 1 : 0);
