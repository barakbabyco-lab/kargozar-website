<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customers', 'name_prompted_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->timestamp('name_prompted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'name_prompted_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('name_prompted_at');
            });
        }
    }
};
