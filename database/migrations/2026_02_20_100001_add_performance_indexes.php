<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Performance indexes for frequently queried columns.
     */
    public function up(): void
    {
        // Users: role, is_banned used in scopes and filters
        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
            $table->index('is_banned');
            $table->index(['role', 'is_banned']);
        });

        // Gigs: status and is_sponsored used in ordering/filtering
        Schema::table('gigs', function (Blueprint $table) {
            $table->index('status');
            $table->index('is_sponsored');
            $table->index(['status', 'is_sponsored', 'created_at']);
        });

        // Orders: composite indexes for stats queries
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['client_id', 'status']);
            $table->index(['business_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        // Notifications: user_id + is_read for unread count queries
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'is_read']);
        });

        // Messages: sender_id + is_read for unread count
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'sender_id', 'is_read']);
        });

        // Reviews: is_reported for admin queries
        Schema::table('reviews', function (Blueprint $table) {
            $table->index('is_reported');
            $table->index('gig_id');
        });

        // Platform settings: key lookup
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->index('key');
        });

        // News: composite for published listing
        Schema::table('news', function (Blueprint $table) {
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_banned']);
            $table->dropIndex(['role', 'is_banned']);
        });

        Schema::table('gigs', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['is_sponsored']);
            $table->dropIndex(['status', 'is_sponsored', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['client_id', 'status']);
            $table->dropIndex(['business_id', 'status']);
            $table->dropIndex(['status', 'created_at']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_read']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'sender_id', 'is_read']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex(['is_reported']);
            $table->dropIndex(['gig_id']);
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropIndex(['key']);
        });

        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
        });
    }
};
