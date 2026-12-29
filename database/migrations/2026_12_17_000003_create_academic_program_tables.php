<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('duration_label', 60);
            $table->string('badge_label', 60);
            $table->string('goal', 255);
            $table->string('includes_text', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_block_id')->constrained('program_blocks')->cascadeOnDelete();
            $table->string('code', 40)->unique();
            $table->string('short_label', 40);
            $table->string('name', 100);
            $table->string('duration_label', 60);
            $table->text('description');
            $table->decimal('monthly_fee', 10, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('sublevels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('label', 60);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sublevels');
        Schema::dropIfExists('stages');
        Schema::dropIfExists('program_blocks');
    }
};
