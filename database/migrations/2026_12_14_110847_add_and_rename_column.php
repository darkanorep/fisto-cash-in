<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            Schema::hasColumn('entries', 'payment_mode')
            && !Schema::hasColumn('entries', 'mode_of_payment')
        ) {
            Schema::table('entries', function (Blueprint $table) {
                $table->renameColumn('payment_mode', 'mode_of_payment');
            });
        }

        if (!Schema::hasColumn('entries', 'stage')) {
            $hasModeOfPayment = Schema::hasColumn('entries', 'mode_of_payment');

            Schema::table('entries', function (Blueprint $table) use ($hasModeOfPayment) {
                $column = $table->string('stage')->nullable();

                if ($hasModeOfPayment) {
                    $column->after('mode_of_payment');
                }
            });
        }

        $pivotColumns = [
            'entry_type' => 'entry_id',
            'source' => 'entry_type',
            'amount_basis' => 'source',
        ];

        foreach ($pivotColumns as $columnName => $afterColumn) {
            if (!Schema::hasColumn('account_title_entry', $columnName)) {
                Schema::table('account_title_entry', function (Blueprint $table) use ($columnName, $afterColumn) {
                    $table->string($columnName)->nullable()->after($afterColumn);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('entries', 'stage')) {
            Schema::table('entries', function (Blueprint $table) {
                $table->dropColumn('stage');
            });
        }

        if (
            Schema::hasColumn('entries', 'mode_of_payment')
            && !Schema::hasColumn('entries', 'payment_mode')
        ) {
            Schema::table('entries', function (Blueprint $table) {
                $table->renameColumn('mode_of_payment', 'payment_mode');
            });
        }

        $pivotColumns = ['entry_type', 'source', 'amount_basis'];
        $existingColumns = array_values(array_filter(
            $pivotColumns,
            fn ($column) => Schema::hasColumn('account_title_entry', $column)
        ));

        if (!empty($existingColumns)) {
            Schema::table('account_title_entry', function (Blueprint $table) use ($existingColumns) {
                $table->dropColumn($existingColumns);
            });
        }
    }
};
