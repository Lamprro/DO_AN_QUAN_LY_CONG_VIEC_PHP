<x-layout title="Quản lý công việc">
<section class="card narrow" aria-labelledby="welcome-title">
    <h1 id="welcome-title">Không gian làm việc của bạn</h1>
    <p class="muted">Đăng nhập để xem việc được giao, theo dõi hạn hoàn thành và phối hợp với nhóm.</p>
    <div class="actions">
        <a class="button" href="{{ route('login') }}">Đăng nhập</a>
        <a class="button secondary" href="{{ route('register') }}">Tạo tài khoản</a>
    </div>
</section>
</x-layout>
