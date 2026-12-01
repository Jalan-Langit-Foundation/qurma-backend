<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // #3: data uang tidak boleh hilang permanen
        Schema::table('savings', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('deposits', fn (Blueprint $t) => $t->softDeletes());

        // #3: menghapus user tidak boleh ikut menghapus tabungan & setoran
        Schema::table('savings', function (Blueprint $t) {
            $t->dropForeign(['user_id']);
            $t->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('deposits', function (Blueprint $t) {
            $t->dropForeign(['saving_id']);
            $t->foreign('saving_id')->references('id')->on('savings')->restrictOnDelete();
        });

        // #3: jejak siapa mengubah apa
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 20);
            $t->string('auditable_type');
            $t->unsignedBigInteger('auditable_id');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['auditable_type', 'auditable_id']);
        });

        // #19: saklar "Registrasi aktif" (hanya jika tabel program_settings ada)
        if (Schema::hasTable('program_settings') && ! Schema::hasColumn('program_settings', 'registration_enabled')) {
            Schema::table('program_settings', fn (Blueprint $t) => $t->boolean('registration_enabled')->default(true));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('program_settings', 'registration_enabled')) {
            Schema::table('program_settings', fn (Blueprint $t) => $t->dropColumn('registration_enabled'));
        }

        Schema::dropIfExists('audit_logs');

        Schema::table('deposits', function (Blueprint $t) {
            $t->dropForeign(['saving_id']);
            $t->foreign('saving_id')->references('id')->on('savings')->cascadeOnDelete();
        });
        Schema::table('savings', function (Blueprint $t) {
            $t->dropForeign(['user_id']);
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('deposits', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('savings', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};