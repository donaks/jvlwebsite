<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Simple key/value site settings (advisory banner, Messenger link, ...)
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('is_popular')->default(false)->after('is_active');
            $table->string('good_for', 120)->nullable()->after('speed');   // e.g. "Online classes and HD streaming"
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('audience', 20)->default('home')->after('tagline');   // home | business
        });

        // Existing catalog: business-type services go under "For Business".
        DB::table('services')
            ->where(fn ($q) => $q
                ->where('name', 'like', '%Commercial%')
                ->orWhere('name', 'like', '%Business%')
                ->orWhere('name', 'like', '%Dedicated%')
                ->orWhere('name', 'like', '%DIA%'))
            ->update(['audience' => 'business']);
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('audience'));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn(['is_popular', 'good_for']));
        Schema::dropIfExists('settings');
    }
};
