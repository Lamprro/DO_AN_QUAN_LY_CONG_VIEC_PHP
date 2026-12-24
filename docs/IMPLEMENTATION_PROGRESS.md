## Cập nhật 24/12/2026 (lần 2) — kiểm thử toàn bộ và sửa lỗi

Kiểm bằng HTTP thật rồi đọc lại DB trên các database MariaDB riêng (`wm_review_*`), giao diện trên trình duyệt ở 375/768/1366. Đã sửa:

- **Công việc:** việc cha không DONE khi việc cháu chưa xong; không mở lại/khôi phục việc con khi tổ tiên đã DONE; không đặt phụ thuộc giữa cha và con; lưu trữ hàng loạt làm việc con trước; thao tác hàng loạt gặp việc DONE thì báo mã việc thay vì trang 403; `?panel=1` hết lỗi 500.
- **Giới hạn nhập:** hạn từ 2000 đến trước 2038 (cột TIMESTAMP); mô tả tối đa 16.000 ký tự để vừa cột TEXT; kế hoạch dùng cùng giới hạn với task.
- **Tiến độ và báo cáo:** không cộng trùng khi WORK chứa GROUP chứa WORK hoặc khi lọc theo người. `TaskTreeService::leaves()` nhận thêm cây đầy đủ.
- **Kế hoạch và AI:** quá 3 tầng thì báo lỗi rõ; AI chỉ nhận phiên bản nền mới nhất; kết quả AI trỏ tới task không tồn tại thì dừng ngay, không gọi lại; tự xếp lịch chờ hết việc trong nhóm và dùng lại được khung giờ sắp bị thay. Key Gemini gửi bằng header để không lọt vào log.
- **Mẫu lặp:** mẫu đang tạm dừng giữ nguyên tạm dừng khi đổi giờ.
- **Lịch, giờ làm, Google:** lịch cả ngày hiển thị đúng ngày cuối; giới hạn năm hợp lệ và phiên tối đa 24 giờ; Google bị thu hồi quyền thì chuyển trạng thái cần kết nối lại; chưa cấu hình/kết nối thì báo rõ.
- **Tài khoản, GitHub:** rời workspace mất luôn vai trò dự án; xác minh email xong quay lại lời mời; webhook secret không lưu trong session; webhook payload sai trả 422.
- **Giao diện:** lịch và cây công việc dùng được ở 375px; bảng công việc vừa khung 1366px; Kanban, màu nút, timeline, thanh hàng loạt; ngày sai không còn được lưu; tiến độ nhóm lấy từ server sau khi đổi trạng thái.

**Chưa kiểm chứng:** SMTP thật, Google Calendar thật, webhook GitHub từ internet. **Giới hạn đã biết:** lịch bị xóa trong lúc mất quyền Google phải tự xóa trên Google.

## Cập nhật 24/12/2026 — email, Google Calendar và sửa lỗi

- Bỏ kênh Telegram. Thông báo có hai kênh: trong ứng dụng và email, mỗi người tự bật/tắt ở trang Cài đặt (email mặc định bật với tài khoản mới; tài khoản cũ đã lưu giá trị tắt nên phải tự bật).
- Google Calendar: kết nối OAuth theo từng người, đẩy một chiều khi tạo/sửa/hủy/xóa lịch. Migration mới `2026_12_24_000001` cho phép `integration_connections.workspace_id` trống.
- Sửa: xóa được task nháp vừa tạo; tiến độ và ước lượng chỉ tính WORK không còn việc con; không duyệt hoàn thành khi việc con chưa xong; giới hạn tệp ở giao diện khớp server (5 MB); xóa tệp đính kèm xóa cả tệp trên ổ đĩa; helper cài nhanh dùng đúng SQLite.
- Không mở lại hoặc khôi phục việc con chưa xong khi việc cha đã DONE. Bỏ lựa chọn ngôn ngữ vì chưa có bản dịch. Tài liệu chính thống nhất schema 33 bảng.
- Kế hoạch giữ quan hệ việc cha – việc con khi việc cha là WORK hoặc nằm ngoài kế hoạch. AI lập kế hoạch nhận thêm nội dung phiên bản nền, độ ưu tiên, người duyệt và giờ làm của người gửi. Task đã lưu trữ không còn chặn hoàn tất project.
- Gộp lớp một nơi dùng: GithubService, TaskWorkflowService (người tham gia), LayoutComposer (menu), IntegrityObserver (bất biến), ReportController (dashboard), UiDate (thời lượng), LinkMail (lời mời và thông báo).
- Đợt này đã được kiểm bằng luồng thật ở mục phía trên; SMTP và Google thật vẫn chưa kiểm.

