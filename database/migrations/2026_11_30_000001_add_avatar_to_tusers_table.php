<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tusers') && !Schema::hasColumn('tusers', 'avatar')) {
            Schema::table('tusers', function (Blueprint $table) {
                $table->string('avatar', 255)->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tusers') && Schema::hasColumn('tusers', 'avatar')) {
            Schema::table('tusers', function (Blueprint $table) {
                $table->dropColumn('avatar');
            });
        }
    }
};
