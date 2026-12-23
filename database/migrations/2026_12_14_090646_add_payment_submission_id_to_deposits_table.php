
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->foreignId('payment_submission_id')
                ->nullable()
                ->unique()
                ->constrained('payment_submissions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropForeign(['payment_submission_id']);
            $table->dropUnique(['payment_submission_id']);
            $table->dropColumn('payment_submission_id');
        });
    }
};