## Cập nhật 06/11/2026 — tái cấu trúc lớp: mỗi lớp một việc, quyền kiểm một lần

Đã tách phân quyền khỏi Policy-helper/Request/Controller/View vào `app/Authorization` (cache theo request, bỏ qua cache trong transaction); FormRequest chỉ validate; Service kiểm quyền khi ghi (dưới lock); lớp Query/PageData lo dữ liệu màn hình; Controller không còn query/transaction/`app()`; Blade không gọi Service/Policy; route chia theo nghiệp vụ và bỏ 7 route rác do require trùng. Hành vi giữ nguyên: 1.548/1.548 trang GET và 109/109 bước ghi (22/22 bảng DB) trùng khớp với bản trước khi sửa trên database review riêng.

Xem [kiến trúc chuẩn](ARCHITECTURE.md) và [minh chứng](verification/architecture-2026-11-06/README.md). Tên class trong các mục lịch sử bên dưới có thể đã đổi; bảng "tên cũ → mới" ở ARCHITECTURE.md là hiện hành.

## Cập nhật 26/10/2026 — tinh gọn lớp nghiệp vụ

Đã gộp MemberService/RoleService vào WorkspaceService, ProjectMemberService vào ProjectService, TaskUtilityScope vào TaskUtilityService và đổi toàn bộ caller. Tên route, form Blade, payload, CSRF, JSON panel và chính sách quyền giữ nguyên; FE không cần đổi cách gửi form. Không dùng lại tên class cũ trong code mới.

Xem [bản đồ hàm, flow và minh chứng](CODE_SIMPLIFICATION_2026-10-26.md). Các phần lịch sử phía dưới ghi nhận kiến trúc tại thời điểm cũ; bảng ánh xạ trong tài liệu ngày 26/10 là tên class hiện hành.

## Cập nhật 25/10/2026 — cửa sổ công việc dùng chung

Đọc [báo cáo UI/UX mới](UI_UX_REVIEW_2026-10-25.md) trước các mô tả lịch sử bên dưới. Database chính hiện đã có đầy đủ các bảng F11–F14 và migration giữ timestamp ổn định; ghi chú “31 bảng chờ duyệt” bên dưới là trạng thái cũ.

- `tasks/panel.blade.php`: mode create/edit/view/status. Link dùng `data-task-panel`, href vẫn là route web đầy đủ; có thể thêm `data-panel-field="priority"` để focus đúng trường. Không cần thêm endpoint cho mỗi nút.
- `components/layout.blade.php`: dialog `#task-panel` nằm ngoài `#main-content`. `public/js/task-panel.js` quản lý tải/lưu/đối chiếu/đóng; `public/js/app-ui.js` cung cấp `WorkUI.mount(root)` để gắn lại preset/bulk/type sau khi thay HTML.
- GET create/edit/show nhận `panel=1` trả fragment Blade. GET `*.tasks.status.edit` trả hành động hợp lệ từ backend. Khi không có JavaScript, href vẫn mở trang đầy đủ.
- POST/PATCH giữ CSRF, `_method`, `expected_revision`, `expected_status`, deadline_reason và form action. Không tự đổi revision ở client hoặc suy luận trạng thái được phép.
- Phản hồi 409 có `html` đối chiếu: tiếp tục dùng form `task-conflict`, không thay bằng ghi đè toàn bộ. 422 giữ bản nhập. Thành công mới gọi refreshPage; đọc lại server để tôn trọng filter/sort/pagination.
- Đã bỏ `_quick-edit.blade.php`, `_quick-modal.blade.php` và các bộ handler tương ứng. Không thêm lại bản modal riêng theo từng trang.
- CSS cuối trong `workflow-experience.css`; nút lưu cố định, preset là nút phụ, mobile một cột. Giữ focus, aria, Escape, cảnh báo dirty và liên kết mở chi tiết.
- Sáu lớp forwarding đã gộp theo bảng trong báo cáo. Shared history gọi `TaskHistory::record()`; timer/adjust/work-hours gọi TimeTrackingService; watcher/file gọi TaskUtilityService.
- Bằng chứng mới: [verification/ux25](verification/ux25/README.md). Không suy diễn các báo cáo “100%” lịch sử thành bảo đảm production cho môi trường chưa chạy thử.

