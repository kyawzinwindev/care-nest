<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow at most one non-cancelled appointment per time slot. Cancelled
     * appointments yield NULL, which a unique index ignores, so slots can be rebooked.
     */
    public function up(): void
    {
        $duplicates = DB::table('appointments')
            ->where('status', '<>', 'cancelled')
            ->groupBy('time_slot_id')
            ->havingRaw('count(*) > 1')
            ->pluck('time_slot_id');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Resolve double-booked time slots before migrating. time_slot_id: '.$duplicates->implode(', ')
            );
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedBigInteger('active_slot_id')
                ->nullable()
                ->virtualAs("case when status <> 'cancelled' then time_slot_id end");
            $table->unique('active_slot_id');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['active_slot_id']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('active_slot_id');
        });
    }
};
