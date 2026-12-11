# Campaign Manager 2.1.0 使用与主题开发指南

`Campaign Manager` 是面向 WordPress Multisite 的 **Network 级活动数据中枢、全年排期调度器与内置 HTML 活动落地页插件**。

- **职责边界**：插件只负责排期计算、语义化活动数据、缓存过期联动、安全 HTML 落地页与多站模板分发；**不绑定任何特定主题布局**，各主题按需调用只读 Data API 自行渲染。
- **兼容性**：原生支持多主题并发使用，同时完整保留 v1.x 展示接口与旧数据兼容（`courtvoro`、`hoopgrid`、`storefront` 零改动继续工作）。
- **外部自动化**：使用各子站的 REST API 查询、创建草稿、更新、发布和暂停活动。见 [Campaign Manager REST API 调用指南](REST-API.md)。

---

## 第一部分：运营与后台使用指南

### 1. 安装与初始化
1. 在 **网络后台 → 插件** 上传并网络启用 `campaign-manager-2.1.0.zip`（要求 WordPress 6.8+、PHP 8.1+）。
2. **各站时区**：进入各子站 **Campaigns → Settings** 设置该店铺的营业时区（留空则沿用 WordPress 站点时区；修改只影响新活动，已排期活动保持原时区）。
3. **运营参考时区（可选）**：超级管理员可在 **网络后台 → 站点 → Campaigns → Network Settings** 设置运营参考时区（如 `Asia/Shanghai`），各子站编辑活动时会自动对照显示换算时间。
4. **多站伪静态路由**：子站首次加载 `2.0.0` 时会自动刷新一次固定链接规则，无需手工逐站保存固定链接。

### 2. 配置单条活动（Campaigns → Add campaign）

编辑页分为 4 个核心分区，全部围绕语义化数据设计：

1. **1. Campaign Basics（基础信息）**
   - **Public title**（必填）：对外展示的活动主标题（顶部原生标题框留空时自动复用）。
   - **Badge / Eyebrow**（选填）：短眉标/角标，如 `BLACK FRIDAY`、`PLAYOFFS`、`LIMITED DROP`。
   - **Short summary**（选填）：1–2 句短导语，供首页 Hero 或活动卡片使用。
   - **Offer highlight**（选填）：优惠权益摘要，如 `20% Off · Free Shipping Over $99`。
   - **Main banner image**（选填）：主视觉横图（同时用作落地页 Open Graph 分享图）；仅在移动端需要完全不同构图时，再展开底部 **Advanced options** 上传 Mobile 图。
2. **2. Schedule & Status（排期与状态）**
   - **One-time (exact dates)**：选择精确起止年月日（适合黑五、季后赛、总决赛、春节等浮动节日）。开始时间默认 `00:00`，结束时间默认 `23:59`，无需每次手填具体分钟。
   - **Repeat every year (month & day)**：按每年固定月日循环生效（支持跨年，如 `12-20 00:00` → `01-05 23:59`；2 月 29 日自动跳过非闰年）。
   - **Status**：`Enabled`（按排期自动上下线）或 `Paused`（立即撤下，首页自动回退至次优先级活动或品牌默认页）。
   - **Landing URL slug**（选填）：自定义落地页路径段（如 `black-friday-2026`，对应 `/campaign/black-friday-2026/`），留空由标题自动生成。
   - **优先级与冲突提醒**：可在底部 **Advanced options** 设置 `Priority`（`-1000`～`1000`，默认 `0`）；时间重叠时按「优先级高 → 开始时间晚 → ID 大」胜出，编辑页会直接列出重叠活动提示。
