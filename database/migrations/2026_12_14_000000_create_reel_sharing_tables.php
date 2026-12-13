<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facebook_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('url');
            $table->char('url_key', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('reels', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('url');
            $table->char('url_key', 64)->unique();
            $table->text('caption');
            $table->timestamps();
        });

        Schema::create('reel_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facebook_group_id')->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('to_share');
            $table->timestamp('status_updated_at');
            $table->text('post_url')->nullable();
            $table->timestamps();
            $table->unique(['reel_id', 'facebook_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reel_shares');
        Schema::dropIfExists('reels');
        Schema::dropIfExists('facebook_groups');
    }
};
