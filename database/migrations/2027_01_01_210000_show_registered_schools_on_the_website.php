<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Every school on the console is on the public website, unless an owner takes it off. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', fn (Blueprint $table) => $table->boolean('listed')->default(true)->change());
        // A public_id means an owner has already saved the choice for that school.
        DB::table('schools')->whereNull('public_id')->update(['listed' => true]);
    }

    public function down(): void
    {
        Schema::table('schools', fn (Blueprint $table) => $table->boolean('listed')->default(false)->change());
    }
};
