# Kiểm tra luồng người dùng ngày 04/12/2026

Bản kiểm thử dùng PHP 8.2, máy chủ local và SQLite riêng với dữ liệu mẫu. Nhật ký yêu cầu của riêng lượt chạy này ghi nhận đủ 166 tuyến ứng dụng trong danh sách Laravel (loại các tuyến của thư viện). Bộ PHPUnit sau khi sửa đạt 61 bài với 310 phép kiểm tra.

| Thao tác trực tiếp bằng trình duyệt | Kết quả quan sát |
|---|---|
| Đăng nhập mẫu, chọn không gian cá nhân, tạo việc từ danh sách, mở lại từ Kanban | Công việc xuất hiện ở danh sách và bảng. Mở thẻ thấy đúng tiêu đề vừa nhập. |
| Từ Kanban, tạo việc với mã đã dùng, đóng khi thấy lỗi rồi mở lại | Trước khi sửa, mã và tiêu đề trống. Sau khi sửa, cả hai còn nguyên. Đổi mã và bấm Tạo công việc, bảng hiện thẻ mới và thông báo thành công. |
| Nhập tiêu đề mới, chọn Hủy bỏ, mở lại | Trở về đúng bảng. Biểu mẫu mới có tiêu đề trống. |
| Xem Kanban trên khung 390 × 844 | Trước khi sửa, nội dung trang rộng 938 px trên vùng hiển thị 375 px. Sau sửa, hai số đều là 375 px. Các cột vẫn cuộn ngang trong bảng. |
| Vào nhóm, mở dự án, lọc ưu tiên cao trên bảng, chuyển sang cây, thu gọn rồi mở rộng và quay về danh sách | Bộ lọc báo 12/37 công việc hiển thị. Số nhánh đang mở chuyển từ 0 lên 1. Thanh chuyển chế độ dẫn về đúng danh sách dự án. |
| Mở lịch cá nhân theo tuần, tháng và ngày trên màn hình nhỏ | Tiêu đề và phạm vi ngày đổi đúng. Cả ba màn hình có chiều rộng nội dung bằng chiều rộng hiển thị. |
| Mở tổng quan báo cáo của dự án và lưu | Màn hình bản báo cáo đã lưu hiển thị đúng dự án, người tạo, kỳ báo cáo và liên kết tải CSV. |

Các lượt kiểm tra qua biểu mẫu HTTP còn xác minh đăng ký và khôi phục tài khoản, quyền và thành viên nhóm, vòng đời dự án, sửa đồng thời, bình luận, tệp đính kèm, phụ thuộc, chặn việc, chuyển trạng thái, bộ đếm giờ, nhắc hạn, hộp thư, kế hoạch và mẫu lặp. Đã chạy tiến trình xử lý hàng đợi và đọc lại kết quả trong dữ liệu thử. Sau khi kết thúc, SQLite không báo vi phạm khóa ngoại.

Giới hạn của lượt này gồm gửi thư ra hộp thư thật, phản hồi từ nhà cung cấp AI, webhook do GitHub thật gửi đến máy chủ và hành vi riêng của MySQL/XAMPP. Kịch bản tích hợp dùng thư ghi cục bộ, hàng đợi thử và sự kiện GitHub ký bằng khóa thử.

