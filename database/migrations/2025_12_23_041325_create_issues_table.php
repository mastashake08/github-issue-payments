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
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Creator of the bounty
            $table->string('github_issue_number');
            $table->string('github_repo_owner');
            $table->string('github_repo_name');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('state')->default('open'); // open, closed
            $table->unsignedBigInteger('bounty_amount_cents')->default(0);
            $table->string('github_user_login')->nullable(); // Issue author on GitHub
            $table->string('github_url');
            $table->json('labels')->nullable();
            $table->timestamp('github_created_at')->nullable();
            $table->timestamp('github_updated_at')->nullable();
            $table->timestamps();
            
            $table->unique(['github_repo_owner', 'github_repo_name', 'github_issue_number'], 'issues_github_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
