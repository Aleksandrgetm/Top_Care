<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculator_categories', function (Blueprint $table) {
            $table->id();
            $table->string('number', 10)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('calculator_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculator_category_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->nullable();
            // Null for items that sit directly under the category (e.g. "08 Darbi augstumā").
            $table->string('title')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('calculator_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculator_section_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->nullable();
            $table->string('title');
            $table->string('unit', 30);
            // ar = materials included, bez = labour only, null = not applicable.
            $table->string('materials', 10)->nullable();
            // fixed | from | included | on_request
            $table->string('price_type', 20)->default('fixed');
            $table->decimal('price', 10, 2)->nullable();
            $table->string('price_note')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculator_items');
        Schema::dropIfExists('calculator_sections');
        Schema::dropIfExists('calculator_categories');
    }
};
