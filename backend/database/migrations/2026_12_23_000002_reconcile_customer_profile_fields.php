<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'first_name' => fn (Blueprint $table) => $table->string('first_name', 80)->nullable(),
            'last_name' => fn (Blueprint $table) => $table->string('last_name', 80)->nullable(),
            'father_name' => fn (Blueprint $table) => $table->string('father_name', 100)->nullable(),
            'birth_date' => fn (Blueprint $table) => $table->string('birth_date', 10)->nullable(),
            'place_of_issue' => fn (Blueprint $table) => $table->string('place_of_issue', 100)->nullable(),
            'identity_number' => fn (Blueprint $table) => $table->string('identity_number', 20)->nullable(),
            'national_code' => fn (Blueprint $table) => $table->string('national_code', 10)->nullable(),
            'email' => fn (Blueprint $table) => $table->string('email', 190)->nullable(),
            'postal_address' => fn (Blueprint $table) => $table->text('postal_address')->nullable(),
            'postal_code' => fn (Blueprint $table) => $table->string('postal_code', 10)->nullable(),
            'secondary_phone_1' => fn (Blueprint $table) => $table->string('secondary_phone_1', 15)->nullable(),
            'secondary_phone_2' => fn (Blueprint $table) => $table->string('secondary_phone_2', 15)->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('customers', $name)) {
                Schema::table('customers', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }
    }

    // Intentionally non-destructive: customer profile data must never be dropped by rollback.
    public function down(): void
    {
    }
};
