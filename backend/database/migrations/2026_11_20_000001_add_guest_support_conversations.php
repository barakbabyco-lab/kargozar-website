<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Remove a customer_id FK only when one is present, regardless of its name.
        foreach (Schema::getForeignKeys('support_conversations') as $foreignKey) {
            if (in_array('customer_id', $foreignKey['columns'] ?? [], true)) {
                Schema::table('support_conversations', function (Blueprint $table) use ($foreignKey) {
                    $table->dropForeign($foreignKey['columns']);
                });
            }
        }

        Schema::table('support_conversations', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->change();

            if (! Schema::hasColumn('support_conversations', 'guest_token_hash')) {
                $table->string('guest_token_hash', 64)->nullable();
            }
        });

        $hasGuestTokenIndex = collect(Schema::getIndexes('support_conversations'))
            ->contains(fn (array $index) => ($index['name'] ?? null) === 'support_conversations_guest_token_hash_index');

        if (Schema::hasColumn('support_conversations', 'guest_token_hash') && ! $hasGuestTokenIndex) {
            Schema::table('support_conversations', function (Blueprint $table) {
                $table->index('guest_token_hash', 'support_conversations_guest_token_hash_index');
            });
        }

        Schema::table('support_conversations', function (Blueprint $table) {
            $table->foreign('customer_id', 'support_conversations_customer_id_foreign')
                ->references('id')
                ->on('customers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (Schema::getForeignKeys('support_conversations') as $foreignKey) {
            if (in_array('customer_id', $foreignKey['columns'] ?? [], true)) {
                Schema::table('support_conversations', function (Blueprint $table) use ($foreignKey) {
                    $table->dropForeign($foreignKey['columns']);
                });
            }
        }

        $hasGuestTokenIndex = collect(Schema::getIndexes('support_conversations'))
            ->contains(fn (array $index) => ($index['name'] ?? null) === 'support_conversations_guest_token_hash_index');

        if ($hasGuestTokenIndex) {
            Schema::table('support_conversations', function (Blueprint $table) {
                $table->dropIndex('support_conversations_guest_token_hash_index');
            });
        }

        if (Schema::hasColumn('support_conversations', 'guest_token_hash')) {
            Schema::table('support_conversations', function (Blueprint $table) {
                $table->dropColumn('guest_token_hash');
            });
        }

        // Guest rows may already have NULL customer_id, so keep the column nullable.
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->foreign('customer_id', 'support_conversations_customer_id_foreign')
                ->references('id')
                ->on('customers')
                ->cascadeOnDelete();
        });
    }
};
