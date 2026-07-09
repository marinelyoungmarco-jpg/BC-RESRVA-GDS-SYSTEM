<?php
/**
 * Email normalization for account uniqueness.
 * Gmail/Googlemail: same inbox for different dot placements, +tags, and googlemail.com vs gmail.com.
 * Other providers: trimmed and lowercased for consistent lookups.
 */
class EmailHelper {
    /**
     * Normalize email so duplicate accounts cannot use the same mailbox (especially Gmail).
     *
     * @param string $email
     * @return string
     */
    public static function normalizeForUniqueness($email) {
        $email = trim((string) $email);
        if ($email === '') {
            return $email;
        }
        $email = strtolower($email);
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        list($local, $domain) = $parts;
        $domain = strtolower($domain);
        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }
        if ($domain === 'gmail.com') {
            $plus = strpos($local, '+');
            if ($plus !== false) {
                $local = substr($local, 0, $plus);
            }
            $local = str_replace('.', '', $local);
        }
        return $local . '@' . $domain;
    }
}
