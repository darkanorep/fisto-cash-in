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
        Schema::table('banks', function (Blueprint $table) {
            $table->renameColumn('tagging_account_title_id', 'account_title_id');
            $table->dropForeign(['deposit_account_title_id']);
            $table->dropColumn('deposit_account_title_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banks', function (Blueprint $table) {
            $table->renameColumn('account_title_id', 'tagging_account_title_id');
            $table->unsignedBigInteger('deposit_account_title_id')->nullable();
            $table->foreign('deposit_account_title_id')->references('id')->on('account_titles');
        });
    }
};
