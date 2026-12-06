<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->text('coverage')->nullable();          // one area per line (or comma-separated)
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Which services a branch offers (e.g. Cable TV only in some branches)
        Schema::create('branch_service', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'service_id']);
        });

        // Which plans a branch offers (prices stay the same everywhere)
        Schema::create('branch_plan', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'plan_id']);
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // Existing sites: put the current catalog under a first branch so nothing disappears.
        if (DB::table('services')->exists()) {
            $now = now();
            $branchId = DB::table('branches')->insertGetId([
                'name' => 'Tacurong City',
                'slug' => 'tacurong-city',
                'phone' => config('site.phone'),
                'address' => config('site.address'),
                'coverage' => null,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('branch_service')->insert(
                DB::table('services')->pluck('id')->map(fn ($id) => ['branch_id' => $branchId, 'service_id' => $id])->all()
            );

            $planIds = DB::table('plans')->pluck('id');
            if ($planIds->isNotEmpty()) {
                DB::table('branch_plan')->insert(
                    $planIds->map(fn ($id) => ['branch_id' => $branchId, 'plan_id' => $id])->all()
                );
            }

            DB::table('inquiries')->whereNull('branch_id')->update(['branch_id' => $branchId]);
        }
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
        Schema::dropIfExists('branch_plan');
        Schema::dropIfExists('branch_service');
        Schema::dropIfExists('branches');
    }
};
