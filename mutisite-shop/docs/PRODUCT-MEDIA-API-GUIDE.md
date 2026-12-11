# WooCommerce 商品与媒体 API 交接手册

供负责商品上架、图片整理和商品更新的 AI 或脚本使用。示例以 A 店为目标，执行前替换为任务指定店铺。命令使用 Bash、curl、jq 和 shasum。

## 1. 选定店铺与凭据

| 店铺 | 正式域名 | 本地测试域名 |
|---|---|---|
| A | `https://www.courtvoro.com` | `http://www.brandx.local` |
| B | `https://b.animecats.online` | `http://www.brandy.local` |
| C | `https://c.animecats.online` | `http://www.brandz.local` |

每次任务固定一个店铺。文件夹 ID、附件 ID、商品分类 ID、商品 ID 和变体 ID 都从该店接口读取和使用。账号即使有多个店铺的权限，请求也只处理 URL 所属的店铺。

| 用途 | 路径前缀 | HTTPS Basic Auth 用户名和密码 |
|---|---|---|
| 文件夹、媒体筛选和移动 | `/wp-json/media-manager/v1` | WordPress 用户名与应用程序密码 |
| 按 SHA-256 查图、上传和跨店登记 | `/wp-json/media-manager/v1/shared-media` | WordPress 用户名与应用程序密码 |
| 图片上传和附件信息 | `/wp-json/wp/v2/media` | 同一组 WordPress 应用程序凭据 |
| 商品、分类、变体、订单 | `/wp-json/wc/v3` | 该店 WooCommerce Consumer Key `ck_…` 与 Consumer Secret `cs_…` |

