# Module nội bộ

Tài liệu đặc tả 8 module trong `app/code/Diepxuan`. Mỗi module là một package composer độc lập (`diepxuan/module-*`), có `registration.php` và `etc/module.xml`.

## Tổng quan

| Module | Version | Bật? | File | Phụ thuộc |
|---|---|---|---|---|
| `Diepxuan_Magento` | 1.0.1 | Có | 25 | Cms, MediaStorage, Store, WebapiSecurity, Sales, Contact, CatalogSearch, CatalogWidget |
| `Diepxuan_MultiDomain` | 0.0.1 | Có | 13 | Store |
| `Diepxuan_Autologin` | 1.1.1 | Có | 14 | Security, Backend, Diepxuan_Magento |
| `Diepxuan_Dbunsupport` | 0.0.1 | Có | 6 | — |
| `Diepxuan_EAVCleaner` | 0.0.1 | Có | 9 | — |
| `Diepxuan_GoogleMaps` | 0.0.1 | Có | 11 | Store |
| `Diepxuan_ShopeeConnector` | 1.0.0 | **Không** | 3 | Diepxuan_Magento |
| `Diepxuan_SyncCRM` | 1.0.0 | **Không** | 16 | Diepxuan_Magento |

> Trạng thái bật/tắt nằm trong `app/etc/config.php` (bị gitignore). Máy hiện tại: 6 bật, 2 tắt.

---

## Diepxuan_Magento

Module nền của website: cấu hình mặc định, widget sản phẩm ngẫu nhiên, trang liên hệ, attribute cầu nối Simba, i18n.

### Tính năng

| Tính năng | Vị trí |
|---|---|
| Config mặc định (SEO, locale, currency, form key) | `etc/config.xml` |
| Tab "Diepxuan" trong admin | `etc/adminhtml/system.xml` |
| Widget sản phẩm ngẫu nhiên | `etc/widget.xml` → `Block/Product/ProductsList` |
| Trang liên hệ `/lienhe` | `etc/frontend/routes.xml`, `Controller/Index/Index.php` |
| Override template CMS block | `Plugin/Cms/Block/Widget/Block.php` |
| Attribute `simba_category` cho category | `Setup/Patch/Data/CreateCategorySimbaAttribute.php` |
| Field `simba_category` trong form category admin | `view/adminhtml/ui_component/category_form.xml` |
| Layout footer + head toàn cục | `view/frontend/layout/default.xml`, `default_head_blocks.xml` |
| Bản dịch tiếng Việt | `i18n/vi_VN.csv` (22 dòng) |
| Thêm `/lienhe/` vào secure URL list | `etc/frontend/di.xml` |

### Widget `random_products`

- Class: `Diepxuan\Magento\Block\Product\ProductsList` kế thừa `Magento\CatalogWidget\Block\Product\ProductsList`.
- `createCollection()` gọi `orderRand()` để trả sản phẩm ngẫu nhiên mỗi lần render.
- `getBaseCollection()` bỏ filter visibility và sort `created_at` (giữ hành vi riêng của DiepXuan).
- TTL cache 86400s.

### Config mặc định đáng chú ý

| Path | Giá trị | Ghi chú |
|---|---|---|
| `web/default/cms_no_route` | `home` | CMS page làm trang chủ |
| `web/seo/use_rewrites` | `1` | |
| `web/secure/use_in_frontend` / `use_in_adminhtml` | `1` | |
| `catalog/seo/product_use_categories` | `1` | |
| `catalog/seo/generate_category_product_rewrites` | `1` | |
| `admin/security/use_form_key` | `0` | **Tắt secret key admin** — xem [SECURITY.md](SECURITY.md) |
| `currency/options/base` / `default` | `VND` | Cho phép `USD,EUR,VND` |
| `general/locale/code` / `timezone` | `vi_VN` / `Asia/Ho_Chi_Minh` | |
| `general/country/default` | `VN` | |

### Plugin CMS block

