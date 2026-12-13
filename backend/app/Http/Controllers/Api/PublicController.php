<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicController extends Controller
{
    public function settings(): JsonResponse
    {
        $items = Cache::remember('public_settings_v1', 300, function () {
            return SystemSetting::where('is_public', true)
                ->select(['setting_key', 'setting_value'])
                ->get()
                ->mapWithKeys(fn (SystemSetting $s) => [$s->setting_key => $s->setting_value])
                ->toArray();
        });

        return response()->json(['data' => $items]);
    }

    public function contact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $inquiry = ContactInquiry::create($validated);

        return response()->json([
            'message' => 'Thank you for contacting SL IT Solutions.',
            'data' => $inquiry,
        ], 201);
    }
}
