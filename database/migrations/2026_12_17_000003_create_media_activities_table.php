<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 32)->index();
            $table->string('platform_label', 64);
            $table->string('action_type', 24)->index(); // resolved | played | downloaded
            $table->string('title', 255);
            $table->string('source_url', 1024);
            $table->string('thumbnail', 1024)->nullable();
            $table->string('quality', 40)->nullable();
            $table->string('format', 24)->nullable();
            $table->string('size_formatted', 40)->nullable();
            $table->string('duration_formatted', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_activities');
    }
};
