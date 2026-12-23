<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            // Id of the message in its source system. Together with the source it makes intake idempotent.
            $table->string('external_id');
            $table->string('status', 20)->default('received')->index();

            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->string('subject')->nullable();
            $table->text('body');
            // Newsletters, bounces and auto-replies: stored, but never answered.
            $table->boolean('is_automated')->default(false);

            $table->string('type', 20)->nullable();
            $table->string('urgency', 10)->nullable();
            $table->string('language', 2)->nullable();
            $table->text('summary')->nullable();
            $table->json('contacts')->nullable();
            $table->string('classified_by')->nullable();
            $table->unsignedTinyInteger('classification_attempts')->default(0);
            $table->text('review_reason')->nullable();

            $table->string('taken_by')->nullable();
            $table->timestamp('received_at')->index();
            $table->timestamp('classified_at')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->timestamp('snoozed_until')->nullable()->index();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
        });

        Schema::create('lead_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('actor')->default('system');
            $table->json('details')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('outbound_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            // Prevents sending the same message twice when a queue job is retried.
            $table->string('dedupe_key')->unique();
            $table->string('purpose', 20);
            $table->string('channel', 20);
            $table->string('recipient')->nullable();
            $table->text('body');
            $table->string('status', 10)->default('pending');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['recipient', 'created_at']);
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('outbound_messages');
        Schema::dropIfExists('lead_events');
        Schema::dropIfExists('leads');
    }
};
