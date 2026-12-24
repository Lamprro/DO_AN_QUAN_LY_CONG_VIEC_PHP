---
name: work-management-project
description: Tổng quan dự án quản lý công việc (Laravel MVC/Blade) cho AI hoặc lập trình viên mới. Đọc trước khi sửa code, thêm chức năng, chạy thử hoặc trả lời câu hỏi về dự án này.
---

# Work Management: tổng quan dự án

Cập nhật 24/12/2026. Có thể đưa nguyên file này cho AI khác, hoặc chép thành `SKILL.md` trong thư mục skill.

## 1. Dự án là gì

Đồ án web quản lý công việc cá nhân và nhóm: workspace, vai trò, dự án, cây công việc, duyệt, phụ thuộc, lịch, kế hoạch (có AI hỗ trợ), chấm giờ, báo cáo, thông báo.

- Laravel 12, PHP ≥ 8.2, Blade, form web với session + CSRF. **Không** có REST API, SPA hay bước build npm.
- JavaScript thuần trong `public/js`, CSS tĩnh trong `public`.
- MySQL là cấu hình mặc định; SQLite cho cài nhanh trên máy cá nhân.
- Schema 33 bảng: 25 nghiệp vụ + 8 hạ tầng Laravel. Chi tiết: [CURRENT_SYSTEM.md](design/CURRENT_SYSTEM.md).
- Khóa chính UUID. Thời gian lưu UTC, hiển thị theo múi giờ của người dùng.
- Giao diện và thông báo lỗi bằng tiếng Việt.

## 2. Quy tắc bắt buộc của chủ dự án

Đọc thêm [AGENTS.md](../AGENTS.md). Tóm tắt:

1. Giữ Laravel MVC + Blade, không đổi sang REST/SPA.
2. Không chạy `migrate:fresh`, rollback hoặc xóa dữ liệu đang dùng; không đổi `APP_KEY` cũ (credential được mã hóa bằng key này).
3. Không tự `git commit`, `push`, `merge`, `revert` khi chưa được yêu cầu rõ.
4. Kiểm chứng bằng luồng thật trên database riêng, không mock. Test tự động không thay cho việc này.
5. Không báo hoàn thành phần chưa chạy thật; dịch vụ ngoài giữ tắt khi chưa có key.
6. Không chia lớp quá nhỏ: lớp chỉ có một nơi dùng thì gộp vào nơi đó, trừ khi khác tầng trách nhiệm.
7. Giao diện và backend phải khớp nhau (tên field, route, giới hạn). Không sa đà vào vấn đề không liên quan yêu cầu.

## 3. Kiến trúc

```
Route → Middleware → FormRequest (chỉ rules) → Controller (mỏng)
      → Service (ghi: transaction + lock + kiểm quyền + nghiệp vụ)
      → PageData/Query (đọc: kiểm phạm vi + query + mảng cho view)
      → App\Authorization / Policy → Model + IntegrityObserver
Blade: chỉ hiển thị biến được truyền và @can
```

- Controller không chứa query builder, transaction hay `app()`.
- Quyền được kiểm một lần: Service kiểm khi ghi, dưới khóa; FormRequest không có `authorize()`.
- Chuẩn đầy đủ: [ARCHITECTURE.md](ARCHITECTURE.md). Đưa lên máy chủ: [DEPLOYMENT.md](DEPLOYMENT.md), [PRODUCTION_RUNBOOK.md](PRODUCTION_RUNBOOK.md). Tài liệu cũ mâu thuẫn thì file đó đúng.

| Muốn sửa | Mở trước |
|---|---|
| Tạo/sửa/xóa task | `TaskController`, `Services/Task/TaskService` |
| Trạng thái, blocker, phụ thuộc, bình luận, tệp, người theo dõi | `TaskWorkflowController`, `TaskWorkflowService` |
| Danh sách, bảng Kanban, trang chi tiết | `TaskPageData`, `TaskListingQuery`, `views/tasks` |
| Tiến độ, cây task | `TaskTreeService` |
| Lịch, đề xuất lịch nhóm | `CalendarService`, `TeamCalendarService`, `CalendarPageData` |
| Kế hoạch và AI | `Services/Planning`, `Services/Ai`, `Jobs/ProcessAiRun` |
| Chấm giờ | `TimeTrackingService` |
| Báo cáo, dashboard | `ReportController`, `ReportService` |
| Thông báo (app + email) | `NotificationService::direct()`, `Mail/LinkMail` |
| Google Calendar | `GoogleCalendarService`, `Jobs/SyncGoogleCalendar`, `SettingController` |
| GitHub webhook | `GithubIntegrationController`, `GithubService` |
| Quyền | `config/permissions.php`, `app/Authorization`, `app/Policies` |
| Menu, breadcrumbs | `View/Composers/LayoutComposer` |
| Bất biến dữ liệu khi lưu | `Observers/IntegrityObserver`, `config/domain_schema.php` |

Route: `routes/web.php` (tài khoản), `routes/auth.php`, `routes/workspace/*.php` (theo nghiệp vụ), `routes/console.php` (lệnh và lịch chạy).

## 4. Quy tắc nghiệp vụ chính

**Quyền.** Vai trò mặc định: Owner, Manager, Member, Viewer; có thể tạo vai trò riêng. Vai trò ở workspace và ở dự án độc lập: thấy workspace không có nghĩa thấy mọi dự án. Rời hoặc bị xóa khỏi workspace thì mất luôn vai trò ở các dự án trong đó; mời lại phải thêm lại vào dự án.

