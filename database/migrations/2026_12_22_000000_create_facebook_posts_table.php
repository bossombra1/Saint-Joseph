<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facebook_posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('facebook_post_id')->unique();
            $table->string('title')->nullable();
            $table->longText('message')->nullable();
            $table->string('permalink_url')->nullable();
            $table->json('media_urls')->nullable();
            $table->json('raw_payload')->nullable();
            $table->string('suggested_type')->default('announcement');
            $table->string('status')->default('pending')->index();
            $table->timestamp('facebook_created_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamps();

            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['status', 'facebook_created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facebook_posts');
    }
};
