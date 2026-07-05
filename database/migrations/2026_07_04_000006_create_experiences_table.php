<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('company');
            $table->string('link');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('experience_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experience_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->json('title');
            $table->json('description');
            $table->json('responsibilities');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('experience_stacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experience_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('accent');
            $table->json('items');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_stacks');
        Schema::dropIfExists('experience_roles');
        Schema::dropIfExists('experiences');
    }
};
