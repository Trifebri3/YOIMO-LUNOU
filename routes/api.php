<?php

use App\Http\Controllers\Api\FonnteWebhookController;
use Illuminate\Support\Facades\Route;

// Fonnte Webhook Endpoint (supports both GET verification & POST incoming messages)
// URL: https://app.agronex.id/api/webhook/fonnte
Route::match(['get', 'post'], '/webhook/fonnte', [FonnteWebhookController::class, 'handle'])
    ->name('api.webhook.fonnte');
