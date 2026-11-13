<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('pending');
            $table->string('automation_level', 10)->nullable();
            $table->text('reason')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('error', 500)->nullable();
            $table->string('model')->nullable();
            $table->string('prompt_version', 12)->nullable();
            $table->string('source', 10)->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_analyses');
    }
};
