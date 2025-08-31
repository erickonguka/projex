<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->after('block_id');
            $table->boolean('resolved')->default(false)->after('y');
            $table->unsignedBigInteger('resolved_by')->nullable()->after('resolved');
            $table->timestamp('resolved_at')->nullable()->after('resolved_by');
            
            $table->foreign('parent_id')->references('id')->on('comments')->onDelete('cascade');
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['resolved_by']);
            $table->dropColumn(['parent_id', 'resolved', 'resolved_by', 'resolved_at']);
        });
    }
};