<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('razorpay')->after('provider_plan_id')->index();
        });

        if (! DB::table('saas_plans')->exists()) {
            DB::table('saas_plans')->insert([
                'provider_plan_id' => 'local_starter_plan',
                'billing_mode' => 'manual',
                'name' => 'Starter',
                'amount_cents' => 49900,
                'currency' => 'INR',
                'period' => 'monthly',
                'interval' => 1,
                'total_count' => 12,
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('saas_plans')->where('provider_plan_id', 'local_starter_plan')->delete();
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->dropIndex(['billing_mode']);
            $table->dropColumn('billing_mode');
        });
    }
};
