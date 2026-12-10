<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            $table->dropColumn(['customer_name', 'customer_phone', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::table('image_requests', function (Blueprint $table) {
            $table->string('customer_name', 150)->nullable()->after('ticket_number');
            $table->string('customer_phone', 30)->nullable()->after('customer_name');
            $table->string('locale', 5)->default('en')->after('customer_note');
        });
    }
};
