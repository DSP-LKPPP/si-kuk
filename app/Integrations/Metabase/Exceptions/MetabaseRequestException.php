<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Exceptions;

use RuntimeException;

/**
 * Pesan exception ini aman ditampilkan kepada operator: tidak memuat API key maupun data peserta.
 */
class MetabaseRequestException extends RuntimeException {}
