<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create((string) config('audit-trail.table', 'audit_trail_entries'), function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('event')->index();
            $table->string('actor_type')->nullable();
            $table->string('actor_id')->nullable();
            $table->index(['actor_type', 'actor_id']);
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->index(['subject_type', 'subject_id']);
            $table->json('properties');
            $table->timestamp('occurred_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('audit-trail.table', 'audit_trail_entries'));
    }
};
