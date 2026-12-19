<?php

namespace App\Models;

/**
 * The fixed roles inside one business and what each may change. Everyone in a business can see
 * everything except billing; these abilities only decide who may change things.
 *
 * | ability   | what it covers                                                    | owner | manager | staff |
 * |-----------|-------------------------------------------------------------------|-------|---------|-------|
 * | customers | customers, enquiries, reviews and replies, follow-ups              | yes   | yes     | yes   |
 * | posts     | make, edit, approve, schedule and share posts; monthly plans      | yes   | yes     | no    |
 * | messages  | send messages, campaigns, automatic messages                      | yes   | yes     | no    |
 * | website   | edit and publish the website                                       | yes   | yes     | no    |
 * | business  | business details, brand, photos, products, channels                | yes   | yes     | no    |
 * | team      | invite people, change roles, remove people                         | yes   | no      | no    |
 * | billing   | see and change the plan, buy credits                               | yes   | no      | no    |
 */
enum ShopRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';

    public const ABILITIES = ['customers', 'posts', 'messages', 'website', 'business', 'team', 'billing'];

    /**
     * @return list<string>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Owner => self::ABILITIES,
            self::Manager => ['customers', 'posts', 'messages', 'website', 'business'],
            self::Staff => ['customers'],
        };
    }

    public function can(string $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    public function label(): string
    {
        return __('role.'.$this->value);
    }
}
