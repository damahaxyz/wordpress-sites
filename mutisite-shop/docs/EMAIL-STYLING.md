# Mutisite Shop 事务邮件样式与投递指南

订单邮件由 WooCommerce 生成，订单状态、收件人、通知类型和渲染由 WooCommerce 及相关扩展管理。网站主题负责浏览器中的商品、结账和 Thank You 页面。WooCommerce 的邮件设置可以同步部分主题颜色，也支持经典 PHP 邮件模板覆盖。本项目将邮件品牌配置保存在各店设置中，需要代码时放在独立插件，方便单独发布、回退和切换主题。[WooCommerce 邮件设置](https://woocommerce.com/document/configuring-woocommerce-settings/emails/) · [主题开发规范](THEME-DEVELOPMENT.md)

WordPress 核心的账户和密码通知有自己的发送流程。顾客从 WooCommerce「我的账户」或 WordPress 登录入口申请找回密码时，分别测试实际收到的邮件。FluentSMTP 负责 `wp_mail` 的投递连接、路由和日志。邮件渲染与发件连接分别验收。[项目部署记录](../DEPLOYMENT.md) · [FluentSMTP 安装及投递](https://fluentsmtp.com/docs/installing-fluent-smtp/)

CourtVoro 当前邮件方案见 [CourtVoro Email Style](../plugin/courtvoro-email-style/README.md)：独立插件、每店开关，仅覆盖经典邮件共用头尾并追加内联样式；业务模板和通知投递保持原生。2026-12-01 已在本地 WooCommerce 11.2.2 完成捕获及响应式预览，并经授权发布到 A 店；实际收件箱投递需另行验证。

## 1. 先确认目标店的邮件模式

打开目标店后台 **WooCommerce → 设置 → 电子邮件**，确认通知的启用状态、主题、标题、HTML／纯文本类型和实际发件配置。再到 **WooCommerce → 设置 → 高级 → 功能**，确认 **Email improvements** 和 **Block email editor** 是否启用。这两个开关各自影响设置或渲染，预览时还要确认当前这封邮件走的是哪套模板。

本地可用下列命令核对功能状态。脚本按 `--url` 进入指定子站。

```bash
SITE='http://www.brandx.local'
./scripts-ai/wp.sh --url="$SITE" eval '
$features = \Automattic\WooCommerce\Utilities\FeaturesUtil::class;
foreach (["email_improvements", "block_email_editor"] as $feature) {
    printf("%s=%s\n", $feature, $features::feature_is_enabled($feature) ? "on" : "off");
}'
```

## 2. 将邮件样式对齐店铺品牌

1. 在目标店的 **电子邮件 → 邮件模板／调色板** 设置 Logo、页脚、主色、外层和正文背景、正文和页脚文字颜色。视功能开关设置 Logo 宽度、对齐和字体。选择「与主题同步」可以复用 WooCommerce 识别到的颜色。需要在换主题后保留相同品牌效果时，使用手动色值，并把邮件与主题共用的颜色、Logo 和字号记录在该店品牌配置中。
2. 使用该店可公开访问的 HTTPS Logo URL、清晰的备用文字及邮件客户端支持的系统字体栈。邮件样式用适合邮件客户端的表格布局和内联 CSS，主题的 `style.css`、网页字体和 JS 不会随邮件发送。预览窄屏、深色模式和图片被拦截时的可读性。
3. 逐封设置标题与正文的附加文字，保留 WooCommerce 支持的占位符。用订单通知预览检查样式和数据；投递测试使用受控收件箱。每店独立设置并核对 Logo、店名、页脚、链接和发件地址。[WooCommerce 邮件设置及调色板](https://woocommerce.com/document/configuring-woocommerce-settings/emails/)

## 3. 需要代码时的实现入口

### 经典 HTML 邮件

只改样式时，在专用插件中用 `woocommerce_email_styles` 追加样式。WooCommerce 11.1.2 的经典 HTML 渲染会将邮件实例作为第二个参数，并尝试把 CSS 内联。下面是仅改顾客「订单处理中」邮件的示例。选择器按当前渲染版本的 HTML 核对，示例颜色替换为目标店品牌色。

```php
add_filter('woocommerce_email_styles', static function ($css, $email) {
    if ($email->id !== 'customer_processing_order') {
        return $css;
    }

    return $css . "\n#template_header { background-color: #25304a; color: #ffffff; }\n";
}, 10, 2);
```

布局调整优先使用邮件 hooks，例如 `woocommerce_email_before_order_table` 或 `woocommerce_email_after_order_table`。检查回调的 `$sent_to_admin`、`$plain_text`、`$email` 和订单类型，分别处理收件人及格式。确需改经典模板结构时，从运行版本的 WooCommerce `templates/emails/` 复制最少文件到独立插件，用 `wc_get_template` 过滤器只映射明确列出的 `emails/...` 文件，校验本地文件存在并保留 `@version`。避免全局替换其他扩展的邮件路径。WooCommerce 也支持 `theme/<slug>/woocommerce/emails/` 覆盖，排查模板优先级时要检查是否已有主题覆盖。[WooCommerce 自定义邮件 CSS](https://woocommerce.com/document/custom-email-css/) · [WooCommerce 模板覆盖说明](https://developer.woocommerce.com/docs/theming/theme-development/classic-theme-developer-handbook)

| 经典模板 | 负责内容 |
|---|---|
| `emails/email-header.php`、`email-footer.php`、`email-styles.php` | 共用邮件框架与样式，变更会影响多种邮件。 |
| `emails/customer-processing-order.php`、`customer-completed-order.php`、`customer-on-hold-order.php` | 顾客处理、完成、保留状态通知。 |
| `emails/customer-invoice.php`、`customer-refunded-order.php`、`customer-note.php` | 订单详情／付款链接、退款、顾客备注。失败、取消通知按当前店启用状态检查。 |
| `emails/admin-new-order.php`、`admin-cancelled-order.php`、`admin-failed-order.php` | 管理员通知，独立验证收件人与内容。 |
| `emails/customer-new-account.php`、`customer-reset-password.php`、`plain/` | WooCommerce 账户通知及对应纯文本渲染。纯文本需保留可读内容和可用链接。 |

模板保留邮件头尾、订单详情、订单元数据和顾客信息的原有 hooks。商品定制值由 [Product Personalization 插件](../plugin/product-personalization-plugin/README.md) 写入订单行 `product_personalization`，沿用 WooCommerce 的订单行元数据展示，使用测试订单确认变体和 `007` 等值完整输出。金额、地址、付款链接和下载链接从当前店 WooCommerce 对象及原有模板生成。更新 WooCommerce 后把独立插件的模板与新上游文件逐个比较，经典主题的模板状态页可能只识别主题内的覆盖。

### 区块邮件

当前通知使用 Block Email Editor 时，从该店的电子邮件设置进入对应通知的编辑器，在已保存的邮件模板中改布局、颜色、Logo 和文字。保留动态订单内容、地址、按钮和占位符。WooCommerce 11.1.2 的默认区块邮件源码在 `templates/emails/block/`，站点已保存的模板及扩展可能改变实际结果。经典模板覆盖和 CSS 示例需在区块模式下分别实测，区块编辑器预览和实际送达的邮件都要检查。应用上游模板更新前，先保留当前版本并核对变更。[WooCommerce 邮件设置与区块模板更新](https://woocommerce.com/document/configuring-woocommerce-settings/emails/) · [WooCommerce 11.1 邮件编辑器说明](https://developer.woocommerce.com/2026/08/18/woocommerce-11-1-pre-release/)

## 4. 测试、上线与回退

- **渲染测试**在本地或隔离环境使用测试客户、测试订单和邮件捕获工具。覆盖顾客处理中／保留／完成／退款、付款链接、管理员新订单、账户注册与找回密码。失败、取消、部分退款、发货、下载等按启用的通知补测。使用实际交易触发一次，并核对站点域名、订单编号、状态、变体、定制文字、优惠、运费、税费、币种、总额、地址和链接。保留 HTML 与纯文本样本，记录时隐藏邮箱、地址、订单 key 和重置令牌。
- **客户端测试**至少核对 Gmail、Outlook 和一个移动端邮箱。检查窄屏和长商品名、深色模式、图片加载失败、按钮点击、纯文本回退，以及 A／B／C 的品牌与链接隔离。预览、模拟捕获、实际投递分别记录结果。
- **投递验证**在 FluentSMTP 检查目标店实际发件身份、服务连接和路由，再向受控测试邮箱发送。使用邮件日志排查送达和失败，使用 WooCommerce 预览和测试订单排查渲染。主题发布与邮件配置发布可分开安排。
- **回退**发布前保存各店现有邮件设置、区块模板内容和代码版本。回退时恢复对应店设置或区块模板，或回退邮件插件版本，随后重新预览并用受控收件箱验证。WooCommerce 和 FluentSMTP 的通知及投递配置分别维护。
