<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sendportal_templates', function (Blueprint $table) {
            $table->longText('unlayer_design')->nullable()->after('content');
        });

        Schema::table('sendportal_campaigns', function (Blueprint $table) {
            $table->longText('unlayer_design')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('sendportal_templates', function (Blueprint $table) {
            $table->dropColumn('unlayer_design');
        });

        Schema::table('sendportal_campaigns', function (Blueprint $table) {
            $table->dropColumn('unlayer_design');
        });
    }
};