- 在 WordPress **用户 → 个人资料 → 应用程序密码** 为自动化账号创建应用程序密码。该账号要能上传媒体 `upload_files`。创建、改名或删除文件夹还需要 `manage_categories` 或 `manage_woocommerce`。移动图片需要能编辑该附件，按商品筛图需要能编辑该商品。 [WordPress 应用程序密码](https://developer.wordpress.org/advanced-administration/security/application-passwords/)
- 在目标店 **WooCommerce → Settings → Advanced → REST API** 创建商品管理凭据，上传和更新任务需要 **Read/Write**。密钥关联的用户仍需具备对应操作的权限。 [WooCommerce REST API 认证](https://woocommerce.github.io/woocommerce-rest-api-docs/#authentication)
- 在运行环境的机密配置中注入 `WP_API_USER`、`WP_APP_PASSWORD`、`WC_CONSUMER_KEY`、`WC_CONSUMER_SECRET`。交接给 AI 的任务说明只写变量名。命令和日志避免输出真实密钥，正式请求使用 HTTPS。

```bash
set -euo pipefail

SHOP='https://www.courtvoro.com'
MM="$SHOP/wp-json/media-manager/v1"
MEDIA="$SHOP/wp-json/wp/v2/media"
WC="$SHOP/wp-json/wc/v3"

wp_api() {
  curl --silent --show-error --fail-with-body \
    --user "$WP_API_USER:$WP_APP_PASSWORD" "$@"
}
wc_api() {
  curl --silent --show-error --fail-with-body \
    --user "$WC_CONSUMER_KEY:$WC_CONSUMER_SECRET" "$@"
}
```

### 开始写入前

用 `GET /wp-json/` 检查目标站点声明的路由和商品字段。写入定制开关、SEO 标题或 SEO 描述前，确认对应的 `personalization`、`product_seo_title` 或 `product_meta_description` 为 `true`。

```bash
curl --silent --show-error --fail "$SHOP/wp-json/" | jq '{
  media_manager: (.routes | has("/media-manager/v1/folders")),
    shared_media_batch_lookup: (
      .routes["/media-manager/v1/shared-media/lookup"].methods // [] | index("POST") != null
    ),
  products: (.routes | has("/wc/v3/products")),
  personalization: (
    .routes["/wc/v3/products"].endpoints // [] |
    any((.methods | index("POST")) and (.args | has("personalization_enabled")))
  ),
  product_seo_title: (
    .routes["/wc/v3/products"].endpoints // [] |
    any((.methods | index("POST")) and (.args | has("seo_title")))
  ),
  product_meta_description: (
    .routes["/wc/v3/products"].endpoints // [] |
    any((.methods | index("POST")) and (.args | has("meta_description")))
  )
}'
```

批量查图要求 `shared_media_batch_lookup` 为 `true`。如果为 `false`，先确认目标店已启用媒体管理插件 1.1.2 或更新版本。

2026-11-12，Product Personalization 1.0.0 已在正式 A 店启用，公开商品 API 已声明 `personalization_enabled`。正式 B／C 店目前未启用该插件。每次任务仍以目标店的接口预检结果为准。

`product_seo_title` 由 SEO Control 1.4.0 或更新版本提供。`product_meta_description` 从 1.2.0 起提供。预检为 `false` 时，先确认目标店已启用对应版本。

再用实际凭据读一次文件夹列表和商品分类，确认 `site_url` 对应预期店铺，且凭据可读。

```bash
wp_api "$MM/folders"
wc_api "$WC/products/categories?per_page=1"
```

## 2. 媒体文件夹和商品分类

媒体文件夹负责整理附件，商品分类负责店铺中的商品归类。两种 ID 分别查询。例如 A 店部署时 `ATLANTIC / Boston Celtics` 的媒体文件夹 ID 是 `78`，同名商品分类 ID 是 `17`。正式写入前以目标店当前查询结果为准。

| 方法 | 媒体管理路径 | 参数和结果 |
|---|---|---|
| `GET` | `/folders` | 返回 `site_id`、`site_url`、`folders`、`total`、`unfiled` 和 `can_manage`。目录项有 `id`、`name`、`parent`、`count`，其中 `count` 是直属附件数 |
| `POST` | `/folders` | JSON `{"name":"Boston Celtics","parent":52}`。省略 `parent` 或传 `0` 创建顶级目录。成功返回 `201` 和目录 `id` |
| `PATCH` 或 `PUT` | `/folders/{id}` | JSON `name` 和/或 `parent`。可重命名或更换父目录 |
| `DELETE` | `/folders/{id}` | 删除空目录。有子目录或附件时返回 `409`，回收站里的附件也计入 |
| `GET` | `/media` | 支持 `folder_id`、`product_id`、`search`、`page`、`per_page`。返回原生媒体数据和 `folder_id`，每页最多 100，默认 40 |
| `POST` | `/media/move` | JSON `{"attachment_ids":[501,502],"folder_id":78}`。一次 1–200 个不同附件 ID，返回 `moved`、`attachment_ids`、`folder_id` |
| `GET` | `/products` | 可用 `search` 找商品、用 `page` 翻页，每页 20，返回 `{id,name}` 数组。商品 SKU 和完整数据使用 WooCommerce 商品 API |

目录查询按父目录逐层匹配 `parent` 和 `name`。找到就复用，缺少才创建。同一个父目录下重名时重新读取列表，核对后复用。创建返回的 `id` 用于上传或创建子目录。

```bash
# 仅当目标子目录不存在时调用。77 是示例父文件夹 ID。
wp_api -X POST "$MM/folders" -H 'Content-Type: application/json' \
  --data '{"name":"Boston Celtics","parent":77}'
```

查询媒体时，`folder_id=0` 或省略表示全部，`-1` 表示未分类，正整数表示该目录及子目录。`product_id` 填父商品 ID，可查主图、相册和变体图片，包含共享图片。两个筛选同时传入时取交集。读取分页响应头 `X-WP-TotalPages` 或 `Link` 继续取页。

```bash
wp_api -G "$MM/media" --data-urlencode 'product_id=123' \
  --data-urlencode 'folder_id=0' --data-urlencode 'per_page=100' -i

wc_api -G "$WC/products/categories" \
  --data-urlencode 'search=Boston Celtics' --data-urlencode 'per_page=100'
```

从分类响应中按 `name` 和 `parent` 核对完整路径。只有在任务要求新建分类时，才调用 `POST /wp-json/wc/v3/products/categories`，传入分类 `name` 和分类 `parent`。 [WooCommerce 商品分类 API](https://woocommerce.github.io/woocommerce-rest-api-docs/#product-categories)

### 上传图片并直接归类

确认目录 ID 后，通过 WordPress 原生接口上传二进制文件，URL 参数用 `media_folder`。示例用 JPEG，其他格式请填写相符的 MIME 类型和文件扩展名。成功后保存响应的附件 `id`，商品接口用这个 ID 绑定图片。 [WordPress 媒体 API](https://developer.wordpress.org/rest-api/reference/media/)

```bash
FOLDER_ID=78 # 以当前店铺查询结果为准
IMAGE_ID=$(
  wp_api -X POST "$MEDIA?media_folder=$FOLDER_ID" \
    -H 'Content-Disposition: attachment; filename="jersey-front.jpg"' \
    -H 'Content-Type: image/jpeg' --data-binary '@jersey-front.jpg' |
    jq -er '.id | select(type == "number" and . > 0)'
)
wp_api "$MEDIA/$IMAGE_ID?context=edit" | jq '{id, media_folder, source_url}'
```

后续图片按同样方式上传。`media_folder` 在原生媒体响应的 `context=edit` 下可读，媒体插件的列表返回 `folder_id`。需要设置图片替代文字时，可更新原生附件的 `alt_text`。共用图片的附件信息会影响所有引用该附件的商品。

### 商品上传前按 SHA-256 查图

批量上传商品时，先计算所有主图、相册图和变体图的**原始文件** SHA-256。按目标店去重后，每 200 个哈希发一次只读请求 `POST /wp-json/media-manager/v1/shared-media/lookup`，JSON 字段为 `sha256s`。服务端按首次出现的顺序返回去重后的 `results`。调用者需要媒体上传权限，以及匹配附件的编辑权限。单张排查仍可使用原来的 GET 接口。

| 查询结果 | 导入动作 |
|---|---|
| `exists: true` | 复用 `attachment.id`。可核对其 `filename`、`source_url`、`alt_text` 和 `folder_id`。 |
| `exists: false` 且 `shared_original_exists: true` | 用 JSON 提交 `sha256` 和本店图片信息，给目标店登记附件。无需再次上传文件。 |
| `exists: false` 且 `shared_original_exists: false` 或 `null` | 用 multipart 上传文件。服务器仍会按原图字节去重。网络管理员可查看共享原图状态，其他账号收到 `null`。 |

有效的查图请求返回 HTTP 200。图片未命中时，`attachment` 为 `null`。如果某一项有 `error`，先处理该项的权限或存储错误。普通媒体库上传的旧图没有此接口的哈希记录，已知本店附件 ID 时可直接用于商品。

将计算好的 SHA-256 写入 `image-hashes.txt`，每行一个。下面的命令按 200 个一组发请求，并将结果保存为 JSON Lines，供整个商品批次复用。

```bash
# 复用本手册开头的 MM 和 wp_api。
BATCHES=$(jq -Rnc '
  [inputs | select(length > 0)] | unique as $hashes |
  range(0; ($hashes | length); 200) as $i |
  {sha256s: $hashes[$i:$i + 200]}
' image-hashes.txt)

while IFS= read -r batch; do
  [[ -n "$batch" ]] || continue
  wp_api -H 'Content-Type: application/json' --data-binary "$batch" \
    "$MM/shared-media/lookup" | jq -c '.results[]'
done <<<"$BATCHES" > image-lookup.jsonl
```

| 登记字段 | 用法 |
|---|---|
| `filename` | 必填。本店公开文件名，例如 `0001x.jpg`。名称使用小写字母、数字、短横线或下划线，以字母或数字开头，扩展名用 `.jpg`、`.jpeg`、`.png` 或 `.webp`。 |
| `alt_text` | 可选。描述图中实际内容，例如「香水 50 ml 瓶身正面」。 |
| `media_folder` | 可选。填目标店文件夹 ID，`0` 或省略表示未分类。 |
| `file` / `sha256` | 二选一。首次用 multipart 传文件；仅用哈希登记时发 JSON，并使用网络管理员凭据。 |

```bash
# 复用本手册开头的 SHOP、MM、MEDIA 和 wp_api。
IMAGE_FILE='./0001.jpg'
PUBLIC_FILENAME='0001x.jpg'
ALT_TEXT='香水 50 ml 瓶身正面'
FOLDER_ID=78 # 以当前店铺查询结果为准
SHARED_MEDIA="$MM/shared-media"
SHA256=$(shasum -a 256 < "$IMAGE_FILE" | awk '{print $1}')
LOOKUP=$(jq -ces --arg sha256 "$SHA256" '
  map(select(.sha256 == $sha256)) | first |
  if . == null then error("缺少该图片的批量查询结果")
  elif .error then error(.error.message)
  else . end
' image-lookup.jsonl)

if jq -e '.exists == true' <<<"$LOOKUP" >/dev/null; then
  IMAGE=$(jq -ce '.attachment' <<<"$LOOKUP")
elif jq -e '.shared_original_exists == true' <<<"$LOOKUP" >/dev/null; then
  IMAGE=$(
    jq -n --arg sha256 "$SHA256" --arg filename "$PUBLIC_FILENAME" \
      --arg alt_text "$ALT_TEXT" --argjson media_folder "$FOLDER_ID" \
      '{sha256: $sha256, filename: $filename, alt_text: $alt_text, media_folder: $media_folder}' |
      wp_api -H 'Content-Type: application/json' --data-binary @- "$SHARED_MEDIA"
  )
else
  IMAGE=$(
    wp_api --form "file=@${IMAGE_FILE}" --form-string "filename=$PUBLIC_FILENAME" \
      --form-string "alt_text=$ALT_TEXT" --form-string "media_folder=$FOLDER_ID" "$SHARED_MEDIA"
  )
fi

IMAGE_ID=$(jq -er '.id | select(type == "number" and . > 0)' <<<"$IMAGE")
jq '{id, filename, alt_text, folder_id, source_url}' <<<"$IMAGE"
```

首次登记返回 201。同店同哈希、同文件名重试返回 200 和原附件 ID，保留已登记的替代文字和文件夹。已有附件应继续使用查询返回的文件名和 URL。同店试图用不同文件名再次登记会返回 409。修改已有附件的替代文字或文件夹时，调用 WordPress 原生媒体接口。

```bash
jq -n --arg alt_text "$ALT_TEXT" --argjson media_folder "$FOLDER_ID" \
  '{alt_text: $alt_text, media_folder: $media_folder}' |
  wp_api -X PATCH -H 'Content-Type: application/json' --data-binary @- "$MEDIA/$IMAGE_ID"
```

每张图记录「目标店 + SHA-256 → 附件 ID」，再用于该店商品的主图、相册或变体。其他店的附件 ID 要重新查询。 [共享图片接口](../plugin/media-manager-plugin/README.md#跨店复用商品图)

### 整理已有图片

用 `POST /media-manager/v1/media/move` 移动附件。`folder_id=0` 表示移回未分类。每个附件最多归到一个文件夹，同一附件可被多个商品引用。移动保留原附件 ID、URL 和商品引用。

```bash
wp_api -X POST "$MM/media/move" -H 'Content-Type: application/json' \
  --data '{"attachment_ids":[501,502],"folder_id":78}'
```

单张图片也可调用 `POST /wp-json/wp/v2/media/{id}`，传 `{"media_folder":78}`。整理共用图前，先确认整个附件的目标文件夹。

## 3. 创建、更新和定制商品

商品上传及更新使用 WooCommerce REST API。商品标题写 `name`，长描述写 `description`，副标题或卖点摘要写 `short_description`。`regular_price` 和 `sale_price` 使用目标店币种的十进制字符串。商品主图在 `images` 的第一项，其余项是相册。传已上传的附件 `id` 即可复用。 [WooCommerce 商品 API](https://woocommerce.github.io/woocommerce-rest-api-docs/#products)

先用目标店的现行 SKU 或已有商品 ID 查重。仅在确认无匹配时创建。如果已存在，核对返回的 `sku`、`id` 和商品类型，再更新该 ID。以下以 CourtVoro 为例，其旧 SKU 通过 `originId` 对照到新 SKU。其他店铺按该店的编号规则填写 `sku`。

```bash
SKU='CV-P0006979'
wc_api -G "$WC/products" --data-urlencode "sku=$SKU"
```

### CourtVoro 的 SKU 和 originId

| 字段 | 用法 |
|---|---|
| `sku` | CourtVoro 自行生成的货号。商品用 `CV-P` 加自身 WooCommerce ID，变体用 `CV-V` 加自身变体 ID，数字左侧补零至至少 7 位。例如商品 ID `6979` 对应 `CV-P0006979`，变体 ID `6981` 对应 `CV-V0006981`。 |
| `meta_data[].key = "originId"` | 该条商品或变体原有的来源 SKU。按纯文本存入同项的 `value`，保留大小写和前导零。父商品、变体各保存自己的来源编号。 |

已经有旧 SKU 时，用迁移对照表或上传台账将 `originId` 对应到 WooCommerce ID 和当前 SKU。`GET /products?sku=…` 根据当前 `sku` 查找。原生 API 没有 `originId` 查询参数，也不会按该字段查重。上传端应按目标店维护 `originId` 与商品、变体 ID 和当前 SKU 的映射，后续用同一 ID 更新。创建超时且还没有 ID 时，可读取同店近期草稿或该父商品的变体列表，按响应中的 `meta_data` 核对来源编号，再决定是否重试。

用 WooCommerce 管理 API 创建或更新 `originId` 时，在请求正文的 `meta_data` 数组加入对应项。更新时省略该项会保留原值。要清空来源编号可写入 `"value": ""`，元数据键仍保留。示例先分别写入父商品和变体，再读回各自的 `originId`。

```bash
wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' \
  --data '{"meta_data":[{"key":"originId","value":"supplier-001"}]}'

wc_api -X PUT "$WC/products/$PRODUCT_ID/variations/$VARIATION_ID" \
  -H 'Content-Type: application/json' \
  --data '{"meta_data":[{"key":"originId","value":"supplier-001-M"}]}'

wc_api "$WC/products/$PRODUCT_ID" |
  jq '{id,sku,originId:([.meta_data[]|select(.key=="originId")|.value][0] // null)}'

wc_api "$WC/products/$PRODUCT_ID/variations/$VARIATION_ID" |
  jq '{id,sku,originId:([.meta_data[]|select(.key=="originId")|.value][0] // null)}'
```

### 创建简单商品

以下示例在 CourtVoro 用已查到的分类 ID 和已上传的附件 ID 创建一件支持定制的简单商品草稿。使用前完成定制字段预检。普通商品创建时可省略 `personalization_enabled`。先创建并读回 WordPress 分配的 ID，再写入由该 ID 生成的 SKU。示例价格以目标店币种计。

```bash
CATEGORY_ID=17 # 以当前店铺查询结果为准
ORIGIN_ID='supplier-001'
PRODUCT_JSON=$(jq -n --arg origin "$ORIGIN_ID" --argjson cat "$CATEGORY_ID" --argjson img "$IMAGE_ID" '{
  name: "Boston Celtics Custom Jersey",
  meta_data: [{key: "originId", value: $origin}],
  type: "simple",
  status: "draft",
  regular_price: "49.00",
  description: "<p>Product details based on the source data.</p>",
  short_description: "Custom text jersey",
  categories: [{id: $cat}],
  images: [{id: $img}],
  personalization_enabled: true
}')
PRODUCT_ID=$(wc_api -X POST "$WC/products" -H 'Content-Type: application/json' \
  --data "$PRODUCT_JSON" | jq -er '.id | select(type == "number" and . > 0)')
SKU=$(printf 'CV-P%07d' "$PRODUCT_ID")
jq -n --arg sku "$SKU" '{sku:$sku}' |
  wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' --data-binary @-
```

### 修改商品

向 `PUT /wp-json/wc/v3/products/{id}` 只发送要修改的字段。传 `personalization_enabled: true` 开启，传 `false` 关闭。已有商品省略字段时保留当前设置，新商品默认关闭。更新 `images`、`categories` 或 `attributes` 前先读取现值，按所需的完整列表提交，避免遗漏要保留的项。

```bash
PRODUCT_ID=123 # 替换为查询到的父商品 ID
wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' \
  --data '{"personalization_enabled":true}'

wc_api "$WC/products/$PRODUCT_ID" |
  jq '{id, sku, status, personalization_enabled, categories, images}'
```

### 商品 SEO 标题

后台进入 **商品 → 编辑商品 → SEO → SEO title**。API 在父商品 JSON 对象的顶层接收 `seo_title`。商品名称仍通过 `name` 维护。手工标题用于商品页的 HTML `<title>`，CourtVoro 也将其用于分享标题。

| 请求内容 | 行为 |
|---|---|
| `"seo_title": "Boston Celtics Custom Jersey \| CourtVoro"` | 保存手工标题，清理 HTML 和首尾空格。 |
| 省略 `seo_title` | 创建时沿用店铺默认标题，更新时保留原值。 |
| `"seo_title": ""` | 清空手工标题，恢复店铺默认标题。 |

常规商品的标题字段可以留空，让前台使用商品名称。SEO Control 1.4.2 起，手工标题和默认标题都先检查是否已经包含当前站点名称，比较时忽略大小写。已有站名则原样输出，其他标题仅在拼接 ` | 站点名称` 后不超过 70 字符时附加后缀。旧版 CourtVoro 手工标题会自动读入后台和 API。商品 API 的 `seo_title` 返回手工保存值，空字符串表示使用默认标题。`null`、数组或其他非字符串值会收到 `400`。

```bash
# 修改指定父商品的 SEO 标题
wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' \
  --data '{"seo_title":"Boston Celtics Custom Jersey | CourtVoro"}' |
  jq '{id, name, seo_title}'

# 清空标题并恢复自动标题
wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' \
  --data '{"seo_title":""}'

# 读回
wc_api "$WC/products/$PRODUCT_ID" | jq '{id, name, seo_title, meta_description}'
```

创建商品时，可在 `POST /wp-json/wc/v3/products` 中与 `name` 一起提交 `seo_title`。同一个创建、更新或批量请求也可以提交 `meta_description`。

### 商品 SEO 描述

在父商品对象的顶层提交 `meta_description`，值为纯文字字符串。后台入口为 **商品 → 编辑商品 → SEO → Meta description**。该面板与 API 读写同一字段，长描述和短描述仍各自维护。

| 请求内容 | 行为 |
|---|---|
| `"meta_description": "…"` | 保存手工描述，清理 HTML 和首尾空格。 |
| 省略 `meta_description` | 创建时使用店铺默认行为，更新时保留已有值。 |
| `"meta_description": ""` | 清空手工描述，恢复店铺默认行为。 |

请求中使用字符串，传 `null`、数组或其他非字符串值会收到 `400`。商品 `GET` 和写入响应返回已保存的手工描述，空字符串表示使用店铺默认行为。CourtVoro 主题默认生成商品摘要，使用 Yoast SEO 等 SEO 插件的店铺在相应插件里维护公开描述。批量导入后，抽查发布商品的 HTML `meta description`。

```bash
wc_api -X POST "$WC/products" -H 'Content-Type: application/json' \
  --data '{"name":"Boston Celtics Custom Jersey","type":"simple","status":"draft","meta_description":"Personalize this Boston Celtics jersey with your own name and number."}' |
  jq '{id, status, meta_description}'

wc_api -X PUT "$WC/products/$PRODUCT_ID" -H 'Content-Type: application/json' \
  --data '{"meta_description":"Boston Celtics jersey with custom name and number options."}' |
  jq '{id, meta_description}'

wc_api "$WC/products/$PRODUCT_ID" | jq '{id, meta_description}'
```

### 可变商品与批量操作

先用 `POST /products` 创建 `type: "variable"` 的父商品，设置父商品的分类、相册和定制开关，并声明变体选项。例如在父商品对象中加入：

```json
{
  "type": "variable",
  "personalization_enabled": true,
  "attributes": [
    {"name": "Size", "visible": true, "variation": true, "options": ["S", "M", "L"]}
  ]
}
```

再用 `POST /wp-json/wc/v3/products/{parent_id}/variations` 建立各选项组合。每个变体可有自己的 SKU、价格、库存和 `image`。下面的附件 ID 要替换为该店实际值。修改变体使用同路径加 `/{variation_id}` 并改用 `PUT`。定制开关只设在父商品，各变体继承。 [WooCommerce 商品变体 API](https://woocommerce.github.io/woocommerce-rest-api-docs/#product-variations)

```json
{
  "meta_data": [{"key": "originId", "value": "supplier-001-M"}],
  "regular_price": "49.00",
  "attributes": [{"name": "Size", "option": "M"}],
  "image": {"id": 501}
}
```

CourtVoro 变体创建成功后，从响应读取变体自身的 `id`。例如 `VARIATION_ID=6981` 时，`printf 'CV-V%07d' "$VARIATION_ID"` 生成 `CV-V0006981`，再向 `PUT /products/{parent_id}/variations/{variation_id}` 写入该 `sku`。父商品保持草稿，直到所需变体及编号都已保存并读回。

商品批量接口为 `POST /wp-json/wc/v3/products/batch`，`create` 与 `update` 中的各个商品都可带顶层 `personalization_enabled`、`seo_title` 和 `meta_description`。变体的批量接口为 `POST /wp-json/wc/v3/products/{parent_id}/variations/batch`，SEO 标题和描述统一写在父商品。两种批量接口都支持在各条记录的 `meta_data` 中填写自己的 `originId`。批量响应要逐项检查 `id` 和 `error`，记录失败项后单独处理。变体更新前在父商品的变体列表按 SKU 或选项组合定位现有变体。

```json
{
  "update": [
    {"id": 123, "meta_data": [{"key": "originId", "value": "supplier-001"}], "seo_title": "Boston Celtics Custom Jersey | CourtVoro", "meta_description": "Boston Celtics jersey with custom name and number options."},
    {"id": 124, "seo_title": ""}
  ]
}
```

## 4. 定制文字从加购到订单

商品的 `personalization_enabled` 是布尔开关。顾客填写的值是购物车字段 `personalization_text`。开启后必填，允许单行文字或数字，去除首尾空白后最多 60 字符，禁止控制字符和 `<`、`>`。号码必须以字符串提交，例如 `"007"`。同款同变体填写不同内容会分为独立购物车行。

自定义前端先请求 `GET /wp-json/wc/store/v1/cart`，从响应头读取 `Cart-Token`，再用同店的 `POST /wp-json/wc/store/v1/cart/add-item`，附 `Cart-Token` 请求头和 JSON 请求体。普通商品填商品 ID，可变商品可填选中的变体 ID。购物车响应在 `items[].item_data` 中带定制内容。此流程适用于加购测试或自定义前端。 [WooCommerce Store API 购物车](https://developer.woocommerce.com/docs/apis/store-api/resources-endpoints/cart/)

```json
{"id": 123, "quantity": 1, "personalization_text": "007"}
```

订单落单后，使用该店的 WooCommerce 凭据读取 `GET /wp-json/wc/v3/orders/{order_id}`。在 `line_items[].meta_data` 查找 `key` 等于 `product_personalization` 的项，取 `value`。

## 5. 给执行 AI 的任务模板

```text
目标店铺域名：<一个店铺的完整域名>
商品来源：<目录、文件或清单>
来源编号：<每个商品和变体的旧 SKU/source SKU，对应 originId>
目标商品分类路径：<父分类 / 子分类>
目标媒体文件夹路径：<父文件夹 / 子文件夹>
商品图片：<原图路径、目标公开文件名、替代文字；每张图先按 SHA-256 查询目标店>
执行范围：<创建草稿、更新指定 SKU 或整理已有图片>
价格币种和换算规则：<明确填写>
需要定制的 SKU：<清单>
商品 SEO 标题和描述：<按 SKU 提供手工标题和描述，或说明哪些字段需清空>
发布范围：<草稿，或明确获准发布的 SKU>
凭据：从执行环境读取本手册第 1 节列出的变量
```

1. 先检查目标店路由、认证及分类／文件夹路径，确认各类 ID 的来源。
2. 先按目标店批量查询 SHA-256，每次最多 200 个。取得目标店附件 ID 后再绑定商品。记录 SKU 与商品 ID、目标店和图片哈希与附件 ID 的映射。遇到创建超时，先查询是否已写入，再决定是否重试。
3. 先完成一件并读回验证，确认图片顺序、分类、价格、变体、定制字段、SKU、`originId` 以及 `seo_title` 与 `meta_description` 后，再分批执行。新建商品先用 `draft`，已有商品更新时按任务保留其状态。
4. 批次报告列出目标店、SKU、商品及变体 ID、附件 ID、成功与失败数和待处理项。`400` 检查字段及请求体，`401` 检查凭据，`403` 检查账号权限，`404` 检查目标店、路由和 ID，文件夹 `409` 检查重名或非空目录。记录响应的 `code` 和 `message`，凭据留在执行环境。

插件实现与独立说明可查阅 [媒体管理插件](../plugin/media-manager-plugin/README.md)、[商品定制插件](../plugin/product-personalization-plugin/README.md) 和 [SEO Control](../plugin/seo-control/README.md)。
