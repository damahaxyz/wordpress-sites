# media-manager-plugin

适用于原生 WordPress Multisite / WooCommerce 的媒体文件夹管理插件。界面参考本仓库 Group Shop 媒体管理器；存储、权限及 API 已独立实现，无 Group Shop 依赖。

## 使用

商品筛选及图片移动控件位于右侧，左侧为文件夹导航；窄屏会自动调整排列。

网络启用后，各店铺在「媒体 → 媒体库」拥有自己的文件夹树；网格、列表和商品图片/相册选择弹窗均可使用。

- 新建文件夹；点击 `…` 或右键可新建子目录、重命名、调整层级、删除空目录。
- 点击目录查看该目录及其子目录图片；「未分类」只显示尚未归入目录的附件。
- 网格中先点 **Bulk select** 选择图片，再在右侧选择目标并点「移动所选图片」。也可以将图片拖到文件夹。
- 列表模式使用复选框及右侧的移动控件。
- 先选目录，再通过网格上传区域或图片选择弹窗上传，文件自动归入选中的目录。「全部资源」中上传归入未分类。
- 「按商品查看图片」搜索商品标题并选择商品，可查看它的主图、相册及变体图片，包含多个商品共用的图片。商品筛选和目录筛选同时生效；若想跨目录查看商品的全部图片，请先选「全部资源」。

建议按 `ATLANTIC / Boston Celtics` 等分类组织目录，商品通过筛选定位，不必建立上百个商品目录。文件夹与商品分类相互独立，后续修改商品分类不会自动移动图片；新上传/导入的文件需要指定目录。每个附件最多一个文件夹；同一图片仍可被任意多个商品引用。

文件夹为逻辑分类，仅保存附件与私有 taxonomy `mmp_media_folder` 的关联。不移动磁盘文件，不修改附件 ID、文件 URL、商品主图或相册。删除文件夹仅允许空目录，不删除图片；回收站中的附件也会阻止目录删除。停用/卸载保留图片及目录数据，再安装可继续使用。

## REST API

每家店铺分别访问自己的域名。A 店基址：

```text
https://www.courtvoro.com/wp-json/media-manager/v1
```

B / C 店替换域名为 `b.animecats.online` / `c.animecats.online`。目录、附件、商品 ID 都限定在当前店铺，不能用 A 店域名和 B 店 ID 操作 B 店。超级管理员也遵循这个规则。

使用 WordPress 用户的 **Application Password（应用程序密码）** 进行 HTTPS Basic Authentication。WooCommerce 的 `ck_` / `cs_` 密钥用于 WooCommerce API，不能直接用于本插件的 WordPress REST API。后台页面使用当前登录 Cookie 和 WP REST nonce，不需要另建密码。应用密码继承该用户在目标店铺的权限；建议为自动化使用专用账号。

| 方法 | 路径 | 参数与结果 |
|---|---|---|
| GET | `/folders` | 返回 `site_id`、`site_url`、`folders`、`total`、`unfiled`、`can_manage`。目录包含 `id,name,parent,count`；count 是直属附件数，界面显示含子目录合计 |
| POST | `/folders` | JSON `{ "name": "Boston Celtics", "parent": 52 }`；parent 默认 0，返回 201 和新目录 |
| PATCH / PUT | `/folders/{id}` | JSON `name` 和/或 `parent`；可重命名或调整父目录 |
| DELETE | `/folders/{id}` | 仅删除没有附件、没有子目录的空目录，否则返回 409 |
| GET | `/media` | `folder_id`、`product_id`、`search`、`page`、`per_page`；返回原生媒体字段及 `folder_id`，带 `X-WP-Total` / `X-WP-TotalPages`，每页最多 100 |
| POST | `/media/move` | JSON `{ "attachment_ids": [123,124], "folder_id": 53 }`；每次 1–200 个不重复 ID，返回移动数量和 ID |
| GET | `/products` | `search` 搜索标题，`page` 分页，每页 20；返回 `{id,name}` 数组及分页响应头 |

查询 `/media` 的 `folder_id`：`0` 或省略 = 全部，`-1` = 未分类，正整数 = 该目录及子目录。移动时 `folder_id=0` = 移回未分类。`product_id` 省略/0 = 不限定商品。

