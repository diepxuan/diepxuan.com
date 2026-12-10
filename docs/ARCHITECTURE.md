# Kiến trúc hệ thống diepxuan.com

Tài liệu mô tả kiến trúc website Magento 2 của DiepXuan: cách project được lắp ghép, luồng xử lý request, cơ chế tùy biến core qua plugin, theme frontend và các tích hợp ngoài.

## 1. Tổng quan

Đây là **Magento project** (composer project `magento/project-community-edition`), không phải clone của `magento/magento2`. Toàn bộ core nằm trong `vendor/magento/*` và không bị sửa trực tiếp; tùy biến của DiepXuan nằm ở 3 nơi:

```
┌────────────────────────────────────────────────────────────────┐
│                     Magento 2.4.7-p4                           │
│                                                                │
│  app/code/Diepxuan/*      8 module nội bộ (business logic)     │
│  app/design/frontend/     Theme Diepxuan/default (parent luma) │
│    Diepxuan/default                                            │
│  app/etc/                 config.php, env.php (gitignore)      │
│                                                                │
│  vendor/magento/*         Core + modules (không sửa)           │
│  vendor/diepxuan/*        Module publish qua composer          │
└────────────────────────────────────────────────────────────────┘
                             │
                             ▼
        MySQL/MariaDB · OpenSearch · File cache/session
```

Số liệu hiện tại: **367 module** đăng ký, **363 bật**; **8 module Diepxuan**; **97 file** và khoảng **2.600 dòng PHP** trong `app/code/Diepxuan`.

## 2. Luồng xử lý request

### 2.1. Frontend

```
Request
  → pub/index.php (Magento bootstrap)
  → Router khớp route (standard router)
  → Diện MultiDomain\Plugin\Framework\App\FrontController::aroundDispatch
       → StoreSwitch::execute() chọn store theo base URL khớp request
  → Controller / Block
  → Layout XML + template .phtml
  → Response
```

`MultiDomain` chèn vào `Magento\Framework\App\FrontController` và gọi `$request->setDispatched(false)` trước `$proceed()` để router chạy lại với store vừa switch.

### 2.2. Admin

Admin chạy dưới frontName `magento` (cấu hình `backend.frontName` trong `app/etc/env.php`). Các điểm chèn của DiepXuan trong admin:

- `MultiDomain` plugin `Magento\Catalog\Model\Config\Source\Category::afterToOptionArray` bổ sung category level 2 vào dropdown root category.
- `Autologin` plugin `Magento\Backend\Model\Auth::afterIsLoggedIn` (chỉ ở area `adminhtml`).
- `Diepxuan_Magento` UI component `category_form.xml` thêm field `simba_category`.

### 2.3. CLI / Cron

```
bin/magento <command>
  → Console Application nạp command qua di.xml (CommandListInterface)
  → Command::execute()
  → Service class trong module
```

Cron nạp job qua `etc/crontab.xml` và chạy bởi Magento cron (`bin/magento cron:run`). Hiện chỉ `SyncCRM` có cron, và module này đang tắt nên job không được nạp.

## 3. Cơ chế tùy biến core

DiepXuan **không override class core bằng `preference`** (trừ một `virtualType` có điều kiện). Tất cả tùy biến đi qua plugin và layout:

| Lớp core bị chèn | Kiểu | Module |
|---|---|---|
| `Magento\Cms\Block\Widget\Block::getTemplate` | after | `Diepxuan_Magento` |
| `Magento\Framework\Url\SecurityInfo` | argument (`secureUrlList` thêm `/lienhe/`) | `Diepxuan_Magento` |
| `Magento\Catalog\Model\Category\Attribute\Backend\DefaultSortby` | virtualType có điều kiện version | `Diepxuan_Magento` |
| `Magento\Framework\App\FrontController::dispatch` | around | `Diepxuan_MultiDomain` |
| `Magento\Theme\Block\Html\Topmenu` | kế thừa + override `getCategoryTree` | `Diepxuan_MultiDomain` |
| `Magento\Catalog\Model\Config\Source\Category::toOptionArray` | after (adminhtml) | `Diepxuan_MultiDomain` |
| `Magento\Backend\Model\Auth::isLoggedIn` | after (adminhtml) | `Diepxuan_Autologin` |
| `Magento\Framework\DB\Adapter\SqlVersionProvider` | argument (`supportedVersionPatterns`) | `Diepxuan_Dbunsupport` |
| `Magento\Framework\Console\CommandListInterface` | argument | `Diepxuan_EAVCleaner`, `Diepxuan_SyncCRM` |

