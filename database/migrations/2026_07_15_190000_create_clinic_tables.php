<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. employees
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('userid')->nullable()->constrained('users')->onDelete('set null');
            $table->string('full_name', 150);
            $table->string('phone_number', 16)->nullable();
            $table->foreignId('department')->nullable()->constrained('clinic_departments')->onDelete('set null');
            $table->bigInteger('specialist')->nullable();
            $table->string('position')->nullable(); // ENUM: manager, supervisor, staff
            $table->timestamps();

            $table->index('full_name');
        });

        // 2. employee_docs
        Schema::create('employee_docs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->string('sip_number', 30)->nullable();
            $table->string('sip_doc', 50)->nullable();
            $table->string('certificate_degree', 80)->nullable();
            $table->string('certificate_competition1', 80)->nullable();
            $table->string('certificate_competition2', 80)->nullable();
            $table->string('certificate_competition3', 80)->nullable();
            $table->timestamps();
        });

        // 3. employee_schedules
        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->string('type'); // ENUM: clinic, homecare, hybrid
            $table->date('shift_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('max_session')->default(1);
            $table->integer('per_session')->default(60); // minutes
            $table->timestamp('created_at')->useCurrent();

            $table->index('shift_date');
        });

        // 4. employee_sessions
        Schema::create('employee_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('employee_schedules')->onDelete('cascade');
            $table->time('start_time');
            $table->text('note');
            $table->timestamp('created_at')->useCurrent();
        });

        // 5. patients
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('userid')->nullable()->constrained('users')->onDelete('set null');
            $table->string('medical_number', 50)->unique();
            $table->string('full_name', 150);
            $table->string('identity_number', 25)->unique(); // NIK
            $table->string('alias'); // ENUM: tuan, nyonya, nona
            $table->date('birthdate');
            $table->string('religion', 30)->nullable();
            $table->string('marital', 30)->nullable();
            $table->string('education_level', 70)->nullable();
            $table->string('gender')->nullable(); // ENUM: man, woman
            $table->string('phone_number', 16)->nullable();
            $table->string('email', 100)->nullable();
            $table->timestamps();
        });

        // 6. patient_contacts
        Schema::create('patient_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->string('name', 100);
            $table->string('status', 50)->nullable();
            $table->string('phone', 16);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        // 7. patient_addresses
        Schema::create('patient_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->string('type'); // ENUM: ktp, lain
            $table->text('detail');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        // 8. clinic_medicines
        Schema::create('clinic_medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('generic_name', 100);
            $table->string('brand_name', 100);
            $table->string('type_dosage'); // ENUM: tablet, capsule, syrup, inhaler, etc
            $table->string('strength_dosage', 50);
            $table->string('unit', 20);
            $table->text('description')->nullable();
            $table->text('side_effects');
            $table->text('contraindications');
            $table->text('note')->nullable();
            $table->boolean('use_prescription')->default(false);
            $table->timestamps();

            $table->index(['name', 'generic_name']);
        });

        // 9. clinic_inventories
        Schema::create('clinic_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->nullable()->constrained('clinic_medicines')->onDelete('set null');
            $table->string('batch_number', 10);
            $table->date('expired');
            $table->integer('stock');
            $table->integer('min_stock')->default(0);
            $table->double('price_purchase')->default(0);
            $table->double('price_sale')->default(0);
            $table->date('date_create');
            $table->date('date_purchase');
            $table->timestamps();

            $table->index('batch_number');
        });

        // 10. clinic_stock_adjustments
        Schema::create('clinic_stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->nullable()->constrained('clinic_inventories')->onDelete('set null');
            $table->string('type'); // ENUM: stockin, stockout
            $table->integer('count')->default(0);
            $table->string('note', 150)->nullable();
            $table->string('created_by', 150);
            $table->timestamp('created_at')->useCurrent();
        });

        // 11. clinic_procedures
        Schema::create('clinic_procedures', function (Blueprint $table) {
            $table->id();
            $table->string('procedures', 70);
            $table->text('detail');
            $table->double('price')->default(0);
            $table->boolean('allow_homecare')->default(false);
            $table->double('homecare_fee')->default(0);
            $table->timestamps();
        });

        // 12. services
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->decimal('base_price', 12, 2)->default(0.00);
            $table->boolean('is_homecare_eligible')->default(false);
            $table->decimal('homecare_travel_fee', 12, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 13. appointments
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('restrict');
            $table->foreignId('service_id')->constrained('services')->onDelete('restrict');
            $table->foreignId('session_id')->nullable()->constrained('employee_sessions')->onDelete('set null');
            $table->string('type'); // ENUM: in_clinic, homecare
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->string('status')->default('pending'); // ENUM: pending, confirmed, completed, canceled
            $table->text('homecare_address')->nullable();
            $table->timestamps();
        });

        // 14. transactions
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->onDelete('cascade');
            $table->decimal('subtotal_amount', 12, 2)->default(0.00);
            $table->decimal('travel_fee_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->string('payment_status')->default('unpaid'); // ENUM: unpaid, paid, refunded
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // 15. invoice_items
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->string('item_name', 150);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
        });

        // 16. medical_records
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('restrict');
            $table->string('blood_pressure', 20)->nullable();
            $table->integer('heart_rate')->nullable();
            $table->decimal('temperature', 4, 2)->nullable();
            $table->text('symptoms')->nullable();
            $table->text('diagnoses')->nullable();
            $table->text('doctor_notes')->nullable();
            $table->timestamps();
        });

        // 17. landing_settings
        Schema::create('landing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('hero_title', 150)->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->text('about_us_text')->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('contact_email', 100)->nullable();
            $table->text('clinic_address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_settings');
        Schema::dropIfExists('medical_records');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('services');
        Schema::dropIfExists('clinic_procedures');
        Schema::dropIfExists('clinic_stock_adjustments');
        Schema::dropIfExists('clinic_inventories');
        Schema::dropIfExists('clinic_medicines');
        Schema::dropIfExists('patient_addresses');
        Schema::dropIfExists('patient_contacts');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('employee_sessions');
        Schema::dropIfExists('employee_schedules');
        Schema::dropIfExists('employee_docs');
        Schema::dropIfExists('employees');
    }
};
