<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code_digest', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->boolean('verified')->default(false);
            $table->uuid('submission_id')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public.email_verifications enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verifications');
    }
};
