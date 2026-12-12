<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Login Google (google_id, avatar_url) dan WhatsApp unik ber-format 08… (keputusan PO 2026-12-09).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar_url', 2048)->nullable()->after('google_id');
        });

        // Logika sama dengan User::normalizeWhatsapp(), disalin agar migration tidak bergantung pada model.
        DB::table('users')->whereNotNull('whatsapp')->orderBy('id')->each(function (object $user): void {
            $normalized = preg_replace('/^(\+62|62)/', '0', preg_replace('/[\s\-]/', '', $user->whatsapp));

            if ($normalized !== $user->whatsapp) {
                DB::table('users')->where('id', $user->id)->update(['whatsapp' => $normalized]);
            }
        });

        // Gagal jika ada nomor kembar setelah normalisasi: data tidak digabung otomatis, PO memutuskan dulu.
        Schema::table('users', function (Blueprint $table) {
            $table->unique('whatsapp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['whatsapp']);
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'avatar_url']);
        });
    }
};
