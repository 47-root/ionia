<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateScheduleItemsTable extends Migration
{
    public function up()
    {
        Schema::create('schedule_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('schedule_id');
            $table->string('wallet')->nullabe();
            $table->string('token_in')->nullabe();
            $table->string('token_out')->nullabe();
            $table->string('blockchain_in')->nullabe();
            $table->string('blockchain_out')->nullabe();
            $table->string('operation')->nullabe();
            $table->string('operation_via')->nullabe();
            $table->timestamp('execute_at');
            $table->timestamp('executed_at');
            $table->foreign('schedule_id')->references('id')->on('schedules')->onDelete('cascade');

        });
    }

    public function down()
    {
        Schema::dropIfExists('schedule_items');
    }
}
