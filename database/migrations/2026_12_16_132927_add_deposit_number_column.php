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
        Schema::table('voucher_entries', function (Blueprint $table) {
            $table->foreignId('account_title_id')->nullable()->references('id')->on('account_titles')->after('transaction_id');
            $table->string('entry_type')->nullable()->after('transaction_id');
            $table->string('deposit_slip_number')->nullable()->after('amount');
            $table->foreignId('bank_id')->nullable()->references('id')->on('banks')->after('deposit_slip_number');
            $table->date('date_cleared')->nullable()->after('bank_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voucher_entries', function (Blueprint $table) {
            $table->dropForeign(['account_title_id']);
            $table->dropColumn('account_title_id');
            $table->dropColumn('entry_type');
            $table->dropColumn('deposit_slip_number');
            $table->dropForeign(['bank_id']);
            $table->dropColumn('bank_id');
            $table->dropColumn('date_cleared');
        });
    }
};
