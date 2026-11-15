<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_postings')) {
            return;
        }

        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('status_id');
            $table->string('title', 150);
            $table->string('company', 150);
            $table->unsignedBigInteger('industry_id')->nullable();
            $table->unsignedBigInteger('work_system_id')->nullable();
            $table->unsignedBigInteger('contract_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('sent_to_id')->nullable();
            $table->unsignedBigInteger('priority_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('salary_min')->nullable();
            $table->unsignedBigInteger('salary_max')->nullable();
            $table->date('found_at')->default(DB::raw('(curdate())'));
            $table->date('deadline')->nullable();
            $table->date('applied_at')->nullable();
            $table->timestamp('status_changed_at')->useCurrent();
            $table->string('link', 500)->nullable();
            $table->string('recruiter_name', 150)->nullable();
            $table->string('recruiter_contact', 150)->nullable();
            $table->boolean('needs_cv')->default(false);
            $table->boolean('needs_portfolio')->default(false);
            $table->boolean('needs_cover')->default(false);
            $table->boolean('needs_cert')->default(false);
            $table->text('notes')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status_id', 'status_changed_at'], 'jp_user_status_changed_index');
            $table->index(['user_id', 'applied_at'], 'jp_user_applied_at_index');
            $table->index(['user_id', 'deadline'], 'jp_user_deadline_index');
            $table->index(['user_id', 'created_at'], 'jp_user_created_at_index');
            $table->index('status_id', 'jp_status_id_index');

            $table->foreign('user_id', 'jp_user_id_foreign')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('status_id', 'jp_status_id_foreign')->references('id')->on('statuses')->restrictOnDelete();
            foreach (['industry', 'work_system', 'contract', 'source', 'sent_to', 'priority', 'location'] as $ref) {
                $table->foreign($ref.'_id', 'jp_'.$ref.'_id_foreign')->references('id')->on('options')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
