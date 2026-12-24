<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Services\Integration\GoogleCalendarService;
use App\Services\Setting\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings, private GoogleCalendarService $google) {}

    public function edit(Request $request)
    {
        return view('settings.edit', [
            'settings' => $this->settings->values($request->user()),
            'schedule' => config('work_schedule'),
            'googleConfigured' => $this->google->configured(),
            'googleConnection' => $this->google->connection($request->user()->id),
        ]);
    }

    public function update(SettingRequest $request)
    {
        $this->settings->save($request->user(), $request->validated());

        return back()->with('success', 'Đã lưu cấu hình.');
    }

    public function connectGoogle(Request $request)
    {
        if (! $this->google->configured()) {
            return to_route('settings.edit')->withErrors(['google' => 'Hệ thống chưa cấu hình Google Calendar.']);
        }
        $request->session()->put('google_oauth_state', $state = Str::random(40));

        return redirect()->away($this->google->authorizationUrl($state));
    }

    public function googleCallback(Request $request)
    {
        $state = $request->session()->pull('google_oauth_state');
        if (! $state || $request->query('state') !== $state || ! $request->filled('code')) {
            return to_route('settings.edit')->withErrors(['google' => 'Chưa kết nối Google Calendar. Hãy thử lại và đồng ý cấp quyền.']);
        }
        $count = $this->google->connect($request->user(), (string) $request->query('code'));

        return to_route('settings.edit')->with('success', "Đã kết nối Google Calendar, đang đồng bộ {$count} lịch sắp tới.");
    }

    public function syncGoogle(Request $request)
    {
        if (! $this->google->active($request->user()->id)) {
            return to_route('settings.edit')->withErrors(['google' => 'Chưa kết nối Google Calendar hoặc quyền đã hết hiệu lực. Hãy kết nối lại.']);
        }
        $count = $this->google->syncUpcoming($request->user());

        return back()->with('success', "Đang đồng bộ {$count} lịch sắp tới sang Google Calendar.");
    }

    public function disconnectGoogle(Request $request)
    {
        $this->google->disconnect($request->user());

        return back()->with('success', 'Đã ngắt kết nối Google Calendar.');
    }
}
