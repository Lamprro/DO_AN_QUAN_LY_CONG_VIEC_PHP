# Rà soát luồng sử dụng ngày 03/12/2026

## Giao diện trên localhost

Dùng tài khoản demo và dữ liệu MySQL hiện có. Đi theo liên kết trong ứng dụng, gộp các URL có cùng loại trang và phạm vi dự án. Lượt đầu gặp lỗi HTTP 500 ở timeline có dải ngày của task và trang mẫu Feature Workflow. Sau khi sửa, lượt kiểm tra với demo1 mở được 247 trang hoặc biến thể, với demo3 mở được 190. Các lượt này theo liên kết đọc, không gửi biểu mẫu thay đổi dữ liệu nghiệp vụ trên MySQL.

Trên trình duyệt, kiểm tra chuyển tuần, mở lịch nhóm, mở biểu mẫu theo ô ngày, chọn dự án trong báo cáo và quay lại danh sách đã lưu. Từ trang giờ làm trống, nút mở việc đang thực hiện giữ bộ lọc người dùng, trạng thái và dạng bảng. Ở khung 390 × 844, 11 trang từ menu không tràn ngang toàn trang: tổng quan không gian, dự án, thành viên, vai trò, báo cáo, danh sách không gian, giờ thực tế, thông báo, giờ làm việc, vận hành và nhắc việc.

## Luồng ghi trên SQLite riêng

Dùng phiên đăng nhập, CSRF, route và cơ sở dữ liệu thật của bản cài demo riêng. Đọc lại bản ghi sau các bước sau.

| Luồng | Kết quả |
| --- | --- |
| Tạo bộ việc từ mẫu Feature Workflow kiểu cũ | Tăng đúng 4 task, giữ thời lượng 120, 180, 360 và 120 phút |
| Lời mời họp trong dự án | Gửi bằng tài khoản demo1, nhận bằng demo2. Bản ghi từ proposed thành planned |
| Chọn ngày khi tạo sự kiện | Form giữ ngày 08/01/2027 ở cả giờ bắt đầu 09:00 và kết thúc 10:00 |
| Kế hoạch | Lưu nháp, xem trước, đề xuất, duyệt, áp dụng. Trước khi áp dụng chưa có task mới. Sau khi áp dụng có đúng một task và kế hoạch hoạt động |
| Báo cáo | Tạo được bản lưu cho dự án đã chọn, số bản lưu tăng một |
| Ghi giờ | Tạo phiên đang chạy. Quy tắc thời lượng từ chối dừng trong cùng giây. Dừng sau đó lưu được thời điểm kết thúc |

Giới hạn: rà theo quyền và dữ liệu sẵn có của hai tài khoản. Không bao gồm dịch vụ gửi thư, nhà cung cấp AI, webhook GitHub, liên kết dùng một lần hoặc toàn bộ tổ hợp vai trò, dữ liệu và thao tác thay đổi.
