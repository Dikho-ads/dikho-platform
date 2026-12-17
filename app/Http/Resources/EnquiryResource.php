<?php

namespace App\Http\Resources;

use App\Models\Enquiry;
use App\Services\LeadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Enquiry
 */
class EnquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source' => $this->source,
            'source_label' => LeadService::sourceLabel($this->source),
            'name' => $this->name,
            'phone' => $this->phone,
            'message' => $this->message,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'handled_at' => $this->handled_at?->toIso8601String(),
            'product' => $this->product ? ['id' => $this->product->id, 'name' => $this->product->name] : null,
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->name, 'status' => $this->customer->status] : null,
            'whatsapp_link' => LeadService::whatsappLink($this->phone, LeadService::enquiryReply($this->shop, $this->name)),
            'tel_link' => LeadService::telLink($this->phone),
        ];
    }
}
