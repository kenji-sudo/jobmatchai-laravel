<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables the Laravel application needs in addition to the C# schema.
 *
 * - sessions: Laravel's database session store (the C# app used an encrypted cookie).
 * - registration_codes / privacy_acknowledgements: the C# API kept these in a separate SQLite file
 *   (registration.db). They are now in the main database with the same columns and rules.
 * - assistant_messages: Jay-Jay chat history (C# kept the last turns in the session only).
 * - private_files: who owns which private resume original / profile photo stored outside the web root.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $t) {
                $t->string('id')->primary();
                $t->uuid('user_id')->nullable()->index();
                $t->string('ip_address', 45)->nullable();
                $t->text('user_agent')->nullable();
                $t->longText('payload');
                $t->integer('last_activity')->index();
            });
        }

        if (! Schema::hasTable('registration_codes')) {
            Schema::create('registration_codes', function (Blueprint $t) {
                $t->string('id', 32)->primary();
                // "someone@example.com" for registration, "reset:someone@example.com" for password resets.
                $t->string('email', 270);
                $t->string('hash', 64);
                $t->bigInteger('issued');
                $t->bigInteger('expires');
                $t->integer('attempts')->default(0);
                $t->boolean('used')->default(false);
                $t->index(['email', 'issued']);
            });
        }

        if (! Schema::hasTable('privacy_acknowledgements')) {
            Schema::create('privacy_acknowledgements', function (Blueprint $t) {
                $t->uuid('user_id')->primary();
                $t->string('version', 20);
                $t->timestamp('accepted_at');
            });
        }

        if (! Schema::hasTable('assistant_messages')) {
            Schema::create('assistant_messages', function (Blueprint $t) {
                $t->id();
                $t->uuid('user_id')->index();
                $t->string('role', 10); // user | model
                $t->text('text');
                $t->timestamp('created_at');
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_messages');
        Schema::dropIfExists('privacy_acknowledgements');
        Schema::dropIfExists('registration_codes');
    }
};
