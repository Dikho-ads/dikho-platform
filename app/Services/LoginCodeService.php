<?php

namespace App\Services;

use App\Models\LoginCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Six-digit sign-in codes sent by email or SMS. Stored hashed, valid 10 minutes, 5 tries;
 * a new code cancels older unused ones for the same identifier and purpose.
 */
class LoginCodeService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * @param  'email'|'phone'  $channel
     */
    public function issue(string $channel, string $identifier, string $purpose): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        LoginCode::query()
            ->where('channel', $channel)
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        LoginCode::query()->create([
            'channel' => $channel,
            'identifier' => $identifier,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $text = __('Your Dikho code is :code. It works for :minutes minutes. Do not share it with anyone.', ['code' => $code, 'minutes' => self::TTL_MINUTES]);

        if ($channel === 'phone') {
            Log::info("SMS to +91 {$identifier}: {$text}");
        } else {
            Mail::raw($text, fn ($message) => $message->to($identifier)->subject(__(':code is your Dikho code', ['code' => $code])));
        }

        return $code;
    }

    /**
     * Returns null when the code is right, else a message for the person.
     *
     * @param  'email'|'phone'  $channel
     */
    public function verify(string $channel, string $identifier, string $code, string $purpose): ?string
    {
        $record = LoginCode::query()
            ->where('channel', $channel)
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null || $record->expires_at->isPast()) {
            return __('This code has expired. Ask for a new one.');
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return __('Too many wrong tries. Ask for a new code.');
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');
            $left = self::MAX_ATTEMPTS - $record->attempts;

            return $left > 0
                ? trans_choice('That code is not right. :count try left.|That code is not right. :count tries left.', $left)
                : __('Too many wrong tries. Ask for a new code.');
        }

        $record->update(['consumed_at' => now()]);

        return null;
    }
}
