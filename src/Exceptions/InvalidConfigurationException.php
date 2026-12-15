<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Exceptions;

use RuntimeException;

/**
 * Thrown when configuration or developer-supplied input would produce unsafe output.
 * Messages never include secrets.
 */
final class InvalidConfigurationException extends RuntimeException {}
