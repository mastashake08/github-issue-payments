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
        Schema::create('repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('full_name')->unique();
            $table->unsignedBigInteger('github_id')->unique();
            $table->string('github_repo_owner');
            $table->string('github_repo_name');
            $table->text('description')->nullable();
            $table->string('html_url');
            $table->string('webhook_secret')->nullable();
            $table->integer('open_issues_count')->default(0);
            $table->boolean('is_private')->default(false);
            $table->timestamps();

            $table->index(['owner_id', 'created_at']);
            $table->index(['github_repo_owner', 'github_repo_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repositories');
    }
};
