<x-layout title="Cấu hình hệ thống">
<div class="page-heading" style="margin-bottom: 1.5rem;">
    <div>
        <p class="eyebrow">PREFERENCES</p>
        <h1 style="margin: 0;">Cấu hình cá nhân & Tùy chọn</h1>
        <p class="muted" style="margin-top: 0.25rem;">Tùy chỉnh giao diện, ngôn ngữ hiển thị và kênh thông báo</p>
    </div>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr)) !important; gap: 1.5rem;">
    <section class="card" data-page="settings-edit" style="margin: 0; border-top: 4px solid var(--primary);">
        <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">⚙️ Tùy chọn hiển thị & Thông báo</h2>

        <form method="POST" action="{{ route('settings.update') }}" data-form="settings-update">
            @csrf
            @method('PATCH')

            <div class="field">
                <label for="language">Ngôn ngữ ưu tiên</label>
                <select id="language" name="language">
                    @foreach(['vi'=>'Tiếng Việt','en'=>'English'] as $key=>$text)
                        <option value="{{ $key }}" @selected(old('language',$settings['language'])===$key)>{{ $text }}</option>
                    @endforeach
                </select>
                <p class="muted" style="font-size: 0.8rem; margin-top: 0.25rem;">Giao diện hiện tại được tối ưu hóa cho Tiếng Việt.</p>
            </div>

            <div class="field">
                <label for="theme">Chủ đề giao diện (Theme)</label>
                <select id="theme" name="theme">
                    @foreach(['system'=>'🌓 Theo thiết bị (System)','light'=>'☀️ Giao diện sáng (Light)','dark'=>'🌙 Giao diện tối (Dark)'] as $key=>$text)
                        <option value="{{ $key }}" @selected(old('theme',$settings['theme'])===$key)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>

            <div style="background: var(--bg-subtle); padding: 1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-light); margin: 1.25rem 0;">
                <input type="hidden" name="notifications[in_app]" value="0">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0; font-weight: 600;">
                    <input type="checkbox" name="notifications[in_app]" value="1" @checked(old('notifications.in_app',$settings['notifications']['in_app']))>
                    <span>Nhận thông báo trong ứng dụng (In-app Notifications)</span>
                </label>
                <input type="hidden" name="notifications[email]" value="0">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0.6rem 0 0; font-weight: 600;">
                    <input type="checkbox" name="notifications[email]" value="1" @checked(old('notifications.email',$settings['notifications']['email']))>
                    <span>Nhận thông báo qua email ({{ auth()->user()->email }})</span>
                </label>
            </div>

            <button type="submit">Lưu cấu hình</button>
        </form>
    </section>

    <section class="card" data-page="settings-google" style="margin: 0; border-top: 4px solid #16a34a;">
        <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">📅 Google Calendar</h2>
        <p class="muted" style="font-size: 0.85rem;">Lịch của bạn trong ứng dụng được tự động đưa sang Google Calendar khi tạo, sửa, hủy hoặc xóa. Thay đổi trên Google không cập nhật ngược lại.</p>
        @error('google')<p class="errors" role="alert">{{ $message }}</p>@enderror
        @if(! $googleConfigured)
            <p>Hệ thống chưa cấu hình Google Calendar.</p>
        @elseif($googleConnection?->status->value === 'active')
            <p><strong>Đã kết nối</strong> từ {{ $googleConnection->created_at->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i') }}.</p>
            <div class="actions">
                <form method="POST" action="{{ route('settings.google.sync') }}" data-form="google-sync">@csrf<button type="submit">Đồng bộ lại lịch sắp tới</button></form>
                <form method="POST" action="{{ route('settings.google.disconnect') }}" data-form="google-disconnect">@csrf @method('DELETE')<button type="submit" class="button secondary">Ngắt kết nối</button></form>
            </div>
        @else
            @if($googleConnection)<p>Quyền truy cập đã hết hiệu lực, cần kết nối lại.</p>@endif
            <a class="button" href="{{ route('settings.google.connect') }}">Kết nối Google Calendar</a>
        @endif
    </section>

    <section class="card" style="margin: 0; border-top: 4px solid #0284c7;">
        <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">🕒 Khung giờ mặc định toàn hệ thống</h2>
        <p class="muted" style="font-size: 0.85rem; margin-bottom: 0.5rem;">
            Chuẩn chung của hệ thống áp dụng cho các thành viên chưa thiết lập lịch làm việc riêng.
        </p>
        <p class="muted" style="font-size: 0.85rem; margin-bottom: 1rem;">
            Múi giờ hệ thống: <strong>{{ $schedule['timezone'] }}</strong> · Khung slot: <strong>{{ $schedule['slot_minutes'] }} phút</strong>
        </p>

        <div style="background: var(--bg-subtle); padding: 1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-light); margin-bottom: 1rem;">
            <p style="margin: 0 0 0.5rem 0; font-weight: 650; font-size: 0.85rem;">Các ngày làm việc tiêu chuẩn:</p>
            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                @foreach([1=>'Thứ 2', 2=>'Thứ 3', 3=>'Thứ 4', 4=>'Thứ 5', 5=>'Thứ 6', 6=>'Thứ 7', 7=>'Chủ nhật'] as $iso=>$label)
                    <span class="badge {{ in_array($iso, $schedule['weekdays']) ? 'badge-tone-info' : '' }}" style="{{ in_array($iso, $schedule['weekdays']) ? '' : 'opacity: 0.5;' }}">
                        {{ $label }}
                    </span>
                @endforeach
            </div>

            <p style="margin: 0.85rem 0 0.4rem 0; font-weight: 650; font-size: 0.85rem;">Khung giờ hoạt động tiêu chuẩn:</p>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @foreach($schedule['windows'] as $window)
                    <span class="badge" style="font-family: var(--font-mono); font-weight: 700;">
                        {{ $window['start'] }} – {{ $window['end'] }}
                    </span>
                @endforeach
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <a href="{{ route('work-hours.edit') }}" class="button secondary" style="font-size: 0.85rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; text-decoration: none;">
                ⏱️ Tùy chỉnh giờ làm việc cá nhân của bạn ›
            </a>
            <a href="{{ route('profile.edit') }}" class="button secondary" style="font-size: 0.85rem; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">
                Đổi múi giờ cá nhân trong Hồ sơ ›
            </a>
        </div>
    </section>
</div>
</x-layout>
