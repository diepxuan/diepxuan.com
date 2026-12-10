# Bảo mật

Tài liệu ghi nhận cấu hình bảo mật hiện tại của website, các rủi ro đã biết và cách khắc phục. Nguyên tắc: **không ghi mật khẩu/token thật vào tài liệu**, chỉ mô tả vị trí và cách xử lý.

## 1. Tóm tắt trạng thái

| Hạng mục | Hiện tại | Đánh giá |
|---|---|---|
| `auth.json` | Bị track trong git, chứa credential `repo.magento.com` thật | **Cao** — cần rotate + bỏ khỏi index |
| `admin/security/use_form_key` | `0` (do `Diepxuan_Magento` set default) | **Cao** — mất CSRF protection ở admin |
| `Diepxuan_Autologin` | Đã hardening (1.1.1), mặc định tắt, yêu cầu developer mode + IP allow-list | Trung bình — chỉ dùng cho dev |
| `MAGE_MODE` | `default` | Tốt — autologin không hoạt động |
| HTTPS / HSTS | `use_in_frontend=1`, `use_in_adminhtml=1`, `enable_hsts=1` | Tốt |
| `.php-cs-fixer.dist.php` | Tải và `require` code PHP từ GitHub, `SSL_VERIFYPEER=false` | Trung bình — supply chain |
| CI `.github/workflows/module.yml` | Gọi reusable workflow `@main`, cấp secret GPG/SSH + `contents: write` | Trung bình — chưa pin SHA |
| `Diepxuan_SyncCRM` | Đang tắt; token mã hoá bằng `crypt.key` | Thấp (khi tắt) |

## 2. `auth.json` chứa credential thật

### Hiện trạng

- `auth.json` **đang được track** (`git ls-files auth.json` trả kết quả), được thêm ở commit `529f718` ("Allow aut").
- `.gitignore` có dòng `auth.json`, nhưng **gitignore không bỏ track file đã commit** — file vẫn nằm trong index và toàn bộ lịch sử.
- Nội dung chứa `http-basic` cho `repo.magento.com` (public key + private key thật), khác với `auth.json.sample`.

### Ảnh hưởng

Ai có quyền đọc repo (kể cả bản clone cũ, fork, backup) đều lấy được cặp key. Key này dùng để tải gói Magento từ `repo.magento.com`, gắn với license/hợp đồng của công ty.

### Khắc phục

1. **Rotate key** trên Marketplace (tạo cặp key mới, thu hồi cặp cũ).
2. Bỏ khỏi index nhưng giữ file local:
   ```bash
   git rm --cached auth.json
   git commit -m "chore: stop tracking auth.json"
   ```
3. Nếu repo từng public/fork: rewrite lịch sử (`git filter-repo` hoặc BFG) rồi force-push có kiểm soát.
4. Phân phối `auth.json` qua secret manager/CI secret, không qua git.
5. `.gitignore` đã có `auth.json`; giữ nguyên.

## 3. Admin CSRF bị tắt

`Diepxuan_Magento/etc/config.xml` đặt:

```xml
<admin>
    <security>
        <use_form_key>0</use_form_key>
    </security>
</admin>
```

Đây là giá trị **default scope**, tức mọi store/website chưa override sẽ tắt kiểm tra form key (CSRF) cho admin.

| | |
|---|---|
| Vị trí | `app/code/Diepxuan/Magento/etc/config.xml` |
| Ảnh hưởng | Form POST trong admin không còn được xác thực `form_key`; một admin đang đăng nhập có thể bị lợi dụng gửi request thay đổi cấu hình/dữ liệu qua trang độc hại |
| Kết hợp rủi ro | Cùng với autologin, mức độ nghiêm trọng tăng lên |

Khuyến nghị:

- Bỏ block `<use_form_key>0</use_form_key>` khỏi module, hoặc set `1`.
- Nếu buộc phải giữ `0`, phải override về `1` trong DB môi trường thật:
  ```bash
  php bin/magento config:set admin/security/use_form_key 1
  php bin/magento cache:flush
  ```
