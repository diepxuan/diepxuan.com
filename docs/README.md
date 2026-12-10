# Tài liệu dự án diepxuan.com

Index tài liệu cho website Magento 2 của DiepXuan.

## Tài liệu chính

| File | Mô tả |
|---|---|
| [ARCHITECTURE.md](ARCHITECTURE.md) | Kiến trúc tổng thể, luồng request, cơ chế plugin, theme, tích hợp ngoài |
| [MODULES.md](MODULES.md) | Đặc tả 8 module nội bộ trong `app/code/Diepxuan` |
| [ENVIRONMENT.md](ENVIRONMENT.md) | Yêu cầu môi trường, cấu hình DB/search/cache/session |
| [DEVELOPMENT.md](DEVELOPMENT.md) | Quy trình code, build, cache, static deploy, coding standard |
| [OPERATIONS.md](OPERATIONS.md) | Cron, reindex, log, bật/tắt module, deploy |
| [SECURITY.md](SECURITY.md) | Bảo mật: autologin, form key, secret, quyền admin |

## Tài liệu root-level

| File | Mô tả |
|---|---|
| [../README.md](../README.md) | Giới thiệu dự án, cài đặt nhanh, cấu trúc thư mục |
| [../AGENTS.md](../AGENTS.md) | Operating instructions cho AI agent (boot, scope, task cycle, Git, kiểm chứng) |
| [../AI_AGENT_GUIDE.md](../AI_AGENT_GUIDE.md) | Hướng dẫn ngắn cho AI agent (onboarding, quick reference) |
| [../CLAUDE.md](../CLAUDE.md) | Điểm vào cho Claude Code, trỏ về `AGENTS.md` |

## Cấu trúc docs

```
docs/
├── README.md          # File này
├── ARCHITECTURE.md    # Kiến trúc
├── MODULES.md         # Module nội bộ
├── ENVIRONMENT.md     # Môi trường
├── DEVELOPMENT.md     # Phát triển
├── OPERATIONS.md      # Vận hành
└── SECURITY.md        # Bảo mật
```

## Nguyên tắc cập nhật tài liệu

1. Thay đổi hành vi module → cập nhật `MODULES.md` trong cùng PR.
2. Thay đổi config môi trường (PHP, DB, search, cron) → cập nhật `ENVIRONMENT.md` hoặc `OPERATIONS.md`.
3. Phát hiện rủi ro bảo mật → ghi vào `SECURITY.md`, không sửa ngoài phạm vi task.
4. Tài liệu viết bằng tiếng Việt, ưu tiên bảng và đường dẫn file cụ thể; không mô tả tính năng chưa có trong code.

---

*Cập nhật lần cuối: 2026-12-10*
