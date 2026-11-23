# Sitemap Control 1.1.0

控制 WordPress 原生 XML Sitemap 的独立插件。支持普通单站和 Multisite；WooCommerce 为可选集成，主题和域名不受限制。

## 安装与入口

通过 WordPress 插件安装页上传 `sitemap-control-1.1.0.zip` 并启用；升级现有版本时保留原设置。多站网络可在指定站点启用，也可网络启用；网络启用后，各站仍到自己的 **设置 → Sitemap Control** 配置，设置不在站点之间复制。

要求 WordPress 6.8+、PHP 8.1+。配置保存使用原生 Settings API、管理员权限及 nonce；搜索仅向有 `manage_options` 权限并通过 nonce 验证的管理员返回当前站点已发布内容。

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

请手动选择返回 200、可索引且规范网址一致的公开落地页。此功能只控制 Sitemap：**不修改标题、canonical 或 noindex，不保证输入地址实际可访问，也不自动添加全部筛选组合。** 不生成虚构的 lastmod 日期。各站白名单分别保存；升级 1.0.0 后白名单为空。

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
