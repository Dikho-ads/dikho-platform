<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One webhook delivery from dikho-backend, kept so a retried delivery is handled once.
 */
#[Fillable(['event_id', 'type', 'status', 'error'])]
class BackendWebhookEvent extends Model {}
