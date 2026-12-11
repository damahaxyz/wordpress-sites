# Mutisite Shop 开发指引

- 开发、修改、评审或部署本项目的 WordPress 主题前，先完整阅读 [主题开发与验收规范](docs/THEME-DEVELOPMENT.md)。先确认目标店铺的实际主题、WooCommerce 版本、页面分配和渲染方式，再选择实现入口。
- 涉及 WooCommerce 或 WordPress 邮件的样式、内容、模板或投递时，先阅读 [事务邮件样式与投递指南](docs/EMAIL-STYLING.md)。
- 新建、改版或发布公开页面时，按 [SEO 设置与验收](docs/THEME-DEVELOPMENT.md#7-seo-设置与验收) 逐页配置搜索标题和描述，并在正式域名复核 canonical、索引状态和 Sitemap。
- 在目标本地店铺或隔离测试环境验收商品、购物车、结账、订单确认和我的账户。测试订单、测试邮件和主题激活按对应文档的环境与店铺范围执行。
- `scripts/` 放主题发布、插件发布和备份入口及备份辅助脚本。其它脚本放在 `scripts-ai/`，容器辅助脚本放在 `scripts-ai/container/`。
