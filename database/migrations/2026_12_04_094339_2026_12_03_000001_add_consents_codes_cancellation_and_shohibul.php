<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sisa patch sebelumnya (kalau pernah dijalankan): bukti persetujuan kini di tabel terpisah
        if (Schema::hasColumn('users', 'terms_accepted_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['terms_accepted_at', 'terms_version']));
        }

        // Bukti persetujuan S&K (hanya bertambah, tidak diubah/dihapus)
        Schema::create('terms_acceptances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('terms_version', 40);
            $t->boolean('terms_accepted')->default(false);
            $t->boolean('sedekah_transfer_consent')->default(false);
            $t->timestamp('accepted_at');
            $t->timestamp('client_accepted_at')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
        });

        // Penghitung nomor urut ID peserta per tahun program
        Schema::create('code_counters', function (Blueprint $t) {
            $t->unsignedSmallInteger('program_year')->primary();
            $t->unsignedInteger('last_seq')->default(0);
        });

        Schema::table('savings', function (Blueprint $t) {
            $t->string('code', 20)->nullable()->unique();
            $t->string('shohibul_name', 100)->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
        });

        // Isi data lama: ID peserta, nama shohibul (default nama akun), tanggal batal
        $names    = DB::table('users')->pluck('name', 'id');
        $counters = [];

        DB::table('savings')->orderBy('id')->each(function ($s) use ($names, &$counters) {
            $year = (int) $s->program_year;
            $counters[$year] = ($counters[$year] ?? 0) + 1;

            DB::table('savings')->where('id', $s->id)->update([
                'code'          => sprintf('QURMA%02d-%04d', $year % 100, $counters[$year]),
                'shohibul_name' => $names[$s->user_id] ?? null,
                'cancelled_at'  => $s->status === 'cancelled' ? ($s->updated_at ?? now()) : null,
            ]);
        });

        foreach ($counters as $year => $last) {
            DB::table('code_counters')->insert(['program_year' => $year, 'last_seq' => $last]);
        }
    }

    public function down(): void
    {
        Schema::table('savings', function (Blueprint $t) {
            $t->dropUnique(['code']);
            $t->dropColumn(['code', 'shohibul_name', 'cancelled_at', 'refunded_at']);
        });

        Schema::dropIfExists('code_counters');
        Schema::dropIfExists('terms_acceptances');
    }
};