# Page Cache 官方 Cookie 绕过清单

核对日期：2026-11-23，Asia/Taipei。

完整清单、每项官方来源、内置保护、按功能评估项和数据隔离验收要求见 [插件内 Cookie 参考文档](../plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md)。此文档随插件 ZIP 一起分发，便于其他店铺部署和审计。

1.1.0 改为已知私有状态绕过，其余合法 Cookie 默认允许。内置 WordPress、WooCommerce、PHP 会话，以及已知语言/币种状态保护；每店可添加个性化功能的名称/前缀。Cookie 名和值仍原样传递。

官方清单不是对所有第三方插件的穷举，新增个性化功能时须审核 Cookie、无 Cookie 首访、请求头/IP/地区和页面路径。HIT 不执行 PHP，绕过规则必须在 Nginx 查缓存前生效。
