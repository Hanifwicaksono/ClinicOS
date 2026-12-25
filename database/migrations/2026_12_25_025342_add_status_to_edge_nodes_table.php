<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cloud: the latest condition a branch PC reported, so the owner sees it without opening the PC.
     */
    public function up(): void
    {
        Schema::table('edge_nodes', function (Blueprint $table) {
            $table->json('status')->nullable()->after('last_seen_at');
            $table->string('public_ip', 45)->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('edge_nodes', function (Blueprint $table) {
            $table->dropColumn(['status', 'public_ip']);
        });
    }
};
