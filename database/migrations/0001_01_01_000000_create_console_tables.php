<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 20)->default('viewer');   // owner, manager, viewer
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('url')->unique();                 // portal address
            $table->text('secret');                          // encrypted; signs every call
            $table->string('key_id', 24)->unique();          // how the portal names itself when it calls us
            $table->string('portal_type', 20)->nullable();   // topclass, csskabba
            $table->string('state', 20)->default('new');     // new, online, problem, offline
            $table->string('problem')->nullable();
            $table->boolean('managed')->default(true);       // false when the portal took its switches back
            $table->longText('data')->nullable();            // the last full answer from the portal
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('online_at')->nullable();      // last good answer
            $table->timestamps();
        });

        Schema::create('school_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('label', 120);
            $table->string('group', 60);
            $table->string('about')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('wanted')->default(true);        // what the console says
            $table->boolean('actual')->default(true);        // what the portal last reported
            $table->timestamps();
            $table->unique(['school_id', 'key']);
        });

        // One line per school per day, for "how it was then".
        Schema::create('snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('active')->default(0);
            $table->unsignedInteger('male')->default(0);
            $table->unsignedInteger('female')->default(0);
            $table->unsignedInteger('staff')->default(0);
            $table->unsignedInteger('users_7d')->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'day']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);                      // feature, connection, people
            $table->string('text');
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['events', 'snapshots', 'school_features', 'schools', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
