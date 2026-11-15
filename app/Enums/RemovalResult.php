<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Hasil menghapus opsi atau status: hilang permanen, atau diarsipkan
 * (soft delete) karena pernah dipakai.
 */
enum RemovalResult: string
{
    case Deleted = 'deleted';
    case Archived = 'archived';
}
