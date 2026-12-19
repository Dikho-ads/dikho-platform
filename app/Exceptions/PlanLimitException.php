<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when the business's plan does not allow an action. The web app answers every one of these
 * the same way: it explains the limit and offers the plans.
 */
class PlanLimitException extends RuntimeException
{
    /**
     * @param  'plan_upgrade'|'free_posts_used'|'free_format'|'free_business_taken'  $reason
     */
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function viewOnly(): self
    {
        return new self('plan_upgrade', __('The Free plan lets you look around. Choose a plan to use this.'));
    }

    public static function freePostsUsed(): self
    {
        return new self('free_posts_used', __('You have used your free posts. Choose a plan to make more.'));
    }

    public static function freeFormat(): self
    {
        return new self('free_format', __('On the Free plan you can make posts and statuses. Choose a plan for other formats.'));
    }

    public static function freeBusinessTaken(): self
    {
        return new self('free_business_taken', __('Only one of your businesses can use the Free plan. Choose a paid plan for this one.'));
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], 402);
    }
}
