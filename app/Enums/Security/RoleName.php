<?php

declare(strict_types=1);

namespace App\Enums\Security;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Asesor = 'asesor';
    case Peserta = 'peserta';
    case Pengawas = 'pengawas';
    case Pelaksana = 'pelaksana';
    case TimLayanan = 'tim_layanan';
    case Pimpinan = 'pimpinan';
    case Pengelola = 'pengelola';
}
