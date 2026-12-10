# Môi trường

Yêu cầu và cấu hình môi trường cho website Magento 2 của DiepXuan.

## 1. Phiên bản phần mềm

| Thành phần | Yêu cầu | Máy dev hiện tại |
|---|---|---|
| Magento | 2.4.7-p4 | 2.4.7-p4 |
| PHP | 8.1–8.3 (Magento 2.4.7) | 8.2.36 |
| Composer | 2.x | 2.5.5 |
| Node.js | 18+ (Grunt) | 26.15.0 (không dùng) |
| Database | MySQL 8.0 / MariaDB 10.2–10.11 | — |
| Search | OpenSearch 2.x | `opensearch.diepxuan.corp:9200` |
| n98-magerun2 | tuỳ chọn | có tại `bin/magerun2` |

## 2. Extension PHP

Bắt buộc (đã xác nhận có trên máy dev):

```
bcmath  gd  intl  pdo_mysql  soap  sockets  sodium  xsl  opcache
```

Magento 2.4.7 còn cần: `curl`, `dom`, `fileinfo`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `simplexml`, `tokenizer`, `xmlwriter`, `zip`, `zlib`.

## 3. Giới hạn tài nguyên

| Ngữ cảnh | `memory_limit` | Ghi chú |
|---|---|---|
| Web (`.user.ini`) | `756M` | `max_execution_time = 18000` |
| CLI mặc định | `128M` | **Không đủ** cho `setup:di:compile` |
| CLI khuyến nghị cho lệnh nặng | `1G` | `php -d memory_limit=1G bin/magento ...` |

Nếu quên, `setup:di:compile` sẽ chết với:

```
PHP Fatal error: Allowed memory size of 134217728 bytes exhausted
 in setup/src/Magento/Setup/Module/Di/Code/Reader/FileClassScanner.php:118
```

## 4. `app/etc/env.php`

File này **bị gitignore** — mỗi môi trường tự cấu hình. Các khóa quan trọng:

| Khóa | Giá trị hiện tại | Ghi chú |
|---|---|---|
| `MAGE_MODE` | `default` | `developer` / `production` / `default` |
| `backend.frontName` | `magento` | đường dẫn admin |
| `db.connection.default.host` | `mysql.diepxuan.corp` | |
| `db.connection.default.dbname` | `magento` | |
| `db.connection.default.initStatements` | `SET NAMES utf8` | |
| `session.save` | `files` | session lưu ở `var/session` |
| `lock.provider` | `db` | |
| `cache.frontend.default.id_prefix` | `d19_` | |
| `cache.frontend.page_cache.id_prefix` | `d19_` | |
| `cache.allow_parallel_generation` | `false` | |
| `remote_storage.driver` | `file` | không dùng S3 |
| `config.async` | `0` | |
| `queue.consumers_wait_for_messages` | `1` | |
| `x-frame-options` | `SAMEORIGIN` | |
| `crypt.key` | (bí mật) | **không commit, không chia sẻ** |

Tạo mới: `bin/magento setup:install ...` hoặc copy từ môi trường tương đương.

## 5. `app/etc/config.php`

Cũng bị gitignore. Chứa danh sách module bật/tắt. Trạng thái mong muốn (máy dev hiện tại):

```
Diepxuan_Magento        => 1
Diepxuan_Dbunsupport    => 1
Diepxuan_EAVCleaner     => 1
Diepxuan_GoogleMaps     => 1
Diepxuan_Autologin      => 1
Diepxuan_MultiDomain    => 1
Diepxuan_ShopeeConnector => 0   # khung, chưa có logic
Diepxuan_SyncCRM        => 0   # đang tắt
```

Vì file bị gitignore, **môi trường mới phải chạy lại** `bin/magento module:disable Diepxuan_SyncCRM Diepxuan_ShopeeConnector` nếu muốn tắt.

## 6. `auth.json`

Chứa credential `repo.magento.com` để composer tải Magento. `.gitignore` có dòng `auth.json`, nhưng file **đã được track từ trước** (gitignore không bỏ track file đã commit) và khác với `auth.json.sample` → credential thật đang nằm trong lịch sử repo. Xem [SECURITY.md](SECURITY.md#2-authjson-chứa-credential-thật).

## 7. Search engine (OpenSearch)

```bash
# docker-compose.yml dựng OpenSearch single-node
docker compose up -d opensearch
```

Cấu hình đã set trong `.m2config`:

| Path | Giá trị |
|---|---|
| `catalog/search/engine` | `opensearch` |
| `catalog/search/opensearch_server_hostname` | `opensearch.diepxuan.corp` |
| `catalog/search/opensearch_server_port` | `9200` |
| `catalog/search/opensearch_index_prefix` | `magento` |
| `catalog/search/opensearch_server_timeout` | `15` |

## 8. Web server

Mẫu cấu hình: `nginx.conf.sample` (document root là `pub/`). Yêu cầu:

- Document root: `pub/`
- `MAGE_MODE` truyền qua `fastcgi_param` nếu set ngoài `env.php`
- PHP-FPM chạy với user có quyền ghi `var/`, `pub/media/`, `pub/static/`, `generated/`, `app/etc/`
- Chặn truy cập `.user.ini`, `app/etc/env.php`, `auth.json`

## 9. Cấu hình môi trường qua `.m2config`

Repo có script `.m2config` để áp cấu hình chuẩn:

```
catalog/search/engine opensearch
catalog/search/opensearch_server_hostname opensearch.diepxuan.corp
catalog/search/opensearch_server_port 9200
catalog/search/opensearch_index_prefix magento
catalog/search/opensearch_server_timeout 15
web/seo/use_rewrites 1
web/secure/use_in_frontend 1
web/secure/use_in_adminhtml 1
web/secure/enable_hsts 1
web/secure/enable_upgrade_insecure 1
config:set oauth/consumer/enable_integration_as_bearer 1
```

---

*Cập nhật theo cấu hình máy dev ngày 2026-12-09.*
