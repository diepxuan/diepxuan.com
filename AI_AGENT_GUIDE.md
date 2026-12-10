# AI Agent Guide — diepxuan.com

Hướng dẫn ngắn cho AI agent làm việc trên repo Magento 2 của DiepXuan.

> Nguyên tắc cao nhất: **an toàn > tốc độ**. Khi không chắc chắn → dừng và hỏi.
> Chi tiết đầy đủ nằm ở [AGENTS.md](AGENTS.md). File này chỉ tóm tắt để onboarding nhanh.

---

## 1. Phạm vi công việc

| Được phép | Không được phép (trừ khi được chỉ định rõ) |
|---|---|
| Sửa `app/code/Diepxuan/**` | Sửa `vendor/**`, `app/code/Magento/**` |
| Sửa `app/design/frontend/Diepxuan/**` | Sửa `lib/internal/**`, `setup/src/**` |
| Sửa `docs/**`, `README.md`, `AGENTS.md`, `AI_AGENT_GUIDE.md`, `CLAUDE.md` | Sửa `.github/workflows/**`, `generated/`, `pub/static/`, `var/` |
| Tạo branch + commit + push + mở PR khi được yêu cầu | Tự push/tạo PR/merge khi chưa được yêu cầu |

Không sửa trực tiếp `app/etc/env.php`, `app/etc/config.php`, `auth.json`.

---

## 2. Boot sequence

Đọc theo thứ tự trước mỗi task:

1. `AGENTS.md` — operating instructions.
2. [docs/README.md](docs/README.md) — index tài liệu.
3. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — kiến trúc, plugin, theme.
4. [docs/MODULES.md](docs/MODULES.md) — module liên quan task.
5. [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) — code/build/verify.
6. [docs/SECURITY.md](docs/SECURITY.md) — khi chạm auth/admin/config.
7. [docs/OPERATIONS.md](docs/OPERATIONS.md) — khi chạm cron/deploy/module.
8. [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) — khi chạm PHP/DB/search.
9. File thật sắp sửa.

Ưu tiên khi xung đột: chỉ dẫn mới nhất từ người dùng → `AGENTS.md` → `docs/SECURITY.md` → `docs/MODULES.md` → còn lại.

---

## 3. Ngữ cảnh nhanh

- **Magento project** `magento/project-community-edition` 2.4.7-p4 (không phải clone `magento/magento2`).
- Core ở `vendor/` — **không sửa**. Tùy biến ở `app/code/Diepxuan`, `app/design/frontend/Diepxuan`.
- 8 module nội bộ:

| Module | Bật | Chức năng |
|---|---|---|
| `Diepxuan_Magento` | Có | Base: SEO/locale/currency, widget, trang liên hệ, `simba_category` |
| `Diepxuan_MultiDomain` | Có | Chuyển store theo domain, root category level 2, topmenu |
| `Diepxuan_Autologin` | Có (feature tắt) | Auto-login admin cho dev, đã hardening |
| `Diepxuan_Dbunsupport` | Có | Cho phép MariaDB 10.2–10.11 |
| `Diepxuan_EAVCleaner` | Có | Command `eav:attributes:restoredefault` |
| `Diepxuan_GoogleMaps` | Có | Widget địa điểm (chưa hoàn thiện) |
| `Diepxuan_ShopeeConnector` | Không | Khung tích hợp Shopee (mới scaffold) |
| `Diepxuan_SyncCRM` | Không | Đồng bộ sản phẩm/danh mục từ CRM |

- Theme: `frontend/Diepxuan/default` (parent Luma).
- `MAGE_MODE` hiện tại: `default` → autologin không hoạt động.
- Module nội bộ **chưa có test** — verify bằng lint + XML + DI compile + kiểm tra thủ công.

---

## 4. Quy trình Git

1. `git checkout main && git pull`
2. `git checkout -b task/<ten-ngan>` (hoặc `fix/...`, `docs/...`)
3. Sửa code, commit theo scope: `feat(module-magento): ...`, `fix(autologin): ...`, `docs: ...`
4. Chỉ push/PR khi được yêu cầu rõ:
   ```bash
   git push -u origin task/<ten-ngan>
   gh pr create --base main --head task/<ten-ngan>
   ```
5. Merge chỉ khi được yêu cầu:
   ```bash
   gh pr merge <N> --squash --delete-branch
   gh pr view <N> --json state,mergeCommit.oid   # state == MERGED
   ```
