<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('payment_proof')->nullable()->after('status');$table->string('payment_method')->nullable()->after('payment_proof');
            $table->string('payment_sender')->nullable()->after('payment_method');$table->timestamp('payment_submitted_at')->nullable()->after('payment_sender');
            $table->string('verification_status')->default('none')->after('payment_submitted_at');$table->text('rejection_reason')->nullable()->after('verification_status');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {$table->dropColumn([
                'payment_proof',
                'payment_method',
                'payment_sender',
                'payment_submitted_at',
                'verification_status',
                'rejection_reason',
            ]);
        });
    }
};