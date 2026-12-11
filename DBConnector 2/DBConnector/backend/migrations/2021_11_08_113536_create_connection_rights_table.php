<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateConnectionRightsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('connection_rights', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('connection_id')->nullable()->index();
            $table->unsignedBigInteger('domain_id')->nullable()->index();
            $table->string('name');
            $table->string('slug')->index();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->foreign('connection_id')->references('id')->on('connection_infos')->onDelete('cascade');
            $table->foreign('domain_id')->references('id')->on('domains')->onDelete('cascade');
            $table->unique(['slug', 'domain_id', 'connection_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('connection_rights');
    }
}