6. Không force-push, không `reset --hard`, không rewrite lịch sử nếu chưa xác nhận.

---

## 5. Kiểm chứng

```bash
php -l <file>
php -r '$d=new DOMDocument(); exit($d->load($argv[1])?0:1);' <file.xml>
php -d memory_limit=1G bin/magento setup:di:compile   # khi đổi DI/plugin/constructor
php bin/magento module:status Diepxuan_<Name>
php bin/magento cache:flush
```

Kỳ vọng: `Generated code and dependency injection configuration successfully.`

Chi tiết: [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md#3-kiểm-chứng-bắt-buộc).

---

## 6. Quy tắc lệnh

- **Read-only**: `git status/log/diff/show`, `php -l`, `grep/find`, `module:status`, `config:show`, `cache:status`, `indexer:status` — chạy luôn.
- **Ghi local trong scope**: sửa file, `git checkout -b`, `git add/commit`, `cache:flush`, `setup:di:compile`, deploy static khi task yêu cầu — chạy luôn.
- **Cần xác nhận**: `module:enable|disable`, `setup:upgrade`, `indexer:reindex`, `composer install|update`, `git push`, `gh pr ...`, DB dump/restore, `eav:attributes:restoredefault`, `rm -rf generated/var/pub/static`.
- Lệnh fail do sandbox/network/permission → **dừng, báo rõ**, không tự retry bằng flag để né sandbox.

Chi tiết phân nhóm: [AGENTS.md](AGENTS.md#8-an-toàn-lệnh-sandbox--escalation).

---

## 7. Xử lý sự cố

| Triệu chứng | Nguyên nhân | Xử lý |
|---|---|---|
| `Allowed memory size exhausted` | CLI 128M | `php -d memory_limit=1G bin/magento ...` |
| Trang trắng sau deploy | static thiếu / cache cũ | deploy static + `cache:flush` |
| Command mới không xuất hiện | DI chưa compile | `rm -rf generated/code && setup:di:compile` |
| Store sai domain | MultiDomain không match base URL | kiểm tra base URL từng store |
| Admin logout liên tục | session/lock | kiểm tra `var/session`, `lock.provider` |
| Autologin không bật | thiếu developer mode / IP / enable | xem log `Autologin skipped...` |
| Module status không đổi | `config.php` / cache | `module:status`, `cache:flush` |
| SyncCRM lỗi | 7 lỗi đã biết | xem [docs/MODULES.md](docs/MODULES.md#vấn-đề-đã-biết-cần-sửa-trước-khi-bật-lại) |

---

## 8. Definition of Done

- [ ] Chỉ sửa file trong phạm vi.
- [ ] `php -l` pass cho file PHP đã sửa.
- [ ] XML parse pass cho file XML đã sửa.
- [ ] `setup:di:compile` pass nếu đổi DI/plugin/constructor.
- [ ] `module:status` đúng, đã `cache:flush`.
- [ ] Không có file thừa (generated/pub/static/var/env/auth).
- [ ] Tài liệu liên quan đã cập nhật.
- [ ] Báo cáo: file đổi, lệnh kiểm chứng, kết quả, việc còn lại.

---

## 9. TL;DR

- Scope: `app/code/Diepxuan`, `app/design/frontend/Diepxuan`, `docs/`.
- Đọc `docs/MODULES.md` + file thật trước khi sửa; không bịa tên class/config/DB.
- 1 task = 1 branch = 1 PR; chỉ push/PR/merge khi được yêu cầu.
- Verify: `php -l` → XML → `setup:di:compile` → `cache:flush`.
- Bảo mật: không bật autologin ngoài dev, không tắt form key, không thêm secret.
- Không chắc → dừng + hỏi, không tự retry né sandbox.

---

## 10. Tham chiếu nhanh

| Tài liệu | Vai trò |
|---|---|
| [AGENTS.md](AGENTS.md) | Operating instructions đầy đủ |
| [CLAUDE.md](CLAUDE.md) | Điểm vào cho Claude Code |
| [docs/README.md](docs/README.md) | Index tài liệu |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Kiến trúc, plugin, theme |
| [docs/MODULES.md](docs/MODULES.md) | Đặc tả module |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | Build/verify |
| [docs/OPERATIONS.md](docs/OPERATIONS.md) | Cron/reindex/deploy |
| [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) | PHP/DB/search |
| [docs/SECURITY.md](docs/SECURITY.md) | Bảo mật |

---

*Cập nhật 2026-12-10.*
