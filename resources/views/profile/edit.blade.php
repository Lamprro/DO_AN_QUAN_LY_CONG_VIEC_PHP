<x-layout title="Hồ sơ cá nhân">
@php
    $initialTab = old('_profile_tab', session('profile_active_tab', request('tab', 'account')));
    if (!in_array($initialTab, ['account', 'password'], true)) {
        $initialTab = 'account';
    }
    if ($errors->hasAny(['password', 'password_confirmation'])) {
        $initialTab = 'password';
    } elseif ($errors->hasAny(['name', 'email', 'timezone'])) {
        $initialTab = 'account';
    }
@endphp

<div class="page-heading profile-page-heading" style="margin-bottom: 1.25rem;">
    <div>
        <p class="eyebrow">TÀI KHOẢN CỦA BẠN</p>
        <h1 style="margin: 0;">Hồ sơ cá nhân</h1>
        <p class="muted" style="margin-top: 0.25rem;">Quản lý thông tin tài khoản, múi giờ hiển thị và bảo mật mật khẩu</p>
    </div>
</div>

<section class="card profile-shell-card" data-page="profile" data-profile-shell data-profile-independent-save data-initial-tab="{{ $initialTab }}">
    <div class="profile-tabs" role="tablist" aria-label="Phân mục hồ sơ cá nhân">
        <button type="button"
                role="tab"
                id="profile-tab-account"
                class="profile-tab-btn {{ $initialTab === 'account' ? 'is-active' : '' }}"
                data-profile-tab="account"
                aria-controls="profile-panel-account"
                aria-selected="{{ $initialTab === 'account' ? 'true' : 'false' }}">
            <span aria-hidden="true">👤</span>
            <span>Thông tin tài khoản</span>
            <span class="profile-tab-dirty-dot" data-dirty-dot="account" hidden title="Có thay đổi chưa lưu"></span>
        </button>
        <button type="button"
                role="tab"
                id="profile-tab-password"
                class="profile-tab-btn {{ $initialTab === 'password' ? 'is-active' : '' }}"
                data-profile-tab="password"
                aria-controls="profile-panel-password"
                aria-selected="{{ $initialTab === 'password' ? 'true' : 'false' }}">
            <span aria-hidden="true">🔒</span>
            <span>Đổi mật khẩu</span>
            <span class="profile-tab-dirty-dot" data-dirty-dot="password" hidden title="Có thay đổi chưa lưu"></span>
        </button>
    </div>

    <div id="profile-panel-account"
         class="profile-tab-panel"
         role="tabpanel"
         aria-labelledby="profile-tab-account"
         data-profile-panel="account"
         @if($initialTab !== 'account') hidden @endif>
        <div class="profile-panel-intro">
            <h2>Thông tin tài khoản</h2>
            <p class="muted">Cập nhật họ và tên, địa chỉ email và múi giờ làm việc mặc định của bạn. Nếu thay đổi Email, hệ thống sẽ yêu cầu nhập mật khẩu hiện tại để xác thực trước khi lưu.</p>
        </div>

        <form action="{{ route('profile.update') }}"
              method="POST"
              data-form="profile"
              data-profile-form="account"
              data-original-email="{{ $user->email }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_profile_tab" value="account">
            <input type="hidden" id="profile-current-password" name="current_password" value="">

            <x-input name="name" label="Họ và tên" :value="$user->name" required maxlength="120" placeholder="Nguyễn Văn A" />
            <x-input name="email" label="Email" type="email" :value="$user->email" required placeholder="name@example.com" />
            <x-timezone-select :timezones="$timezones" :value="$user->timezone" label="Múi giờ" />

            @if($initialTab === 'account' && $errors->has('current_password'))
                <div class="notice errors" role="alert" style="margin: 0.75rem 0;">
                    {{ $errors->first('current_password') }}
                </div>
            @endif

            <noscript>
                <div class="field">
                    <label for="profile-noscript-current-password">Mật khẩu hiện tại (chỉ bắt buộc nếu thay đổi Email)</label>
                    <input id="profile-noscript-current-password" name="current_password" type="password" autocomplete="current-password" placeholder="••••••••">
                </div>
            </noscript>

            <div class="profile-form-actions">
                <button type="submit" class="profile-submit-btn">Lưu thông tin</button>
            </div>
        </form>
    </div>

    <div id="profile-panel-password"
         class="profile-tab-panel"
         role="tabpanel"
         aria-labelledby="profile-tab-password"
         data-profile-panel="password"
         @if($initialTab !== 'password') hidden @endif>
        <div class="profile-panel-intro">
            <h2>Đổi mật khẩu</h2>
            <p class="muted">Nên sử dụng mật khẩu mạnh ít nhất 8 ký tự gồm chữ hoa, chữ thường, chữ số và ký tự đặc biệt.</p>
        </div>

        <form action="{{ route('password.update') }}"
              method="POST"
              data-form="password"
              data-profile-form="password">
            @csrf
            @method('PUT')
            <input type="hidden" name="_profile_tab" value="password">

            <x-input id="password-current-password" name="current_password" label="Mật khẩu hiện tại" type="password" required autocomplete="current-password" placeholder="••••••••" />
            <x-input name="password" label="Mật khẩu mới (ít nhất 8 ký tự, gồm cả chữ và số)" type="password" required autocomplete="new-password" placeholder="••••••••" />
            <x-input name="password_confirmation" label="Xác nhận mật khẩu mới" type="password" required autocomplete="new-password" placeholder="••••••••" />

            <div class="profile-form-actions">
                <button type="submit" class="profile-submit-btn profile-btn-warning">Đổi mật khẩu</button>
            </div>
        </form>
    </div>
