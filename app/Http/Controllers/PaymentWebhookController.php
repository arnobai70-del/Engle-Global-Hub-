<?php

namespace App\Http\Controllers;

use App\Contracts\Payments\PaymentGateway;
use App\Models\OnlinePayment;
use App\Models\WebhookEvent;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\Payments\PaymentGateways;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives payment provider webhooks. Signatures are verified by the adapter
 * and each provider event is processed only once. A webhook never carries the
 * result itself: it makes us ask the provider.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, PaymentGateway $single, PaymentGateways $gateways, OnlinePaymentDesk $desk): JsonResponse
    {
        $gateway = hash_equals($single->key(), $provider) ? $single : $gateways->find($provider);
        abort_unless($gateway !== null && $gateway->isConfigured(), 404);

        $event = $gateway->verifyWebhook($request);
        if ($event === null) {
            Log::warning('Payment webhook rejected: invalid signature.', ['provider' => $provider]);

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $stored = WebhookEvent::query()->createOrFirst(
            ['provider' => $provider, 'event_id' => $event['id']],
            ['event_type' => $event['type'], 'payload_hash' => hash('sha256', $request->getContent())],
        );
        if ($stored->processed_at !== null) {
            return response()->json(['message' => 'Already processed.']);
        }

        $payment = $event['payment_reference'] === null ? null : OnlinePayment::query()->where('gateway', $provider)->where('reference', $event['payment_reference'])->first();
        if ($payment !== null) {
            $hints = array_filter(['status' => (string) $event['status'], 'val_id' => (string) $request->input('val_id')]);
            if (! $desk->confirm($payment, $hints)) {
                // Not processed yet, so the provider's next attempt or the scheduled check finishes it.
                return response()->json(['message' => 'Try again later.'], 503);
            }
        }
        $stored->forceFill(['processed_at' => now()])->save();
        Log::info('Payment webhook received.', ['provider' => $provider, 'type' => $event['type']]);

        return response()->json(['message' => 'Received.']);
    }
}
