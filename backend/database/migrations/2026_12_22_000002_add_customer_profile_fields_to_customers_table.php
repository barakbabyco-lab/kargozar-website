<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable()->after('full_name');
            $table->string('last_name', 80)->nullable()->after('first_name');
            $table->string('father_name', 100)->nullable()->after('last_name');
            $table->string('birth_date', 10)->nullable()->after('father_name');
            $table->string('place_of_issue', 100)->nullable()->after('birth_date');
            $table->string('identity_number', 20)->nullable()->after('place_of_issue');
            $table->string('national_code', 10)->nullable()->after('identity_number');
            $table->string('email', 190)->nullable()->after('national_code');
            $table->text('postal_address')->nullable()->after('email');
            $table->string('postal_code', 10)->nullable()->after('postal_address');
            $table->string('secondary_phone_1', 15)->nullable()->after('postal_code');
            $table->string('secondary_phone_2', 15)->nullable()->after('secondary_phone_1');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'first_name', 'last_name', 'father_name', 'birth_date',
                'place_of_issue', 'identity_number', 'national_code', 'email',
                'postal_address', 'postal_code', 'secondary_phone_1', 'secondary_phone_2',
            ]);
        });
    }
};
