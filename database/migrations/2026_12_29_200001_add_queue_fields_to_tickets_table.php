<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('called_at')->nullable()->after('priority');
            $table->timestamp('started_at')->nullable()->after('called_at');
            $table->timestamp('finished_at')->nullable()->after('started_at');
            $table->foreignId('called_by_user_id')->nullable()->after('finished_at')->constrained('users')->nullOnDelete();
        });

        $counterIds = DB::table('counters')->pluck('id');
        $orphanTickets = DB::table('tickets')->whereNotNull('counter_id');

        if ($counterIds->isNotEmpty()) {
            $orphanTickets->whereNotIn('counter_id', $counterIds);
        }

        $orphanTickets->update(['counter_id' => null]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreign('counter_id')->references('id')->on('counters')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['counter_id']);
            $table->dropConstrainedForeignId('called_by_user_id');
            $table->dropColumn(['called_at', 'started_at', 'finished_at']);
        });
    }
};
