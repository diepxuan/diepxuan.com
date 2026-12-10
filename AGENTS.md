# AGENTS.md - Operating Instructions

Quy tắc vận hành cho AI agent làm việc trên repo `diepxuan.com` (Magento 2). Đọc hết file này trước khi sửa bất kỳ file nào.

> Đây là **project repo**, không phải agent workspace. Không mang persona/cấu hình của workspace khác vào đây.

---

## 0. Boot sequence

Mỗi session đọc theo đúng thứ tự dưới đây, **không chỉ đọc AGENTS.md rồi thao tác luôn**:

1. `AGENTS.md` — file này.
2. [docs/README.md](docs/README.md) — index tài liệu.
3. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — kiến trúc, luồng request, cơ chế plugin.
4. [docs/MODULES.md](docs/MODULES.md) — đặc tả module liên quan task.
5. [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) — quy trình code/build/verify.
6. [docs/SECURITY.md](docs/SECURITY.md) — bắt buộc khi task chạm auth, admin, config, secret.
7. [docs/OPERATIONS.md](docs/OPERATIONS.md) — khi task chạm cron, deploy, bật/tắt module.
8. [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) — khi task chạm PHP, DB, search, config môi trường.
9. File thật sắp sửa — **không đề xuất thay đổi cho code chưa đọc**.

Khi tài liệu xung đột, ưu tiên: chỉ dẫn mới nhất trực tiếp từ người dùng → `AGENTS.md` → `docs/SECURITY.md` → `docs/MODULES.md` → tài liệu còn lại → code hiện có.

---

## 1. Bối cảnh

- Đây là **Magento project** (`magento/project-community-edition` 2.4.7-p4), không phải clone `magento/magento2`.
- Tùy biến của DiepXuan nằm ở `app/code/Diepxuan/*`, `app/design/frontend/Diepxuan/*`, `docs/` và `README.md`.
- Code core nằm trong `vendor/` — **không sửa**.
- Hiện có 8 module nội bộ và 1 theme frontend (`frontend/Diepxuan/default`, parent Luma).
- Tài liệu chi tiết: [docs/README.md](docs/README.md).

---

## 2. Phạm vi được sửa

| Được sửa | Không sửa |
|---|---|
| `app/code/Diepxuan/**` | `vendor/**` (kể cả `vendor/diepxuan/**`) |
| `app/design/frontend/Diepxuan/**` | `app/code/Magento/**` |
| `docs/**`, `README.md`, `AGENTS.md`, `AI_AGENT_GUIDE.md`, `CLAUDE.md` | `lib/internal/**`, `setup/src/**` |
| `.php-cs-fixer.dist.php` (nếu được giao) | `.github/workflows/**` (trừ khi task yêu cầu) |

