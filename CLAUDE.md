# CLAUDE.md - Hướng dẫn cho Claude Code

File này là điểm vào cho Claude / Claude Code khi làm việc trong repo `diepxuan.com`. Đây **không phải** nguồn sự thật độc lập — mọi quy tắc vận hành nằm ở [AGENTS.md](AGENTS.md).

## 1. Đọc trước khi làm việc

Theo thứ tự:

1. [AGENTS.md](AGENTS.md) — operating instructions.
2. [docs/README.md](docs/README.md) — index tài liệu.
3. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — kiến trúc, plugin, theme.
4. [docs/MODULES.md](docs/MODULES.md) — module liên quan task.
5. [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) — build/verify.
6. [docs/SECURITY.md](docs/SECURITY.md) — khi chạm auth/admin/config/secret.
7. File thật sắp sửa — không đề xuất thay đổi cho code chưa đọc.

## 2. Quy tắc bắt buộc

- Chỉ sửa `app/code/Diepxuan/**`, `app/design/frontend/Diepxuan/**`, `docs/**`, các file agent docs.
- Không sửa `vendor/**`, `app/code/Magento/**`, `lib/internal/**`, `setup/src/**`.
- Không tự push/tạo PR/merge khi chưa được yêu cầu rõ.
- 1 task = 1 branch = 1 PR; không làm việc trực tiếp trên `main`.
- Verify trước khi báo xong: `php -l`, XML parse, `setup:di:compile` (nếu đổi DI/plugin/constructor), `cache:flush`.
- Không bật `Diepxuan_Autologin` ngoài dev; không đặt `admin/security/use_form_key = 0`; không thêm secret vào repo.

## 3. Ưu tiên khi xung đột

Chỉ dẫn mới nhất từ người dùng → `AGENTS.md` → `docs/SECURITY.md` → `docs/MODULES.md` → tài liệu còn lại → code hiện có.

## 4. Kết luận

Claude phải coi `AGENTS.md` + bộ tài liệu trong `docs/` là nguồn vận hành chính. Không dùng `CLAUDE.md` để override workflow hoặc bỏ qua bước kiểm chứng.

---

*Cập nhật 2026-12-10.*
