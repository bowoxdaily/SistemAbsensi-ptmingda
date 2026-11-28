<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailSmtpSetting;
use App\Services\BrevoLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class BrevoLogController extends Controller
{
    public function __construct(private readonly BrevoLogService $service)
    {
    }

    public function index()
    {
        $storageReady = Schema::hasTable('email_smtp_settings') && Schema::hasColumn('email_smtp_settings', 'brevo_api_key');
        $record = $storageReady ? EmailSmtpSetting::query()->where('context', 'notifications')->first() : null;
        $hasApiKey = $record && !empty($record->getBrevoApiKeyDecrypted());

        return view('admin.settings.email-logs', compact('storageReady', 'hasApiKey'));
    }

    public function events(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'event' => 'nullable|string|in:hardbounce,softbounce,delivered,sent,opened,click,blocked,invalid,spam,request,unique_opened,unique_clicked,unsubscribed,complaint',
            'recipient' => 'nullable|email',
            'begin' => 'nullable|date',
            'end' => 'nullable|date|after_or_equal:begin',
            'limit' => 'nullable|integer|min:1|max:500',
            'offset' => 'nullable|integer|min:0|max:100000',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Parameter tidak valid', 'errors' => $validator->errors()], 422);
        }

        $result = $this->service->fetchEvents($request->only('event', 'recipient', 'begin', 'end', 'limit', 'offset'));
        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['error'], 'data' => []], 422);
        }

        return response()->json(['success' => true, 'data' => $result['data'], 'total' => count($result['data']), 'offset' => (int) $request->input('offset', 0), 'limit' => (int) $request->input('limit', 50)]);
    }

    public function saveConfig(Request $request): JsonResponse
    {
        if (!Schema::hasTable('email_smtp_settings') || !Schema::hasColumn('email_smtp_settings', 'brevo_api_key')) {
            return response()->json(['success' => false, 'message' => 'Kolom Brevo belum tersedia. Jalankan php artisan migrate.'], 503);
        }

        $validator = Validator::make($request->all(), ['brevo_api_key' => 'required|string|max:255']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'API key wajib diisi.', 'errors' => $validator->errors()], 422);
        }

        $setting = EmailSmtpSetting::firstOrNew(['context' => 'notifications']);
        $setting->brevo_api_key = $request->string('brevo_api_key')->toString();
        $setting->save();

        return response()->json(['success' => true, 'message' => 'Brevo API Key tersimpan.', 'has_api_key' => true]);
    }

    public function testConnection(): JsonResponse
    {
        $result = $this->service->testConnection();
        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
