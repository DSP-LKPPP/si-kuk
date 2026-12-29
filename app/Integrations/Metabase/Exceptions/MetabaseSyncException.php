<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Exceptions;

use RuntimeException;

/**
 * Pesan exception ini aman ditampilkan dan dicatat: tidak memuat data pribadi peserta.
 */
class MetabaseSyncException extends RuntimeException {}
