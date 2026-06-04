<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SettingsController extends Controller
{
    /**
     * Display settings page
     */
    public function index()
    {
        $settings = [
            'app_name' => config('app.name'),
            'app_url' => config('app.url'),
            'app_env' => config('app.env'),
            'debug_mode' => config('app.debug'),
            'midtrans_merchant_id' => config('midtrans.merchant_id'),
            'midtrans_client_key' => config('midtrans.client_key'),
            'midtrans_production' => config('midtrans.is_production'),
            'iot_enabled' => config('iot.device_enabled', false),
            'iot_url' => config('iot.door_controller_url'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'app_url' => 'required|url',
        ]);

        try {
            // Update .env file
            $this->updateEnvFile([
                'APP_NAME' => '"' . $validated['app_name'] . '"',
                'APP_URL' => $validated['app_url'],
            ]);

            // Clear config cache
            Artisan::call('config:clear');
            Artisan::call('cache:clear');

            return redirect()->back()
                ->with('success', 'Pengaturan berhasil diperbarui.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui pengaturan: ' . $e->getMessage());
        }
    }

    /**
     * Update Midtrans settings
     */
    public function updateMidtrans(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => 'required|string',
            'client_key' => 'required|string',
            'server_key' => 'required|string',
            'is_production' => 'boolean',
        ]);

        try {
            $this->updateEnvFile([
                'MIDTRANS_MERCHANT_ID' => $validated['merchant_id'],
                'MIDTRANS_CLIENT_KEY' => $validated['client_key'],
                'MIDTRANS_SERVER_KEY' => $validated['server_key'],
                'MIDTRANS_IS_PRODUCTION' => $validated['is_production'] ? 'true' : 'false',
            ]);

            Artisan::call('config:clear');

            return redirect()->back()
                ->with('success', 'Pengaturan Midtrans berhasil diperbarui.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui pengaturan Midtrans: ' . $e->getMessage());
        }
    }

    /**
     * Helper to update .env file
     */
    private function updateEnvFile(array $data)
    {
        $envPath = base_path('.env');
        $envContent = file_get_contents($envPath);

        foreach ($data as $key => $value) {
            if (strpos($envContent, $key . '=') !== false) {
                $envContent = preg_replace(
                    '/^' . $key . '=.*/m',
                    $key . '=' . $value,
                    $envContent
                );
            } else {
                $envContent .= "\n" . $key . "=" . $value;
            }
        }

        file_put_contents($envPath, $envContent);
    }
}