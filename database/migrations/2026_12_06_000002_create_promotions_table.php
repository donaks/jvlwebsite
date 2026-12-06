<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('caption')->nullable();
            $table->string('image_path');                       // on the "public" disk
            $table->string('link_url')->nullable();            // e.g. the Facebook post
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();   // null = all branches
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
