<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE = [
        'doctors' => ['user_id'],
        'patients' => ['user_id'],
        'doctor_service' => ['doctor_id', 'service_id'],
        'time_slots' => ['schedule_id', 'start_time'],
    ];

    private const INDEXES = [
        'schedules' => ['doctor_id', 'date'],
        'appointments' => ['status', 'created_at'],
        'notifications' => ['user_id', 'is_read'],
    ];

    public function up(): void
    {
        // Check everything first, so a problem never leaves the migration half applied.
        $problems = collect(self::UNIQUE)->filter(
            fn (array $columns, string $table) => DB::table($table)
                ->select($columns)
                ->groupBy($columns)
                ->havingRaw('count(*) > 1')
                ->exists()
        );

        if ($problems->isNotEmpty()) {
            throw new RuntimeException(
                'Resolve duplicate rows before migrating. '.$problems
                    ->map(fn (array $columns, string $table) => $table.' ('.implode(', ', $columns).')')
                    ->implode('; ')
            );
        }

        foreach (self::UNIQUE as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns));
        }

        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns));
        }
    }

    public function down(): void
    {
        // MySQL needs an index on every foreign key, so add plain ones back before dropping these.
        foreach ([...self::UNIQUE, ...self::INDEXES] as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                if ($columns[0] !== 'status') {
                    $blueprint->index($columns[0], "{$table}_{$columns[0]}_plain_index");
                }
            });

            Schema::table($table, fn (Blueprint $blueprint) => isset(self::UNIQUE[$table])
                ? $blueprint->dropUnique($columns)
                : $blueprint->dropIndex($columns));
        }
    }
};