3. **3. Built-in HTML Landing Page & CTA（内置活动落地页与按钮）**
   - **Landing page HTML**：在带语法高亮、行号和自动换行的编辑器中编辑专题 HTML。点击 **Format HTML** 展开段落和区块缩进，保存活动后用 **Preview saved page** 查看页面。支持安全 HTML5 标签与 WooCommerce 短代码（如 `[products limit="8" columns="4"]`），保存时会过滤不安全的标签和属性。
   - **Scoped CSS**（折叠选填）：填写活动页局部样式，插件自动过滤 `@import` / 危险表达式并将全部选择器限定在 `.mshop-campaign-page` 作用域内，不会污染主题页眉、导航和页脚。
   - **When campaign is inactive（非活动期落地页策略）**：
     - `Redirect visitors to Shop`（默认）：非活动期访问自动 302 跳转至 `/shop/`（或首页）；
     - `Show upcoming/ended status notice`：展示友好的“活动即将开始/已结束”提示页并强制 `noindex`；
     - `Keep HTML page accessible year-round (evergreen)`：全年常驻展示（适合每年复用的 `/campaign/black-friday/`）。
   - **Search engine indexing**：默认关闭（短期促销页不进 XML Sitemap 且输出 `noindex`）；仅常青专题页建议勾选开启索引。落地页自动复用活动的标题、摘要和主图生成 `<title>`、`meta description`、OG 与 Twitter Card。
   - **CTA 按钮自动推导**：`Custom CTA destination URL` 留空时按以下顺序自动推导：
     1. 填了 `Landing page HTML` → 自动指向 `/campaign/{slug}/`；
     2. 未填 HTML 但选了商品分类 → 自动指向该分类页；
     3. 手动填写了 URL → 以手动填写为准。
4. **4. Featured Products（活动选品，WooCommerce 站点可用）**
   - **Product category**：选择一个商品分类；
   - **Specific products**：通过内置 **AJAX 搜索框**按标题或 ID 点选最多 8 件商品（优先级高于分类）。

### 3. 落地页路由与安全预览
- **专属落地页**：`https://你的域名/campaign/{slug}/`
- **统一活动入口**：`https://你的域名/campaign/`（自动 302 跳转到当前正在进行的主活动落地页，无活动时回退至 `/shop/` 或首页，适合放在菜单或社媒 Bio）。
- **预览草稿与未开始活动**：在 HTML 编辑器旁点击 **Preview saved page**，也可在编辑页底部使用 **Preview on homepage**。活动列表的行操作也提供两个预览入口。预览需要编辑权限与有效 nonce，响应强制 `no-cache` 与 `X-Robots-Tag: noindex, nofollow`。

### 4. 全年 12 个月时间轴与 JSON 批量导入导出
进入 **Campaigns → Timeline & Import**：
- **12 个月排期时间轴**：按年切换查看 1–12 月所有活动色块（绿色=进行中、蓝色=待开始、灰色=已结束、橙色=已暂停、虚线灰=草稿），一目了然排查空档期与重叠。
- **批量导入（创建草稿）**：一次性粘贴 JSON 数组即可批量建好全年活动草稿，随后逐条补图发布：

```json
[
  {
    "slug": "black-friday-2026",
    "title": "Black Friday Jersey Event",
    "badge": "BLACK FRIDAY",
    "summary": "Up to 25% off team editions, classics, and custom jerseys.",
    "offer_note": "Auto-applied at checkout",
    "schedule_mode": "fixed",
    "start_date": "2026-11-24",
    "start_time": "00:00",
    "end_date": "2026-12-01",
    "end_time": "23:59",
    "priority": 10,
    "cta_label": "Explore Black Friday Deals",
    "cta_url": "",
    "category_slug": "los-angeles-lakers",
    "page_behavior": "redirect_shop",
    "indexable": false,
    "html": "<section class=\"bf-hero\"><h1>Black Friday Event</h1><p>Limited-time seasonal savings.</p></section>",
    "page_css": ".bf-hero { padding: 3rem 1.5rem; background: #111; color: #fff; border-radius: 12px; }"
  }
]
```

### 5. Network 多站总览与年度模板一键分发
超级管理员进入 **网络后台 → 站点 → Campaigns**：
- **Overview**：集中查看所有子站当前主活动、下一场开始时间、活动/HTML 落地页数量及主题接入方式。
- **Annual Templates (Push to Sites)**：可一键载入 9 场电商/篮球年度预设模板（或自定义编辑 JSON 模板库），勾选目标子站一键推送为**各站草稿**——各子站只需替换自己的品牌主图与选品即可上线，互不覆盖。

---

## 第二部分：主题开发集成指南（Data-First API）

新主题接入遵循「**声明支持 → 按需取数 → 自行渲染**」三步，全程无需引入插件 CSS 或受限于固定版式。

### 1. 第一步：在主题 `functions.php` 声明支持与缓存作用域

```php
add_action( 'after_setup_theme', static function (): void {
    add_theme_support( 'mutisite-campaign', [
        // 'home'     = 仅首页使用活动数据（仅对首页与落地页设置缓存到期边界，推荐）
        // 'sitewide' = 全站头部公告条/侧边栏也使用活动数据（对全站可缓存页面设置到期边界）
        'scope' => 'home',
        // 可选：仅用于后台诊断与网络总览显示，提醒运营该主题会消费哪些模块
        'slots' => [ 'hero', 'products', 'notice' ],
    ] );
} );
```

