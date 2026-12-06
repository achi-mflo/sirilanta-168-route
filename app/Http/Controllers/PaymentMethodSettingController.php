<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethodSetting;
use App\Services\Payment\PaymentMethodSettingService;
use Illuminate\Http\Request;

class PaymentMethodSettingController extends Controller
{
    public function __construct(
        private PaymentMethodSettingService $settings
    ) {}

    public function index()
    {
        $methods = PaymentMethodSetting::query()
            ->where('group', 'method')
            ->orderBy('sort')
            ->get();

        $channels = PaymentMethodSetting::query()
            ->where('group', 'channel')
            ->orderBy('sort')
            ->get();

        return view('pages.payment-settings.index', [
            'title' => 'Payment Settings',
            'methods' => $methods,
            'channels' => $channels,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'enabled' => 'nullable|array',
            'enabled.*' => 'string',
        ]);

        $enabled = collect($request->input('enabled', []))
            ->map(fn ($code) => (string) $code)
            ->unique()
            ->all();

        $all = PaymentMethodSetting::query()->get();
        foreach ($all as $row) {
            $row->is_enabled = in_array($row->code, $enabled, true) ? 'Y' : 'N';
            $row->save();
        }

        $this->settings->clearCache();

        return redirect()
            ->route('paymentSettings.index')
            ->with('success', 'Payment settings saved');
    }

    public function changeStatus(Request $request, string $code)
    {
        $row = PaymentMethodSetting::query()->where('code', $code)->firstOrFail();
        $row->is_enabled = $row->is_enabled === 'Y' ? 'N' : 'Y';
        $row->save();
        $this->settings->clearCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'code' => $row->code,
                'is_enabled' => $row->is_enabled,
            ]);
        }

        return redirect()->route('paymentSettings.index');
    }
}
