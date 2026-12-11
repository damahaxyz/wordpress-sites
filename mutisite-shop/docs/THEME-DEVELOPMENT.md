# Mutisite Shop 主题开发与验收规范

每次开发或修改店铺主题前，先读本文件。主题源码位于 `theme/<theme-slug>/`，安装文件由网络共享，激活以单个店铺为单位。事务邮件另见 [邮件样式与投递指南](EMAIL-STYLING.md)。

## 1. 开发前核对目标店铺

项目是原生 WordPress Multisite，WooCommerce 网络启用，商品、订单和店铺配置分站管理。开发基线是 Compose 的 WordPress 7.0 / PHP 8.3 镜像，以及仓库安装包中的 WooCommerce 11.1.2。首次配置店铺时脚本会激活经典主题 Storefront。已有站点可以使用其他主题，实际版本和页面配置以目标店为准。[Compose 配置](../compose.yaml) · [初始化脚本](../scripts-ai/container/configure-site.php) · [环境说明](../README.md)

在本地项目目录执行以下只读检查。`SITE` 按目标切换到 Brand X、Y 或 Z 对应的本地域名。迁移主题前记录当前的 `stylesheet`，它也是回退所需的主题目录名。

```bash
SITE='http://www.brandx.local'
./scripts-ai/wp.sh site list --fields=blog_id,url
./scripts-ai/wp.sh --url="$SITE" core version
./scripts-ai/wp.sh --url="$SITE" plugin list --fields=name,status,version
./scripts-ai/wp.sh --url="$SITE" theme list --fields=name,status,version
./scripts-ai/wp.sh --url="$SITE" option get stylesheet
./scripts-ai/wp.sh --url="$SITE" eval '
foreach (["shop", "cart", "checkout", "myaccount"] as $name) {
    $id = wc_get_page_id($name);
    $page = $id > 0 ? get_post($id) : null;
    $block = in_array($name, ["cart", "checkout"], true) && $page && has_block("woocommerce/$name", $page);
    $tag = $name === "myaccount" ? "woocommerce_my_account" : "woocommerce_$name";
    $shortcode = $page && has_shortcode($page->post_content, $tag);
    printf("%s id=%d url=%s block=%s shortcode=%s\n", $name, $id,
        $page ? get_permalink($id) : "unassigned", $block ? "yes" : "no", $shortcode ? "yes" : "no");
}'
```

