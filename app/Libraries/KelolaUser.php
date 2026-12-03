<?php

namespace App\Libraries;

use App\Models\RoleModel;

/**
 * Izin "Kelola User" (roles.can_manage_users) untuk non-admin.
 *
 * Pemegang izin boleh mengelola akun biasa, tetapi TIDAK boleh:
 *  - membuat akun ber-role admin atau menaikkan akun menjadi admin;
 *  - mengubah / menonaktifkan / menghapus / mengatur akses akun admin
 *    (mengganti password admin = mengambil alih akun admin).
 * Full Admin tidak dibatasi.
 */
class KelolaUser
{
    /** Session boleh membuka halaman Users? */
    public static function bolehBuka(bool $isAdmin, array $rolePerms): bool
    {
        return $isAdmin || ! empty($rolePerms['can_manage_users']);
    }

    /**
     * @param bool $aktorAdmin       yang menjalankan aksi adalah Full Admin
     * @param bool $targetAdmin      akun yang disentuh saat ini admin (false untuk akun baru)
     * @param bool $roleBaruAdmin    role yang akan dipasang adalah role admin
     */
    public static function boleh(bool $aktorAdmin, bool $targetAdmin, bool $roleBaruAdmin = false): bool
    {
        if ($aktorAdmin) {
            return true;
        }

        return ! $targetAdmin && ! $roleBaruAdmin;
    }

    /** Apakah akun (baris users) berstatus admin — lewat role_id atau slug lama 'admin'. */
    public static function akunAdmin(?array $user): bool
    {
        if (! $user) {
            return false;
        }
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }
        if (! empty($user['role_id'])) {
            $role = (new RoleModel())->find((int) $user['role_id']);

            return $role && ! empty($role['is_admin']);
        }

        return false;
    }

    /** Role yang akan dipasang (baris roles, atau slug lama bila tanpa role_id) adalah admin? */
    public static function roleAdmin(?array $role, ?string $slugLama = null): bool
    {
        if ($role) {
            return ! empty($role['is_admin']) || ($role['slug'] ?? '') === 'admin';
        }

        return $slugLama === 'admin';
    }
}
