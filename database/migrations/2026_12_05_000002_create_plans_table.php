<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            // A service with plans can't be deleted; the admin asks to remove its plans first.
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->string('name', 60);              // e.g. "BPLAN"
            $table->string('speed', 30);             // e.g. "300 Mbps", "1 Gbps"
            $table->decimal('price', 10, 2);         // monthly price in PHP
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['service_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
