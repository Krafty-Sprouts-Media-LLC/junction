<?php

/**
 * Locks and unlocks endpoints' signing secrets.
 *
 * @package   KraftySprouts\Junction
 * @author    Krafty Sprouts Media, LLC
 * @copyright 2026 Krafty Sprouts Media, LLC
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace KraftySprouts\Junction\Endpoints;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Keeps each endpoint's signing secret encrypted at rest with the site's
 * own key.
 *
 * @since 1.0.0
 */
final class SecretBox
{
    /** The fewest characters a signing secret may have. @since 1.0.0 */
    public const int SHORTEST = 16;

    /** What the form shows in place of a saved secret; sent back, it keeps it. @since 1.0.1 */
    public const string MASK = '••••••••••••••••';

    /**
     * The secret encrypted for the table.
     *
     * @since 1.0.0
     */
    public static function lock(string $secret): string
    {
        return Crypt::encryptString($secret);
    }

    /**
     * The secret in plain text, or an empty string when it can't be read,
     * such as after the site's key changed without its previous key kept.
     *
     * @since 1.0.0
     */
    public static function unlock(string $locked): string
    {
        try {
            return Crypt::decryptString($locked);
        } catch (DecryptException) {
            return '';
        }
    }
}
