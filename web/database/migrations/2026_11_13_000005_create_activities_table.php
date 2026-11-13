<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('activity_code')->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('name', 255);
            $table->text('description');
            $table->string('frequency', 10);
            $table->unsignedInteger('volume');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedBigInteger('annual_minutes');
            $table->double('fte');
            $table->char('content_hash', 64);
            $table->foreignId('last_import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
