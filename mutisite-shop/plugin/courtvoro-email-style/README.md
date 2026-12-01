# CourtVoro Email Style 1.0.0

CourtVoro 黑色、米白和球场橙邮件外框。独立于主题发布，使用经典 WooCommerce HTML 邮件；不替换订单、退款、金额、地址、商品行或账户邮件内容模板。适配实际 WooCommerce 11.2.2，PHP 8.1+，兼容 HPOS。

## 启用与品牌范围

安装后只在目标店启用；即使网络启用，各店默认也不开启品牌布局。在该店「WooCommerce → 设置 → 电子邮件」底部开启 **CourtVoro email layout → Brand styling**。它是固定的 CourtVoro 视觉方案，Logo 和页脚从该店原生邮件设置读取；未配置 Logo 时使用插件内的 CourtVoro PNG。Logo 来自现有主题 SVG，未引入外部字体、脚本或图床。按钮、表格和外框配色在 `assets/email.css` 维护。

原生邮件配色建议同步为：主色 `#9b3a20`、外层 `#faf9f7`、正文背景 `#ffffff`、文字 `#22201e`、页脚文字 `#615c57`。Logo 224px。页脚仍保留本店原设置和 WooCommerce 占位符，附加商店、已发布 Contact Us 页面和已配置隐私页链接。不会自动变更发件人、SMTP、通知开关或其他店设置。

仅映射 `emails/email-header.php`（上游 @version 10.7.0）和 `emails/email-footer.php`（10.4.0）；业务模板和扩展路径继续由 WooCommerce 选择。关闭品牌布局可回到原生模板；启用 Block Email Editor 时自动退出，保留区块邮件自身布局。升级 WooCommerce 后需比较这两个上游模板。

## 通知与账户

- 顾客和管理员 HTML 通知共用框架，顾客订单处理中、保留、完成、退款和备注邮件附加原生订单入口；管理员不添加顾客按钮。
- 付款链接和账户令牌沿用原生模板。纯文本邮件内容不增加 HTML 或按钮。
- WordPress 登录入口的重置密码邮件仅为**当前店 customer 角色**套用同一外框，保留原收件人、主题、正文和重置 URL；管理员及非顾客通知不变。已有 HTML 密码邮件不重复包装。
- 不调用支付、改订单状态或发送测试邮件。邮件投递继续由现有 WooCommerce / WordPress 和 FluentSMTP 完成。

## 验收与限制

`scripts/container/courtvoro-email-style-qa.php` 只允许本地 A 店 CLI，创建临时订单、商品、优惠券和顾客，以捕获回调截断全部邮件；验证完成清理测试数据。66 项检查覆盖订单通知、付款链接、部分/全额退款、注册、WooCommerce / WordPress 找回密码、纯文本、变体和定制 `007`、优惠、运费、金额、地址、访客订单入口、B/C 隔离、扩展模板及区块模式退出。

`scripts/verify-courtvoro-email-style.mjs` 使用本地 Playwright / Chrome 检查 15 封邮件在 320、390、1120px 下的布局和资源，保存深色及屏蔽图片预览。移动端隐藏商品缩略图、保留全部文字，并将地址上下排列。桌面邮件约 23KB，不加载网页 CSS。当前验收为浏览器模拟和本地捕获；真实 Gmail、Outlook、移动邮箱收件箱投递尚未验证，各客户端强制变色和旧 Outlook 圆角支持可能不同。

证据位于 `qa/email-style-1.0.0/`，预览中的订单 key 和重置令牌已脱敏。安装包 `runtime/packages/courtvoro-email-style-1.0.0.zip`。

## 发布和回退

发布前备份目标店邮件品牌选项、插件激活状态及已有同名文件；只在 A 店激活并开启布局。原生邮件功能开关、通知启用状态、标题、附加内容、收件人和 FluentSMTP 设置保持原样。安装后从 WooCommerce 原生邮件预览验收，再按授权向受控收件箱测试实际投递。不要使用正式客户订单触发测试。

回退时停用本店插件，恢复快照中原生 Logo / 调色板设置即可；不回滚数据库、订单或 SMTP 配置。插件没有卸载时删除业务数据的逻辑。
