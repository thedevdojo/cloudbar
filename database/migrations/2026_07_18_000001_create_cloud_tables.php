<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('cloud_id')->unique();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('api_token');
            $table->boolean('token_invalid')->default(false);
            $table->string('sync_error')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('cloud_id')->unique();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('region')->nullable();
            $table->string('avatar_url')->nullable();
            $table->string('repository')->nullable();
            $table->string('default_branch')->nullable();
            $table->string('default_environment_cloud_id')->nullable();
            $table->timestamp('cloud_created_at')->nullable();
            $table->timestamps();
        });

        Schema::create('environments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('cloud_id')->unique();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('status')->default('running');
            $table->string('vanity_domain')->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('php_version')->nullable();
            $table->string('current_deployment_cloud_id')->nullable();
            $table->timestamp('last_deployed_at')->nullable();
            $table->timestamp('deep_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('environment_id')->constrained()->cascadeOnDelete();
            $table->string('cloud_id')->unique();
            $table->string('status');
            $table->string('branch_name')->nullable();
            $table->string('commit_hash')->nullable();
            $table->text('commit_message')->nullable();
            $table->string('commit_author')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->boolean('initiated_by_app')->default(false);
            $table->boolean('watched')->default(false);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deployments');
        Schema::dropIfExists('environments');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('organizations');
    }
};
