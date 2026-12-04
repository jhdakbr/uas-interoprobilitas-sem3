<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'ADMIN';
    case Petugas = 'PETUGAS';
    case Mahasiswa = 'MAHASISWA';

    /**
     * Determine whether the role belongs to a staff member.
     */
    public function isStaff(): bool
    {
        return in_array($this, [self::Admin, self::Petugas], true);
    }
}
