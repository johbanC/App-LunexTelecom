<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            $table->timestamp('first_opened_at')->nullable()->after('received_at');
            $table->timestamp('last_opened_at')->nullable()->after('first_opened_at');
            $table->unsignedInteger('open_count')->default(0)->after('last_opened_at'); // separate visits, see ImageRequest::recordOpen()
        });
    }

    public function down(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            $table->dropColumn(['first_opened_at', 'last_opened_at', 'open_count']);
        });
    }
};
