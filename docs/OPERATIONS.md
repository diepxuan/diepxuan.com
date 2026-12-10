# Vận hành

Hướng dẫn vận hành website Magento 2 của DiepXuan: cron, reindex, log, bật/tắt module, deploy.

## 1. Cron

Magento cần cron chạy mỗi phút:

```cron
* * * * * /var/www/magento/bin/magento cron:run >> /var/www/magento/var/log/magento.cron.log 2>&1
```

Kiểm tra:

```bash
bin/magento cron:run --group=default
tail -f var/log/cron.log var/log/magento.cron.log
```

Job của DiepXuan:

| Job | Module | Schedule | Trạng thái |
|---|---|---|---|
| `sync_crm_products` | SyncCRM | `*/30 * * * *` | Không chạy (module tắt) |
| `sync_crm_categories` | SyncCRM | `*/30 * * * *` | Không chạy (module tắt) |

## 2. Reindex

```bash
bin/magento indexer:reindex
bin/magento indexer:status
```

Sau khi đồng bộ CRM (khi bật lại) cần reindex ít nhất:
`catalog_product_attribute`, `catalog_product_price`, `catalogsearch_fulltext`, `catalog_category_product`.

## 3. Bật / tắt module

```bash
# Tắt
bin/magento module:disable Diepxuan_SyncCRM Diepxuan_ShopeeConnector

# Bật
bin/magento module:enable Diepxuan_MultiDomain

# Luôn làm sau khi đổi trạng thái
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

Lưu ý từ thực tế: `module:disable` có thể in cảnh báo `The directory "generated/code/Magento" cannot be deleted` và `rmdir(...): Directory not empty`. Đây là cảnh báo không chặn; kiểm tra lại bằng:

```bash
php bin/magento module:status Diepxuan_SyncCRM
grep Diepxuan_ app/etc/config.php
```

Cả hai phải phản ánh trạng thái mới (ví dụ `=> 0`).

## 4. Cache

```bash
bin/magento cache:status
bin/magento cache:flush          # xoá toàn bộ (an toàn)
bin/magento cache:clean          # chỉ invalidate
```

Sau khi `setup:upgrade` / `setup:di:compile` / `module:enable|disable`, luôn flush cache.

## 5. Static content

```bash
# Toàn bộ
bin/magento setup:static-content:deploy -f vi_VN en_US

# Chỉ theme Diepxuan
rm -rf pub/static/frontend/Diepxuan
bin/magento setup:static-content:deploy -f vi_VN en_US
```

## 6. Log

| File | Nội dung |
|---|---|
| `var/log/system.log` | log chung |
| `var/log/exception.log` | exception |
| `var/log/debug.log` | debug (nếu bật) |
| `var/log/cron.log` | cron |
| `var/log/magento.cron.log` | output `cron:run` |
| `var/log/commerce-data-export.log` | export |

Module nội bộ log qua `Psr\Log\LoggerInterface`. `Autologin` ghi `warning` khi bị bỏ qua:

- `Autologin skipped: Magento is not running in developer mode.`
- `Autologin skipped: no allowed client IPs configured.`

`SyncCRM` ghi `error` với prefix `❌` (khi module được bật).

## 7. Kiểm tra sức khoẻ

```bash
# Trạng thái chung
php -d memory_limit=1G bin/magento setup:di:compile
php bin/magento cache:status
php bin/magento module:status | head -30

# Lint toàn bộ code nội bộ
git ls-files 'app/code/Diepxuan/*.php' | xargs -n1 php -l | grep -v 'No syntax errors'
```

Health check HTTP có sẵn ở `pub/health_check.php`.

## 8. Deploy (môi trường production)

```bash
bin/magento maintenance:enable
git pull
composer install --no-dev --prefer-dist
bin/magento setup:upgrade
php -d memory_limit=2G bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f vi_VN en_US
bin/magento cache:flush
bin/magento indexer:reindex
bin/magento maintenance:disable
```

Ở `MAGE_MODE=production` có thể bỏ `-f`; với `default`/`developer` phải có `-f`.

## 9. Xử lý sự cố thường gặp

| Triệu chứng | Nguyên nhân | Xử lý |
|---|---|---|
| `Allowed memory size exhausted` khi compile | CLI 128M | chạy `php -d memory_limit=1G bin/magento` |
| Trang trắng sau khi deploy | static thiếu / cache cũ | deploy static + `cache:flush` |
| Không thấy menu admin mới | cache / ACL | `cache:flush`, kiểm tra role admin |
| Store sai domain | MultiDomain không match base URL | kiểm tra base URL từng store, `StoreSwitch` so khớp scheme+host+path |
| Admin bị đăng xuất liên tục | session/lock | kiểm tra `session.save = files`, quyền ghi `var/session`, `lock.provider = db` |
| Command mới không xuất hiện | DI chưa compile | `rm -rf generated/code && setup:di:compile` |

## 10. Backup trước khi vá

Các thao tác có rủi ro cao (bật lại SyncCRM lần đầu, chạy `eav:attributes:restoredefault`) phải backup DB trước:

```bash
mysqldump -h <host> -u <user> -p magento > magento-$(date +%F-%H%M).sql
```

`eav:attributes:restoredefault` **xoá vĩnh viễn** mọi giá trị attribute store-view của product (không có confirm, không có dry-run).

---

*Cập nhật 2026-12-09.*
