# Campaign Manager REST API 调用指南

Campaign Manager 2.1.0 起，每个子站提供活动管理接口。把目标子站的站点地址放在 `/wp-json/campaign-manager/v1` 前面。若子站使用子目录，保留该目录。活动、媒体、商品和分类 ID 都以当前子站为准。响应里的 `site_id` 可用于核对目标店铺。

## 鉴权

在目标子站为自动化账号分配所需权限，在 WordPress **用户 → 个人资料 → 应用程序密码**生成凭据。通过 HTTPS 使用 HTTP Basic Auth，用户名填写 WordPress 用户名，密码填写刚生成的应用程序密码。浏览器内的 WordPress 集成也可以用登录 Cookie 和 `X-WP-Nonce`。

- 查询列表、创建草稿需要目标子站的 `edit_pages`。
- 读取详情、修改和暂停需要能编辑该活动。列表也只返回该账号能编辑的活动。
- 发布还需要目标子站的 `publish_pages`。有所有站点活动编辑权限的自动化场景，可按店铺为账号授权。
- 如果项目启用了后台 IP 白名单，调用端出口 IP 还需在白名单内。被拦截时返回 `403 mutisite_admin_ip_forbidden`。

下列示例适用于 Bash 或 Zsh。调用时 `curl` 会提示输入应用程序密码。

```bash
SITE='https://shop.example.com'
WP_USER='campaign-service'
API="$SITE/wp-json/campaign-manager/v1"
```

## 端点

| 方法 | 路径 | 用途 |
| --- | --- | --- |
| GET | `/campaigns` | 分页查询，可按 `slug` 或 `post_status` 筛选 |
| GET | `/campaigns/{id}` | 查询详情，含落地页 HTML 和 CSS |
| POST | `/campaigns` | 创建草稿，返回 `201` 和详情地址 `Location` |
| PATCH | `/campaigns/{id}` | 更新传入字段。传入 `status` 可暂停或恢复 |
| POST | `/campaigns/{id}/publish` | 发布活动，检查公开标题和排期 |

### 1. 查询活动

```bash
curl --fail-with-body --user "$WP_USER" \
  "$API/campaigns?post_status=draft&page=1&per_page=20"
```

列表按 ID 递减排序，返回 `items`、`page`、`per_page` 和 `has_more`。当 `has_more` 为 `true`，继续读取下一页。每页默认 20 条，上限 100 条。可用的 `post_status` 为 `draft`、`pending`、`publish`、`future` 和 `private`。按 slug 查找可传 `?slug=holiday-jerseys-2027`。用列表返回的 `id` 请求详情。

```bash
ID=123
curl --fail-with-body --user "$WP_USER" "$API/campaigns/$ID"
```

### 2. 创建草稿

```bash
curl --fail-with-body --user "$WP_USER" \
  --json @- "$API/campaigns" <<'JSON'
{
  "title": "Holiday Jerseys",
  "slug": "holiday-jerseys-2027",
  "summary": "Explore our holiday jersey collection.",
  "schedule": {
    "mode": "fixed",
    "start": "2027-12-01 00:00",
    "end": "2027-12-31 23:59"
  },
  "html": "<section><h1>Holiday Jerseys</h1><p>Find your next jersey.</p></section>",
  "page_behavior": "notice",
  "indexable": false
}
JSON
```

记录返回的 `id`。建议自动化为每场活动指定一个稳定的 slug。遇到超时或 `409 campaign_slug_conflict` 时，先用 slug 查询，确认查到的是同一活动，再对该 ID 发 `PATCH`。

### 3. 修改、发布、暂停和恢复

把 `ID` 换成创建响应里的活动 ID。下例只修改摘要和优先级。

```bash
ID=123
curl --fail-with-body --user "$WP_USER" --request PATCH \
  --json '{"summary":"Shop the holiday collection.","priority":20}' \
  "$API/campaigns/$ID"

curl --fail-with-body --user "$WP_USER" --request POST \
  "$API/campaigns/$ID/publish"

curl --fail-with-body --user "$WP_USER" --request PATCH \
  --json '{"status":"paused"}' "$API/campaigns/$ID"

curl --fail-with-body --user "$WP_USER" --request PATCH \
  --json '{"status":"enabled"}' "$API/campaigns/$ID"
```