`Plugin/Cms/Block/Widget/Block::afterGetTemplate()` trả template `Diepxuan_Magento::widget/static_block/default.phtml` khi `block_id` thuộc `['lienhe']`. Template này nằm ở `view/frontend/templates/widget/static_block/default.phtml`.

### Attribute `simba_category`

- Entity: `catalog_category`, kiểu `varchar`, input `text`, scope `SCOPE_STORE`, group "General Information".
- Data patch idempotent: xoá attribute cũ nếu tồn tại rồi tạo lại; có `revert()` xoá attribute.
- `PatchVersionInterface::getVersion() = 1.0.2`.

### Ghi chú kỹ thuật

- `etc/di.xml` dùng `xsi:condition="!Diepxuan\Magento\Helper\ClassChecker::isNewVersion()"` trên `virtualType` `DefaultSortby`. **Magento không hỗ trợ attribute `xsi:condition` trong DI** — thuộc tính này bị bỏ qua, nên điều kiện version không có tác dụng thực tế.
- `Helper/ClassChecker::checkAndCreateVirtualClass()` hiện không được gọi ở đâu.

---

## Diepxuan_MultiDomain

Tự nhận diện domain và chuyển sang store/website tương ứng; cho phép chọn category level 2 làm root category; sửa topmenu.

### Thành phần

| Thành phần | File | Area |
|---|---|---|
| `StoreSwitch` | `Model/StoreSwitch.php` | — |
| Plugin FrontController (`aroundDispatch`) | `Plugin/Framework/App/FrontController.php` | frontend |
| Plugin `Category::afterToOptionArray` | `Plugin/Catalog/Model/Config/Source/CategoryPlugin.php` | adminhtml |
| Plugin Topmenu (kế thừa) | `Plugin/Catalog/Plugin/Block/Topmenu.php` | frontend |

### Cách hoạt động

`StoreSwitch::getStoreId()` duyệt `StoreRepository::getList()`, so khớp base URL của từng store với request hiện tại (scheme, host — chấp nhận cả `www.` prefix, path), fallback về `BaseUrlChecker`. `execute()` gọi `StoreManager::setCurrentStore()` khi store khác store hiện tại.

`FrontController::aroundDispatch()` chạy `execute()` rồi `$request->setDispatched(false)` để router dispatch lại theo store mới.

`CategoryPlugin::afterToOptionArray()` nối thêm mọi category có `level = 2` vào danh sách option root category trong admin.

`Topmenu` override `getCategoryTree()`: lấy collection theo `path LIKE "{rootPath}/%"` thay vì chỉ root trực tiếp, nhờ đó menu hiển thị đúng khi root category là category level 2.

### Ghi chú

- `Topmenu::getCategoryById()` catch `NoSuchEntityException` nhưng **không import class** → khi category không tồn tại sẽ ném lỗi `Error` chứ không trả `null`.
- `StoreSwitch::execute()` có dòng `$this->storeResolver->getCurrentStoreId();` gọi nhưng không dùng kết quả.

---

## Diepxuan_Autologin

Tự đăng nhập admin dành cho developer. **Đã hardening ở version 1.1.1.**

### Điều kiện hoạt động (tất cả phải đúng)

1. Config `diepxuan_autologin/autologin/enable = 1` (mặc định `0`).
2. Magento chạy `MAGE_MODE = developer`.
3. IP client nằm trong `diepxuan_autologin/autologin/allowed_ips` (danh sách phân tách bằng dấu phẩy/xuống dòng; rỗng ⇒ từ chối tất cả).
4. Admin username cấu hình tồn tại, `is_active = 1` và có role.

### Cấu hình admin

`Stores > Configuration > Diepxuan > Auto Login`:

| Field | Config path | Mặc định |
|---|---|---|
| Enable Autologin in Admin | `.../autologin/enable` | `0` |
| Admin account | `.../autologin/username` | rỗng |
| Allowed Client IPs | `.../autologin/allowed_ips` | rỗng |

### Cơ chế