- Kiểm tra lại sau khi đổi: `php bin/magento config:show admin/security/use_form_key`.

## 4. Auto-login admin (`Diepxuan_Autologin`)

### Cơ chế

- Plugin chỉ đăng ký trong area `adminhtml` (`etc/adminhtml/di.xml`), chèn `afterIsLoggedIn` vào `Magento\Backend\Model\Auth`.
- Khi core trả `false`, gọi `Diepxuan\Autologin\Model\Auth::isLoggedIn()` → `autoAuthentication()`.

### Điều kiện bật (tất cả phải đúng)

1. `diepxuan_autologin/autologin/enable = 1` (mặc định `0`).
2. `MAGE_MODE = developer` (`State::MODE_DEVELOPER`).
3. IP client nằm trong `diepxuan_autologin/autologin/allowed_ips` (phân tách bằng dấu phẩy/xuống dòng; **rỗng ⇒ từ chối tất cả**).
4. Username cấu hình tồn tại, `is_active = 1` và `hasAssigned2Role()`.

Khi không đạt, module ghi log `warning`:

- `Autologin skipped: Magento is not running in developer mode.`
- `Autologin skipped: no allowed client IPs configured.`

### Lịch sử và rủi ro còn lại

| Version | Trạng thái |
|---|---|
| ≤ 1.0.9 | Bật mặc định, username `admin`, plugin `verifyIdentity` cho đăng nhập bằng mật khẩu bất kỳ, không giới hạn môi trường/IP |
| 1.1.1 (commit `14706d9`) | Tắt mặc định, yêu cầu developer mode + IP allow-list, xoá plugin `verifyIdentity`, kiểm tra `is_active` + role |

Rủi ro còn lại:

- **Không xác thực mật khẩu**: ai đạt đủ 4 điều kiện sẽ vào được admin với quyền của user cấu hình. Chỉ nên dùng ở máy dev.
- **IP allow-list phụ thuộc proxy**: `getClientIp()` lấy IP qua tầng request; nếu chạy sau reverse proxy mà cấu hình trusted proxy không đúng, giá trị có thể là IP proxy hoặc IP do client gửi. Cần kiểm tra khi triển khai sau LB/CDN.
- **Lịch sử git** vẫn chứa code cũ (bypass mật khẩu). Không deploy từ tag cũ.
- `etc/config.xml` còn khai báo `diepxuan_autologin/security/session_lifetime = 5184000` nhưng **không có code nào đọc giá trị này** (dead config).

Khuyến nghị:

- Giữ `enable = 0` ở mọi môi trường không phải dev.
- Đảm bảo `MAGE_MODE` production/staging **không** là `developer`.
- Allow-list dùng IP tĩnh hoặc VPN, không dùng dải rộng.
- Kiểm tra `grep diepxuan_autologin app/etc/config.php` và `bin/magento config:show diepxuan_autologin` sau mỗi lần deploy.

## 5. Bí mật môi trường

| File / vị trí | Tracked? | Ghi chú |
|---|---|---|
| `app/etc/env.php` | Không (gitignore) | Chứa `crypt/key`, DB credential, `backend.frontName`; **không commit, không chia sẻ** |
| `app/etc/config.php` | Không (gitignore) | Trạng thái module, không chứa secret nhưng theo môi trường |
| `auth.json` | **Có** | Xem mục 2 |
| `crypt.key` | Trong `env.php` (`crypt/key`) | Mất key ⇒ không giải mã được config encrypted (ví dụ token SyncCRM) |
| `var/` | Không (gitignore) | Cache, session, log — có thể chứa dữ liệu nhạy cảm |
| `.user.ini` | Có | Chỉ chứa giới hạn tài nguyên, không có secret |

Web server phải chặn truy cập trực tiếp `.user.ini`, `app/etc/env.php`, `auth.json`, `composer.*`; document root là `pub/` (xem `nginx.conf.sample` và `.htaccess` root).

## 6. Token CRM (`Diepxuan_SyncCRM`)

