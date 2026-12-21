<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete();
        });

        // Walk-in patients have no account, so their name and phone are kept here.
        Schema::table('patients', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->decimal('weight', 8, 2)->nullable()->change();
            $table->decimal('height', 8, 2)->nullable()->change();
            $table->string('name')->nullable();
            $table->string('phone', 30)->nullable()->index();
        });
    }

    public function down(): void
    {
        if (DB::table('patients')->whereNull('user_id')->orWhereNull('weight')->orWhereNull('height')->exists()) {
            throw new RuntimeException('Walk-in patients exist and cannot be represented by the old schema.');
        }

        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex(['phone']);
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['name', 'phone']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->decimal('weight', 8, 2)->nullable(false)->change();
            $table->decimal('height', 8, 2)->nullable(false)->change();
        });

        Schema::table('schedules', fn (Blueprint $table) => $table->dropConstrainedForeignId('branch_id'));
        Schema::dropIfExists('branches');
    }
};
