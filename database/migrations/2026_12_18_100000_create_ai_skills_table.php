<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('anthropic_skill_id');
            $table->string('version')->default('latest');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique('anthropic_skill_id');
            $table->index('is_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_skills');
    }
};