文件夹浏览、媒体查询需要 `upload_files`；建目录/改目录/删目录还需要 `manage_categories` 或 `manage_woocommerce`。移动每个附件还需 `edit_post`。商品查询需要 `edit_products`；指定商品筛图需能编辑该商品。批量移动先校验整批权限与 ID，存在无权操作或无效附件时整批拒绝。未登录返回 401，无权限返回 403，找不到当前店铺资源返回 404，重名/非空目录返回 409。

### 调用示例

下列 ID 仅为示例，请先查询真实目录 ID。`WP_APP_PASSWORD` 应来自调用端安全配置，不要提交代码。

```bash
API='https://www.courtvoro.com/wp-json/media-manager/v1'
curl --user "$WP_API_USER:$WP_APP_PASSWORD" "$API/folders"

curl --user "$WP_API_USER:$WP_APP_PASSWORD" \
  -H 'Content-Type: application/json' \
  -d '{"name":"Boston Celtics","parent":52}' "$API/folders"

curl --user "$WP_API_USER:$WP_APP_PASSWORD" \
  "$API/media?folder_id=53&product_id=101&per_page=40&page=1"

curl --user "$WP_API_USER:$WP_APP_PASSWORD" \
  -H 'Content-Type: application/json' \
  -d '{"attachment_ids":[123,124],"folder_id":53}' "$API/media/move"
```

上传复用 WordPress 原生媒体 API，传 `media_folder`，无需插件另建上传端点：

```bash
curl --user "$WP_API_USER:$WP_APP_PASSWORD" \
  -H 'Content-Disposition: attachment; filename="jersey.jpg"' \
  -H 'Content-Type: image/jpeg' --data-binary @jersey.jpg \
  'https://www.courtvoro.com/wp-json/wp/v2/media?media_folder=53'

# 原生附件更新也支持 media_folder；0 表示未分类。
curl --user "$WP_API_USER:$WP_APP_PASSWORD" -X POST \
  -H 'Content-Type: application/json' -d '{"media_folder":53}' \
  'https://www.courtvoro.com/wp-json/wp/v2/media/123'
```

原生 `/wp/v2/media` 查询另支持 `mmp_folder` / `mmp_product`（相同筛选语义，需上传权限）。`media_folder` 原生响应字段仅在 `context=edit` 下返回；本插件认证后的 `/media` 响应始终提供 `folder_id`。

## 跨店复用商品图

从 1.1.0 起，批量导入可调用 `POST /wp-json/media-manager/v1/shared-media`。用目标店铺域名调用。
同一原图在各店拥有独立附件 ID、文件名、文件夹和替代文字。返回的 `id` 可直接用于该店 WooCommerce 主图、相册和变体。

1.1.2 新增只读批量查询 `POST /wp-json/media-manager/v1/shared-media/lookup`。JSON 请求体传 `{"sha256s":[...]}`，
每次接收 1–200 个 64 位小写 SHA-256。响应包含 `site_id` 和 `results`，按首次出现顺序为每个不同哈希返回一条结果。
成功项字段与单张查询相同。单张附件的权限或存储错误以 `{"sha256":"…","error":{"code":"…","message":"…","status":403}}`
形式返回，其他哈希仍会查询。无效的请求体或超出 200 项的请求返回 HTTP 400。

1.1.1 新增只读查询 `GET /wp-json/media-manager/v1/shared-media?sha256=<64 位小写十六进制哈希>`。有效请求返回 200，
包含 `site_id`、`sha256`、`exists`、`attachment` 和 `shared_original_exists`。本店存在附件时，`attachment` 包含
`id`、`site_id`、`filename`、`source_url`、`sha256`、`folder_id` 和 `alt_text`，查无记录时为 `null`。
`shared_original_exists` 对网络管理员返回布尔值，其他账号返回 `null`。查询使用 WordPress 应用密码，需要本店媒体上传权限，
匹配到本店附件时还需能编辑该附件。普通媒体库上传的图片没有共享哈希记录。

```bash
IMAGE_SHA256=$(shasum -a 256 < ./original.jpg | awk '{print $1}')
curl --fail-with-body --user "$WP_API_USER:$WP_APP_PASSWORD" \
  --get --data-urlencode "sha256=$IMAGE_SHA256" \
  'https://sitea.com/wp-json/media-manager/v1/shared-media'
```

