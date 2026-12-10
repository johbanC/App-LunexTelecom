<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // Plain-text references to the old CRM. Intentionally NOT foreign keys:
            // this tool is independent from the ticket system.
            $table->string('customer_id', 100)->index();
            $table->string('ticket_number', 50)->index();
            $table->string('customer_name', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->text('note')->nullable();          // instruction written by the agent
            $table->text('customer_note')->nullable(); // description written by the customer
            $table->string('locale', 5)->default('en');
            $table->string('status', 20)->default('pending')->index(); // pending|received|cancelled
            $table->timestamp('expires_at');
            $table->timestamp('received_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('image_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('image_request_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_uploads');
        Schema::dropIfExists('image_requests');
    }
};
