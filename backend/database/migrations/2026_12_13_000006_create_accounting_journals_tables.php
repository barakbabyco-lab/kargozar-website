<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function defaultAccounts(): array
    {
        return [
            ['code'=>'1100','name'=>'حساب‌های دریافتنی','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1200','name'=>'موجودی کالا','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1300','name'=>'مالیات بر ارزش افزوده خرید','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'2100','name'=>'حساب‌های پرداختنی','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'2200','name'=>'مالیات بر ارزش افزوده فروش','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'4100','name'=>'درآمد فروش کالا و خدمات','category'=>'revenue','normal_balance'=>'credit'],
            ['code'=>'4200','name'=>'تخفیفات فروش','category'=>'revenue','normal_balance'=>'debit'],
            ['code'=>'5100','name'=>'هزینه خدمات خریداری‌شده','category'=>'expense','normal_balance'=>'debit'],
        ];
    }

    public function up(): void
    {
        Schema::create('business_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('name', 191);
            $table->string('category', 24);
            $table->string('normal_balance', 8);
            $table->foreignId('parent_id')->nullable()->constrained('business_accounts')->nullOnDelete();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('allow_posting')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'category', 'is_active']);
        });

        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->date('entry_date');
            $table->string('status', 16)->default('posted');
            $table->string('source_type', 32)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'source_type', 'source_id'], 'journal_entries_source_unique');
            $table->index(['business_id', 'entry_date', 'status']);
        });

        Schema::create('journal_entry_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('business_account_id')->constrained('business_accounts')->restrictOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('business_parties')->nullOnDelete();
            $table->string('description', 500)->nullable();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->timestamps();
            $table->index(['journal_entry_id', 'business_account_id']);
            $table->index('party_id');
        });

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            $now = now();
            $rows = array_map(fn (array $account): array => [
                'business_id' => $businessId,
                ...$account,
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], $this->defaultAccounts());
            DB::table('business_accounts')->insertOrIgnore($rows);
            DB::table('business_sequences')->insertOrIgnore([
                'business_id' => $businessId,
                'sequence_key' => 'journal',
                'next_value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('business_accounts');
    }
};
