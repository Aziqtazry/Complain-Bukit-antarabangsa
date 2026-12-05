<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 29)->unique();
            $table->uuid('submission_id')->unique();
            $table->string('category', 30);
            $table->string('location', 200);
            $table->text('description');
            $table->enum('status', ['sent', 'verified', 'action_taken']);
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        Schema::create('complaint_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['sent', 'verified', 'action_taken']);
            $table->timestamp('created_at');
            $table->unique(['complaint_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (['complaints', 'complaint_updates', 'users', 'sessions', 'password_reset_tokens',
                'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'] as $table) {
                DB::statement("alter table public.\"{$table}\" enable row level security");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_updates');
        Schema::dropIfExists('complaints');
    }
};
