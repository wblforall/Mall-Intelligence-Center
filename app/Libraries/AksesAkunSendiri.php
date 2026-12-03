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

    /**
     * Boleh mengubah akses (role, departemen, akses menu per user) akun ini?
     * Pemegang izin "Kelola User" yang bukan Full Admin tidak boleh mengubah
     * akses akunnya sendiri — tanpa batas ini ia bisa memberi dirinya menu
     * apa pun, termasuk menu admin. Full Admin tidak dibatasi.
     */
    public static function bolehUbahAkses(bool $aktorAdmin, int|string|null $targetId, int|string|null $sessionUserId): bool
    {
        return $aktorAdmin || ! self::akunSendiri($targetId, $sessionUserId);
    }
}
