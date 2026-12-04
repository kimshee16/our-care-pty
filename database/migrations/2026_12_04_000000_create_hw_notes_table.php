<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hw_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('healthcare_worker_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('care_area', 32);
            $table->text('note')->nullable();
            $table->timestamp('age_confirmed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hw_notes');
    }
};
