<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            // Keys of the ready-made instructions the agent ticked (see ImageRequest::PRESETS).
            $table->json('note_presets')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            $table->dropColumn('note_presets');
        });
    }
};
