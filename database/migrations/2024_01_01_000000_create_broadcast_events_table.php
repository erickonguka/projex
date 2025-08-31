<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('broadcast_events', function (Blueprint $table) {
            $table->id();
            $table->string('channel');
            $table->string('event');
            $table->json('data');
            $table->timestamp('created_at');
            $table->index(['channel', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('broadcast_events');
    }
};