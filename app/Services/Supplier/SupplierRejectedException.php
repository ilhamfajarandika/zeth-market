<?php

namespace App\Services\Supplier;

use RuntimeException;

/**
 * Supplier menolak order secara pasti (mis. SKU tidak tersedia). Mengirim ulang isi yang sama akan ditolak lagi.
 */
class SupplierRejectedException extends RuntimeException {}