- Plugin `Magento\Backend\Model\Auth::afterIsLoggedIn` (chỉ `adminhtml`): nếu core trả `false`, gọi `Model\Auth::isLoggedIn()`.
- `Model\Auth::_isEnable()` kiểm tra 4 điều kiện trên.
- `autoAuthentication()` load user theo username, **kiểm tra `is_active` và `hasAssigned2Role()`**, sau đó `setUser()` + `processLogin()` trên auth storage. Không dùng `login()` với password hash.
- Plugin `Magento\User\Model\User::afterVerifyIdentity` đã bị **xoá** ở 1.1.1 (trước đây cho phép đăng nhập admin bằng mật khẩu bất kỳ).

### Lịch sử bảo mật

| Version | Thay đổi |
|---|---|
| ≤ 1.0.9 | Bật mặc định, username = `admin`, plugin `verifyIdentity` bypass mật khẩu, không giới hạn môi trường/IP |
| 1.1.1 | Tắt mặc định, yêu cầu developer mode + IP allow-list, xoá plugin `verifyIdentity`, kiểm tra `is_active` + role |

---

## Diepxuan_Dbunsupport

Mở rộng danh sách phiên bản RDBMS được Magento chấp nhận.

- Chèn argument `supportedVersionPatterns` của `Magento\Framework\DB\Adapter\SqlVersionProvider`.
- Core 2.4.7 mặc định: MySQL `^8\.0\.`, MySQL `^5\.7\.`, MariaDB `^10\.[2-6]\.`.
- Module thay bằng: MySQL 8, MySQL 5.7, MariaDB `^10\.[2-9]\.`, MariaDB `^10\.1[0-1]\.` → cho phép 10.7–10.11.

Lưu ý: module **thay thế toàn bộ** mảng, không merge — nếu Magento nâng pattern mới thì phải cập nhật file này.

---

## Diepxuan_EAVCleaner

Command console xoá giá trị attribute store-view của product (tương đương "Use Default Value").

```bash
php bin/magento eav:attributes:restoredefault
```

- Duyệt 5 bảng: `catalog_product_entity_{varchar,int,decimal,text,datetime}`.
- Với mỗi bảng: `SELECT * WHERE store_id != 0` rồi `DELETE FROM ... WHERE value_id = ?`.
- Command **không có confirm và không có `--dry-run`**: chạy là xoá ngay.

Ghi chú:

- `etc/module.xml` dùng `xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Store:etc/config.xsd"` — sai schema cho module.xml (đúng phải là `urn:magento:framework:Module/etc/module.xsd`). Magento không validate chặt nên vẫn chạy, nhưng nên sửa.
- Code dùng `extract()` và query nối chuỗi; giá trị lấy từ DB nên không phải vector injection từ input, nhưng nên chuẩn hoá.

---

## Diepxuan_GoogleMaps

Widget hiển thị danh sách địa điểm cửa hàng. **Chưa hoàn thiện.**

- Widget id `google_maps`, class `Diepxuan\GoogleMaps\Block\LocationList` (block rỗng, chỉ kế thừa `Template`).
- Template `view/frontend/templates/locationList.phtml` render `<ol>` rỗng; gọi `$block->getProductCollection()` nhưng block không có method này và không có tích hợp Google Maps API.
- `etc/frontend/di.xml` chỉ chứa plugin bị comment.
- Tham số widget: `title`, `xpath` (chưa dùng), `template`.

---

## Diepxuan_ShopeeConnector

**Đang tắt. Chỉ là khung.**

Hiện có đúng 3 file:

```
composer.json       # diepxuan/module-shopee-connector
etc/module.xml      # sequence Diepxuan_Magento
registration.php
```

Không có class PHP, config, route, cron hay observer. Cần bổ sung toàn bộ khi triển khai tích hợp Shopee.

---

## Diepxuan_SyncCRM

**Đang tắt.** Đồng bộ sản phẩm và danh mục một chiều từ CRM về Magento.

### Thành phần

