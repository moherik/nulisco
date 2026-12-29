<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->text('bio')->nullable()->after('password');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->string('website')->nullable()->after('avatar_path');
            $table->boolean('is_admin')->default(false)->after('website');
            $table->timestamp('suspended_at')->nullable()->after('is_admin');
            $table->unsignedInteger('followers_count')->default(0)->after('suspended_at');
            $table->unsignedInteger('following_count')->default(0)->after('followers_count');
            $table->unsignedInteger('posts_count')->default(0)->after('following_count');
            $table->timestamp('last_active_at')->nullable()->after('posts_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'bio',
                'avatar_path',
                'website',
                'is_admin',
                'suspended_at',
                'followers_count',
                'following_count',
                'posts_count',
                'last_active_at',
            ]);
        });
    }
};
