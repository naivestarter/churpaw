<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['settings' => Setting::map()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $url = ['nullable', 'url:http,https', 'max:255'];
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:200'],
            'hours' => ['nullable', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,30}$/'],
            'facebook' => $url, 'twitter' => $url, 'instagram' => $url, 'pinterest' => $url,
        ], ['whatsapp.regex' => 'Enter the number with country code, e.g. 9779801234567.']);

        $data['whatsapp'] = preg_replace('/\D+/', '', $data['whatsapp']);
        Setting::put($data);

        return back()->with('status', 'Settings saved. The website is updated.');
    }
}
