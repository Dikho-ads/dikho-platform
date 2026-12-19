<?php

namespace App\Services;

/**
 * Email rules that stop the Free plan from being claimed again and again:
 * one canonical form per inbox, and no throwaway inboxes.
 */
class EmailAddress
{
    /**
     * The canonical form of an address: lowercase, without a "+tag", and for Gmail without dots
     * (Gmail delivers a.b.c@gmail.com and abc+x@gmail.com to the same inbox).
     */
    public static function key(string $email): string
    {
        $email = mb_strtolower(trim($email));
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $local = explode('+', $local, 2)[0];

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return $local.'@'.$domain;
    }

    /**
     * Whether the address belongs to a throwaway (disposable) inbox service, including its subdomains.
     */
    public static function isDisposable(string $email): bool
    {
        $domain = mb_strtolower(trim((string) substr(strrchr($email, '@') ?: '', 1)));
        if ($domain === '') {
            return false;
        }

        $blocked = array_flip(config('disposable_email.domains', []));
        $parts = explode('.', $domain);
        for ($i = 0; $i < count($parts) - 1; $i++) {
            if (isset($blocked[implode('.', array_slice($parts, $i))])) {
                return true;
            }
        }

        return false;
    }

    /**
     * A one-way fingerprint for storing identifiers we only ever compare (never read back).
     */
    public static function fingerprint(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
