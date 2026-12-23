<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();

            // Relasi pemilik pembayaran dan tabungan
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('saving_id')
                ->constrained()
                ->cascadeOnDelete();

            // Identitas transaksi
            $table->string('code', 40)->unique();

            // initial = pembayaran awal, topup = tambahan
            $table->string('kind', 20);

            // bsi atau qris
            $table->string('method', 20);

            $table->unsignedBigInteger('amount');

            // Lokasi file bukti pembayaran
            $table->string('proof_path');

            // pending, needs_clarification, verified, rejected
            $table->string('status', 30)->default('pending');

            // Catatan dari Finance
            $table->text('note')->nullable();

            $table->timestamp('submitted_at');

            // Admin/Finance yang melakukan pemeriksaan
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['saving_id', 'status']);
            $table->index(['user_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_submissions');
    }
};
