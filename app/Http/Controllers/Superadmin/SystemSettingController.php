<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\TransactionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function index(): View
    {
        $setting = SystemSetting::current();

        return view('superadmin.settings.index', compact('setting'));
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'system_name' => ['required', 'string', 'max:120'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $setting = SystemSetting::current();
        $columns = Schema::getColumnListing('system_settings');
        $logoColumn = in_array('logo_path', $columns, true)
            ? 'logo_path'
            : (in_array('system_logo', $columns, true) ? 'system_logo' : null);

        if ($logoColumn) {
            $currentLogo = $setting->{$logoColumn};

            if ($request->boolean('remove_logo') && $currentLogo) {
                Storage::disk('public')->delete($currentLogo);
                $setting->{$logoColumn} = null;
            }

            if ($request->hasFile('logo_file')) {
                if ($currentLogo) {
                    Storage::disk('public')->delete($currentLogo);
                }
                $setting->{$logoColumn} = $request->file('logo_file')->store('branding', 'public');
            }
        }

        $setting->system_name = $validated['system_name'];

        if (in_array('updated_by', $columns, true)) {
            $setting->updated_by = Auth::id();
        }

        $setting->save();

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'superadmin',
            'action' => 'updated_settings',
            'target_model' => 'SystemSetting',
            'description' => "Updated system branding ({$setting->system_name}).",
        ]);

        return response()->json([
            'message' => 'System name and branding updated across all portals.',
            'system_name' => $setting->system_name,
            'logo_url' => $setting->logo_url,
        ]);
    }
}