发布请求使用空请求体，字段修改通过 `PATCH` 提交。`post_status` 是 WordPress 草稿或发布状态。`status` 是活动的启用或暂停状态。发布后，活动首页展示仍按排期生效。暂停保留发布状态和排期，恢复后按原排期判断是否进行中。重复发布会保留已有的发布时间。

## 请求字段

创建和更新使用 `Content-Type: application/json`。除创建必填的 `title` 外，其余字段均可省略。更新时，省略的字段沿用原值。要更改排期，提交完整的 `schedule`。响应含额外的只读字段，请按下表构造写入请求。

| 字段 | 格式和用途 |
| --- | --- |
| `title`、`internal_title` | 字符串。分别为公开标题和后台名称。创建时省略后台名称，或更新时传空字符串，使用公开标题。 |
| `slug` | 活动网址段。同一子站内唯一。创建时省略则从后台名称生成。 |
| `summary`、`badge`、`offer_note` | 字符串。分别为摘要、标签和优惠文案。实际折扣与运费由 WooCommerce 优惠配置决定。 |
| `status`、`priority` | 状态为 `enabled` 或 `paused`，默认 `enabled`。优先级为 −1000 至 1000 的整数，默认 0。 |
| `schedule` | 包含 `mode`、`start`、`end`。固定排期用 `fixed` 和 `YYYY-MM-DD HH:MM`。每年重复用 `annual` 和 `MM-DD HH:MM`，例如 `"start":"12-20 00:00","end":"01-05 23:59"`。 |
| `image_id`、`mobile_id` | 目标子站媒体库的图片 ID，分别用于桌面和移动端。传 `0` 清空。 |
| `product_ids`、`category_id` | 最多 8 个已发布商品 ID 的数组，以及目标子站的商品分类 ID。指定商品优先。传 `[]` 或 `0` 清空对应设置。 |
| `cta_label`、`cta_url` | CTA 按钮文字和链接。链接支持 HTTP(S)、站内相对路径和页内锚点。传空字符串恢复按落地页或商品分类推导链接。 |
| `html`、`page_css` | 落地页正文和局部 CSS。沿用插件的 HTML 和 CSS 清洗规则。传空字符串清空。 |
| `page_behavior`、`indexable` | `redirect_shop` 为默认，非活动期跳转商店。`notice` 显示状态提示。`evergreen` 保持落地页常驻。`indexable` 为布尔值，默认 `false`。 |

排期按响应的 `schedule.timezone` 解释。新活动使用子站 Campaign Settings 的时区，未配置时使用 WordPress 站点时区。已有活动使用已保存的时区。固定排期结束时间填 `23:59` 时，沿用后台的当日末尾规则。响应中的 `starts_at` 和 `ends_at` 以带时区偏移的 ISO 8601 格式返回当前或下一次活动窗口。没有有效窗口时为 `null`。`is_active` 表示该活动当前是否满足已发布、已启用和排期条件。`landing_url` 在发布后返回落地页地址。

### 错误处理

| HTTP 状态 | 处理方式 |
| --- | --- |
| 400 | 检查 JSON、字段类型、子站内的素材 ID 和排期。字段校验失败时查看错误响应中的 `message` 和 `data`。 |
| 401 | 检查 WordPress 用户名、应用程序密码及请求是否带上 Authorization。 |
| 403 | 核对目标子站权限和后台 IP 白名单。 |
| 404 | 核对当前子站和活动 ID。没有该活动编辑权限时，详情也返回 404。 |
| 409 | slug 已被占用或保留。按 slug 查询已有活动，或为新活动选择另一个 slug。 |
| 500 | 保存出错。按 ID 或 slug 查询当前记录，确认其状态后再重试。 |
| 503 | 该子站有其他 API 写入正在执行。稍后重试。 |
