<?php

namespace App\Libraries;

/**
 * Aturan untuk tindakan Kelola User yang menyasar akun si pelaku sendiri.
 */
class AksesAkunSendiri
{
    /**
     * Apakah $targetId adalah akun yang sedang login? Session menyimpan
     * user_id sebagai string (hasil DB), sedangkan ID rute berupa int —
     * karena itu dibandingkan sebagai int, bukan ===.
     */
    public static function akunSendiri(int|string|null $targetId, int|string|null $sessionUserId): bool
    {
        if ($sessionUserId === null || $sessionUserId === '' || $targetId === null || $targetId === '') {
            return false;
        }

        return (int) $targetId === (int) $sessionUserId;
    }
}