| Thành phần | File |
|---|---|
| HTTP client + wrapper | `Sync/CrmSync.php` |
| Đồng bộ sản phẩm | `Sync/ProductSync.php` |
| Đồng bộ danh mục | `Sync/CategorySync.php` |
| Config (API URL/token) | `Helper/Config.php` |
| DI context (curl, logger, encryptor) | `Helper/Context.php` |
| CLI `crm:sync:product` | `Console/Command/ProductSyncCommand.php` |
| CLI `crm:sync:category` | `Console/Command/CategorySyncCommand.php` |
| Cron mỗi 30 phút | `Cron/ProductSyncCron.php`, `Cron/CategorySyncCron.php` |

### Cấu hình

`Stores > Configuration > Diepxuan > CRM synchronization`:

| Field | Config path | Mặc định |
|---|---|---|
| API URL | `diepxuan_synccrm/api_settings/api_url` | `https://portal.diepxuan.io.vn/api/v1/` |
| API Access Token | `diepxuan_synccrm/api_settings/api_token` | rỗng (encrypted, `Magento\Config\Model\Config\Backend\Encrypted`) |

### Luồng

```bash
php bin/magento crm:sync:category   # trước: tạo danh mục
php bin/magento crm:sync:product    # sau: gán sản phẩm vào danh mục
```

`CrmSync::fetch($path)` gọi `GET {api_url}/{path}` với header `Authorization: Bearer <token>`, trả array hoặc `['error' => ...]`.

`CategorySync` map `ma_nhvt` (mã nhóm vật tư) → attribute `simba_category`, dựng `path` theo cây `nhom_me`, bỏ qua bản ghi `ma_nhvt = PRODUCT`.

`ProductSync` map các field: `ma_vt` → SKU, `ten_vt` → name, `gia_nt2` → price, `quantity` → stock qty, `ksd` → trạng thái; gán category qua `findCategoryBySimbaCategory(ma_nhvt)`; set `url_key`, meta fields từ tên.

### Vấn đề đã biết (cần sửa trước khi bật lại)

| # | Vấn đề | Vị trí |
|---|---|---|
| 1 | `CategorySync` catch `NoSuchEntityException` nhưng **không import** → exception thật không bị bắt | `Sync/CategorySync.php:75` |
| 2 | `setStatus($product->getStatus() && $status)`: sản phẩm mới có status mặc định 0 → **luôn bị disable** | `Sync/ProductSync.php:105` |
| 3 | `setAreaCode(AREA_ADMINHTML)` gọi trong cron/CLI có thể ném "area code already set" | `Sync/ProductSync.php:77` |
| 4 | `printf(..., $iError)` trong khi `$iError` bị comment khai báo → warning/undefined | `Sync/ProductSync.php:124` |
| 5 | Hard-code `attribute_set_id = 4`, `visibility = 4` | `Sync/ProductSync.php` |
| 6 | `fetch()` trả `['error' => string]` nhưng caller `foreach` trực tiếp → vòng lặp trên key `error` thay vì báo lỗi | `Sync/ProductSync.php:81`, `CategorySync.php:55` |
| 7 | `findCategoryBySimbaCategory()` trả `null` khi không khớp → path fallback `'1/2'` | `Sync/ProductSync.php:89,149` |

---

## Danh sách command và cron

### CLI

| Command | Module |
|---|---|
| `eav:attributes:restoredefault` | `Diepxuan_EAVCleaner` |
| `crm:sync:product` | `Diepxuan_SyncCRM` (module tắt) |
| `crm:sync:category` | `Diepxuan_SyncCRM` (module tắt) |

### Cron

| Job | Instance | Schedule | Ghi chú |
|---|---|---|---|
| `sync_crm_products` | `Diepxuan\SyncCRM\Cron\ProductSyncCron` | `*/30 * * * *` | Chỉ nạp khi SyncCRM bật |
| `sync_crm_categories` | `Diepxuan\SyncCRM\Cron\CategorySyncCron` | `*/30 * * * *` | Chỉ nạp khi SyncCRM bật |

---

*Đặc tả theo code tại 2026-12-09.*
