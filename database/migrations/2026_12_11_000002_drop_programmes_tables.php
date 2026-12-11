<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The scholarships-and-events feature was withdrawn (the client wanted a standalone PTDF alumni
 * form instead). Drops its tables where the reverted migration had already created them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('member_programme');
        Schema::dropIfExists('programmes');
    }

    public function down(): void
    {
        // Nothing to restore: the feature no longer exists
    }
};
