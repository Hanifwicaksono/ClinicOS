<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Edge Node: medical record photos stored on this PC that the cloud does not have yet. Rows travel as
     * data, files do not, so each new photo waits here until the Sync Agent has uploaded it.
     */
    public function up(): void
    {
        Schema::create('edge_file_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('edge_file_uploads');
    }
};