</section>

<dialog id="profile-email-verify-dialog" class="profile-modal-dialog" aria-labelledby="profile-email-verify-title" aria-describedby="profile-email-verify-desc">
    <div class="profile-modal-card">
        <header class="profile-modal-header">
            <h3 id="profile-email-verify-title">Xác thực thay đổi Email</h3>
            <button type="button" class="secondary profile-modal-close" data-verify-cancel aria-label="Đóng hộp thoại">×</button>
        </header>
        <div class="profile-modal-body">
            <p class="profile-modal-desc" id="profile-email-verify-desc">
                Bạn đang thay đổi địa chỉ Email. Vui lòng nhập mật khẩu hiện tại để xác thực trước khi lưu.
            </p>
            <div class="field" style="margin-bottom: 0;">
                <label for="profile-verify-password-input">Mật khẩu hiện tại <span aria-hidden="true">*</span></label>
                <input id="profile-verify-password-input" type="password" autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại">
                <small id="profile-verify-password-error" class="error" hidden></small>
            </div>
        </div>
        <footer class="profile-modal-footer">
            <button type="button" class="secondary" data-verify-cancel>Hủy</button>
            <button type="button" data-verify-confirm>Xác nhận và lưu</button>
        </footer>
    </div>
</dialog>

<dialog id="profile-unsaved-dialog" class="profile-modal-dialog" role="alertdialog" aria-labelledby="profile-unsaved-title" aria-describedby="profile-unsaved-desc">
    <div class="profile-modal-card">
        <header class="profile-modal-header">
            <h3 id="profile-unsaved-title">Thay đổi chưa được lưu</h3>
            <button type="button" class="secondary profile-modal-close" data-unsaved-action="stay" aria-label="Ở lại tab hiện tại">×</button>
        </header>
        <div class="profile-modal-body">
            <p class="profile-modal-desc" id="profile-unsaved-desc">
                Bạn đang có thay đổi chưa được lưu ở tab hiện tại. Bạn muốn lưu lại, bỏ thay đổi hay ở lại tab này?
            </p>
        </div>
        <footer class="profile-modal-footer profile-modal-footer--three">
            <button type="button" class="secondary" data-unsaved-action="stay">Ở lại tab hiện tại</button>
            <button type="button" class="danger" data-unsaved-action="discard">Bỏ thay đổi</button>
            <button type="button" data-unsaved-action="save">Lưu thay đổi</button>
        </footer>
    </div>
</dialog>

@push('scripts')
    <script src="{{ asset('js/profile-tabs.js') }}" defer></script>
@endpush
</x-layout>
