<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();

            // Company information
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('country');

            // Company status
            $table->string('status')->default('pending');

            // Temporary admin information
            $table->string('admin_name')->nullable();
            $table->string('admin_email')->nullable();
            $table->string('admin_password_hash')->nullable();

            // Registration information
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('registration_expires_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('activated_at')->nullable();

            // Stancl Tenancy metadata
            $table->json('data')->nullable();
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
}
