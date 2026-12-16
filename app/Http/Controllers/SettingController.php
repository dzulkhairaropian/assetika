<?php

namespace App\Http\Controllers;

use App\Helpers\AppSetting;
use App\Services\LdapService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(LdapService $ldapService)
    {
        $settings = AppSetting::all();
        $ldapInfo = $ldapService->testConnection();

        return view('pages.settings.index', compact('settings', 'ldapInfo'));
    }

    public function testLdap(LdapService $ldapService)
    {
        $res = $ldapService->testConnection();

        return back()->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    public function syncLdapUsers(LdapService $ldapService)
    {
        $res = $ldapService->syncUsers();

        return back()->with('success', $res['message']);
    }

    public function syncLdapDevices(LdapService $ldapService)
    {
        $res = $ldapService->syncComputerDevices();

        return back()->with('success', $res['message']);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'brand_color' => ['sometimes', 'required', 'string', 'regex:'.AppSetting::BRAND_PATTERN],
            'app_slogan' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:255',
            'logo_light' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'logo_dark' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'favicon' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,ico|max:1024',
        ], [
            'brand_color.regex' => 'Enter a six-digit HEX color such as '.strtoupper(config('app.brand_color')).'.',
        ]);

        $settings = [];
        foreach (['app_name', 'app_slogan', 'company_name', 'footer_text'] as $key) {
            if (array_key_exists($key, $validated)) {
                $settings[$key] = trim($validated[$key] ?? '');
            }
        }

        if (isset($validated['brand_color'])) {
            $settings['brand_color'] = strtolower($validated['brand_color']);
        }

        if ($request->hasFile('logo_light')) {
            $path = $request->file('logo_light')->store('branding', 'public');
            $settings['logo_light'] = '/storage/'.$path;
        }

        if ($request->hasFile('logo_dark')) {
            $path = $request->file('logo_dark')->store('branding', 'public');
            $settings['logo_dark'] = '/storage/'.$path;
        }

        if ($request->hasFile('favicon')) {
            $path = $request->file('favicon')->store('branding', 'public');
            $settings['favicon'] = '/storage/'.$path;
        }

        AppSetting::set($settings);

        return redirect()->route('settings.index')->with('success', 'Application settings and branding updated successfully.');
    }
}
