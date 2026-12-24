<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {

            $table->id();
            $table->string('tenant_id');

            $table->string('type');
            $table->string('status');

            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->restrictOnDelete();

            $table->index(['tenant_id', 'status']);
        });

        DB::statement("
            CREATE UNIQUE INDEX subscriptions_one_current_per_tenant
            ON subscriptions (tenant_id)
            WHERE status IN ('trial', 'active')
        ");
        DB::statement("
            CREATE UNIQUE INDEX subscriptions_one_trial_per_tenant
            ON subscriptions (tenant_id)
            WHERE type = 'trial'
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
