# SEO Control 1.5.1

管理 WordPress 原生 XML Sitemap、全站结构化数据（`ld+json`）、社交分享标签（Open Graph / Twitter Card）、首页与静态页 SEO 以及 WooCommerce 商品与分类 SEO。插件支持普通单站和 Multisite 网络启用。

## 安装与入口

首次安装或更新新版路径时上传 `seo-control-1.5.1.zip`。插件入口为 `seo-control/seo-control.php`。后台入口为 **设置 → SEO Control**，配置按各店保存。

## 全站结构化数据、首页/静态页 SEO 与社交标签（1.5.0）

- **全站 `ld+json` 自动输出**（零主题代码依赖）：
  - 首页自动输出 `Organization` 与 `WebSite`（含 `SearchAction`，WooCommerce 站点自动指向 `post_type=product`）；
  - 非首页公开静态页与 WooCommerce `/shop/` 自动输出 `BreadcrumbList`（自动跳过 Cart/Checkout/My account/密码页）；
  - 开放 `seo_control_structured_data_graph` 与 `seo_control_shop_breadcrumb_item` 过滤器供主题追加专属结构化数据（如 `FAQPage`、精选筛选页 3 级面包屑）。
- **首页与静态页 SEO 编辑**：
  - **设置 → SEO Control** 可按站配置首页 SEO 标题、首页 Meta 描述和默认社交分享图（`og:image`）；
  - 页面编辑页新增 **SEO** 面板，WP REST API `/wp-json/wp/v2/pages` 支持 `seo_title` 与 `meta_description` 读写，首次读取自动向下兼容旧 `courtvoro_seo_*` 字段；
  - 统一输出首页、静态页、单商品页（`og:type="product"` + `og:image:alt`）、分类页及 `/shop/` 的 OG 与 Twitter Card，并自动为文章型首页补充 `canonical`。
- **商品缺省描述与缓存联动**：未手写 `meta_description` 的商品自动根据颜色/材质/尺码及 `seo_control_product_description_facts` 过滤器生成 ≤160 字描述；修改页面或商品 SEO 字段自动触发当前站 Page Cache 刷新。
- **冲突保护**：检测到 Yoast SEO、Rank Math、AIOSEO 或 SEOPress，或主题显式声明 `seo-control-site-head` / `seo-control-structured-data` 时自动退让。

从使用旧入口 `sitemap-control/sitemap-control.php` 的版本升级时，先用 `seo-control-1.4.1.zip` 运行路径迁移脚本，再上传本版 ZIP。该操作会备份旧插件，迁移网络及单站的启用记录并保持已有配置。 [路径迁移脚本](../../scripts-ai/migrate-seo-control-path.sh)

要求 WordPress 6.8+、PHP 8.1+。配置保存使用原生 Settings API、管理员权限及 nonce；搜索仅向有 `manage_options` 权限并通过 nonce 验证的管理员返回当前站点已发布内容。

## 商品 SEO 标题和描述

