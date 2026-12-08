<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PurgeTestData extends Command
{
    protected $signature = 'qurma:purge-test-data {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua data percobaan (penabung, tabungan, setoran, laporan, log). Akun admin dan Pengaturan Program tetap.';

    /** Urutan tidak penting karena pengecekan foreign key dimatikan sementara. */
    private array $tables = [
        'report_photos', 'reports', 'fulfillments', 'deposits', 'savings',
        'terms_acceptances', 'audit_logs', 'code_counters', 'notifications', 'password_reset_tokens',
    ];

    public function handle(): int
    {
        $nonAdmin = fn ($q) => $q->where(fn ($w) => $w->whereNull('role')->orWhere('role', '!=', 'admin'));

        $this->warn('Yang akan DIHAPUS PERMANEN:');

        foreach ($this->tables as $t) {
            if (Schema::hasTable($t)) {
                $this->line(sprintf('  %-24s %d baris', $t, DB::table($t)->count()));
            }
        }

        $this->line(sprintf('  %-24s %d akun non-admin', 'users', $nonAdmin(DB::table('users'))->count()));
        $this->info(sprintf('Yang TETAP: %d akun admin dan Pengaturan Program.', DB::table('users')->where('role', 'admin')->count()));

        if (! $this->option('force')) {
            if (! $this->confirm('Sudah backup database dan yakin hapus semuanya? Tidak bisa dibatalkan.')) {
                $this->comment('Dibatalkan.');

                return self::FAILURE;
            }

            if ($this->ask('Ketik HAPUS (huruf besar) untuk melanjutkan') !== 'HAPUS') {
                $this->comment('Dibatalkan.');

                return self::FAILURE;
            }
        }

        Schema::disableForeignKeyConstraints();

        try {
            $ids = $nonAdmin(DB::table('users'))->select('id');

            if (Schema::hasTable('personal_access_tokens')) {
                DB::table('personal_access_tokens')->whereIn('tokenable_id', $ids)->delete();
            }

            foreach ($this->tables as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->truncate();
                }
            }

            $nonAdmin(DB::table('users'))->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Storage::disk('public')->deleteDirectory('reports');

        $this->info('Selesai. ID peserta berikutnya akan mulai dari QURMA27-0001.');

        return self::SUCCESS;
    }
}