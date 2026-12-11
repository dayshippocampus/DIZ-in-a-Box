<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateGroupConnectionRights extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('group_connection_right', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('connection_right_id')->index();
            $table->unsignedBigInteger('group_id')->index();
            $table->timestamps();
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('connection_right_id')->references('id')->on('connection_rights')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('group_connection_right');
    }
}