- 在 **商品 → 编辑商品 → SEO** 填写 **SEO title** 和 **Meta description**。商品脚本可通过 WooCommerce `/wp-json/wc/v3/products` 和 `/wp-json/wc/v3/products/batch` 的顶层字段 `seo_title` 与 `meta_description` 读写。可变商品在父商品填写。更新时省略字段保留原值，提交 `""` 清空并恢复默认行为。 [商品 API 示例](../../docs/PRODUCT-MEDIA-API-GUIDE.md#商品-seo-标题)
- 初次读取会沿用商品的 `courtvoro_seo_title` 和 `courtvoro_seo_description`。编辑后以通用字段为准。原有旧值保留，可随上一版回退。静态页继续使用主题配置。
- Storefront 等主题使用手工 SEO 标题作为 HTML `<title>`，并通过 `wp_head` 输出有值的描述。CourtVoro 依旧负责商品页的 HTML 和 Open Graph 标签，空值时使用默认标题和摘要。升级 CourtVoro 店铺时一并更新主题的 `inc/seo.php`。标准商品编辑和 API 保存沿用现有商品缓存刷新机制。
- 检测到 Yoast SEO、Rank Math、AIOSEO 或 SEOPress 时，把商品页输出交给已启用的 SEO 插件。SEO Control 编辑器和 API 仍可读写自己的字段。自定义输出方可在商品页使用 `seo_control_product_head_enabled` 过滤器返回 `false`。Sitemap 规则开关只影响 Sitemap 及其手动排除规则。

插件先检查输出标题是否已包含当前站点名称，比较时忽略大小写。已有站名的标题原样输出。其他标题在拼接 ` | 站点名称` 后不超过 70 个字符时自动附加后缀，超过时保留原标题。规则适用于手工和默认的商品 SEO 标题，以及启用分类 SEO 的商品分类。API 的 `seo_title` 继续返回手工保存值。

## 商品分类与商店页 SEO

在 **设置 → SEO Control → Product category SEO** 按店启用。在 **商品 → 分类 → 编辑** 填写独立的 **SEO title** 和 **Meta description**。空标题沿用站点原生标题。有分类正文时，空描述可使用正文摘录。

有商品的分类首页和正常分页各用自己的 canonical。描述显示在分类首页。空分类及未列入精选 Sitemap 的筛选页面输出 `noindex`，排序网址也输出 `noindex`。启用原生 Sitemap 规则时，有商品的子分类所属父分类也加入分类地图。

自 1.4.3 起，同一开关同时接管 WooCommerce 商店页（`/shop/`）及其筛选、排序与分页：商店首页、分页与列入精选白名单的筛选落地页保留索引并输出规范 canonical、`og:title`、`og:type`、`og:url` 及通过 `seo_control_shop_seo_title` / `seo_control_shop_meta_description` 提供的专属标题与描述；未列入白名单的筛选组合与排序网址输出 `noindex` 并将 canonical 指向干净的商店主地址。

自 1.4.4 起，商品分类与商店归档页同步输出 `og:site_name`、`og:image`（按「分类封面图 / `seo_control_default_og_image` 过滤器 → Shop 页特色图 → 站点 Logo → Site Icon」通用兜底）与 Twitter Card 标签；商店页在未接入主题描述过滤器时自动兜底读取 Shop 页摘要；筛选参数识别原生兼容 `orderby`、`filter_*`、`cv_filter`、`hg_*` 并开放 `seo_control_catalog_query_pattern` / `seo_control_catalog_query` 过滤器供任意主题扩展；精选白名单支持对所有多选数组参数做通用排序去重归一化；WooCommerce `/wp-json/wc/v3/products/categories` 支持顶层 `seo_title` 与 `meta_description` 读写及字符串类型校验。

自 1.4.5 起，通过 `woocommerce_structured_data_breadcrumblist` 自动解码 WooCommerce 面包屑 JSON-LD 中被二次转义的 HTML 实体（如 `&amp;#8211;`、`&amp;#8217;`），全网络 WooCommerce 站点通用生效。

自 1.5.1 起，主题可用 `seo_control_featured_category_metadata` 为精选分类链接提供独立的 `title` 和 `description`。过滤器参数依次为内容数组、分类对象、规范化精选 URL 和筛选参数。字段为空时沿用该分类已保存的 SEO 设置。

## 默认规则

- 默认启用当前站点的规则，自动排除 WooCommerce 当前分配的 Cart、Checkout、My account 页面，保留 Shop。
- 从本站选项和 WooCommerce API 读取有效页面，不固定 URL 或页面 ID。重新分配页面后自动跟随，忽略未分配、无效或已删除的页面。
- 文章、页面、商品及原生公开分类默认保留；作者地图默认保留。
- 手动排除为空；手动项同步 noindex 默认关闭。
- 精选 URL 白名单默认为空；为空时不在索引中增加子地图。
- 每站可暂停规则，恢复 WordPress 原生输出。

## 可配置项目

### 精选 URL 白名单（1.1.0）

在 **Featured URL whitelist** 输入单个地址并点击 Add URL，或在下方文本框按每行一个批量粘贴。支持完整本站 HTTP(S) 地址和相对本站根目录的路径，例如 `/shop/?cv_filter[audience][]=kids#hv-catalog-products`。通过编辑文本或 Remove URL 按钮移除项目，最后点击 Save Changes 保存。

保存会去除 `#` 锚点，规范化 WordPress 查询参数、合并重复项目；同一筛选组的值顺序及 `[]` / `[0]` 等等价写法会归一化。保留有效查询值，正确进行 XML 转义。后台报告被跳过或合并的条目数量。

仅接受当前站点的协议、域名和有效端口；子目录多站还限制在当前站点路径内。外站、后台/登录、技术端点、已配置排除的内容/交易页面及其端点、常见令牌/nonce/加购等敏感或动作型参数会被拒绝。普通固定链接的页面 ID 访问同样遵循排除规则。页面重新分配为交易页后，即使已有白名单，也会动态停止输出该地址。系统不会请求输入的网址或抓取页面内容。

有效项目通过原生 `scfeatured` provider 加入索引。美化固定链接示例为 `/wp-sitemap-scfeatured-1.xml`；普通固定链接由核心 API 生成对应查询地址。支持原生分页；移除项目立即反映到地图，清空/暂停后索引不再列出精选子图，空或越界子图返回 404。原有页面、商品、分类和作者地图规则不变。

请选择返回 200、具备独立内容且规范网址一致的公开落地页。启用商品分类 SEO 后，精选商店和分类筛选链接使用自己的 canonical，主题可为它们提供专属标题和描述。保存设置时只校验网址格式和范围，实际响应与商品结果需要在发布前复核。各站独立保存白名单。

### 内容排除与地图开关

搜索标题或内容 ID，将已发布内容加入手动排除；也可在 ID 输入框使用逗号或换行输入。保存时验证当前站点内容类型、正整数 ID 和内容存在性。排除项保留标题和编号供核对。

可独立排除公开内容类型、公开 taxonomy，以及作者地图。停用某类地图只影响 Sitemap，不修改内容、归档访问或所有该类型页面的 robots 标签。

手动项可选择同步 `noindex`。插件保留其他提供方的 robots 指令；WooCommerce 功能页继续由其原生索引规则处理。**从 Sitemap 排除与禁止搜索收录是两个独立动作。**

状态面板显示当前站点、搜索引擎可见性、原生 Sitemap 状态、索引地址及自动排除原因。索引链接通过 WordPress API 生成，兼容普通和美化固定链接。

## 原生 Sitemap 与缓存

插件使用 `wp_sitemaps_posts_query_args` 在内容查询阶段合并 `post__not_in`，让分页和数量使用相同排除规则；不在最终 XML 中删除行。内容类型、taxonomy 和作者 provider 通过对应的原生 Sitemap 钩子控制。

不强制打开 Sitemap、不修改 `blog_public`、robots.txt 或固定链接、不生成磁盘 XML。它尊重站点可见性和 WordPress 自带 Sitemap/robots.txt 机制。

第一版仅支持原生 WordPress Sitemap。Yoast、Rank Math 等第三方地图需使用各自配置或另行开发适配器。

原生 XML 无插件内缓存。修改设置后，HTML/XML 缓存插件或 CDN 可能需要清缓存；本项目的 Page Cache 插件存在时，会自动只清理当前店铺。其他缓存集成可监听 `sitemap_control_settings_updated`，参数是当前 blog ID。设置变更无需重建固定链接。

## 停用和卸载

停用后恢复原生地图和 robots 行为，保留每站配置，方便重新启用。删除插件文件也保留配置；如需彻底清除，可在对应站点通过 WP-CLI 执行 `wp option delete sitemap_control_settings`。请先清理相关外部缓存。

## 验收建议

核对原生 Sitemap 索引和所有分页，确保交易页和手动项均未出现、允许内容仍在、计数及分页一致；重新分配 Cart 页面再验证自动跟随。若启用手动 noindex，查看该页面 HTML robots 标签并与普通页面对比。

多站分别设置不同排除项，确认 Sitemap 和所有链接使用各自域名；没有 WooCommerce 的站点应仍能管理手动排除和公开内容类型。后台需验证管理员保存、搜索，及低权限/无效 nonce 请求被拒绝。
