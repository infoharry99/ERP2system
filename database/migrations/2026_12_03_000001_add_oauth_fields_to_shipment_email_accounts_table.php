<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipment_email_accounts', function (Blueprint $table) {
            $table->string('auth_type', 30)->default('password')->after('imap_encryption');
            $table->string('oauth_tenant_id')->nullable()->after('imap_password');
            $table->string('oauth_client_id')->nullable()->after('oauth_tenant_id');
            $table->text('oauth_client_secret')->nullable()->after('oauth_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('shipment_email_accounts', function (Blueprint $table) {
            $table->dropColumn([
                'auth_type',
                'oauth_tenant_id',
                'oauth_client_id',
                'oauth_client_secret',
            ]);
        });
    }
};
