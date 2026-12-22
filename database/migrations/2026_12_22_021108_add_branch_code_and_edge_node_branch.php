<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->string('code', 10)->nullable()->after('slug');
        });

        // Codes follow creation order per clinic (C1, C2, ...) so the main branch keeps C1.
        DB::table('clinic_branches')->orderBy('clinic_id')->orderBy('id')->get(['id', 'clinic_id'])
            ->groupBy('clinic_id')
            ->each(fn ($branches) => $branches->values()->each(
                fn (object $branch, int $index) => DB::table('clinic_branches')->where('id', $branch->id)->update(['code' => 'C'.($index + 1)])
            ));

        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->string('code', 10)->nullable(false)->change();
            $table->unique(['clinic_id', 'code']);
        });

        Schema::table('edge_nodes', function (Blueprint $table) {
            $table->foreignId('clinic_branch_id')->nullable()->after('clinic_id')
                ->constrained('clinic_branches')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('edge_nodes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clinic_branch_id');
        });

        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->dropUnique(['clinic_id', 'code']);
            $table->dropColumn('code');
        });
    }
};
