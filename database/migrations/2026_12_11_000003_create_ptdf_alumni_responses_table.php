<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Answers to the "Adamawa PTDF Scholars Alumni" form. Standalone: no link to member accounts.
        Schema::create('ptdf_alumni_responses', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('local_government')->nullable();
            $table->string('scholarship_year')->nullable()->comment('As typed, e.g. "2006 to 2007"');
            $table->unsignedSmallInteger('scholarship_start_year')->nullable()->comment('First year found in scholarship_year, for sorting and charts');
            $table->string('university')->nullable();
            $table->string('course_of_study')->nullable();
            $table->string('area_of_specialization')->nullable();
            $table->text('professional_bio')->nullable();
            $table->text('tag_support_areas')->nullable();
            $table->string('phone', 40);
            $table->string('email');
            $table->string('city_country')->nullable();
            $table->string('organisation')->nullable();
            $table->string('position')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('local_government');
            $table->index('scholarship_start_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ptdf_alumni_responses');
    }
};
