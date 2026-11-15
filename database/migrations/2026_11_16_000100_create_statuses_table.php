<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Di sebagian database lokal tabel ini dibuat manual, jadi dilewati kalau sudah ada.
        if (Schema::hasTable('statuses')) {
            return;
        }

        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name', 50);
            $table->string('stage_key', 20);
            $table->smallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'name'], 'statuses_user_id_name_unique');
            $table->index(['user_id', 'sort_order'], 'statuses_user_id_sort_order_index');
            $table->foreign('user_id', 'statuses_user_id_foreign')
                ->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
