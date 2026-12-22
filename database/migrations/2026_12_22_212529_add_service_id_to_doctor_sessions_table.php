<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_sessions', function (Blueprint $table) {
            $table->foreignId('service_id')
                ->nullable()
                ->after('doctor_id')
                ->constrained('services')
                ->restrictOnDelete();

            $table->unique(['doctor_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::table('doctor_sessions', function (Blueprint $table) {
            $table->dropUnique(['doctor_id', 'service_id']);
            $table->dropConstrainedForeignId('service_id');
        });
    }
};
