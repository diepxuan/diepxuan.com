# diepxuan.com (Magento 2)

Website thương mại điện tử của DiepXuan Co., Ltd, xây dựng trên **Magento Open Source 2.4.7-p4** với **8 module nội bộ** trong `app/code/Diepxuan` và **1 theme frontend** trong `app/design/frontend/Diepxuan/default`.

Repo này là một Magento project (không phải magento2 base install thuần): toàn bộ tùy biến của DiepXuan nằm trong `app/code/Diepxuan` và `app/design`, phần core Magento giữ nguyên trong `vendor/`.

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [docs/README.md](docs/README.md) | Index toàn bộ tài liệu |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Kiến trúc hệ thống, luồng request, plugin, theme |
| [docs/MODULES.md](docs/MODULES.md) | Chi tiết 8 module nội bộ: chức năng, DI, command, cron, config |
| [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) | Yêu cầu môi trường: PHP, extension, MySQL/MariaDB, OpenSearch |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | Quy trình phát triển, build, cache, static deploy |
| [docs/OPERATIONS.md](docs/OPERATIONS.md) | Vận hành: cron, reindex, log, bật/tắt module |
| [docs/SECURITY.md](docs/SECURITY.md) | Bảo mật: autologin, form key, secret trong repo |
| [AGENTS.md](AGENTS.md) | Operating instructions cho AI agent (scope, workflow, kiểm chứng) |
| [AI_AGENT_GUIDE.md](AI_AGENT_GUIDE.md) | Hướng dẫn ngắn cho AI agent |
| [CLAUDE.md](CLAUDE.md) | Điểm vào cho Claude Code |

## Yêu cầu

| Thành phần | Phiên bản đang dùng |
|---|---|
| PHP | 8.2 (máy dev: 8.2.36) |
| Composer | 2.x (máy dev: 2.5.5) |
| Database | MySQL 8 / MariaDB 10.x |
| Search engine | OpenSearch 2.x |
| Node.js | 18+ (chỉ dùng cho Grunt/asset) |

Chi tiết extension PHP bắt buộc: [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md).

## Cài đặt nhanh

```bash
composer install
cp app/etc/env.php.sample app/etc/env.php   # nếu chưa có; điền DB/search
cp auth.json.sample auth.json               # nếu chưa có; điền repo.magento.com key
bin/magento setup:upgrade
bin/magento config:set ...                  # xem .m2config
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f vi_VN en_US
bin/magento cache:flush
```

> CLI mặc định `memory_limit=128M` không đủ cho `setup:di:compile`. Chạy `php -d memory_limit=1G bin/magento ...` hoặc nâng giới hạn trong `php.ini`.
>
> `app/etc/config.php` và `app/etc/env.php` **bị gitignore** — trạng thái bật/tắt module và cấu hình DB là theo từng môi trường, không nằm trong repo.

## Cấu trúc thư mục

```
.
├── app/
│   ├── code/Diepxuan/           # 8 module nội bộ (business logic chính)
│   ├── design/frontend/
│   │   └── Diepxuan/default/    # theme frontend (parent: Magento/luma)
│   └── etc/                     # config.php, env.php, di.xml (gitignore config/env)
├── bin/magento                  # Magento CLI
├── bin/magerun2                 # n98-magerun2
├── dev/                         # framework test (Magento core, không dùng cho module nội bộ)
├── generated/                   # generated code (gitignore)
├── pub/                         # document root: index.php, static, media
├── setup/                       # installer
├── var/                         # cache, log, session (gitignore)
├── vendor/                      # composer packages (gitignore)
├── .m2config                    # script cấu hình môi trường (config:set)
├── docker-compose.yml           # OpenSearch
└── docs/                        # tài liệu dự án
```

## Module nội bộ

| Module | Phiên bản | Trạng thái | Chức năng |
|---|---|---|---|
| `Diepxuan_Magento` | 1.0.1 | Bật | Base module: SEO/locale/currency, widget sản phẩm, trang liên hệ, attribute `simba_category` |
| `Diepxuan_MultiDomain` | 0.0.1 | Bật | Tự chuyển store theo domain, chọn root category level 2, topmenu |
| `Diepxuan_Autologin` | 1.1.1 | Bật (feature tắt) | Auto-login admin cho dev, đã hardening |
| `Diepxuan_Dbunsupport` | 0.0.1 | Bật | Cho phép MariaDB 10.2–10.11 |
| `Diepxuan_EAVCleaner` | 0.0.1 | Bật | Command `eav:attributes:restoredefault` |
| `Diepxuan_GoogleMaps` | 0.0.1 | Bật | Widget danh sách địa điểm (chưa hoàn thiện) |
| `Diepxuan_ShopeeConnector` | 1.0.0 | Tắt | Khung tích hợp Shopee (mới scaffold) |
| `Diepxuan_SyncCRM` | 1.0.0 | Tắt | Đồng bộ sản phẩm/danh mục từ CRM |

Chi tiết từng module: [docs/MODULES.md](docs/MODULES.md).

## Store / website

| Store ID | Code | Tên | Website |
|---|---|---|---|
| 1 | `diepxuan` | Diepxuan | `1` |
| 2 | `everon` | Everon | `1` |
| 3 | `dreamland` | Dreamland | `1` |

Base URL hiện tại: `http://www.diepxuan.com/`. Admin frontName: `magento`.

## Links

- Repository: https://github.com/diepxuan/diepxuan.com
- Packagist modules: `diepxuan/module-*`, `diepxuan/theme-frontend-default`, `diepxuan/php-charset`
