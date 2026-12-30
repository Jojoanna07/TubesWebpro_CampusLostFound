<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kapan user terakhir login (ditampilkan di Kelola Pengguna). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('terakhir_login_at')->nullable()->after('reset_diminta_at');
        });

        // Akun lama: perkirakan dari sesi yang masih tersimpan.
        DB::table('sessions')->whereNotNull('user_id')->groupBy('user_id')
            ->selectRaw('user_id, MAX(last_activity) as terakhir')->get()
            ->each(fn ($s) => DB::table('users')->where('id', $s->user_id)
                ->update(['terakhir_login_at' => date('Y-m-d H:i:s', (int) $s->terakhir)]));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('terakhir_login_at');
        });
    }
};
