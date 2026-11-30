<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // member | admin | super_admin  (App\Enums\Role)
            $table->string('role', 20)->default('member')->after('password')->index();
            // active | suspended | deactivated  (App\Enums\AccountStatus)
            $table->string('status', 20)->default('active')->after('role')->index();
            $table->timestamp('last_login_at')->nullable()->after('status');
            // Filament email one-time-code MFA for admins
            $table->boolean('has_email_authentication')->default(false)->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);
            $table->dropColumn(['role', 'status', 'last_login_at', 'has_email_authentication']);
        });
    }
};