**Cập nhật F11–F14 ngày 23/10/2026:** đã triển khai và kiểm tra trên bản review35bảng; database chính31bảng đang chờ xác nhận migration riêng. Đọc [báo cáo mới](FULL_FUNCTIONAL_COMPLETION_2026-10-23.md) và [bàn giao FE](FRONTEND_F11_F14_HANDOFF.md). Các mô tả F11–F14 “backlog/chưa triển khai” bên dưới là lịch sử.

**20/10/2026 — Đã tích hợp và rà soát FE mới.** Sửa các lỗi nguồn/phiên bản/form và responsive; thêm tìm kiếm theo quyền, Kanban Blade. Xem [đánh giá và flow](POST_FE_REVIEW.md), [bàn giao FE](FRONTEND_HANDOFF.md), [minh chứng mới](verification/post-fe/README.md). Các mô tả cũ là lịch sử, không là cam kết100%production.

**18/10/2026 — Đợt E/F04–F10 đã triển khai:** presets, bộ lọc riêng, bulk nguyên tử, nhắc in-app qua queue, theo dõi hạn, quan sát vận hành có quyền và sửa giờ có lịch sử. Xem [flow E](PHASE_E_UTILITIES.md), [bàn giao FE](FRONTEND_HANDOFF.md), [minh chứng thật](verification/phase-e/README.md). P2 và cấu hình dịch vụ ngoài vẫn theo backlog; chưa cài scheduler/worker thành service production.

> Cập nhật chỉ đạo mới 17/10/2026: chủ dự án yêu cầu hoàn thiện tất cả, bỏ dừng duyệt từng phần. Trạng thái hiện tại xem DELIVERY_STATUS.md và verification/final; các mục chi tiết phía dưới ghi lịch sử theo từng lần làm.

**18/10/2026 — Đợt D/P1 quan sát đã triển khai.** Xem [P1_OBSERVATION.md](P1_OBSERVATION.md) và bàn giao FE mới nhất. P0 giữ nguyên; đợt E/F04–F10 đã triển khai ở cập nhật phía trên; P2 còn là backlog. Các mô tả “chưa có/cần bổ sung” của bản kế hoạch gốc là lịch sử trước nâng cấp.

**Cập nhật P0 17/10/2026:** đã có app shell, forms/mobile, workflow/timer, F01 edit revisions, F03 visual plan editor và F02 diff/preview. Đọc [P0_IMPLEMENTATION.md](P0_IMPLEMENTATION.md) và hợp đồng P0 tại đầu FRONTEND_HANDOFF.md. Các đoạn trước nâng cấp bên dưới là nhật ký.

# Tiến độ triển khai theo từng phần

Ngày cập nhật: 17/10/2026.

Chủ dự án yêu cầu: làm xong từng phần, dừng giải thích flow để duyệt rồi mới tiếp tục. Blade/form chạy thật do backend chuẩn bị; AI frontend tiếp tục thiết kế giao diện. Các key/tích hợp thật cấu hình sau.

| Phần | Nội dung | Trạng thái |
|---|---|---|
| 1 | Database V3, UUID, model/quan hệ/casts, enum/config, seed, xác minh flow trực tiếp và bàn giao FE | Đã triển khai, chủ dự án đã duyệt |
| 2 | Auth, profile, workspace, role, member, invitation TTL; policy/request/controller và Blade MVC | Đã triển khai, chủ dự án đã duyệt. Redis/SMTP thật chưa kiểm tra |
| 3 | Project, project membership, CRUD task và truy vấn tìm/lọc/sort/phân trang | Đã triển khai, chủ dự án đã duyệt |
| 4 | Cây task, trạng thái/review, dependency/blocker, activity/file và tiến độ | Đã triển khai và xác minh HTTP/browser/file/DB local; chủ dự án đã duyệt |
| 5 | Calendar/Timeline, settings, thông báo | Đã triển khai và xác minh HTTP/browser/DB local; chủ dự án đã duyệt |
| 6 | Dashboard/report, queue và nền AI | Đã triển khai, HTTP/browser/SQLite/worker; provider ngoài chờ key |
| 7 | AI planning, phiên bản, xem/sửa/duyệt/áp dụng plan | Đã có workflow, form/Blade, schema/snapshot/transaction; provider ngoài chờ key |
| 8 | Replanning, trợ lý blocker, tích hợp được chọn | Đã có queue/context/plan version, local schedule/impact, timer và GitHub signed logs; network ngoài chờ cấu hình |
| 9 | Xác minh hệ thống, cài trên máy khác, hồ sơ minh chứng | Đã có flow HTTP/DB/browser/worker và cài source/DB riêng trên máy hiện tại; máy thứ hai chưa kiểm |
| 10 | Hoàn thiện gói nộp và diễn tập bảo vệ | Có source ZIP, hướng dẫn, tiêu chí/kịch bản; video/bảo vệ/đóng góp thật do nhóm hoàn tất |

