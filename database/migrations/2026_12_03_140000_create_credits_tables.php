<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('credits');
            $table->unsignedInteger('price_cents');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique('credits');
        });

        Schema::create('credit_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->string('type', 32);
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->nullableMorphs('reference');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });

        Schema::create('credit_holds', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->unsignedInteger('campaign_id')->index();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('consumed')->default(0);
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();

            $table->unique('campaign_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });

        Schema::dropIfExists('credit_holds');
        Schema::dropIfExists('credit_ledger');
        Schema::dropIfExists('credit_packages');
    }
};