- Token lưu ở `diepxuan_synccrm/api_settings/api_token`, kiểu backend `Magento\Config\Model\Config\Backend\Encrypted` → mã hoá bằng `crypt/key`.
- `Helper/Config::getApiToken()` giải mã bằng `EncryptorInterface` rồi gửi dạng `Authorization: Bearer` tới `api_url` (mặc định `https://portal.diepxuan.io.vn/api/v1/`).
- Module **đang tắt**, nên chưa có request ra ngoài.

Lưu ý:

- Ai có `crypt.key` + quyền đọc bảng `core_config_data` sẽ giải mã được token.
- Khi bật lại: đảm bảo `api_url` là HTTPS, token cấp quyền tối thiểu, và không log token (code hiện không log token).
- Các lỗi logic của module được liệt kê ở [MODULES.md](MODULES.md#vấn-đề-đã-biết-cần-sửa-trước-khi-bật-lại) — sửa trước khi bật.

## 7. OAuth integration as bearer

`.m2config` đặt:

```
config:set oauth/consumer/enable_integration_as_bearer 1
```

Mặc định Magento là `0`. Khi bật, access token của integration được chấp nhận như bearer token trên các endpoint yêu cầu OAuth. Điều này mở rộng bề mặt tấn công nếu token integration bị lộ.

Khuyến nghị: chỉ bật khi thực sự cần cho tích hợp; rà soát integration đang active và quyền của chúng.

## 8. Chuỗi cung ứng và CI

### 8.1. `.php-cs-fixer.dist.php`

File tải config từ `https://raw.githubusercontent.com/diepxuan/php/main/.php-cs-fixer.dist.php` rồi `require` trực tiếp:

```php
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
// ...
file_put_contents($tempFile, $configContent);
return require $tempFile;
```

Hệ quả: chạy fixer trên máy có mạng sẽ **thực thi PHP tải từ internet**, không kiểm chứng chứng chỉ. Nếu repo/đường truyền bị chiếm, code lạ chạy với quyền user hiện tại.

Khuyến nghị: pin commit SHA của file config, bật `SSL_VERIFYPEER`, hoặc vendor config vào repo.

### 8.2. `.github/workflows/module.yml`

- Dùng reusable workflow `diepxuan/.github/.github/workflows/magento-module-update.yml@main`.
- Cấp `permissions: contents: write` và secret `GPG_KEY`, `GPG_KEY_ID`, `GIT_COMMITTER_EMAIL`, `SSH_ID_RSA`.

Rủi ro: tham chiếu `@main` không bất biến — thay đổi ở repo trung tâm ảnh hưởng mọi lần chạy, trong khi job có quyền ghi và giữ SSH key. Khuyến nghị pin theo commit SHA và thu hẹp quyền/secret.

### 8.3. Dependency

`composer.lock` bị gitignore → không khoá phiên bản giữa các lần cài. Nên commit lock cho môi trường production.

## 9. Lệnh có tính phá huỷ

`eav:attributes:restoredefault` (`Diepxuan_EAVCleaner`) **xoá vĩnh viễn** mọi giá trị attribute store-view của product, không có confirm và không có `--dry-run`:

```bash
php bin/magento eav:attributes:restoredefault
```

Chỉ chạy khi đã backup DB và hiểu rõ phạm vi (xem [OPERATIONS.md](OPERATIONS.md#10-backup-trước-khi-vá)).

## 10. Checklist trước khi lên production

- [ ] `MAGE_MODE = production`
- [ ] `php bin/magento config:set admin/security/use_form_key 1`
- [ ] `diepxuan_autologin/autologin/enable = 0`
- [ ] `auth.json` không còn trong index; key đã rotate
- [ ] `app/etc/env.php`, `auth.json` không truy cập được qua web
- [ ] HTTPS bật cho frontend + admin, HSTS bật
- [ ] Integration/OAuth token rà soát, thu hồi token không dùng
- [ ] Pin workflow CI theo SHA
- [ ] Backup DB trước thao tác phá huỷ

---

*Dựa trên code và cấu hình tại thời điểm 2026-12-10.*