## Phạm vi đã hoàn thành ở phần 1

- Đồng bộ fast-forward các báo cáo đã được push ở chat khác; giữ nguyên các tệp trong docs/reports.
- 20 bảng nghiệp vụ và 61 FK theo V3; user/session UUID, thêm hai generated columns phục vụ unique active plan và timer.
- 20 model, relationship, casts và enum dùng chung; query scope workspace không thay thế authorization.
- Observer bảo vệ tham chiếu cùng workspace/project, chu trình, giá trị số/ngày, lịch TASK_BLOCK, plan group và history.
- Seeder lặp lại được và dữ liệu demo ghi nhãn mô phỏng; không gọi dịch vụ ngoài.
- Database chạy kiểm tra là SQLite `database/work_management.sqlite`; database khởi tạo `database/database.sqlite` được giữ nguyên. `.env` local trỏ sang database mới.
- README, schema manifest, file flow/database và file bàn giao FE. MySQL/MariaDB chưa được kiểm thử bằng server thật.

Kết quả kiểm tra cập nhật tại `STAGE_01_DATABASE.md`. Không tự ghi “đã hoàn thành dự án” từ việc hoàn tất schema; chức năng HTTP và phân quyền người dùng vẫn ở phần sau.

## Chỉ đạo mới về xác minh

Không thêm lớp test; chạy flow thật và lưu thao tác/dữ liệu/lỗi đọc lại. Hai lớp test mới đã được gỡ. Xem docs/verification/README.md và AGENTS.md. Phần 1 đã duyệt. Phần 2 đã được duyệt. Phần 3 đã duyệt. Phần 4 đã duyệt; phần 5 dừng chờ chủ dự án duyệt, chưa sang phần 6.

## Phần 2 đã thực hiện

- Session auth, profile/mật khẩu và thu hồi phiên khác; Requests/middleware/policies.
- Workspace cá nhân khi đăng ký, workspace team, 4 role mặc định, role tùy chỉnh chống vượt quyền.
- Member active/suspended/left, mời/nhận/thu hồi/hết hạn; transfer Owner và xóa workspace trống.
- Blade có form/action/CSRF và CSS cơ bản để FE tiếp tục giao diện.
- Predis đã cài; file cache TTL local tường minh, mail log. Không coi Redis/SMTP thật là đã kiểm tra.
- Xác minh HTTP thật, SQL đọc lại, thao tác browser; không thêm test class. Xem STAGE_02_AUTH_WORKSPACE.md và verification/stage02/README.md.

## Phần 3 đã thực hiện

- Project CRUD/cha-con, project member riêng, policy không thừa kế quyền xuống project con.
- CRUD metadata Task WORK/TODO và Task personal, mã unique, phân công và reviewer đủ quyền.
- Tìm/lọc/sort whitelist/phân trang; archive/restore, bảo vệ xóa khi có dữ liệu.
- Blade, điều hướng, form xác nhận và cập nhật FRONTEND_HANDOFF.md.
- HTTP + browser + SQL read-back thật; xem STAGE_03_PROJECT_TASK.md và verification/stage03/README.md.
- Không thêm migrations/test class; chưa triển khai flow phần 4.

## Phần 4 đã thực hiện

- Cây GROUP/WORK/MILESTONE, parent/order, max-depth và tiến độ WORK lá.
- State machine/review, reason/stale guard, FS/lag và blocker, history nguyên tử.
- COMMENT ownership/soft-delete, ATTACHMENT private với strict MIME/extension/container và download authorization.
- Blade workflow/tree/activity/upload và cập nhật hợp đồng FE, helper server ZIP/upload limits.
- Xác minh HTTP/SQLite/file bytes/browser; xem STAGE_04_TASK_WORKFLOW.md và verification/stage04/README.md.
- Không thêm migration/test class, chưa sang phần 5.


## Phần 5 đã thực hiện

