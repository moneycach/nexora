<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEcommerceFieldsToTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('ecommerce_external_id')->nullable()->index()->after('id');
            $table->string('ecommerce_platform')->nullable()->index()->after('ecommerce_external_id');
            $table->json('ecommerce_raw_data')->nullable()->after('ecommerce_platform');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['ecommerce_external_id', 'ecommerce_platform', 'ecommerce_raw_data']);
        });
    }
}
