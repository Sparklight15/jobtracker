<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('options')) {
            return;
        }

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 30);
            $table->string('value', 100);
            $table->smallInteger('weight')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'type', 'value'], 'options_user_id_type_value_unique');
            $table->index(['user_id', 'type', 'deleted_at', 'sort_order'], 'options_user_type_deleted_sort_index');
            $table->foreign('user_id', 'options_user_id_foreign')
                ->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
