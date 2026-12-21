<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->unsignedInteger('vip_spent_threshold')->default(300000)->after('vip_points_threshold');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->integer('lifetime_points')->default(0)->after('total_points');
            $table->decimal('total_spent', 12, 2)->default(0)->after('lifetime_points');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            $table->string('payment_method', 30)->default('cash')->after('total_paid');
        });

        // Backfill lifetime_points & total_spent for existing customers
        $aggregates = DB::table('transactions')
            ->selectRaw('customer_id, COALESCE(SUM(total_paid), 0) as sum_paid, COALESCE(SUM(points_earned), 0) as sum_points')
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        DB::table('customers')->orderBy('id')->chunkById(100, function ($customers) use ($aggregates): void {
            foreach ($customers as $customer) {
                $agg = $aggregates->get($customer->id);
                $sumPaid = (float) ($agg->sum_paid ?? 0);
                $sumEarned = (int) ($agg->sum_points ?? 0);
                $lifetime = max((int) $customer->total_points, $sumEarned);

                DB::table('customers')
                    ->where('id', $customer->id)
                    ->update([
                        'lifetime_points' => $lifetime,
                        'total_spent' => $sumPaid,
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('payment_method');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['lifetime_points', 'total_spent']);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('vip_spent_threshold');
        });
    }
};

