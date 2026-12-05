<?php

namespace App\Http\Controllers;

use App\Services\GoogleSheets\GoogleSheetsClient;
use App\Services\GoogleSheets\GoogleSheetsSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoogleSheetsWebhookController extends Controller
{
    public function handle(
        Request $request,
        GoogleSheetsClient $client,
        GoogleSheetsSyncService $syncService
    ): JsonResponse {
        $expectedSecret = $client->getWebhookSecret();
        $providedSecret = (string) ($request->header('X-Webhook-Secret') ?: $request->input('secret', ''));

        if ($expectedSecret === '' || !hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'ok' => false,
                'error' => 'Unauthorized webhook secret.',
            ], 403);
        }

        $result = $syncService->handleWebhook($request->all());

        return response()->json($result);
    }
}