Plugin GoogleMaps cho `FrontController` **đang bị comment**, không có hiệu lực.

## 4. Theme frontend

- Định danh: `frontend/Diepxuan/default`, title `diepxuan.com`, parent `Magento/luma`.
- Chỉ override những gì cần: `web/css/source/*.less` (kế thừa Luma), `Magento_Theme/layout/cms_page_view.xml` (bỏ breadcrumbs và `page.main.title` trên CMS page), `web/css/critical.css` cho critical path.
- i18n riêng: `i18n/vi_VN.csv`, `i18n/en_US.csv` (khoảng 490 dòng mỗi file).
- `etc/view.xml` override kích thước ảnh sản phẩm (grid 240×300, product page 700×560) và tắt magnifier.
- Logo: `web/images/logo.svg`.

Layout toàn cục `Diepxuan_Magento::default.xml` sửa footer: bỏ link `sales-guest-form-link`, `catalog-search-advanced-link`, `store_switcher`; đổi nhãn `contact-us-link` sang route `lienhe`; thêm link CMS `noi-quy-cua-hang`, `he-thong-cua-hang`.

## 5. Dữ liệu và tích hợp

### 5.1. Database

- Connection `default` trỏ tới MySQL/MariaDB nội bộ, dbname `magento`, `initStatements = SET NAMES utf8`.
- `Dbunsupport` mở rộng regex version hợp lệ để MariaDB 10.2–10.11 chạy được trên Magento 2.4.7 (mặc định Magento chỉ chấp nhận một số phiên bản).
- Attribute `simba_category` (varchar, scope store) là cầu nối giữa category Magento và mã nhóm vật tư bên Simba/CRM. Tạo bởi data patch `CreateCategorySimbaAttribute` (version 1.0.2, có `revert()`).

### 5.2. Search

OpenSearch `opensearch.diepxuan.corp:9200`, index prefix `magento`, timeout 15s (xem `.m2config`).

### 5.3. CRM (SyncCRM — đang tắt)

```
Magento cron / CLI
  → CrmSync::fetch(path)  (curl, Bearer token)
  → ProductSync::sync()   đọc sản phẩm, ghi product + stock
  → CategorySync::sync()  đọc danh mục, ghi category + simba_category
```

Base URL mặc định `https://portal.diepxuan.io.vn/api/v1/`; token lưu dạng encrypted trong config `diepxuan_synccrm/api_settings/api_token`.

### 5.4. Shopee (ShopeeConnector — đang tắt)

Chỉ có khung: `composer.json`, `etc/module.xml`, `registration.php`. Không có class, config hay route nào. Khi bật cần bổ sung toàn bộ phần tích hợp.

## 6. Cache, session, storage

| Thành phần | Cấu hình hiện tại |
|---|---|
| Cache | Magento cache backend mặc định; `frontend.default.id_prefix = d19_`, `page_cache.id_prefix = d19_` |
| Session | `files` (thư mục `var/session`) |
| Lock | provider `db` |
| Remote storage | driver `file` (không dùng S3) |
| Static | deploy sẵn trong `pub/static`; `deployed_version.txt = 1743781293` |

## 7. Chế độ chạy

- `MAGE_MODE = default` trong `app/etc/env.php` (không phải `developer` cũng không phải `production`).
- `admin/security/use_form_key = 0` được set mặc định bởi `Diepxuan_Magento/etc/config.xml` — xem [SECURITY.md](SECURITY.md).
- `.user.ini` đặt `memory_limit = 756M` cho web; CLI vẫn 128M nên các lệnh nặng phải chạy với `-d memory_limit=1G`.

## 8. Những điểm chưa hoàn thiện

- Không có unit/integration test cho module nội bộ (`app/code/Diepxuan` và theme đều không có `Test/`).
- `composer.lock` bị gitignore, CI chạy `composer install` không khóa phiên bản.
- CI hiện chỉ kiểm tra cài đặt được dependency; không có bước lint/test cho code nội bộ.
- `SyncCRM` có lỗi logic đã ghi nhận (xem [MODULES.md](MODULES.md#diepxuan_synccrm)).
- `GoogleMaps` chưa render dữ liệu (block rỗng, template xuất danh sách rỗng).

---

*Dựa trên code và cấu hình tại thời điểm 2026-12-09.*
