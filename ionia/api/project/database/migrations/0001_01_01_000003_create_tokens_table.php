<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTokensTable extends Migration
{
    public function up()
    {
        Schema::create('tokens', function (Blueprint $table) {
            $table->uuid('id')->primary(); // UUID for the primary key
            $table->string('name'); // Token name (e.g., USDT, DAI)
            $table->string('address')->unique(); // Token contract address
            $table->uuid('blockchain_id'); // Foreign key for blockchain
            $table->timestamps(); // Created at and updated at
            $table->string('icon_url')->nullable();
            $table->decimal('conversion', 16, 8)->nullable();
            // Define foreign key constraint
            $table->foreign('blockchain_id')->references('id')->on('blockchains')->onDelete('cascade');

        });
    }

    public function down()
    {
        Schema::dropIfExists('tokens');
    }
}
