<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Articles outlive the account that wrote them.
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        $this->lowerCaseEmails();
    }

    public function down(): void
    {
        if (DB::table('blogs')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Some articles have no author. Give them one before rolling back.');
        }

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * SQLite compares emails exactly, so two accounts could differ only by capitals.
     * Those need a person to decide which one to keep.
     */
    private function lowerCaseEmails(): void
    {
        $clashes = DB::table('users')
            ->selectRaw('LOWER(email) as address')
            ->groupByRaw('LOWER(email)')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('address');

        if ($clashes->isNotEmpty()) {
            throw new RuntimeException('These emails belong to more than one account: '.$clashes->implode(', ').'. Change or remove one of each, then run this again.');
        }

        foreach (DB::table('users')->select('id', 'email')->lazyById() as $user) {
            if ($user->email !== Str::lower($user->email)) {
                DB::table('users')->where('id', $user->id)->update(['email' => Str::lower($user->email)]);
            }
        }
    }
};
