<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An owner confirmed the money for this term. Its amount is fixed from then on.
        Schema::table('school_terms', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('paid_charge')->nullable();
        });

        // Closing a whole portal: what the console wants, and what the portal last said (empty: it cannot be closed yet).
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('closed_wanted')->default(false);
            $table->boolean('closed_actual')->nullable();
            $table->string('closed_message', 300)->nullable();
            $table->timestamp('closed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('school_terms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn(['paid_at', 'paid_charge']);
        });
        Schema::table('schools', fn (Blueprint $table) => $table->dropColumn(['closed_wanted', 'closed_actual', 'closed_message', 'closed_at']));
    }
};
