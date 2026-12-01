<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surau_user')) {
            Schema::create('surau_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surau_id')->constrained('suraus')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jawatan', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['surau_id', 'user_id', 'jawatan']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surau_user');
    }
};
