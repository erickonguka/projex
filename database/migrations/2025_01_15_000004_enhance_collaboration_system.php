<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add collaboration limits and email notifications
        Schema::table('document_collaborators', function (Blueprint $table) {
            $table->string('email')->nullable()->after('user_id');
            $table->string('invitation_token')->nullable()->after('email');
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending')->after('invitation_token');
            $table->timestamp('invited_at')->nullable()->after('status');
            $table->timestamp('last_activity_at')->nullable()->after('invited_at');
            $table->boolean('email_notifications')->default(true)->after('last_activity_at');
            $table->timestamp('last_notification_sent')->nullable()->after('email_notifications');
        });

        // Enhanced activity tracking
        Schema::table('activities', function (Blueprint $table) {
            $table->boolean('is_important')->default(false)->after('metadata');
            $table->json('affected_collaborators')->nullable()->after('is_important');
            $table->boolean('notification_sent')->default(false)->after('affected_collaborators');
        });

        // Add collaboration settings to documents
        Schema::table('documents', function (Blueprint $table) {
            $table->integer('max_collaborators')->default(6)->after('is_public');
            $table->boolean('require_account')->default(true)->after('max_collaborators');
        });
    }

    public function down(): void
    {
        Schema::table('document_collaborators', function (Blueprint $table) {
            $table->dropColumn(['email', 'invitation_token', 'status', 'invited_at', 'last_activity_at', 'email_notifications', 'last_notification_sent']);
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['is_important', 'affected_collaborators', 'notification_sent']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['max_collaborators', 'require_account']);
        });
    }
};