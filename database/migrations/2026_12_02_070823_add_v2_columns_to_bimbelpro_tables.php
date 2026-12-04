<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah semester, level kelas, & tarif bulanan di classrooms
        Schema::table('classrooms', function (Blueprint $table) {
            $table->foreignId('academic_period_id')->nullable()->after('tutor_id')->constrained('academic_periods')->nullOnDelete();
            $table->string('level')->nullable()->after('grade_level'); // Reguler, Intensif, Basic, Intermediate
            $table->decimal('monthly_fee', 12, 2)->default(0)->after('capacity');
        });

        // 2. Tambah akun login siswa (user_id) & semester aktif di students
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('academic_period_id')->nullable()->after('classroom_id')->constrained('academic_periods')->nullOnDelete();
        });

        // 3. Tambah status reschedule di schedules
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('status')->default('terjadwal')->after('topic'); // terjadwal, selesai, dijadwalkan_ulang
            $table->date('reschedule_date')->nullable()->after('status');
            $table->string('reschedule_notes')->nullable()->after('reschedule_date');
        });

        // 4. Tambah ringkasan materi hari ini di attendances
        Schema::table('attendances', function (Blueprint $table) {
            $table->text('lesson_summary')->nullable()->after('notes');
        });

        // 5. Tambah bulan tagihan & riwayat kirim WA di invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('billing_month')->nullable()->after('title'); // Contoh: 2026-12
            $table->timestamp('wa_sent_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['billing_month', 'wa_sent_at']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('lesson_summary');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['status', 'reschedule_date', 'reschedule_notes']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('academic_period_id');
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_period_id');
            $table->dropColumn(['level', 'monthly_fee']);
        });
    }
};
