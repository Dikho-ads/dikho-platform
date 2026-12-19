<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountSummary;
use App\Services\EmailAddress;
use App\Services\FreePosts;
use App\Services\LoginCodeService;
use App\Services\ShopSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private LoginCodeService $codes, private AccountSummary $summary) {}

    public function requestCode(Request $request): JsonResponse
    {
        $data = $request->validate($this->identityRules($request), $this->phoneMessages());

        [$channel, $identifier] = $this->identity($data);
        $exists = $this->findUser($channel, $identifier) !== null;

        if ($data['purpose'] === 'login' && ! $exists) {
            throw ValidationException::withMessages([$channel => $channel === 'phone'
                ? __('No account uses this mobile number yet. Create one instead.')
                : __('No account uses this email yet. Create one instead.')]);
        }

        if ($data['purpose'] === 'signup') {
            if (EmailAddress::isDisposable($identifier)) {
                throw ValidationException::withMessages(['email' => __('Use your regular email. Temporary email addresses cannot make an account.')]);
            }

            if ($exists || User::query()->where('email_key', EmailAddress::key($identifier))->exists()) {
                throw ValidationException::withMessages(['email' => __('An account already uses this email. Sign in instead.')]);
            }

            if (User::query()->where('phone', $data['phone'])->exists()) {
                throw ValidationException::withMessages(['phone' => __('An account already uses this mobile number. Sign in instead.')]);
            }
        }

        $code = $this->codes->issue($channel, $identifier, $data['purpose']);

        return response()->json(array_filter([
            'sent' => true,
            'channel' => $channel,
            $channel => $identifier,
            'expires_in' => LoginCodeService::TTL_MINUTES * 60,
            // Local and testing only: there is no mail or SMS gateway, so the code is returned to the page.
            'debug_code' => app()->environment('local', 'testing') ? $code : null,
        ], fn ($value): bool => $value !== null));
    }

    public function verify(Request $request, ShopSetup $setup, FreePosts $freePosts): JsonResponse
    {
        $data = $request->validate([
            ...$this->identityRules($request),
            'code' => ['required', 'digits:6'],
        ], ['code.digits' => __('The code has 6 digits.'), ...$this->phoneMessages()]);

        [$channel, $identifier] = $this->identity($data);

        if ($error = $this->codes->verify($channel, $identifier, $data['code'], $data['purpose'])) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        $user = $data['purpose'] === 'signup'
            ? DB::transaction(function () use ($data, $identifier, $setup): User {
                $user = User::query()->firstOrCreate(['email' => $identifier], [
                    'name' => trim($data['name']),
                    'email_key' => EmailAddress::key($identifier),
                    'phone' => $data['phone'],
                    'locale' => 'en',
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                // Someone invited to a team lands in that business; everyone else gets their own.
                if ($user->acceptInvitations() === 0 && ! $user->ownedShop()->exists()) {
                    $shop = $setup->createFor($user, trim($data['name']).'’s shop', '+91 '.substr($data['phone'], 0, 5).' '.substr($data['phone'], 5));
                    $user->switchTo($shop);
                }

                return $user;
            })
            : $this->findUser($channel, $identifier) ?? throw ValidationException::withMessages([$channel => __('No account found. Create one instead.')]);

        if ($data['purpose'] === 'signup') {
            $freePosts->grantFor($user, $request->header('X-Device-Id'), $request->ip());
        } else {
            $user->acceptInvitations();
        }

        $token = $user->createToken('web', ['*'], now()->addDays(30))->plainTextToken;

        return response()->json(['token' => $token, 'account' => $this->summary->for($user->refresh())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->summary->for($request->user()));
    }

    /**
     * @return array<string, string>
     */
    private function phoneMessages(): array
    {
        return [
            'phone.digits' => __('Enter the 10-digit mobile number.'),
            'phone.regex' => __('Indian mobile numbers start with 6, 7, 8 or 9.'),
        ];
    }

    /**
     * Sign-up needs name, email and phone (code goes to the email); login takes either an email or a phone.
     *
     * @return array<string, array<int, mixed>>
     */
    private function identityRules(Request $request): array
    {
        $phone = ['digits:10', 'regex:/^[6-9]/'];

        if ($request->input('purpose') === 'signup') {
            return [
                'purpose' => ['required', Rule::in(['login', 'signup'])],
                'email' => ['required', 'email:rfc', 'max:190'],
                'name' => ['required', 'string', 'min:2', 'max:80'],
                'phone' => ['required', ...$phone],
            ];
        }

        return [
            'purpose' => ['required', Rule::in(['login', 'signup'])],
            'email' => ['required_without:phone', 'nullable', 'email:rfc', 'max:190'],
            'phone' => ['required_without:email', 'nullable', ...$phone],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: 'email'|'phone', 1: string}
     */
    private function identity(array $data): array
    {
        if ($data['purpose'] === 'login' && empty($data['email'])) {
            return ['phone', $data['phone']];
        }

        return ['email', mb_strtolower(trim($data['email']))];
    }

    private function findUser(string $channel, string $identifier): ?User
    {
        return User::query()->where($channel, $identifier)->first();
    }
}
