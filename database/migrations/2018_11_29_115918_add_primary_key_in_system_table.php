<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPrimaryKeyInSystemTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (config('database.default') === 'sqlite') {
            Schema::create('system_temp', function (Blueprint $table) {
                $table->increments('id');
                $table->string('key');
                $table->text('value')->nullable();
            });

            // Copy data
            $data = \Illuminate\Support\Facades\DB::table('system')->get();
            foreach ($data as $row) {
                \Illuminate\Support\Facades\DB::table('system_temp')->insert([
                    'key' => $row->key,
                    'value' => $row->value
                ]);
            }

            Schema::drop('system');
            Schema::rename('system_temp', 'system');
        } else {
            Schema::table('system', function (Blueprint $table) {
                $table->increments('id')->first();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
         Schema::drop('system');
    }
}
