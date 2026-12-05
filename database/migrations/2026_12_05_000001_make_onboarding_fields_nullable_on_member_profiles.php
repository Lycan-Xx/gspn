<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registration now asks only for the account and background (LGA of origin, country of residence).
 * Contact details, hometown, city, qualification and experience are filled in later through the
 * onboarding flow at /account/onboarding (spec §7.2, §7.3), so they may be empty until then.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->comment('E.164, e.g. +447700900123')->change();
            $table->string('hometown')->nullable()->change();
            $table->string('city')->nullable()->change();
            $table->string('highest_qualification', 30)->nullable()->change();
            $table->string('experience_band', 10)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('phone', 20)->nullable(false)->comment('E.164, e.g. +447700900123')->change();
            $table->string('hometown')->nullable(false)->change();
            $table->string('city')->nullable(false)->change();
            $table->string('highest_qualification', 30)->nullable(false)->change();
            $table->string('experience_band', 10)->nullable(false)->change();
        });
    }
};
