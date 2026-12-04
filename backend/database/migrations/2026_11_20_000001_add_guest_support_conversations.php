<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may not have the original FK (or may use a
        // different constraint name). Remove only an FK that actually exists.
        foreach (Schema::getForeignKeys('support_conversations') as $foreignKey) {
            if (in_array('customer_id', $foreignKey['columns'] ?? [], true)) {
                Schema::table('support_conversations', function (Blueprint $table) use ($foreignKey) {
                    $table->dropForeign($foreignKey['name']);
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
                    $table->dropForeign($foreignKey['name']);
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

        // Keep customer_id nullable: guest conversations may already contain NULL.
        Schema::table('support_conversations', function (Blueprint $table) {
            $table->foreign('customer_id', 'support_conversations_customer_id_foreign')
                ->references('id')
                ->on('customers')
                ->cascadeOnDelete();
        });
    }
};
