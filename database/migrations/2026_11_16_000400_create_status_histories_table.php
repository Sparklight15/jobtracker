<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('status_histories')) {
            return;
        }

        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_posting_id');
            $table->unsignedBigInteger('from_status_id')->nullable();
            $table->unsignedBigInteger('to_status_id');
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['job_posting_id', 'changed_at'], 'sh_job_changed_index');
            $table->index(['to_status_id', 'changed_at'], 'sh_to_status_changed_index');
            $table->index('from_status_id', 'sh_from_status_id_index');

            $table->foreign('job_posting_id', 'sh_job_posting_id_foreign')
                ->references('id')->on('job_postings')->cascadeOnDelete();
            $table->foreign('from_status_id', 'sh_from_status_id_foreign')
                ->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('to_status_id', 'sh_to_status_id_foreign')
                ->references('id')->on('statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_histories');
    }
};