**Task.** Hai loại: `GROUP` (nhóm, trạng thái tổng hợp từ con) và `WORK` (việc thật). Cây tối đa 3 cấp; `WORK` có thể chứa `WORK` con.

```
TODO → IN_PROGRESS → REVIEW → DONE
REVIEW → IN_PROGRESS (yêu cầu sửa)   TODO/IN_PROGRESS/REVIEW → CANCELLED
DONE/CANCELLED → TODO (mở lại)
```

- Vào IN_PROGRESS/REVIEW/DONE cần: không còn blocker mở, việc phụ thuộc trước đã xong.
- Nộp duyệt cần người duyệt (trừ chủ workspace). Duyệt DONE cần mọi việc con, cháu đã xong hoặc hủy. Khi việc cha (ở bất kỳ cấp nào phía trên) đã DONE, muốn mở lại hoặc khôi phục việc con chưa xong thì mở lại việc cha trước.
- Tiến độ và ước lượng chỉ tính `WORK` không còn việc con, để không cộng trùng cha và con.
- Chỉ xóa hẳn được task nháp: còn TODO, chưa có việc con, trao đổi, tệp, lịch, giờ làm. Còn lại dùng lưu trữ.
- `planned_start_at` là ngày dự kiến; `started_at` do luồng trạng thái ghi.
- Form sửa gửi `expected_revision` để phát hiện hai người cùng sửa.

**Lịch.** Loại `TASK_BLOCK`, `MEETING`, `BUSY`, `NOTE`, `EXTRA_AVAILABLE`. Đề xuất lịch nhóm là một dòng `calendar_events` có `proposed_by`; chỉ hiện trên lịch khi người nhận chấp nhận.

**Kế hoạch.** Nháp → đề xuất → duyệt → áp dụng. Bản đã áp dụng là bất biến; muốn đổi thì tạo phiên bản mới. AI chỉ tạo đề xuất, không tự áp dụng. Việc cha trong kế hoạch có thể là GROUP hoặc WORK; task có việc cha nằm ngoài kế hoạch thì giữ nguyên việc cha khi áp dụng. Tự xếp lịch chỉ xếp việc không có việc con trong kế hoạch.

**Thông báo.** Mọi thông báo đi qua `NotificationService::direct()`. Mỗi người bật/tắt kênh trong ứng dụng và email ở Cài đặt. Email được xếp vào queue. Email mặc định bật với tài khoản mới; tài khoản tạo trước 24/12/2026 đã lưu giá trị tắt nên phải tự bật.

**Google Calendar.** Một chiều, từ ứng dụng sang lịch chính của người dùng. `AppServiceProvider` bắt sự kiện lưu/xóa `CalendarEvent` rồi xếp job; job đọc lại dòng hiện tại nên chạy lại nhiều lần vẫn đúng. ID sự kiện trên Google là UUID của ta bỏ dấu gạch.

## 5. Cài và chạy

```bash
composer install
php scripts/setup-local.php --demo
php scripts/serve-local.php 8123
```

Lệnh trên tạo `.env` dùng SQLite nếu chưa có. Muốn dùng MySQL: tự copy `.env.example` thành `.env`, điền `DB_*` rồi mới chạy. Tài khoản demo: `demo1@example.test` đến `demo5@example.test`, mật khẩu `Demo@123456`.

Chạy thêm ở các cửa sổ riêng:

```bash
php artisan queue:work database --queue=work-management-reminders --tries=3
php artisan queue:work database --queue=work-management-ai --tries=3
php artisan schedule:work
```

Queue `work-management-reminders` xử lý cả nhắc việc, email và Google Calendar.

| Cấu hình `.env` | Bật gì |
|---|---|
| `MAIL_*` | Gửi email thật; mặc định `log` chỉ ghi vào `storage/logs` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Google Calendar; redirect URI là `APP_URL/settings/google/callback` |
| `AI_ENABLED`, `AI_API_KEY` | AI lập kế hoạch và nhận xét (Gemini) |
| `INTEGRATIONS_ENABLED` | Nhận webhook GitHub |

Bộ test: `php artisan test` (SQLite trong bộ nhớ, trong `tests/Feature`).

## 6. Trạng thái và phần chưa kiểm chứng

- Các đợt sửa đến 24/12/2026 đã được kiểm bằng luồng HTTP thật trên MariaDB riêng và trên trình duyệt, xem [IMPLEMENTATION_PROGRESS.md](IMPLEMENTATION_PROGRESS.md). Gemini đã gọi thật được (nhận xét báo cáo và lập kế hoạch).
- Hai migration mới nhất cần chạy bằng `php artisan migrate` sau khi sao lưu: `2026_12_12_000001`, `2026_12_24_000001`.
- Chưa có bằng chứng chạy thật: SMTP, Google Calendar (mới thử với máy chủ giả), webhook GitHub từ internet, Redis, tải lớn.
- Chưa làm: chia sẻ báo cáo cho người khác, khóa tài khoản từ giao diện, CI.

## 7. Cách làm một thay đổi

1. Đọc phần liên quan ở bảng mục 3 và tìm code tương tự để làm theo.
2. Thêm rule ở FormRequest, nghiệp vụ và quyền ở Service, dữ liệu màn hình ở PageData, rồi mới sửa Blade.
3. Đổi schema thì thêm migration mới, không sửa migration cũ; cập nhật `config/domain_schema.php` nếu có khóa ngoại.
4. Chạy thử luồng thật trên database riêng, đọc lại dữ liệu sau khi ghi.
5. Cập nhật ARCHITECTURE.md nếu đổi lớp, và ghi vào IMPLEMENTATION_PROGRESS.md.
