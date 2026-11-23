# 页面缓存 Cookie 绕过清单及官方依据

核对日期：2026-11-23，Asia/Taipei。适用于 Page Cache 1.1.0 的“已知私有状态绕过，其他合法 Cookie 默认允许”策略。下列名称是规则，不包含任何用户 Cookie 值。`*` 仅表示末尾前缀匹配。

## 内置保护

| 名称 / 规则 | 官方描述的用途 | 本插件处理与依据 |
| --- | --- | --- |
| `wordpress_*` | WordPress 认证、登录、恢复模式、测试 Cookie | 保守绕过整个前缀。认证和登录会改变用户身份及前台内容；测试 Cookie 本身不证明已登录，但一并绕过。[核心常量](https://developer.wordpress.org/reference/functions/wp_cookie_constants/)、[Cookie 手册](https://developer.wordpress.org/advanced-administration/wordpress/cookies/) |
| `wordpressuser_*`、`wordpresspass_*` | 核心保留的旧版用户/密码 Cookie 名称 | 保守兼容旧名称。[核心常量](https://developer.wordpress.org/reference/functions/wp_cookie_constants/) |
| `wp-settings-*` | 用户界面偏好；官方说明可能影响前台 | 保守绕过，包括 `wp-settings-time-*`。[Cookie 手册](https://developer.wordpress.org/advanced-administration/wordpress/cookies/) |
| `wp-postpass_*` | 密码保护内容的访问状态 | 绕过，避免带密码权限的内容进入公共缓存。[核心实现](https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-includes/pluggable.php)、[官方 WP Super Cache 实现](https://github.com/Automattic/wp-super-cache/blob/trunk/wp-cache-phase2.php) |
| `comment_author_*` | 评论姓名、邮箱、网址预填 | 保守绕过，避免把预填数据复用给其他访客；含 email/url 名称。[Cookie 手册](https://developer.wordpress.org/advanced-administration/wordpress/cookies/)、[WP Super Cache](https://github.com/Automattic/wp-super-cache/blob/trunk/wp-cache-phase2.php) |
| `wp_woocommerce_session_*` | 查找顾客购物车数据的会话标识 | 绕过。[WooCommerce 缓存配置](https://developer.woocommerce.com/docs/best-practices/performance/configuring-caching-plugins/) |
| `woocommerce_cart_hash`、`woocommerce_items_in_cart` | 购物车内容和变动状态 | 绕过，不根据数量为 0 就放行。[WooCommerce 缓存配置](https://developer.woocommerce.com/docs/best-practices/performance/configuring-caching-plugins/) |
| `woocommerce_recently_viewed` | 最近浏览商品组件 | 当前实现未按历史拆分缓存，保守绕过。[WooCommerce Cookie](https://woocommerce.com/document/woocommerce-cookies/) |
| `store_notice*` | 店铺公告关闭状态 | 保守绕过；若某站完全通过浏览器处理公告，可在未来适配器中另行评估。官方仅说明用途，并非要求所有缓存方案一律绕过。[WooCommerce Cookie](https://woocommerce.com/document/woocommerce-cookies/) |
| `PHPSESSID` | PHP 默认会话 Cookie | 保守绕过；发布时还加入实际 `session_name()`。[PHP 手册](https://www.php.net/manual/en/session.configuration.php) |

WordPress 的 AUTH_COOKIE、SECURE_AUTH_COOKIE、LOGGED_IN_COOKIE、TEST_COOKIE、RECOVERY_MODE_COOKIE、USER_COOKIE、PASS_COOKIE 若被改名，会加入精确规则；WooCommerce 的 `woocommerce_cookie` 过滤器生成的实际名称同样加入。实际名称必须在发布规则时可用。模板运行后才改变 session 名称的功能，需要提前登记自定义绕过规则。

## 已知语言、币种和税费状态

本插件当前只按 URL/店铺/版本缓存，没有按这些 Cookie 值建立不同 HTML 副本，因此内置保守绕过。**官方说某 Cookie 能与其他缓存产品兼容，并不表示本插件可以忽略它。** 若改为按语言路径/币种维度缓存，需要单独适配。

| 规则 | 来源、用途与官方链接 |
| --- | --- |
| `pll_language` | Polylang 默认语言 Cookie。自定义 PLL_COOKIE 常量也会加入；false 不额外生成名称。[PHP 常量](https://polylang.pro/documentation/support/developers/php-constants/)、[浏览器语言重定向](https://polylang.pro/documentation/support/guides/detect-the-browser-preferred-language/) |
| `wp-wpml_current_language`、`wp-wpml_current_admin_language_*` | WPML 当前语言、管理语言。[官方清单](https://wpml.org/documentation/support/browser-cookies-stored-wpml/) |
| `_icl_visitor_lang_js`、`_icl_visitor_chosen_lang*` | 访客浏览器语言、主动选择的语言；多站名称可能带站点 ID。[官方清单](https://wpml.org/documentation/support/browser-cookies-stored-wpml/) |
| `client_currency`、`client_currency_language` | WCML 当前币种和语言关联币种。按 2026-10-23 官方清单记录，不能仅靠旧版网络文章猜名称。[官方清单](https://wpml.org/documentation/support/browser-cookies-stored-wpml/) |
| `_wcml_order_currency`、`_wcml_reports_currency`、`_wcml_dashboard_currency` | WCML 订单、报表和后台币种偏好；通常限于后台，若收到仍保守绕过。[官方清单](https://wpml.org/documentation/support/browser-cookies-stored-wpml/) |
| `aelia_cs_selected_currency` | Aelia 当前币种。[开发商缓存指南](https://aelia.freshdesk.com/support/solutions/articles/3000042591) |
| `aelia_customer_country`、`aelia_customer_state`、`aelia_tax_exempt` | Aelia 国家、地区和免税状态，可能改变价格/税费。[开发商缓存指南](https://aelia.freshdesk.com/support/solutions/articles/3000042591) |

Aelia 官方建议按上述维度拆分动态缓存，且地理定位首访可能要求完全跳过缓存。本插件暂未实现这些维度，因此在启用这类首访个性化时，还应禁用该店公共 HTML 缓存或开发专门适配；**只收集 Cookie 无法解决无 Cookie 首访时按 IP/请求头变化的内容。** 已有 WooCommerce geolocation 模式继续不存储 HTML。

## 按功能评估的项目

| 功能 | 依据及接入方式 |
| --- | --- |
| YITH 愿望清单 | 开发商说明访客愿望清单使用 Cookie 会话。[YITH 官方](https://yithemes.com/themes/plugins/yith-woocommerce-wishlist/)。缓存厂商的官方适配文档给出 `yith_wcwl_session_`，也说明可通过 AJAX 模式兼容缓存。[WP Rocket 官方](https://docs.wp-rocket.me/article/875-using-wp-rocket-with-yith-woocommerce-wishlist)。启用服务端个性化时添加 `yith_wcwl_session_*`，并排除愿望清单页面；不要仅凭 Cookie 名猜测新版本行为。 |
| 自定义会员价、推荐、A/B 实验、币种/语言插件 | 没有一套覆盖所有插件的统一 Cookie 名称。启用前查生产者和服务端使用方，在店铺后台添加完整名称或末尾 * 前缀。Cookie 名和值均不应被剥离。 |
| Cookie 同意管理 | 先检查是否通过浏览器动态执行，还是根据同意 Cookie 在服务器生成不同 HTML。仅后者需要绕过/拆分 HTML 缓存；不能把所有同意 Cookie 一律列成必须绕过。[CookieYes 官方兼容指引](https://www.cookieyes.com/troubleshooting-guide/) |

## 统计 Cookie 默认允许

`_ga`、`_ga_<标识>` 用于 GA4 用户/会话统计；Sourcebuster `sbjs_*` 用于订单来源归因。本次切换后，不再需要穷举这些名称，也不按其值分割公共缓存。其他合法且未命中内置/店铺规则的 Cookie 同样允许。[GA4 官方用途](https://support.google.com/analytics/answer/11397207?hl=en)、[WooCommerce 归因说明](https://woocommerce.com/document/order-attribution-tracking/)。如果自定义业务开始用这些 Cookie 改变服务器 HTML，也要登记绕过规则。

## 实现和验收边界

- 必须在 Nginx 查缓存前识别私有状态，不能仅靠 WordPress 的 is_user_logged_in()：HIT 时 PHP 不运行。
- 每店规则由 PHP 合并内置、实际名称、后台自定义项和插件扩展项，编译为 exact / prefix 数据，随该店 state v2 发布给 njs。管理员不能删除内置项。
- Cookie 名称大小写敏感；点号按 PHP 规范化行为一并匹配下划线形式；数组名、编码名称、控制字符和异常格式保持绕过。不会记录 Cookie 值。
- 保存自定义规则会更新当前店铺缓存版本；其他店不变。配置保存需要管理员权限和有效 nonce。
- 仍排除 Cart、Checkout、My account、后台/登录、REST、查询参数、非 GET/HEAD 等；响应 Set-Cookie/private/no-store、非 HTML/200 不入缓存。
- 新功能上线前测试：匿名、功能 Cookie、功能 + GA Cookie、另一个访客、冷请求及已有 HIT；检查价格/身份/预填数据不互串。修改绕过名单后必须切换缓存版本。

此清单是有来源的基线和扩展流程，不是对所有 WordPress 插件及未来 Cookie 名称的穷举保证。
