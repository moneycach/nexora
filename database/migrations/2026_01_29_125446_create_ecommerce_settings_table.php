<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEcommerceSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ecommerce_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->boolean('is_active')->default(false);
            
            // Mercado Livre
            $table->boolean('mercadolivre_enabled')->default(false);
            $table->text('mercadolivre_credentials')->nullable(); // JSON
            
            // Shopee
            $table->boolean('shopee_enabled')->default(false);
            $table->text('shopee_credentials')->nullable(); // JSON
            
            // Amazon
            $table->boolean('amazon_enabled')->default(false);
            $table->text('amazon_credentials')->nullable(); // JSON
            
            $table->timestamps();
            
            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ecommerce_settings');
    }
}