> **缓存机制说明**：插件会根据声明的 `scope` 自动向 Nginx / Page Cache 下发 `X-Accel-Expires` 与 `Cache-Control: s-maxage`，在活动开始或结束那一秒精准失效，无需主题自行处理缓存过期。

### 2. 第二步：公共 Data API 速查

所有函数均在插件启用时定义，主题调用前请用 `function_exists()` 做防御判断（停用插件时优雅回退至品牌默认内容）。

| 函数签名 | 返回值 | 说明 |
| --- | --- | --- |
| `mutisite_campaign_current(): ?array` | 单个已水合活动数组或 `null` | **最常用**。任意非交易页可用，返回当前优先级最高的主活动（预览态自动返回被预览草稿） |
| `mutisite_campaigns_active(): array` | 活动数组列表（按优先级降序） | 返回当前时段内**全部**进行中的活动，适合轮播或多推广卡位 |
| `mutisite_campaign_upcoming(): ?array` | 单个已水合活动数组或 `null` | 返回下一场即将开始的活动，适合做“敬请期待 / 倒计时预告” |
| `mutisite_campaign_get( int\|string $id_or_slug ): ?array` | 单个已水合活动数组或 `null` | 按文章 ID 或 slug 获取指定活动数据 |
| `mutisite_campaign_products( array $campaign, int $limit = 8 ): array` | `WC_Product[]` 对象数组 | 解析活动选品（优先 `product_ids`，否则取 `category_id` 下在售商品），供主题用自有卡片渲染 |
| `mutisite_campaign_url( array $campaign ): string` | URL 字符串 | 返回该活动的专属落地页地址（`/campaign/{slug}/`） |

### 3. 第三步：已水合活动数组完整字段字典

`mutisite_campaign_current()`、`mutisite_campaigns_active()`、`mutisite_campaign_upcoming()`、`mutisite_campaign_get()` 返回同一套结构化数组：

| 字段名 | 类型 | 说明与输出转义建议 |
| --- | --- | --- |
| `id` / `slug` | `int` / `string` | 活动 ID 与 URL slug |
| `permalink` | `string` | 专属落地页完整 URL（`/campaign/{slug}/`），用 `esc_url()` |
| `has_landing_page` | `bool` | 是否配置了非空 `html` 落地页内容 |
| `badge` | `string` | 短眉标/角标（可能为空），用 `esc_html()` |
| `title` | `string` | 活动对外主标题，用 `esc_html()` |
| `summary` | `string` | 短导语（可能为空），用 `esc_html()` |
| `offer_note` | `string` | 优惠权益提示（可能为空），用 `esc_html()` |
| `html` | `string` | 落地页 HTML 源码（在落地页中建议通过 `\MutisiteShop\Campaigns\render_landing_html($campaign)` 输出） |
| `page_css` | `string` | 原始局部 CSS（建议通过 `\MutisiteShop\Campaigns\render_landing_style($campaign)` 输出作用域化 `<style>`） |
| `image` | `?array` | 主视觉横图：`['id' => int, 'url' => string, 'width' => int, 'height' => int, 'alt' => string]`，未配置时为 `null` |
| `mobile_image` | `?array` | 移动端图（结构同 `image`，未配置时为 `null`） |
| `image_id` / `mobile_id` | `int` | 媒体库附件 ID（可直接传给 `wp_get_attachment_image()` 或 `mutisite_campaign_hero_image()`） |
| `cta_label` | `string` | 按钮文案（有链接但未填文案时默认 `"Explore the campaign"`），用 `esc_html()` |
| `cta_url` | `string` | 自动推导后的跳转地址（自定义 URL → 落地页 → 分类页 → 空），用 `esc_url()` |
| `cta_source` | `string` | 链接来源：`'custom'` \| `'landing'` \| `'category'` \| `'none'` |
| `category_id` / `category_url` | `int` / `string` | 关联商品分类 ID 与分类页 URL |
| `product_ids` | `int[]` | 手动指定的商品 ID 列表（最多 8 个） |
| `starts_at` / `ends_at` | `int` | 当前活动窗口的 UTC Unix 时间戳 |
| `starts_local` / `ends_local` | `string` | 按活动时区格式化的本地时间字符串（如 `2026-11-24 00:00 EST`） |
| `remaining_seconds` | `int` | 距结束的剩余秒数（仅进行中时 `> 0`，可用于倒计时） |
| `is_active` | `bool` | 当前请求时刻是否处于活动窗口内 |
| `timezone` | `string` | 活动排期使用的 IANA 时区名 |
| `schedule_mode` / `priority` | `string` / `int` | `'fixed'` \| `'annual'` 与优先级数值 |