Không sửa trực tiếp `generated/`, `pub/static/`, `var/`, `app/etc/env.php`, `app/etc/config.php`. Với `auth.json`: xem [docs/SECURITY.md](docs/SECURITY.md#2-authjson-chứa-credential-thật) — file đang bị track, không thêm credential mới vào.

---

## 3. Trước khi code

1. Đọc tài liệu liên quan trong `docs/` theo boot sequence.
2. Đọc file thật sắp sửa — **không đề xuất thay đổi cho code chưa đọc**.
3. Xác định module/area (frontend, adminhtml, cron, CLI) và đăng ký plugin đúng area.
4. Không bịa tên class, route, config path, bảng/cột DB, command — lấy từ code/config thật.
5. Nếu task mơ hồ hoặc ảnh hưởng nhiều module: nêu giả định và hỏi lại thay vì đoán.

---

## 4. Quy ước code

- `declare(strict_types=1);` ở đầu file PHP mới.
- Header comment Dxvn (`@copyright`, `@author`, `@lastupdate`).
- Namespace `Diepxuan\<Module>\<Sub>`; constructor injection qua DI, không `ObjectManager::getInstance()`.
- Giữ style hiện có của file đang sửa (kể cả `protected $_name` legacy) — không refactor ngoài phạm vi.
- Không thêm comment giải thích trừ khi được yêu cầu.
- Không thêm dependency mới nếu không cần.
- XML: mỗi module có `etc/module.xml`, `etc/di.xml` riêng; plugin chỉ đăng ký trong area phù hợp (`etc/adminhtml/di.xml`, `etc/frontend/di.xml`).

---

## 5. Vòng đời task (Task Completion Cycle)

Khi nhận task coding/audit, đi hết vòng đời:

1. **Đọc task + tài liệu** — module liên quan, kiến trúc, bảo mật.
2. **Audit code** — tìm class/plugin/DI/config/template/command liên quan; phân loại đúng/sai/thiếu/thừa.
3. **Implement** — đúng scope, đúng area, không sửa ngoài phạm vi.
4. **Self-review** — DI area, XML, ảnh hưởng module khác, edge case.
5. **Verification** — chạy các bước ở mục 6.
6. **PR review loop** — nếu có PR: đọc comment, fix đến khi không còn blocker.
7. **Documentation** — cập nhật tài liệu theo mục 10.
8. **Báo cáo cuối** — file đổi, lệnh đã chạy, kết quả, việc còn lại.

---

## 6. Kiểm chứng bắt buộc

Chạy tối thiểu các bước liên quan trước khi kết thúc:

```bash
# Cú pháp PHP cho file đã sửa
php -l <file>

# XML hợp lệ
php -r '$d=new DOMDocument(); exit($d->load($argv[1])?0:1);' <file.xml>

# Bắt buộc khi sửa di.xml / plugin / constructor
php -d memory_limit=1G bin/magento setup:di:compile

# Trạng thái module / config
php bin/magento module:status Diepxuan_<Name>
php bin/magento cache:flush
```

- Kỳ vọng compile: `Generated code and dependency injection configuration successfully.`
- CLI mặc định `memory_limit=128M` **không đủ** cho `setup:di:compile`.
- Module nội bộ **chưa có unit/integration test** (`app/code/Diepxuan` không có `Test/`), nên không thể dựa vào test để verify; dùng lint + XML + DI compile + kiểm tra thủ công.
- Chi tiết: [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md#3-kiểm-chứng-bắt-buộc).

---

## 7. Git discipline

- **1 task = 1 branch = 1 PR.** Không làm việc trực tiếp trên `main`.
- Tên branch: `task/<ten-ngan>`, `fix/<ten-ngan>`, `docs/<ten-ngan>` (lowercase, gạch ngang).
- Chỉ push/tạo PR khi người dùng yêu cầu rõ ("em tạo PR đi", "push đi"). Không tự push.
- Merge chỉ khi được yêu cầu rõ. Dùng `gh pr merge <N> --squash --delete-branch`, **không** `git merge --squash` local + `gh pr close`.
- Sau merge, verify: `gh pr view <N> --json state,mergeCommit.oid` → `state == MERGED`, `mergeCommit.oid` không rỗng.
- Không force-push, không `reset --hard`, không rewrite lịch sử nếu chưa được xác nhận.
- Commit message theo scope: `feat(module-magento): ...`, `fix(autologin): ...`, `docs: ...`.
- Trước khi commit: `git status`, `git diff` để chắc chắn không đưa secret/artifact vào.

---

## 8. An toàn lệnh (sandbox & escalation)

Mặc định chỉ đọc/ghi trong workspace. Phân nhóm:

**Read-only — chạy luôn:**

- `git status`, `git log`, `git show`, `git diff`, `git branch -a`, `git remote -v`, `git ls-files`
- `php -l`, `grep`/`rg`, `find`/`ls`, đọc file
- `php bin/magento module:status`, `config:show`, `cache:status`, `indexer:status`
- `gh pr view`, `gh pr list`, `composer --version`

**Ghi local trong scope — chạy luôn:**

- Tạo/sửa file trong `app/code/Diepxuan`, `app/design/frontend/Diepxuan`, `docs/`, `README.md`, các file agent docs
- `git checkout -b <branch>`, `git add`, `git commit`
- `php bin/magento cache:flush`, `php -d memory_limit=1G bin/magento setup:di:compile`
- `bin/magento setup:static-content:deploy` khi task yêu cầu sửa asset/theme

**Cần xác nhận trước khi chạy:**

- `php bin/magento module:enable|disable`, `setup:upgrade`
- `php bin/magento indexer:reindex` (nặng, ảnh hưởng site)
- `composer install|update` (network)
- `git push`, `gh pr create|edit|merge|close`
- `mysqldump`/restore, thao tác DB
- `php bin/magento eav:attributes:restoredefault` (xoá dữ liệu, không confirm/dry-run)
- `rm -rf generated/`, `var/`, `pub/static/`, hoặc xoá ngoài workspace
- Bất kỳ lệnh ghi ra ngoài repo

**Khi lệnh fail do sandbox/network/permission:** DỪNG, báo rõ lệnh + exit code + lỗi, không tự retry bằng flag để né sandbox.

---

## 9. Bảo mật — bắt buộc tuân thủ

- Không commit `app/etc/env.php`, `crypt.key`, token, mật khẩu.
- Không thêm credential mới vào `auth.json`; file này đang bị track và cần xử lý theo [docs/SECURITY.md](docs/SECURITY.md#2-authjson-chứa-credential-thật).
- Không bật `Diepxuan_Autologin` ngoài môi trường dev; không hạ hardening (developer mode + IP allow-list + kiểm tra role).
- Không đặt `admin/security/use_form_key = 0`.
- Thay đổi liên quan bảo mật phải cập nhật [docs/SECURITY.md](docs/SECURITY.md) trong cùng thay đổi.
- Không chạy lệnh phá huỷ (`eav:attributes:restoredefault`, `module:disable` hàng loạt, xoá DB) khi chưa backup và chưa được xác nhận.

---

## 10. Tài liệu

- Thay đổi hành vi module → cập nhật [docs/MODULES.md](docs/MODULES.md).
- Thay đổi config môi trường → [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) hoặc [docs/OPERATIONS.md](docs/OPERATIONS.md).
- Rủi ro bảo mật → [docs/SECURITY.md](docs/SECURITY.md).
- Viết tiếng Việt, ưu tiên bảng và đường dẫn file cụ thể; **không mô tả tính năng chưa có trong code**.

---

## 11. Điều cần tránh

- Sửa core Magento hoặc `vendor/`.
- Chạy `setup:di:compile` với `memory_limit` mặc định 128M.
- Bật `Diepxuan_SyncCRM` khi chưa sửa các lỗi ở [docs/MODULES.md](docs/MODULES.md#vấn-đề-đã-biết-cần-sửa-trước-khi-bật-lại).
- Chạy `php-cs-fixer fix` toàn repo trong PR không liên quan (tạo diff lớn).
- Coi `auth.json`, `app/etc/config.php` là file tĩnh — chúng phụ thuộc môi trường.

---

## 12. Definition of Done & báo cáo

Checklist trước khi tuyên bố hoàn thành:

- [ ] Chỉ sửa file trong phạm vi.
- [ ] `php -l` pass cho mọi file PHP đã sửa.
- [ ] XML parse pass cho mọi file XML đã sửa.
- [ ] `setup:di:compile` pass nếu đổi `di.xml`/plugin/constructor.
- [ ] `module:status` phản ánh đúng trạng thái module.
- [ ] Đã `cache:flush`.
- [ ] Không có file thừa (`generated/`, `pub/static/`, `var/`, `env.php`, `auth.json`).
- [ ] Tài liệu liên quan đã cập nhật.
- [ ] Báo cáo: file đổi, lệnh kiểm chứng, kết quả, giả định/việc còn lại.

Không tuyên bố "đã xong" khi chưa chạy kiểm chứng liên quan.

---

## 13. Tham chiếu nhanh

| Tài liệu | Vai trò | Đọc khi nào |
|---|---|---|
| `AGENTS.md` | Operating instructions | Đầu mỗi session |
| `AI_AGENT_GUIDE.md` | Hướng dẫn ngắn cho agent | Onboarding, tra nhanh |
| `docs/ARCHITECTURE.md` | Kiến trúc, luồng request, plugin | Task chạm core/plugin/theme |
| `docs/MODULES.md` | Đặc tả 8 module nội bộ | Task chạm module |
| `docs/DEVELOPMENT.md` | Quy trình build/verify | Trước khi code/verify |
| `docs/OPERATIONS.md` | Cron, reindex, deploy, bật/tắt module | Task vận hành |
| `docs/ENVIRONMENT.md` | PHP, DB, search, config | Task môi trường |
| `docs/SECURITY.md` | Autologin, form key, secret, CI | Task bảo mật/bắt buộc |

---

*Cập nhật 2026-12-10.*