在目标店后台复核 **WooCommerce → 设置 → 高级** 的页面分配与端点，以及实际启用的付款、配送、账户和店铺可见性设置。上面的命令识别页面内容中的常见区块和短代码，最终以实际页面渲染为准。WooCommerce 11.1.2 新建的 Cart 和 Checkout 默认使用区块，My Account 默认使用 `[woocommerce_my_account]`。经典主题也可以渲染区块购物车和结账页。旧数据、页面编辑和第三方扩展都可能改变实际入口。[WooCommerce 端点](https://developer.woocommerce.com/docs/best-practices/urls-and-routing/woocommerce-endpoints)

### 按店铺链接优化现有主题

- 用户给出访问链接时，从该链接核对当前首页、目录和实际商品页。结合截图记录页面、视口、商品状态、问题和预期效果。只有首页链接时，可从店铺目录选出长标题、促销、尺寸较多和有定制功能的代表商品。若页面需要登录或处于 Coming soon，使用已有权限或店铺的私有预览链接。没有可用访问方式时，向用户索取对应页面链接或截图，并先处理可在本地复现的部分。
- 用桌面与手机浏览器比较修改前后。商品列表检查长标题换行、图片比例、同排价格与按钮对齐。详情页检查标题比例、购买区位置、选项状态、相册和说明面板的实际内边距。结账、购物车和账户沿用同一套字体、按钮、表单、焦点及错误样式。样式规则在浏览器中核对实际生效的选择器和计算值。
- 使用真实目录做只读线上验收，在隔离店铺完成加购、下单或邮件测试。发布前核对目标店与其他店是否使用同名主题，保留上一版发布包。Coming soon 店可在用户授权预览时使用 WooCommerce 私有链接，验证带链接的访客和普通访客分别看到预期页面。

## 2. 主题与插件的分工

| 层 | 负责内容 |
|---|---|
| 主题 | 页头页脚、导航、排版、品牌样式、响应式布局、商品列表和详情、交易及账户页面的视觉呈现。 |
| WooCommerce 和业务插件 | 商品、价格、库存、购物车、支付、配送、优惠、订单状态、定制文字、通知发送、端点及权限校验。通过原有表单、区块、hooks 和 WooCommerce API 接入。 |
| WordPress 核心 | 页面和内容路由、账户基础能力及 `/wp-sitemap.xml`。Sitemap 的收录策略需要定制时，使用独立插件中的 `wp_sitemaps_*` hooks。 |
| 页面缓存 | 项目 Page Cache 插件和 Nginx 管理公开 HTML。购物车、结账、账户及 XML 请求已有绕过规则。新加会话、会员或一次性令牌页面时，在 `pcp_cacheable_request` 中明确排除并验收。 |

品牌配置从当前店铺读取。用 `home_url()`、WordPress 链接函数、`wc_get_page_permalink()`、`wc_get_endpoint_url()` 或订单对象的 URL 方法生成链接。避免固定域名、页面 ID、商品 ID、端点 slug、币种和附件路径。资源用 WordPress enqueue API，翻译使用主题 text domain，动态值按 HTML、属性或 URL 上下文转义。订单读取用 WooCommerce CRUD API，兼容 HPOS。后台媒体管理和 REST 路由由插件负责，主题样式限定在前台相关区域。[页面缓存规则](../plugin/page-cache-plugin/README.md) · [WordPress Sitemap](https://make.wordpress.org/core/2020/06/10/merge-announcement-extensible-core-sitemaps/)

## 3. 选定模板实现

当前项目以**经典主题兼容**为默认开发基线。新主题可以独立实现，也可以在确认目标店已安装 Storefront 父主题并确实需要继承时做子主题。采用区块主题时，先实测当前支付网关、定制商品加购和订单确认的兼容性，并在交付记录写明选型和使用的模板入口。

### 经典主题

- 以 `style.css`、`functions.php`、`index.php` 为基础，按需增加 `header.php`、`footer.php`、`front-page.php`、`page.php`、`single.php`、`archive.php`、`search.php`、`404.php`、`template-parts/` 和 `assets/`。保留 `wp_head()`、`wp_body_open()`、`wp_footer()`、页面内容和 WooCommerce notices 的标准输出位置。
- 在 `after_setup_theme` 声明 `add_theme_support( 'woocommerce' )`。先用 CSS 和 WooCommerce hooks 对齐布局，需要改结构时，从目标 WooCommerce 版本复制最少量的文件到主题 `woocommerce/` 对应目录，保留模板 `@version`。避免添加会优先于 `woocommerce/archive-product.php` 的通用 `woocommerce.php`。升级后用 **WooCommerce → 状态 → 系统状态 → 模板** 和上游 diff 核对覆盖。
- 标准加购表单保留商品或变体字段、数量、选择器、WooCommerce 错误提示及表单 hooks。经典主题的区块购物车与结账页继续输出 `the_content()`，区块样式独立验收。[经典主题开发手册](https://developer.woocommerce.com/docs/theming/theme-development/classic-theme-developer-handbook)
- 若设计要求商品购买区省略 SKU、分类和标签，用单品摘要 hook 移除对应展示块，保留商品数据和分类导航。将变体下拉展开为选项按钮或**双行尺码卡片（尺码 + 胸围/身高说明）**时，可同步原生 `select` 的值、默认选中和可用组合，并由 WooCommerce 更新价格、库存、图片与变体 ID；尺码副标题优先通过 PHP `mutisite_product_variation_specs($product->get_id())['by_attribute']['pa_size']` 输出给前端（兼容超过 AJAX 变体阈值的商品），并回退读取 WooCommerce `available_variations` 中每条变体的 `variation.variation_spec`（底层 meta `_mshop_variation_spec`）。选项要可用键盘操作，脚本未加载时仍可看到下拉框。测试多属性、不可用组合、清除选择和实际加购，包含达到 WooCommerce AJAX 变体阈值的商品时，也走一遍该路径。

### 区块主题

- 用 `theme.json` 管理颜色、字体和间距，使用 `templates/`、`parts/` 和 `patterns/` 交付模板。优先用全局样式和区块支持的样式配置。少量补充 CSS 限定作用域，避免依赖区块内部 DOM 层级。
- 如覆盖 `templates/page-cart.html` 或 `templates/page-checkout.html`，保留 `core/post-content`，让分配给当前站点的页面内容提供 Cart 或 Checkout 区块。订单确认单独检查 `templates/order-confirmation.html`；站点编辑器保存到数据库的模板会优先于主题文件，需要确认正在测试哪份模板。[WooCommerce 区块模板层级](https://developer.woocommerce.com/docs/theming/block-theme-development/template-hierarchy/) · [购物车与结账区块样式](https://developer.woocommerce.com/docs/theming/block-theme-development/cart-and-checkout/) · [WordPress 模板存储](https://developer.wordpress.org/themes/templates/introduction-to-templates/)

### 商品定制兼容

[Product Personalization 插件](../plugin/product-personalization-plugin/README.md) 的商品输入框通过 `woocommerce_before_add_to_cart_button` 输出在标准商品表单里。自建区块或 AJAX 加购界面时，先验证该 hook 是否执行；如果自行渲染输入框，要通过现有 Store API 提交 `personalization_text`，由插件完成校验。保留错误提示和商品行元数据。以简单商品、可变商品、空值、`007`、同款不同文字分行，以及下单后订单详情和邮件仍能看到定制值作为验收用例。

### Shop 页面与商品分类页开发

Shop 主目录页（`/shop/`）、商品分类页（`/product-category/.../`）、商品标签/属性归档页及商品搜索结果页共用 WooCommerce 归档模板链路，开发时遵循以下规范：

1. **模板入口与版本声明**
   - 优先覆写 `woocommerce/archive-product.php` 与 `woocommerce/content-product.php`，并在文件头保留与目标 WooCommerce 一致的 `@version`。**不要**在主题根目录创建通用 `woocommerce.php`（它会绕过 `archive-product.php` 并破坏分类与筛选布局）。
   - 若主题自建外层容器，在 `functions.php` 移除默认的 `woocommerce_output_content_wrapper`、`woocommerce_output_content_wrapper_end` 和 `woocommerce_sidebar`，但在 `archive-product.php` 内保留 `woocommerce_breadcrumb()`、`woocommerce_output_all_notices()`、`woocommerce_result_count()`、`woocommerce_catalog_ordering()`、`woocommerce_shop_loop` hook 和 `woocommerce_pagination()`。
2. **区分 Shop 页、父分类页与叶子分类页**
   - **Shop 页（`is_shop() && !is_search()`）**：展示全店目录标题 `<h1>`、简短导购说明和全量筛选维度；避免硬编码目录 URL，统一通过 `wc_get_page_permalink('shop')` 获取。
   - **父分类/联赛分类页（有子分类的 `is_product_category()`）**：在标题下方输出非空子分类导航胶囊（`get_terms(['taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => true])`），让用户一键下钻到具体球队或子类。
   - **叶子分类页（如单一球队页）**：自动隐藏冗余筛选维度（例如已在具体球队分类下时隐藏 `pa_team` 筛选器），并在顶部提供高频属性快捷切片胶囊（如 Home / Away / Player Version / Long Sleeve / Kids / Women / Custom），切片链接以当前分类 URL 为基准叠加参数，而非跳回 `/shop/`。
   - **分类描述**：直接读取分类自身的 `description`（仅在分类第 1 页或无筛选时重点展示），避免把长篇 SEO 文案塞在商品网格上方挤走首屏商品。
3. **多维度属性筛选与查询实现**
   - 为每个主题规划独立前缀的 URL 查询参数（如 `js_*`、`hg_*`、`cv_filter`），避免与 WordPress 保留参数或 WooCommerce 内置冲突。
   - 在 `woocommerce_product_query` 钩子中（校验 `!is_admin() && $query->is_main_query()`）将筛选参数转为 `tax_query`（**同维度多选用 `operator => 'IN'` 即 OR，跨维度用 `relation => 'AND'`**）与 `meta_query`（如价格区间 `_price` 或定制标记）。
   - 每次切换筛选条件生成的 URL 必须**重置分页到第 1 页**（基于当前归档干净基址重新 `add_query_arg`），同时保留当前排序 `orderby` 和站内搜索词 `s`。
   - 桌面端使用可折叠左侧栏（默认展开高频维度与已选维度，低频维度默认收起）；`<=960px` 移动端收起为可开关的抽屉（带已选数量徽章与 `Escape` 关闭）。商品网格上方输出可单独移除的「已选筛选 Chips」和「Clear all」按钮；命中 0 件商品时提供友好空态与一键重置链接，避免裸露空白页。
   - 筛选参数必须在主题的 SEO 集成文件中注册到 `seo_control_catalog_query_pattern`（详见 [第 7 节](#7-seo-设置与验收)），确保海量组合筛选页不会造成索引膨胀。
4. **商品卡片规范（`content-product.php`）**
   - 商品图容器使用固定 `aspect-ratio: 1 / 1` + `object-fit: cover`，消除不同尺寸主图导致的网格错位；悬停切换图（如背面图/细节图）保持 `loading="lazy"` 与 `aria-hidden="true"`。
   - 同款多色（如同队不同配色/版本）可在图下展示 Swatch 圆点，点击跳转到对应独立商品页；标题用 2 行截断（`-webkit-line-clamp: 2`）并保留固定最小高度，使同行价格底对齐。
   - 卡片角标控制在 1–2 个高信息密度徽章（如 `Player Ver.` / `Custom` / `-20%`），避免遮挡球衣主体细节。

### 用户中心（My Account）布局与登录/注册弹窗

WooCommerce 的 My Account 页默认由 `[woocommerce_my_account]` 短代码渲染，开发与样式化时须重点规避以下常见坑点并按缓存安全模式实现登录/注册弹窗：

1. **规避 WooCommerce 伪元素清除浮动导致的 CSS Grid 错位（关键）**
   - `woocommerce-layout.css` 会对 `.woocommerce::before` / `.woocommerce::after`、`.col2-set::before` / `.col2-set::after` 注入 `content: " "; display: table;` 清除浮动伪元素。如果主题对 `.woocommerce` 或 `.col2-set`（如收货/账单地址双栏卡片）启用了 `display: grid`，这两个伪元素会被浏览器当作**隐形网格子项**，把左侧导航栏挤到右列、把正文内容挤到第 2 行左列。
   - 凡是对 WooCommerce 容器使用 CSS Grid 时，必须同时清零伪元素并让提示条独占整行：

```css
.woocommerce-account .woocommerce::before,
.woocommerce-account .woocommerce::after,
.woocommerce-account .col2-set::before,
.woocommerce-account .col2-set::after {
  content: none !important;
  display: none !important;
}
.woocommerce-account.js-account-signed-in .woocommerce {
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  gap: 28px;
  align-items: start;
}
.woocommerce-account.js-account-signed-in .woocommerce > .woocommerce-notices-wrapper {
  grid-column: 1 / -1;
}
```

   - 同时不要在 `woocommerce_before_account_navigation` 直接输出同级块元素充当 `.woocommerce` 的直接子项，以免打乱双栏网格列序；需要补充仪表板快捷入口卡片时，挂载到 `woocommerce_account_dashboard` 钩子输出在 `.woocommerce-MyAccount-content` 内部。
2. **按登录状态与端点区分容器布局**
   - 通过 `body_class` 显式区分**已登录态**（双栏导航 + 右侧白色内容卡片）、**未登录态**（居中登录/注册引导卡 + 弹窗）和 **`lost-password` 找回/重设密码态**（居中单栏表单 `max-width: 480px`，不劫持找回密码与重设链接）。
   - 必须覆盖并实测全部子端点：`dashboard`（欢迎文案与订单/地址/资料快捷卡片）、`orders`（订单列表及操作按钮）、`view-order`（订单明细与地址）、`downloads`、`edit-address`（双栏地址卡及编辑表单的 `.form-row-first` / `.form-row-last` 与 Select2 下拉）、`edit-account`（资料与改密 `<fieldset>`）、`lost-password`、`customer-logout`（退出确认与回到未登录态）。
3. **Page Cache 安全的登录 / 注册弹窗实现**
   - **严禁在会被整页缓存的公开 HTML 中嵌入静态 nonce**：首页、Shop、分类和商品页由 Page Cache（Nginx FastCGI Cache）缓存。弹窗 HTML 仅在 `!is_user_logged_in()` 时输出到 `wp_footer` 且不内联 `wp_nonce_field()`；当访客点击页头登录入口打开弹窗时，再从不缓存的只读 REST 端点（`/wp-json/<theme>/v1/auth-state`，带 `Cache-Control: no-store, private`）实时拉取一次性 nonce 与当前店铺的注册策略。
   - **原生 WooCommerce 鉴权与动态配置**：AJAX 登录与注册端点分别调用 `wp_signon()` + `woocommerce_process_login_errors` 与 `wc_create_new_customer()` + `wc_set_customer_auth_cookie()` + `woocommerce_process_registration_errors`，确保自动发送 WooCommerce 欢迎邮件、保留购物车会话合并，并动态遵循当前店铺的 `woocommerce_enable_myaccount_registration`、`woocommerce_registration_generate_username` 与 `woocommerce_registration_generate_password` 选项（关闭注册时自动隐藏注册标签页）。
   - **降级与可访问性**：保留页头链接真实的 `/my-account/` `href`（支持右键新标签打开和无 JS 降级）；直接访问未登录 `/my-account/` 时自动唤起弹窗，关闭弹窗后在页面保留带「Sign In / Create Account」按钮的居中引导卡以便再次打开；弹窗支持 `role="dialog"`、`aria-modal="true"`、密码明文切换、`Escape` 关闭以及同域安全重定向（`wp_validate_redirect()`）。

## 4. 页面和状态覆盖表

保留 WooCommerce 默认模板的页面也要验收视觉和操作。用真实页面分配和端点生成测试 URL，表中的名称用于定位源码和场景。

| 页面或流程 | 验收内容 |
|---|---|
| 全站布局 | 桌面和移动导航、购物车入口、页脚、登录状态、长商品名、图片缺失、键盘焦点和可读错误。 |
| WordPress 内容 | 首页和文章列表分开检查。普通页、文章、分类／标签归档、搜索有结果／无结果、404、密码保护页、隐私政策与条款。 |
| 商品目录 | Shop、商品分类／标签、启用时的品牌及公开属性归档、商品搜索、排序、分页、筛选和空列表。 |
| 商品详情 | 简单商品、可变商品、促销、缺货及不可选变体、价格和库存切换、相册、规格、评价和定制文字。已在售的外链、组合、虚拟及可下载商品按实际配置补测。 |
| Mini Cart 与购物车 | 空车／有货、数量调整、移除、优惠券、运费估算、交叉销售及定制文字。A 店保留原有自动优惠行为，用本地数据核验触发和撤销。 |
| 结账 | 游客和登录顾客、账单与配送地址、配送／自提、无可用配送或支付方式、优惠、税费、条款、表单错误和移动端支付。以目标网关的测试模式验证重定向返回。 |
| 付款与订单确认 | `order-pay` 补付、失败重试、`order-received` 确认、待付款／保留状态、外部网关返回、游客验证、无效 key 和非本人订单。按下一节逐项核验。 |
| 我的账户 | 登录、注册、登出、找回密码、重设密码和失效链接。登录后验收仪表板、订单列表、`view-order`、地址、账户资料、下载、支付方式及网关支持的新增支付方式。 |
| 独立或低频页面 | Coming soon、按站点配置出现的订单追踪 `[woocommerce_order_tracking]`、访客验证表单、下载为空或链接失效、网关或插件提供的错误及返回页面。Coming soon 在本地切换验收，记录恢复结果。 |

## 5. Thank You、补付与订单权限

Thank You 是 WooCommerce 的 **Order received** 端点。它依附当前店铺配置的结账页，通常形如 `/checkout/order-received/{ORDER_ID}/?key=…`。让 WooCommerce 和支付网关生成返回链接，例如 `$order->get_checkout_order_received_url()`。补付使用订单的 `$order->get_checkout_payment_url()`。两类链接都可能携带敏感参数，截图、工单与日志应脱敏。[WooCommerce 结账端点](https://developer.woocommerce.com/docs/best-practices/urls-and-routing/woocommerce-endpoints)

- **短代码结账**使用 `checkout/thankyou.php`，其中引用 `checkout/order-received.php`；订单明细有 `order/order-details.php`。补付检查 `checkout/form-pay.php`，以及网关实际使用的 `checkout/order-receipt.php`。用现有样式和 hooks 完成视觉整合。如果覆盖 `thankyou.php`，保留 WooCommerce 的失败分支及 `woocommerce_before_thankyou`、`woocommerce_thankyou_{payment_method}`、`woocommerce_thankyou`，让网关说明和明细继续输出。
- **区块结账**分开确认主表单和订单端点。WooCommerce 11.1.2 的 Checkout 区块在直接渲染结账端点时会回退到 `[woocommerce_checkout]`，因此经典主题即使在主结账页使用区块，也应检查 PHP `thankyou.php` 和补付模板。区块主题如果加载专门的 `templates/order-confirmation.html`，则检查订单状态、摘要、商品和总额、地址以及 `woocommerce/order-confirmation-additional-information` 区块。该区块在通过权限校验后执行网关和通用 Thank You hooks，保留它才能继续输出相应扩展内容。用真实测试订单核对最终加载路径。
- **状态和权限**由 WooCommerce 校验订单 key、当前用户、游客邮箱验证和订单访问。主题直接使用核心交给模板的订单与状态。订单已收到、正在处理、待付款和付款失败分别呈现，支付指引以网关为准。访问确认页或刷新页面仅渲染结果。扣款、改单、发信和业务发货由原有的支付及订单事件处理。
- **必测**使用本地测试订单覆盖游客和登录成功返回、待付款或线下付款说明、失败后的可用重试、刷新确认页、缺失或错误 key、其他账户访问，以及游客邮箱验证。确认无权访问时不会泄露姓名、地址、邮箱、商品和总额。显示订单编号、币种、折扣、运费、总额、商品变体及定制内容时，以真实订单数据核对。确认结账及确认页全程绕过整页缓存。[WooCommerce 模板层级](https://developer.woocommerce.com/docs/theming/block-theme-development/template-hierarchy/) · [项目缓存排除规则](../plugin/page-cache-plugin/README.md)

## 6. 本地验收、发布与回退

1. 先在单个本地站点安装和激活。主题可打包安装到共享 `wordpress_data` 卷，或用本地 Compose 覆盖把单一主题目录挂到 `wordpress`、`wpcli` 和 `nginx` 的相同主题路径。Nginx 需能读取 CSS、JS 和图片。源文件留在 `theme/<theme-slug>/`，保留前一版主题包。
2. PHP 文件逐个做 `php -l`；在桌面和手机尺寸完成覆盖表。交易场景使用隔离订单、测试支付和捕获邮件。至少选另一个子站复核域名、菜单、商品／媒体、币种、结账和缓存隔离。记录测试店铺、WooCommerce 版本、实际模板类型、通过或未测项。
3. 从 WooCommerce 状态页核对模板覆盖。启用整页缓存的环境中，检查公开页面的缓存响应与购物车、结账、账户、确认页的 `BYPASS`，并检查原生 `/wp-sitemap.xml`、`robots.txt` 和 REST 路由的响应类型及本站链接。
4. 发布前记录每个目标店的原主题 `stylesheet`、受影响的站点编辑器覆盖和可用的回退包。共享 WordPress 卷里覆盖同名主题文件会同时影响所有正在使用它的店。新主题按单店允许和激活，先验收指定店再扩大范围。
5. 回退时在指定店重新激活原 `stylesheet`，或在更换了同名主题文件时恢复旧版文件并检查所有使用该主题的店。部署及回退后按项目缓存指南清理受影响店铺的整页缓存。验收首页、商品、结账和订单确认。[部署说明](../DEPLOYMENT.md) · [Page Cache 运维](../plugin/page-cache-plugin/README.md)

本地 ZIP 安装示例。先将包放在 `runtime/packages/`，包内顶层目录应与 `THEME` 一致。更新已有主题包需要按上面的共享卷影响范围安排发布。[WP-CLI 单站允许主题](https://developer.wordpress.org/cli/commands/theme/enable/)

```bash
SITE='http://www.brandx.local'
THEME='example-shop-theme'
./scripts-ai/wp.sh --url="$SITE" theme install "/opt/mutisite/packages/${THEME}.zip"
./scripts-ai/wp.sh --url="$SITE" theme enable "$THEME"
./scripts-ai/wp.sh --url="$SITE" theme activate "$THEME"
./scripts-ai/wp.sh --url="$SITE" option get stylesheet
```

## 7. SEO 设置与验收

本项目所有店铺均通过网络启用的 **[SEO Control 1.5.1](../plugin/seo-control/README.md)** 统一输出全站 `<title>`、`meta description`、`canonical`、`robots`、Open Graph / Twitter Card、JSON-LD 结构化数据（`Organization`、`WebSite`、`BreadcrumbList`）及原生 `/wp-sitemap.xml` 规则。

### 7.1 主题与 SEO Control 的协作原则

- **单一输出源，禁止重复标签**：启用 SEO Control 的店铺，主题不得在 `wp_head` 中自行硬编码 `<meta name="description">`、`<link rel="canonical">`、OG/Twitter 标签或重复的 `Organization` / `BreadcrumbList` JSON-LD，只需在 `after_setup_theme` 声明 `add_theme_support('title-tag')` 并通过 SEO Control 暴露的过滤器提供目录文案与筛选识别规则。
- **标题后缀规则**：SEO Control 自动检测输出标题是否已包含站点名称（忽略大小写）；未包含且拼接 ` | 站点名称` 后不超过 70 字符时自动补全后缀，超过则保留原标题。编写手工标题时无需强行手写品牌后缀，也避免冗长截断。
- **禁止硬编码域名或占位文案**：所有 canonical、OG URL 与 Sitemap 均自动基于当前站点 HTTPS 正式地址生成；切换缓存或更新页面/商品/分类 SEO 字段时，SEO Control 会自动刷新当前店铺的 Page Cache。

### 7.2 首页与公开静态页 SEO 配置

1. **盘点公开页面**：整理目标店的首页及所有公开静态页（如 About Us、FAQ、Size Guide、Custom Jerseys 说明、Contact Us、Shipping & Returns、Privacy Policy），确认需要收录的页面；Cart、Checkout、My Account 等交易入口由 SEO Control 自动排除出 Sitemap 并维持原生 `noindex`。
2. **配置入口与字段**：
   - **首页 SEO**：在后台 **设置 → SEO Control** 填写 **Home SEO title**、**Home meta description** 与默认社交分享图（`og:image`），或通过目标站点的 WP-CLI 更新 `sitemap_control_settings` 选项中的 `home_seo_title` / `home_meta_description` / `default_og_image_id`。
   - **公开静态页 SEO**：在「页面」编辑器的 **SEO** 面板填写独立标题与描述（底层 meta key 为 `_seo_control_page_seo_title` 与 `_seo_control_page_meta_description`），也可通过 WP REST API `/wp-json/wp/v2/pages/{id}` 读写顶层字段 `seo_title` 与 `meta_description`。
   - **历史兼容说明**：旧 CourtVoro 主题曾使用 `courtvoro_seo_title` / `courtvoro_seo_description` 与 `courtvoro_home_seo_*`；SEO Control 1.5.0+ 会自动向下兼容读取。新开发主题一律直接对接 SEO Control，不再新增私有 SEO 字段。
3. **文案规范**：与页面正文语言一致，标题明确具体主题，描述用 1–2 句话基于已发布正文概括核心价值；禁止全站复用同一段通用描述、堆叠关键词或写入正文未承诺的运费/折扣/退换条件。[Google 标题指南](https://developers.google.com/search/docs/appearance/title-link) · [Google 描述指南](https://developers.google.com/search/docs/appearance/snippet)

### 7.3 Shop 页面与商品分类页 SEO 对接

1. **按店开启分类与商店 SEO**：在目标站后台 **设置 → SEO Control** 开启 **Product category SEO**（对应选项 `sitemap_control_settings['product_category_seo'] = true`）。该开关同时接管所有 `product_cat` 分类页与 `/shop/` 主目录页。
2. **逐个配置分类 SEO**：在 **商品 → 分类 → 编辑** 填写 **SEO title** 与 **Meta description**（底层 term meta 为 `_seo_control_category_title` 与 `_seo_control_category_description`），或通过 WooCommerce API `/wp-json/wc/v3/products/categories` 读写顶层 `seo_title` 和 `meta_description`。空标题回退原生分类标题，空描述在分类正文非空时可回退正文摘录。
3. **注册自定义筛选参数（关键，防止索引爆炸）**：
   - 任何使用自定义 URL 参数（如 `js_*`、`hg_*`、`cv_filter`）的主题，**必须**在主题 `inc/seo.php` 中通过 `seo_control_catalog_query_pattern` 注册自己的参数模式：

```php
add_filter('seo_control_catalog_query_pattern', static function (string $pattern): string {
    return '/^(?:orderby|js_[a-z0-9_-]+|cv_filter|hg_[a-z0-9_-]+|min_price|max_price|rating_filter|filter_stock_status|filter_[a-z0-9_-]+|query_type_[a-z0-9_-]+)$/';
});
```

   - **默认保护策略**：注册后，所有未列入精选白名单的多维筛选 URL（如 `/shop/?js_cut=player-version&js_size=l`）和排序 URL（如 `?orderby=price`）都会自动输出 `<meta name="robots" content="noindex, follow">` 并将 `<link rel="canonical">` 指向干净的 `/shop/` 或分类主 URL；空分类同样自动 `noindex`。
4. **商店页与精选筛选落地页过滤器**：
   - 如需将某个高搜索意图筛选页（如 `/shop/?js_cut=player-version` 或 `/product-category/world-cup-2026/?js_audience=kids`）提升为可索引落地页，在 **设置 → SEO Control → Featured URL whitelist** 加入该规范路径（插件会自动归一化并写入 `/wp-sitemap-scfeatured-1.xml`）。
   - 主题通过以下过滤器为 `/shop/` 主页及白名单内的精选筛选页提供独立标题、描述与 3 级面包屑 JSON-LD：
     - `seo_control_shop_seo_title( $title, $featured_url, $query )`：Shop 主页与精选 Shop 筛选页的 `<title>`；
     - `seo_control_shop_meta_description( $description, $featured_url, $query )`：Shop 主页与精选 Shop 筛选页的 `meta description`；
     - `seo_control_featured_category_metadata( $metadata, $term, $featured_url, $query )`：精选分类筛选页的 `['title' => ..., 'description' => ...]`（1.5.1+）；
     - `seo_control_shop_breadcrumb_item( $item, $shop_url )`：仅对已列入精选白名单的 Shop 筛选页补充第 3 级 `BreadcrumbList` 节点（返回 `['name' => ..., 'item' => ...]`），避免未收录筛选页产生与 `canonical` 冲突的结构化数据；同时在 `/shop/` 通过 `woocommerce_structured_data_breadcrumblist` 抑制 WooCommerce 重复输出的第 2 份 `BreadcrumbList`；
     - `seo_control_default_og_image`：按需提供商店/分类兜底 OG 分享图。
   - **页面可见内容与精选 SEO 保持一致**：列入白名单的单维筛选页（如球星页、版型页、人群页），`archive-product.php` 应同步将可见 `<h1>`、导购副标题与面包屑切换为对应主题文案，避免 `<title>` 已专属化而页面仍写着通用 `Shop`。
   - 有商品的分类首页和正常分页（`/page/2/`）保留各自 canonical；父分类即使未直接挂商品，只要其子分类有商品，也会在启用 Sitemap 规则时自动进入分类 Sitemap。

### 7.4 单商品页 SEO 配置

- **差异化标题与描述（避免模板化判重）**：
  - 搜索标题优先使用能准确区分单品的真实商品名（含球队、赛季、款式、主客场、袖长、球员等区分信息），避免跨数千个商品套用机械拼接句式。
  - `meta_description` 避免死板模板填充，建议结合商品实际属性（球队、版本/版型、适用人群、材质、尺码范围、定制能力）编写自然、差异化且 ≤160 字符的摘要；严禁写入未核实的免邮门槛、时效或授权声明。[Google 商品页描述建议](https://developers.google.com/search/docs/appearance/snippet#programmatically-generate-descriptions)
- **读写方式与兜底**：
  - 在 **商品 → 编辑商品 → SEO** 或通过 WooCommerce `/wp-json/wc/v3/products`、`/wp-json/wc/v3/products/batch` 的顶层 `seo_title` 和 `meta_description` 维护（底层 post meta 为 `_seo_control_product_seo_title` 与 `_seo_control_meta_description`；可变商品写在父商品）。提交 `""` 清空后恢复默认行为。
  - 主题可通过 `seo_control_product_description_facts( $facts, $product )` 注入领域属性（如版型、人群、袖长），在个别新品未手写描述时作为安全兜底。[商品与媒体 API](PRODUCT-MEDIA-API-GUIDE.md)
- **结构化数据与规范网址**：公网抽查普通商品、可变商品、定制商品、缺图或缺货商品，核对父商品唯一 canonical、`og:type="product"`、`og:image:alt` 与 WooCommerce `Product` JSON-LD 中的价格、币种、库存和评价是否与页面实测一致。[Google 商品结构化数据指南](https://developers.google.com/search/docs/appearance/structured-data/product)

### 7.5 开发期隔离与公网发布验收清单

1. **开发/导入阶段隔离**：未准备对外收录的新站，保持 `blog_public=0`（阻挡搜索引擎索引）与按需开启 `woocommerce_coming_soon=yes`；正式上线前再一次性切回 `blog_public=1`、关闭 Coming Soon，并清理当前站 Page Cache。
2. **公网匿名响应逐类抽检**：以未登录访客请求正式 HTTPS 域名，检查以下 6 类 URL 的 HTTP 状态码与 `<head>` 源码（确认无重复 `<title>` / `meta description` / `canonical`，无本地域名或占位文案）：
   - **首页 `/`**：HTTP `200`，唯一 `<h1>`，`<title>` / `meta description` / `canonical` 为本站正式 HTTPS，`Organization` + `WebSite` JSON-LD 完整；
   - **Shop 主页 `/shop/`**：HTTP `200`，由 `seo_control_shop_seo_title` / `meta_description` 输出专属 SEO，canonical 指向 `/shop/`；
   - **未列白名单筛选页（如 `/shop/?js_cut=player-version`）**：HTTP `200`，筛选结果生效，`robots` 包含 `noindex`，`canonical` 干净回指 `/shop/`；
   - **商品分类页（父分类 + 叶子球队分类）**：HTTP `200`，命中分类独立 SEO 标题与描述，canonical 为当前分类地址，`BreadcrumbList` 无二次转义 HTML 实体；
   - **单商品页（含普通/可变/定制）**：HTTP `200`，命中单品 `seo_title` 与 `meta_description`，父商品 canonical 唯一，`Product` JSON-LD 准确；
   - **交易页与 Sitemap**：`/cart/`、`/checkout/`、`/my-account/` 返回 `X-Page-Cache: BYPASS` 且不出现在 `/wp-sitemap.xml`；正式上线（`blog_public=1`）后核对 `/robots.txt`、`/wp-sitemap.xml` 及分类/商品子地图全部使用正式域名。[Google canonical 指南](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls)

## 8. 首页活动和优惠

[Campaign Manager](../plugin/campaign-manager/README.md)（2.0.0）在网络启用，作为 **Network 级纯数据活动引擎 + 内置 HTML 活动落地页** 服务所有子站。各店在 **Campaigns** 独立配置排期、主视觉、选品与落地页 HTML（`/campaign/{slug}/`），网络后台支持年度模板批量下发至子站。

主题开发时按「**声明支持 → 按需调用只读 Data API → 使用主题自有组件渲染**」接入，不耦合插件样式与固定版位：

```php
// 1. 在 functions.php 声明主题支持与缓存作用域（'home' 或 'sitewide'）
add_action( 'after_setup_theme', static function (): void {
    add_theme_support( 'mutisite-campaign', array(
        'scope' => 'home',
        'slots' => array( 'hero', 'products' ),
    ) );
} );

// 2. 在首页或任意模板按需读取当前主活动（停用插件或无活动时返回 null，回退品牌默认内容）
$campaign = function_exists( 'mutisite_campaign_current' ) ? mutisite_campaign_current() : null;
if ( $campaign ) {
    // 语义字段：$campaign['badge'], $campaign['title'], $campaign['summary'], $campaign['offer_note']
    // 自动推导链接：$campaign['cta_url']（自定义 URL -> /campaign/{slug}/ -> 分类页）、$campaign['cta_label']
    // 图片数据：$campaign['image']（含 url/width/height/alt）或 mutisite_campaign_hero_image( $campaign )
    // 时间元数据：$campaign['starts_at'], $campaign['ends_at'], $campaign['remaining_seconds']
    $products = mutisite_campaign_products( $campaign, 8 ); // 返回 WC_Product[]，直接用主题自己的商品卡渲染
}
```

- **常用只读接口**：`mutisite_campaign_current()`（主活动）、`mutisite_campaigns_active()`（全部进行中活动，供轮播用）、`mutisite_campaign_upcoming()`（下场预告）、`mutisite_campaign_get( $id_or_slug )`、`mutisite_campaign_products( $campaign, $limit )`、`mutisite_campaign_url( $campaign )`。完整字段字典与 5 类场景代码模板见 [Campaign Manager 使用与主题开发指南](../plugin/campaign-manager/README.md)。
- **内置 HTML 活动落地页**：每个活动自动拥有 `/campaign/{slug}/`（以及 `/campaign/` 统一跳转入口）。主题无需开发落地页即可通过插件兜底模板继承当前主题的 `get_header()` / `get_footer()`；如需定制外壳，在主题根目录添加 `single-mshop_campaign.php` 即可接管。
- **转义与兼容**：纯文本用 `esc_html()`，链接用 `esc_url()`，主题保留唯一首页 `<h1>`，活动模块用 `<h2>`。旧版接口 `mutisite_campaign_active()` 与 `mutisite_campaign_render_*()` 完整保留兼容，且 `campaign.css` 仅在调用渲染函数或使用兜底落地页时按需加载。
- **缓存验收**：插件按主题声明的 `scope` 自动将 `X-Accel-Expires` / `s-maxage` 对齐到下一次活动切换与优惠到期的较早时间。验收时先用匿名 GET 产生 `HIT`，再跨过开始/结束时间，核对首页回退、落地页非活动期策略与子站隔离。

### 读取当前店铺的 WooCommerce 优惠

主题通过现有 Auto Apply Coupons 的展示函数取得免邮及自动折扣。活动插件提供活动文案、素材和商品选择。结账的实际优惠、适用条件和到期时间继续在 WooCommerce 优惠券及配送配置管理。

```php
$offers = function_exists( 'sa_aacscwc_offer_cards' ) ? sa_aacscwc_offer_cards() : array();
$note = function_exists( 'sa_aacscwc_offer_note' ) ? sa_aacscwc_offer_note() : '';

if ( $offers ) {
    echo '<ul>';
    foreach ( $offers as $offer ) {
        printf( '<li><strong>%s</strong> %s</li>', esc_html( $offer['title'] ), esc_html( $offer['detail'] ) );
    }
    echo '</ul>';
    if ( $note !== '' ) {
        echo '<p>' . esc_html( $note ) . '</p>';
    }
}
```

- 每张卡包含 `kind`、`title` 和 `detail`。`kind` 为 `shipping` 或 `discount`，可用来选择样式。`sa_aacscwc_offer_note()` 返回实际适用说明。金额和币种已按当前店格式化，购物车和结账仍以 WooCommerce 计算结果为准。
- 普通页面可以用 `[sa_aacscwc_offers]`。配送说明使用 `sa_aacscwc_free_shipping_copy()` 或 `[sa_aacscwc_shipping_offer]`。既有主题的 `mutisite_offer_cards()` 与 `mutisite_offer_note()` 是兼容入口，新接入优先用上述函数。 [优惠配置与验收](AUTO-APPLY-COUPONS-REPLACEMENT.md)
