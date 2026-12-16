<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->string('slug', 80)->nullable()->after('name');
            $table->time('opening_time')->nullable()->after('phone');
            $table->time('closing_time')->nullable()->after('opening_time');
        });

        // Slugs must exist before the column becomes required; names are unique per clinic, so a clash only comes from punctuation or case.
        DB::table('clinic_branches')->whereNull('slug')->orderBy('id')->each(function (object $branch): void {
            $slug = Str::slug($branch->name) ?: 'cabang';
            $taken = DB::table('clinic_branches')->where('clinic_id', $branch->clinic_id)->where('slug', $slug)->exists();

            DB::table('clinic_branches')->where('id', $branch->id)->update(['slug' => $taken ? $slug.'-'.$branch->id : $slug]);
        });

        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->string('slug', 80)->nullable(false)->change();
            $table->unique(['clinic_id', 'slug']);
        });

        Schema::create('clinic_branch_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();

            $table->unique(['clinic_branch_id', 'service_id']);
        });

        Schema::create('clinic_branch_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unique(['clinic_branch_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::table('clinic_report_exports', function (Blueprint $table) {
            $table->foreignId('clinic_branch_id')->nullable()->after('clinic_id')
                ->constrained('clinic_branches')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clinic_report_exports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clinic_branch_id');
        });

        Schema::dropIfExists('clinic_branch_user');
        Schema::dropIfExists('clinic_branch_service');

        Schema::table('clinic_branches', function (Blueprint $table) {
            $table->dropUnique(['clinic_id', 'slug']);
            $table->dropColumn(['slug', 'opening_time', 'closing_time']);
        });
    }
};
