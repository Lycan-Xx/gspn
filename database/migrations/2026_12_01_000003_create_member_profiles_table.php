<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // Contact (never shown publicly)
            $table->string('phone', 20)->index()->comment('E.164, e.g. +447700900123');
            $table->string('preferred_contact', 20)->default('email');

            // Origin and residence
            $table->string('gender', 20)->nullable();
            $table->foreignId('lga_id')->constrained('lgas')->restrictOnDelete();
            $table->string('hometown');
            $table->char('country_code', 2)->index()->comment('ISO 3166-1 alpha-2 country of residence');
            $table->string('city');
            $table->boolean('is_returnee')->default(false)->comment('Studied abroad and returned home');

            // Professional summary
            $table->string('highest_qualification', 30)->index();
            $table->string('experience_band', 10)->index();
            $table->string('job_title')->nullable();
            $table->string('employer')->nullable();
            $table->text('bio')->nullable();
            $table->text('career_summary')->nullable();
            $table->text('achievements')->nullable();
            $table->text('publications')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('photo_path')->nullable();
            $table->jsonb('skills')->nullable();

            // Contribution and availability
            $table->jsonb('availability')->nullable();
            $table->text('contribution_note')->nullable();

            // Verification (self-declared vs admin-checked)
            $table->string('verification_status', 20)->default('unverified')->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('verification_note')->nullable();

            $table->unsignedTinyInteger('completeness')->default(0)->index();

            // Current consent state (history lives in `consents`)
            $table->boolean('contactable_by_gspn')->default(false);
            $table->boolean('newsletter_opt_in')->default(false);
            $table->boolean('share_with_partners')->default(false);
            $table->timestamp('deletion_requested_at')->nullable()->index();

            $table->timestamps();
        });

        Schema::create('member_sector', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sector_id')->constrained()->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->string('specialisation')->nullable();
            $table->unique(['member_profile_id', 'sector_id']);
            $table->index('sector_id');
        });

        Schema::create('member_contribution', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contribution_type_id')->constrained()->restrictOnDelete();
            $table->unique(['member_profile_id', 'contribution_type_id']);
            $table->index('contribution_type_id');
        });

        Schema::create('qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->comment('degree | certification | membership');
            $table->string('title');
            $table->string('institution')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualifications');
        Schema::dropIfExists('member_contribution');
        Schema::dropIfExists('member_sector');
        Schema::dropIfExists('member_profiles');
    }
};
