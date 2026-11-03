<?php

namespace rewish\craft\mcp\support;

use yii\helpers\IpHelper;

/**
 * Exact addresses and CIDR ranges (IPv4 and IPv6).
 *
 * An empty list admits everyone. A bad entry or client address admits no one,
 * so a typo fails closed. Uses Yii’s IpHelper::inRange.
 */
final class IpAllowlist
{
    /**
     * @param list<string> $entries
     */
    public static function allows(?string $clientIp, array $entries): bool
    {
        if ($entries === []) {
            return true;
        }

        $clientIp = self::normalizeIp($clientIp);
        if ($clientIp === null) {
            return false;
        }

        foreach ($entries as $entry) {
            $entry = trim((string) $entry);
            if ($entry === '') {
                continue;
            }

            if (strcasecmp($entry, 'localhost') === 0) {
                if ($clientIp === '127.0.0.1' || $clientIp === '::1') {
                    return true;
                }

                continue;
            }

            $entry = self::normalizeEntry($entry);
            if (self::valid($entry) && IpHelper::inRange($clientIp, $entry)) {
                return true;
            }
        }

        return false;
    }

    public static function matches(string $clientIp, string $entry): bool
    {
        $clientIp = self::normalizeIp($clientIp);
        if ($clientIp === null) {
            return false;
        }

        $entry = trim($entry);
        if ($entry === '') {
            return false;
        }

        if (strcasecmp($entry, 'localhost') === 0) {
            return $clientIp === '127.0.0.1' || $clientIp === '::1';
        }

        $entry = self::normalizeEntry($entry);

        return self::valid($entry) && IpHelper::inRange($clientIp, $entry);
    }

    private static function normalizeIp(?string $ip): ?string
    {
        if ($ip === null) {
            return null;
        }

        $ip = trim($ip);
        if (strcasecmp($ip, 'localhost') === 0) {
            return '127.0.0.1';
        }

        if (str_starts_with($ip, '::ffff:') && filter_var(substr($ip, 7), \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4)) {
            $ip = substr($ip, 7);
        }

        return filter_var($ip, \FILTER_VALIDATE_IP) !== false ? $ip : null;
    }

    private static function normalizeEntry(string $entry): string
    {
        if (str_starts_with($entry, '::ffff:')) {
            $withoutPrefix = substr($entry, 7);
            [$addr] = array_pad(explode('/', $withoutPrefix, 2), 2, null);
            if (filter_var($addr, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4)) {
                return $withoutPrefix;
            }
        }

        return $entry;
    }

    private static function valid(string $entry): bool
    {
        [$address, $mask] = array_pad(explode('/', $entry, 2), 2, null);
        if (filter_var($address, \FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if ($mask === null) {
            return true;
        }

        return ctype_digit($mask) && (int) $mask <= (str_contains((string) $address, ':') ? 128 : 32);
    }
}
