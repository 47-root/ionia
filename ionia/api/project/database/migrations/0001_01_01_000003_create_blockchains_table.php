<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('blockchains', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('name')->nullable();
            $table->string('node_url');
            $table->string('coingecko_map');
            $table->string('chain_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('blockchains');
    }
};