> 注：数组同时保留 v1 兼容键（`hero_title`、`hero_copy`、`desktop_id`、`hero_mobile_id`、`section_title`、`section_copy`、`button_label`、`button_url`），老主题无需迁移即可继续工作；**新主题请一律使用上述 v2 语义字段**。

---

### 4. 主题开发实战代码范例

#### 场景 A：首页首屏 Hero 同步展示活动大图与文案（无活动时回退品牌默认）

```php
<?php
$campaign = function_exists( 'mutisite_campaign_current' ) ? mutisite_campaign_current() : null;
?>
<section class="theme-hero">
    <div class="theme-hero__copy">
        <?php if ( $campaign ) : ?>
            <?php if ( '' !== $campaign['badge'] ) : ?>
                <p class="theme-hero__badge"><?php echo esc_html( $campaign['badge'] ); ?></p>
            <?php endif; ?>
            <h1><?php echo esc_html( $campaign['title'] ); ?></h1>
            <?php if ( '' !== $campaign['summary'] ) : ?>
                <p><?php echo esc_html( $campaign['summary'] ); ?></p>
            <?php endif; ?>
            <?php if ( '' !== $campaign['offer_note'] ) : ?>
                <p class="theme-hero__offer"><?php echo esc_html( $campaign['offer_note'] ); ?></p>
            <?php endif; ?>
            <?php if ( '' !== $campaign['cta_url'] ) : ?>
                <a class="theme-btn" href="<?php echo esc_url( $campaign['cta_url'] ); ?>">
                    <?php echo esc_html( $campaign['cta_label'] ); ?>
                </a>
            <?php endif; ?>
        <?php else : ?>
            <h1><?php esc_html_e( 'Your Brand Default Headline', 'my-theme' ); ?></h1>
            <a class="theme-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
                <?php esc_html_e( 'Shop all products', 'my-theme' ); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="theme-hero__media">
        <?php
        $hero_img = $campaign ? mutisite_campaign_hero_image( $campaign ) : '';
        if ( '' !== $hero_img ) {
            // 自动输出桌面+移动端响应式 <picture>（带 fetchpriority="high"）
            echo $hero_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            // 回退主题默认大图
            echo '<img src="' . esc_url( get_theme_file_uri( 'assets/default-hero.webp' ) ) . '" alt="" fetchpriority="high">';
        }
        ?>
    </div>
</section>
```

#### 场景 B：首页活动模块 + 使用主题自有商品卡片渲染选品

```php
<?php
$campaign = function_exists( 'mutisite_campaign_current' ) ? mutisite_campaign_current() : null;
$products = ( $campaign && function_exists( 'mutisite_campaign_products' ) )
    ? mutisite_campaign_products( $campaign, 8 )
    : [];

// 仅在有选品或优惠说明时才渲染首页模块，避免与 Hero 重复空壳
if ( $campaign && ( $products || '' !== $campaign['offer_note'] ) ) : ?>
<section class="theme-campaign-section" aria-labelledby="campaign-module-heading">
    <header class="theme-section-head">
        <h2 id="campaign-module-heading"><?php echo esc_html( $campaign['title'] ); ?></h2>
        <?php if ( '' !== $campaign['cta_url'] ) : ?>
            <a href="<?php echo esc_url( $campaign['cta_url'] ); ?>">
                <?php echo esc_html( $campaign['cta_label'] ); ?> &rarr;
            </a>
        <?php endif; ?>
    </header>

    <?php if ( $products ) : ?>
        <div class="theme-product-grid">
            <?php foreach ( $products as $product ) : ?>
                <article class="theme-product-card">
                    <a href="<?php echo esc_url( $product->get_permalink() ); ?>">
                        <?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
                        <h3><?php echo esc_html( $product->get_name() ); ?></h3>
                        <span class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
```

#### 场景 C：全站顶部公告条 + 实时结束倒计时（需声明 `'scope' => 'sitewide'`）

