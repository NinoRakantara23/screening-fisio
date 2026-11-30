<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // Akun pemain lama dibuat dengan kata sandi = nomor HP, jadi wajib diganti saat login berikutnya.
        // Akun demo pemain@footscreen.com dikecualikan.
        DB::table('users')
            ->where('role', 'pemain')
            ->where('email', '!=', 'pemain@footscreen.com')
            ->update(['must_change_password' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
