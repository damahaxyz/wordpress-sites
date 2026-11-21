# Mutisite Shop 主题开发与验收规范

每次开发或修改店铺主题前，先读本文件。主题源码位于 `theme/<theme-slug>/`，安装文件由网络共享，激活以单个店铺为单位。事务邮件另见 [邮件样式与投递指南](EMAIL-STYLING.md)。

## 1. 开发前核对目标店铺

项目是原生 WordPress Multisite，WooCommerce 网络启用，商品、订单和店铺配置分站管理。开发基线是 Compose 的 WordPress 7.0 / PHP 8.3 镜像，以及仓库安装包中的 WooCommerce 11.1.2。首次配置店铺时脚本会激活经典主题 Storefront。已有站点可以使用其他主题，实际版本和页面配置以目标店为准。[Compose 配置](../compose.yaml) · [初始化脚本](../scripts/container/configure-site.php) · [环境说明](../README.md)

在本地项目目录执行以下只读检查。`SITE` 按目标切换到 Brand X、Y 或 Z 对应的本地域名。迁移主题前记录当前的 `stylesheet`，它也是回退所需的主题目录名。

```bash
SITE='http://www.brandx.local'
./scripts/wp.sh site list --fields=blog_id,url
./scripts/wp.sh --url="$SITE" core version
./scripts/wp.sh --url="$SITE" plugin list --fields=name,status,version
./scripts/wp.sh --url="$SITE" theme list --fields=name,status,version
./scripts/wp.sh --url="$SITE" option get stylesheet
./scripts/wp.sh --url="$SITE" eval '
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
- 若设计要求商品购买区省略 SKU、分类和标签，用单品摘要 hook 移除对应展示块，保留商品数据和分类导航。将变体下拉展开为选项按钮时，可同步原生 `select` 的值、默认选中和可用组合，并由 WooCommerce 更新价格、库存、图片与变体 ID。选项要可用键盘操作，脚本未加载时仍可看到下拉框。测试多属性、不可用组合、清除选择和实际加购，包含达到 WooCommerce AJAX 变体阈值的商品时，也走一遍该路径。

### 区块主题

- 用 `theme.json` 管理颜色、字体和间距，使用 `templates/`、`parts/` 和 `patterns/` 交付模板。优先用全局样式和区块支持的样式配置。少量补充 CSS 限定作用域，避免依赖区块内部 DOM 层级。
- 如覆盖 `templates/page-cart.html` 或 `templates/page-checkout.html`，保留 `core/post-content`，让分配给当前站点的页面内容提供 Cart 或 Checkout 区块。订单确认单独检查 `templates/order-confirmation.html`；站点编辑器保存到数据库的模板会优先于主题文件，需要确认正在测试哪份模板。[WooCommerce 区块模板层级](https://developer.woocommerce.com/docs/theming/block-theme-development/template-hierarchy/) · [购物车与结账区块样式](https://developer.woocommerce.com/docs/theming/block-theme-development/cart-and-checkout/) · [WordPress 模板存储](https://developer.wordpress.org/themes/templates/introduction-to-templates/)

### 商品定制兼容

[Product Personalization 插件](../plugin/product-personalization-plugin/README.md) 的商品输入框通过 `woocommerce_before_add_to_cart_button` 输出在标准商品表单里。自建区块或 AJAX 加购界面时，先验证该 hook 是否执行；如果自行渲染输入框，要通过现有 Store API 提交 `personalization_text`，由插件完成校验。保留错误提示和商品行元数据。以简单商品、可变商品、空值、`007`、同款不同文字分行，以及下单后订单详情和邮件仍能看到定制值作为验收用例。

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
./scripts/wp.sh --url="$SITE" theme install "/opt/mutisite/packages/${THEME}.zip"
./scripts/wp.sh --url="$SITE" theme enable "$THEME"
./scripts/wp.sh --url="$SITE" theme activate "$THEME"
./scripts/wp.sh --url="$SITE" option get stylesheet
```