本店命中时复用 `attachment.id`。本店未命中但共享原图存在时按哈希登记。其余情况上传文件。完整流程见[商品上传前按 SHA-256 查图](../../docs/PRODUCT-MEDIA-API-GUIDE.md#商品上传前按-sha-256-查图)。

先在第一家店用 multipart 上传一张公开商品图。文件名使用小写字母、数字、短横线或下划线，格式支持 JPEG、PNG、WebP。

```bash
curl --fail-with-body --user "$WP_API_USER:$WP_APP_PASSWORD" \
  --form 'file=@./original.jpg' \
  --form 'filename=0001.jpg' \
  --form 'alt_text=香水瓶身正面' \
  'https://sitea.com/wp-json/media-manager/v1/shared-media'
```

拿返回的 `sha256` 到 B 店登记，省去再次上传原图。按哈希登记需要网络管理权限。只有目标店上传权限的账号也可提交原图，服务器仍会按文件字节去重。

```bash
jq -n --arg sha256 "$IMAGE_SHA256" '{sha256: $sha256, filename: "0001x.jpg"}' |
  curl --fail-with-body --user "$WP_API_USER:$WP_APP_PASSWORD" \
    --header 'Content-Type: application/json' --data-binary @- \
    'https://siteb.com/wp-json/media-manager/v1/shared-media'
```

两种调用都可传本店的 `media_folder` 和 `alt_text`。返回的附件字段与查询结果中的 `attachment` 相同，另带 `created`。
首次登记返回 201。同店相同哈希及文件名重试返回现有附件和 200。用不同文件名重新登记同店已有原图返回 409，避免更改已经发布的 URL。文件夹与替代文字后续可通过现有媒体接口修改。

每店的公开地址位于原生 uploads 的 `product-media/<附件 ID>/<文件名>` 下。原图和每店生成的缩略图按字节去重，并以硬链接交给 Nginx 直接返回。两店尺寸或裁剪设置不同，生成的不同缩略图会分别保存。
该功能要求 `wp-content/.mmp-shared-media` 与各店的 uploads 位于同一支持硬链接的文件系统。默认 Compose 的 `wordpress_data` 卷符合要求，当前 Nginx 规则会拦截对隐藏目录的 HTTP 访问。
备份和恢复应保留硬链接关系。项目现有 `scripts/backup.sh` 会将整个 `wp-content` 一起归档。

永久删除某店附件会删除该店的公开文件路径。其他店铺的附件及链接继续可用，共享源文件保留，直到网络管理员清理。共享附件可改标题、文件夹和替代文字。裁剪或修改图片内容后，应按新图片重新导入。原生媒体上传、已有图片和既有商品引用仍可按原来的方式使用。

## 网络后台管理共享图片

从 1.1.3 起，网络管理员在「网络后台 → 设置 → 共享图片」查看预览、完整 SHA-256、引用店铺数和各店媒体库链接。页面支持按完整或部分哈希搜索。

- 引用数按店铺统计。某店仍保有此图的附件时计为一家，回收站中的附件也算引用。
- 先在相关店铺解除使用并永久删除附件。引用数为零时，网络后台会提供删除确认，提交后清理共享原图和已记录的关联缩略图。其他原图或仍存在的图片路径使用同一缩略图时，该缩略图会保留。
- 1.1.3 会记录新上传图片的缩略图关联。升级时仍有店铺附件的旧共享图，会在删除该附件前补记关联。升级前已经删光附件的旧共享图，可以删除原图，但过去已失去关联记录的缩略图会保留。

## 开发与验证

要求 PHP 8.1+、WordPress 6.8+；不安装 WooCommerce 也能管理文件夹，商品筛选随 WooCommerce 可用。

`tests/integration.php` 仅允许 `WP_ENVIRONMENT_TYPE=local`、`http://www.brandx.local` 执行，创建有明确前缀的临时数据并清理，覆盖权限、层级、批量移动、筛选、图片 URL/字节/商品引用保持及站点隔离。不要在正式环境导入测试数据。

跨店 HTTP 验证使用本机 Docker 的 A/B 店。将临时网络管理员应用密码注入 `MMP_TEST_USER` 和 `MMP_TEST_APP_PASSWORD`，执行 `python3 plugin/media-manager-plugin/tests/shared-media-http.py`。脚本验证两个不同域名及文件名的响应、原图和缩略图的硬链接、并发重试及删除隔离。
提供有效的本地网络后台会话 Cookie（`MMP_TEST_ADMIN_COOKIE`）时，脚本还会验证后台预览、引用计数与永久删除。`tests/shared-media-storage.php` 验证不同原图之间共用的缩略图会保留到最后一张原图被删除。
