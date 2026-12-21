<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->morphs('subject');
            $table->text('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::table('appointments', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('payments', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('appointments', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::dropIfExists('audit_logs');
    }
};
