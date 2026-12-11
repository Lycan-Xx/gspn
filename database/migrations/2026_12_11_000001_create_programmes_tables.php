<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Scholarships and events admins create (e.g. the PTDF scholarship); each has a public page
        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('scholarship')->comment('App\Enums\ProgrammeType');
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('sponsor')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true)->comment('Members can add it; its page is public');
            $table->boolean('is_featured')->default(false)->comment('Shown as a call to action on the home page');
            $table->timestamps();
        });

        // The programmes a member took part in, with the years and where
        Schema::create('member_programme', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->string('institution')->nullable();
            $table->string('course')->nullable();
            $table->timestamps();
            $table->unique(['member_profile_id', 'programme_id']);
            $table->index('programme_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_programme');
        Schema::dropIfExists('programmes');
    }
};
