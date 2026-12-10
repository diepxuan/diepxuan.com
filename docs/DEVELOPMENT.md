# Phát triển

Quy trình code, build và kiểm chứng cho website Magento 2 của DiepXuan.

## 1. Phạm vi sửa code

| Được sửa | Không sửa |
|---|---|
| `app/code/Diepxuan/**` | `vendor/**` (kể cả `vendor/diepxuan/**` nếu cài qua composer) |
| `app/design/frontend/Diepxuan/**` | `app/code/Magento/**` |
| `docs/**`, `README.md`, `AGENTS.md`, `AI_AGENT_GUIDE.md`, `CLAUDE.md` | `lib/internal/**`, `setup/src/**` |
| `.php-cs-fixer.dist.php` (nếu được giao) | `.github/workflows/**` |

Sửa core Magento chỉ khi bắt buộc và phải ghi rõ lý do trong PR.

## 2. Quy trình chuẩn

```bash
# 1. Cập nhật
git checkout main && git pull

# 2. Branch theo task
git checkout -b task/<ten-ngan-gon>

# 3. Code

# 4. Kiểm chứng (xem mục 3)

# 5. Commit theo scope
git add -A && git commit -m "feat(module-magento): ..."

# 6. Push + PR (chỉ khi được yêu cầu)
git push -u origin task/<ten-ngan-gon>
gh pr create --base main --head task/<ten-ngan-gon>
```

Quy tắc chi tiết cho agent: [AGENTS.md](../AGENTS.md).

## 3. Kiểm chứng bắt buộc

### 3.1. Cú pháp PHP

```bash
for f in $(git ls-files 'app/code/Diepxuan/*.php' 'app/design/frontend/Diepxuan/**/*.php'); do
  php -l "$f" | grep -v 'No syntax errors'
done
```

### 3.2. XML di/config

Không có `xmllint` trên máy dev; dùng PHP:

```bash
php -r '$d=new DOMDocument(); exit($d->load($argv[1])?0:1);' app/code/Diepxuan/Magento/etc/di.xml
```

### 3.3. DI compile (bắt buộc khi sửa `di.xml`, plugin, constructor)

```bash
php -d memory_limit=1G bin/magento setup:di:compile
```

Kỳ vọng: `Generated code and dependency injection configuration successfully.`

### 3.4. Kiểm tra module nhận cấu hình

```bash
php bin/magento module:status Diepxuan_Magento Diepxuan_SyncCRM
php -d memory_limit=1G bin/magento config:show diepxuan_synccrm
```

### 3.5. Coding standard

Repo có `.php-cs-fixer.dist.php`. Lưu ý file này **tải config từ internet** (`raw.githubusercontent.com/diepxuan/php/main/.php-cs-fixer.dist.php`) và chỉ fallback về rules local khi lỗi mạng:

```php
try {
    $configContent = import_url('https://raw.githubusercontent.com/...');
    // ...
    return require $tempFile;
} catch (Throwable $e) { /* rules local */ }
```

Hệ quả: chạy fixer trên máy không có mạng sẽ dùng rules fallback (khác rules chuẩn của team). Không nên chạy `php-cs-fixer fix` trên toàn repo trong PR không liên quan vì sẽ tạo diff khổng lồ.

Quy ước chính (fallback): PHP 7.4+ migration, `@PhpCsFixer`, short array, aligned `=>`/`=`, ordered imports, header comment tự sinh (`@copyright 2019 Dxvn, Inc.` + `@lastupdate`).

## 4. Build & deploy assets

### 4.1. Static content

```bash
bin/magento setup:static-content:deploy -f vi_VN en_US
```

- `-f` bắt buộc khi `MAGE_MODE` không phải `production`.
- `pub/static/deployed_version.txt` hiện là `1743781293`.
- Sau khi sửa LESS/phtml: xoá `pub/static/frontend` và deploy lại, hoặc `bin/magento cache:flush` nếu chỉ sửa `.phtml`.

### 4.2. Grunt / LESS

`Gruntfile.js` và `grunt-config.json` dùng cho workflow LESS của Magento core. Theme DiepXuan kế thừa Luma; nếu cần build LESS riêng thì chạy các task Grunt tương ứng (`grunt exec`, `grunt less`, `grunt watch`). Máy dev hiện chưa cài `node_modules`.

## 5. Cache và generated code

```bash
bin/magento cache:flush
bin/magento cache:clean
rm -rf generated/code generated/metadata
bin/magento setup:di:compile
```

Thứ tự đúng khi thay đổi DI: xoá `generated/` → compile → flush cache. `module:disable`/`module:enable` cũng tự xoá generated classes.

## 6. Code style của module nội bộ

Theo thực tế code hiện có:

- `declare(strict_types=1);` ở đầu mỗi file PHP.
- Header comment chuẩn Dxvn (copyright, 2 tác giả, `@lastupdate`).
- Namespace `Diepxuan\<Module>\<Sub>`.
- Property `protected $_name` (legacy style) ở một số model — giữ nguyên khi sửa file đó.
- Constructor injection qua `ObjectManager`/DI, không dùng `ObjectManager::getInstance()`.
- XML config: mỗi module có `etc/module.xml`, `etc/di.xml` riêng; plugin chỉ đăng ký trong area phù hợp (`etc/adminhtml/di.xml`, `etc/frontend/di.xml`).

## 7. Thêm module mới

1. Tạo `app/code/Diepxuan/<Name>/` với `registration.php`, `etc/module.xml`, `composer.json`.
2. Khai báo `sequence` nếu phụ thuộc module khác.
3. `bin/magento module:enable Diepxuan_<Name>`
4. `bin/magento setup:upgrade`
5. `bin/magento setup:di:compile`
6. Thêm `diepxuan/module-<name>` vào `require` + `replace` trong `composer.json` gốc (xem mục 8).

## 8. Quản lý module qua composer

Các module được khai báo trong `composer.json` gốc (cả `require` và `replace`):

```json
"require": {
    "diepxuan/module-autologin": "*",
    "diepxuan/module-dbunsupport": "*",
    "diepxuan/module-eavcleaner": "*",
    "diepxuan/module-magento": "*",
    "diepxuan/module-multidomain": "*",
    "diepxuan/module-synccrm": "*",
    "diepxuan/php-charset": "*"
}
```

Lưu ý: `module-googlemaps` và `module-shopee-connector` **không có** trong `composer.json`; code vẫn nằm ở `app/code` nên Magento vẫn nạp, nhưng `composer install` không quản lý chúng. Cần bổ sung khi publish.

`composer.lock` bị `.gitignore` → dependency không được khóa phiên bản giữa các lần cài.

## 9. Những điều cần tránh

- Không sửa trực tiếp `generated/`, `pub/static/`, `var/`.
- Không commit `app/etc/env.php`, `app/etc/config.php`, `crypt.key`.
- Không chạy `setup:di:compile` với memory mặc định 128M.
- Không bật `Diepxuan_SyncCRM` khi chưa sửa 7 lỗi ở [MODULES.md](MODULES.md#vấn-đề-đã-biết-cần-sửa-trước-khi-bật-lại).
- Không bật `Diepxuan_Autologin` trên môi trường không phải dev — dù đã có 2 lớp chặn (developer mode + IP allow-list).

---

*Cập nhật 2026-12-09.*
