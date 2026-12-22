<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Subscription tables the Edge Node reads to apply the same plan limits offline; the cloud stays their only writer. Kept literal here so later registry changes do not rewrite history.
     *
     * @var list<string>
     */
    private array $tables = [
        'subscription_plans', 'subscription_prices', 'addon_prices',
        'subscriptions', 'subscription_periods', 'addon_periods',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('id');
            });

            DB::table($tableName)->whereNull('uuid')->select('id')->chunkById(500, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
                }
            });

            Schema::table($tableName, function (Blueprint $table) {
                // SQLite rebuilds the table on change() and drops the WHERE of partial indexes, so it keeps the column nullable.
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->uuid('uuid')->nullable(false)->change();
                }
                $table->unique('uuid');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['uuid']);
                $table->dropColumn('uuid');
            });
        }
    }
};
