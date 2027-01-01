<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What each school pays for its portal. Money is kept in kobo. */
return new class extends Migration
{
    public function up(): void
    {
        // The price per student, from a term until a later row takes over.
        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('session', 40);
            $table->unsignedTinyInteger('term_no');
            $table->unsignedBigInteger('amount');
            $table->string('charge_on', 20)->default('active');    // active, enrolled
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'session', 'term_no']);
        });

        // One line per school per term. The numbers stop moving when the next term starts.
        Schema::create('school_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('session', 40);
            $table->unsignedTinyInteger('term_no');
            $table->string('name', 60);
            $table->unsignedInteger('enrolled')->nullable();
            $table->unsignedInteger('active')->nullable();         // only known for terms the console saw
            $table->text('statuses')->nullable();
            $table->unsignedInteger('students_set')->nullable();   // an agreed number, instead of the counted one
            $table->bigInteger('adjustment')->default(0);          // discount (minus) or extra charge
            $table->string('note')->nullable();
            $table->timestamp('counted_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'session', 'term_no']);
        });

        // Never deleted: a wrong one is cancelled, and it stays when its school is removed.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->string('school_name', 150);
            $table->foreignId('school_term_id')->nullable()->constrained()->nullOnDelete(); // empty: oldest debt first
            $table->unsignedBigInteger('amount');
            $table->date('paid_on')->index();
            $table->string('method', 20);
            $table->string('reference', 100)->nullable();
            $table->string('payer', 120)->nullable();
            $table->string('note')->nullable();
            $table->string('form_id', 36)->unique();               // stops a double press from saving twice
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payments', 'school_terms', 'prices'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
