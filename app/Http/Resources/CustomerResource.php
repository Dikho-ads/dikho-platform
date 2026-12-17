<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => mb_strtoupper(implode('', array_map(fn (string $w): string => mb_substr($w, 0, 1), array_slice($words, 0, 2)))),
            'phone' => $this->phone,
            'area' => $this->area,
            'gender' => $this->gender,
            'birthday' => $this->birthday?->toDateString(),
            'whatsapp_consent' => $this->whatsapp_consent,
            'consent_at' => $this->consent_at?->toIso8601String(),
            'stage' => $this->stage,
            'visits' => $this->visits,
            'spend_paise' => $this->spend_paise,
            'first_visit_on' => $this->first_visit_on?->toDateString(),
            'last_visit_on' => $this->last_visit_on?->toDateString(),
            'days_since_visit' => $this->last_visit_on ? (int) $this->last_visit_on->diffInDays(now()->startOfDay()) : null,
            'last_purchase' => $this->last_purchase,
            'source' => $this->source,
            'source_label' => LeadService::sourceLabel($this->source),
            'photo_slot' => $this->photo_slot,
            'notes' => $this->notes,
            'status' => $this->status,
            'status_label' => LeadService::statusLabel($this->status),
            'interest' => $this->interest,
            'last_contacted_at' => $this->last_contacted_at?->toIso8601String(),
            'follow_up_on' => $this->follow_up_on?->toDateString(),
            'consent_source' => $this->consent_source,
            'opted_out' => $this->opted_out_at !== null && ! $this->whatsapp_consent,
            'tags' => $this->tags ?? [],
            'whatsapp_link' => LeadService::whatsappLink($this->phone, LeadService::greeting($this->shop, $this->name)),
            'latest_enquiry' => $this->latestEnquiry ? [
                'id' => $this->latestEnquiry->id,
                'message' => $this->latestEnquiry->message,
                'source' => $this->latestEnquiry->source,
                'created_at' => $this->latestEnquiry->created_at?->toIso8601String(),
            ] : null,
        ];
    }
}
