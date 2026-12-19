<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Invitation and newsletter campaigns sent through Resend Broadcasts (spec §6 "campaigns").
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('newsletter');
            $table->string('subject');
            $table->string('preview_text')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('audience')->default('members');
            $table->json('filters')->nullable()->comment('sectors, countries, lgas');
            $table->string('resend_segment_id')->nullable();
            $table->string('resend_broadcast_id')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedInteger('recipient_count')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
