<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the public website shows about a school. The portal sends most of it; owners can correct it here. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('listed')->default(false);      // shown on the public website, once an owner says so
            $table->string('public_id', 20)->nullable()->unique(); // how the website knows it; never used again for another school
            $table->text('site')->nullable();               // corrections typed here: motto, town, address, phone, email, website
            $table->timestamp('details_at')->nullable();    // when something the website shows last changed
        });
    }

    public function down(): void
    {
        Schema::table('schools', fn (Blueprint $table) => $table->dropUnique(['public_id']));
        Schema::table('schools', fn (Blueprint $table) => $table->dropColumn(['listed', 'public_id', 'site', 'details_at']));
    }
};
