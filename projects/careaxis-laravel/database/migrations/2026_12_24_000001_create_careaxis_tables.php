<?php
// CareAxis (fictional concept build) — representative migration.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('head')->nullable();
            $t->string('floor')->nullable(); $t->unsignedInteger('beds')->default(0); $t->timestamps();
        });
        Schema::create('doctors', function (Blueprint $t) {
            $t->id(); $t->foreignId('department_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->string('schedule')->nullable(); $t->string('days')->nullable();
            $t->string('room')->nullable(); $t->decimal('consult_fee', 10, 2)->default(0); $t->timestamps();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->string('mrn')->unique(); $t->string('name');
            $t->unsignedTinyInteger('age'); $t->string('gender'); $t->string('phone');
            $t->string('blood_group', 4);
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status')->default('Outpatient'); // Admitted|Outpatient|Emergency|Discharged
            $t->string('coverage')->default('Self-pay'); // Insured|Self-pay
            $t->text('clinical_notes')->nullable(); $t->timestamps();
            $t->index(['name', 'phone', 'status']);
        });
        Schema::create('appointments', function (Blueprint $t) {
            $t->id(); $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->date('date'); $t->time('time');
            $t->string('status')->default('Booked'); // Booked|Checked-in|Cancelled|Completed
            $t->timestamps(); $t->index(['doctor_id', 'date', 'time']);
        });
        Schema::create('beds', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('ward'); $t->timestamps();
        });
        Schema::create('admissions', function (Blueprint $t) {
            $t->id(); $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('bed_id')->constrained()->cascadeOnDelete();
            $t->timestamp('admitted_at'); $t->timestamp('discharged_at')->nullable(); $t->timestamps();
            $t->index(['bed_id', 'discharged_at']);
        });
        Schema::create('medicines', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedInteger('stock')->default(0);
            $t->decimal('unit_price', 10, 2)->default(0); $t->string('expiry', 7)->nullable(); $t->timestamps();
        });
        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('doctor_id')->nullable();
            $t->unsignedInteger('quantity'); $t->string('status')->default('Pending');
            $t->timestamp('dispensed_at')->nullable(); $t->timestamps();
        });
        Schema::create('lab_tests', function (Blueprint $t) {
            $t->id(); $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('test_name'); $t->string('status')->default('Queued');
            $t->string('result', 500)->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id(); $t->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $t->string('items'); $t->decimal('total_amount', 12, 2);
            $t->decimal('paid_amount', 12, 2)->default(0); $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 12, 2); $t->string('method')->default('Cash'); $t->timestamps();
        });
        Schema::create('staff', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('role'); $t->string('department');
            $t->string('shift'); $t->timestamps(); // Day|Evening|Night
        });
        Schema::create('triage_entries', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('complaint');
            $t->unsignedTinyInteger('level'); // 1 resuscitation .. 5 non-urgent
            $t->timestamp('seen_at')->nullable(); $t->timestamps();
            $t->index(['seen_at', 'level', 'created_at']);
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary(); $t->string('value')->nullable(); $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable();
            $t->string('role'); $t->string('action'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs','settings','notifications','triage_entries','staff','payments',
                  'invoices','lab_tests','prescriptions','medicines','admissions','beds',
                  'appointments','patients','doctors','departments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