```php
<?php
$campaign = function_exists( 'mutisite_campaign_current' ) ? mutisite_campaign_current() : null;
if ( $campaign ) : ?>
<div class="theme-announcement-bar" data-ends-at="<?php echo esc_attr( (string) $campaign['ends_at'] ); ?>">
    <?php if ( '' !== $campaign['badge'] ) : ?>
        <span class="theme-announcement-badge"><?php echo esc_html( $campaign['badge'] ); ?></span>
    <?php endif; ?>
    <span><?php echo esc_html( $campaign['offer_note'] ?: $campaign['title'] ); ?></span>
    <?php if ( '' !== $campaign['cta_url'] ) : ?>
        <a href="<?php echo esc_url( $campaign['cta_url'] ); ?>"><?php echo esc_html( $campaign['cta_label'] ); ?></a>
    <?php endif; ?>
</div>
<?php endif; ?>
```

#### 场景 D：多活动轮播 + 下场活动预告

```php
<?php
$active_campaigns = function_exists( 'mutisite_campaigns_active' ) ? mutisite_campaigns_active() : [];
$next_campaign    = function_exists( 'mutisite_campaign_upcoming' ) ? mutisite_campaign_upcoming() : null;

// 例如：存在 2 个及以上重叠活动时渲染轮播
foreach ( $active_campaigns as $slide ) {
    // 使用 $slide['image']['url'], $slide['title'], $slide['cta_url'] ...
}

// 无当前活动时展示下一场预告
if ( ! $active_campaigns && $next_campaign ) {
    printf(
        '<p class="theme-teaser">Next up: %s — starts %s</p>',
        esc_html( $next_campaign['title'] ),
        esc_html( $next_campaign['starts_local'] )
    );
}
```

#### 场景 E：主题接管专属 HTML 活动落地页模板（可选）

不建模板时，插件内置的 [single-mshop_campaign.php](templates/single-mshop_campaign.php) 会自动调用当前主题的 `get_header()` / `get_footer()` 渲染活动 HTML 与选品。  
如果主题需要自定义落地页外壳，只需在主题根目录新增 `single-mshop_campaign.php`：

```php
<?php
get_header();
$post     = get_queried_object();
$campaign = ( $post instanceof WP_Post && function_exists( 'mutisite_campaign_get' ) )
    ? mutisite_campaign_get( $post->ID )
    : null;

if ( $campaign ) : ?>
<main class="mshop-campaign-page theme-campaign-landing">
    <?php
    if ( function_exists( '\MutisiteShop\Campaigns\render_landing_style' ) ) {
        echo \MutisiteShop\Campaigns\render_landing_style( $campaign );
    }
    if ( function_exists( '\MutisiteShop\Campaigns\render_landing_html' ) ) {
        echo \MutisiteShop\Campaigns\render_landing_html( $campaign );
    }
    ?>
</main>
<?php endif;
get_footer();
```

---

### 5. 可用扩展钩子（Filters）与开发规范

| Filter 名称 | 用途 |
| --- | --- |
| `mshop_campaign_rewrite_slug` | 自定义落地页 URL 前缀（默认 `'campaign'`） |
| `mshop_campaign_cache_scope` | 动态覆盖缓存作用域（`'home'` \| `'sitewide'`） |
| `mshop_campaign_hydrated` | 向活动数组追加主题自定义计算字段 |
| `mshop_campaign_allowed_html` | 扩展或收紧活动落地页 HTML 允许的标签/属性白名单 |
| `mshop_campaign_landing_template` | 通过代码替换默认兜底落地页模板路径 |
| `mshop_campaign_landing_html` | 二次处理落地页渲染后的 HTML |

**主题开发自检清单**：
- **样式零冗余**：使用 v2 Data API 自行渲染时，插件不会加载 `campaign.css`；只有调用 `mutisite_campaign_render_*()` 或命中插件兜底落地页模板时才会按需加载。
- **标题层级**：首页保持唯一 `<h1>`（Hero 用 `<h1>`，下方活动模块用 `<h2>`）；落地页如果活动 HTML 里自带 `<h1>`，模板外壳不要再输出第二个 `<h1>`。
- **回退兜底**：必须验证「无活动」「仅有标题+图（无选品/无 HTML）」「完整活动+HTML 落地页」三种状态下的视觉和布局完整度。
- **多站与缓存验收**：匿名访问确认首页 `HIT` 且响应头携带合理 `X-Accel-Expires`；跨过开始/结束时间点自动切换；预览链接对未登录访客返回 403 且含 `noindex`。