- Calendar CRUD5 loại, UTC/timezone/DST/all-day, conflict cùng người xuyên workspace, version/scope guards và private free/busy projection.
- Calendar tháng/tuần/danh sách và Timeline từ TASK_BLOCK thực, thanh tỷ lệ/link task, query range có giới hạn và policy hiện tại.
- User settings whitelist/default, theme cơ bản, giờ mặc định config read-only; không bật external channel.
- In-app notification từ giao task/đổi assignee/status/comment, preference/recipient scope, dedupe, inbox unread/read-all và badge.
- Blade native form, data contract và docs/STAGE_05_CALENDAR_NOTIFICATIONS.md + FRONTEND_HANDOFF.md.
- Kiểm tra HTTP/CSRF/browser/SQL thật, logs lỗi ban đầu và xác minh tiếp sau sửa ở docs/verification/stage05. Không thêm test class, không reset dữ liệu/key/migration.
- **Dừng ở phần 5 chờ duyệt, không tự sang phần 6.**


## Phần 6 đã thực hiện

- Dashboard theo quyền, WORK/current inventory, kỳ UTC, status/overdue/blocker/progress/workload, planned từ lịch được phép xem và actual từ phiên ended.
- Snapshot cố định/own + current-source authorization, danh sách phân trang, print Blade, CSV stream/chống formula injection.
- AiRun request report-only, context số liệu/config, idempotency và database job nguyên tử; worker/AiCall, quyền kiểm tra lại, cancel/retry3 lượt và stale-recovery command.
- Provider interface/DTO và UnconfiguredAiProvider; mặc định AI tắt, báo lỗi thật, không có dữ liệu sinh giả. Chưa triển khai provider mạng/Plan phần7.
- Blade/form thật + FRONTEND_HANDOFF.md; flow chi tiết STAGE_06_REPORT_QUEUE_AI.md.
- Minh chứng verification/stage06: HTTP/browser/worker và SQL; có nguồn actual phiên thật3 giây chuẩn bị qua model vì chưa có timer UI, ghi rõ giới hạn. Không TestCase/mocks/reset/key/migration.
- **Phần 1–5 đã duyệt; phần 6 dừng chờ duyệt. Không tự sang phần7.**


## Lượt hoàn thiện sau phần 6

Đã tiếp tục toàn bộ theo chỉ đạo mới. Xem DELIVERY_STATUS.md, DEPLOYMENT.md, PLAN_PAYLOAD.md, AI_PROVIDER_CONTRACT.md, DEMO_AND_CRITERIA.md và verification/final. Không dừng chờ duyệt.


## Nghiệm thu toàn hệ thống 23/10/2026

Đã rà soát và sửa các lỗi cuối qua flow HTTP/browser/database/worker trên bản cài riêng. Trạng thái chi tiết mới nhất: `docs/COMPLETION_REPORT_2026-10-23.md`; minh chứng: `docs/verification/completion-2026-10-23/`; thiết kế/schema hiện hành: `docs/design/CURRENT_SYSTEM.md`. Các mục chờ duyệt trước đây là lịch sử. Không thêm lớp test, không thay dữ liệu chính hoặc APP_KEY.

## Cải thiện trải nghiệm sau nghiệm thu — 23/10/2026

Đã thêm menu theo nhóm/ngữ cảnh, active route con, đóng drawer rõ ràng; shared filter/view navigation list/Kanban; công cụ hàng loạt gọn; task journey theo service thật và các anchor; hướng dẫn bốn bước trong dự án. Sửa reset filter trùng và thống nhất deadline Kanban theo timezone workspace. Không đổi schema, API, key; không thêm lớp test.

Lần cuối: 30 điểm xác nhận/59 HTTP request + thao tác browser390/1366 và SQL120phút/IN_PROGRESS; PHP/Pint/JS/Blade/diff đạt; 31 bảng chính và .env không đổi. Báo cáo bổ sung: [UX_WORKFLOW_UPDATE_2026-10-23.md](UX_WORKFLOW_UPDATE_2026-10-23.md); không thay thế kết quả nghiệm thu nghiệp vụ trước đó.

## Rà soát chuẩn bị production — 23/10/2026

Đã bổ sung recovery/verification, tách auth throttles, security headers/hosts/proxies, scheduler recovery/heartbeat, production preflight, SQLite backup/restore và mẫu vận hành. Giữ Laravel MVC/Blade, không thêm migration hay test class. 179 điểm xác nhận/339 HTTP log trong9 flow hoàn tất; dữ liệu/key chính được đối chiếu khi đóng vòng. [Báo cáo hiện hành](PRODUCTION_READINESS_REVIEW_2026-10-23.md) và [runbook](PRODUCTION_RUNBOOK.md) thay các khẳng định production chung chung. Hạ tầng đích/SMTP/Redis/AI/GitHub thật và tải production chưa được nghiệm thu; F11–F14 vẫn là backlog P2.
