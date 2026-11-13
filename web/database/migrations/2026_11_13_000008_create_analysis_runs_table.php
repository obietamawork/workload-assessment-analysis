<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 12);
            $table->string('phase', 12)->nullable();
            $table->unsignedInteger('total_steps')->default(0);
            $table->unsignedInteger('done_steps')->default(0);
            $table->unsignedInteger('api_calls')->default(0);
            $table->unsignedInteger('cache_hits')->default(0);
            $table->unsignedInteger('failed_steps')->default(0);
            $table->string('message', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_cache', function (Blueprint $table) {
            $table->id();
            $table->char('cache_key', 64)->unique();
            $table->string('stage', 20);
            $table->string('model');
            $table->string('prompt_version', 12);
            $table->longText('response');
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->timestamps();
        });

        Schema::create('conclusions', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 40)->unique();
            $table->string('scope_type', 12);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->text('summary');
            $table->json('priorities');
            $table->char('facts_hash', 64);
            $table->string('source', 10);
            $table->string('model');
            $table->string('prompt_version', 12);
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conclusions');
        Schema::dropIfExists('ai_cache');
        Schema::dropIfExists('analysis_runs');
    }
};
