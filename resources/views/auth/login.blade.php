<x-layout title="Đăng nhập">
<section class="card narrow" data-page="login">
    <h1>Đăng nhập</h1>

    @if(app()->environment('local'))
    <div class="demo-helper-box">
        <p>Tài khoản dùng thử</p>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div style="font-size: 0.825rem; color: var(--text);">
                <code>demo1@example.test</code> · <code>Demo@123456</code>
            </div>
            <button type="button" class="demo-helper-btn" onclick="document.getElementById('email').value='demo1@example.test'; document.getElementById('password').value='Demo@123456';">Điền tài khoản mẫu</button>
        </div>
    </div>

    @endif
    <form action="{{ route('login.store') }}" method="POST" data-form="login">
        @csrf
        <x-input name="email" label="Địa chỉ Email" type="email" required autocomplete="username" placeholder="name@example.com" />
        <x-input name="password" label="Mật khẩu" type="password" required autocomplete="current-password" placeholder="••••••••" />

        <div style="display: flex; justify-content: space-between; align-items: center; margin: 1rem 0;">
            <label style="margin: 0; font-weight: 500; cursor: pointer;">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ghi nhớ đăng nhập
            </label>
            <a href="{{ route('password.request') }}">Quên mật khẩu?</a>
        </div>

        <div class="actions" style="margin-top: 1.25rem;">
            <button type="submit" style="width: 100%;">Đăng nhập</button>
        </div>

        <div style="text-align: center; margin-top: 1.25rem; font-size: 0.875rem;">
            <span class="muted">Chưa có tài khoản?</span>
            <a href="{{ route('register') }}" style="font-weight: 600; margin-left: 0.35rem;">Tạo tài khoản mới</a>
        </div>
    </form>
</section>
</x-layout>
