<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('id_booking')->unique()->constrained('tbl_bookings');
            $table->foreignId('id_payment')->nullable()->constrained('tbl_payments');
            $table->decimal('amount', 12, 0);
            $table->string('payment_method')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->string('file_path')->nullable();
            $table->boolean('archived')->default(0);
            $table->timestamps();
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_invoices');
    }
};
