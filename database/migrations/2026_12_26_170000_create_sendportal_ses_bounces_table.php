<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sendportal_ses_bounces', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('workspace_id')->index();
            $table->unsignedInteger('subscriber_id')->index();
            $table->unsignedInteger('message_id')->unique();
            $table->string('bounce_type', 32);
            $table->timestamp('bounced_at');
            $table->timestamps();

            $table->index(['subscriber_id', 'bounce_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sendportal_ses_bounces');
    }
};
