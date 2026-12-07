<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat kuota tipe kamar habis di dalam transaksi booking.
 * Controller menangkap ini dan menampilkan pesan "kamar baru saja dipesan".
 */
class RoomUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'Kamar untuk tanggal tersebut sudah habis.')
    {
        parent::__construct($message);
    }
}
