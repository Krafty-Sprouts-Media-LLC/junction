<?php

/**
 * Stops a delivery that can't be signed.
 *
 * @package   KraftySprouts\Junction
 * @author    Krafty Sprouts Media, LLC
 * @copyright 2026 Krafty Sprouts Media, LLC
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace KraftySprouts\Junction\Delivery;

use RuntimeException;

/**
 * Thrown when an endpoint has no signing secret, or one that can't be read,
 * such as after the site's key changed. Nothing is ever sent unsigned.
 *
 * @since 1.0.0
 */
final class MissingSecret extends RuntimeException {}
