# Page Cache Cookie 排查

2026-11-23，Asia/Taipei。正式 1.1.0 采用已知私有状态绕过策略；其余合法 Cookie 默认允许。完整内置名单、官方依据和功能接入边界见 [Cookie 参考文档](../plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md)。1.0.0 的所有 Cookie 绕过和 1.0.1 的七项来源追踪放行已由新策略替代，历史发布记录保留在 DEPLOYMENT.md。

## 先核对实际请求

1. 新无痕会话，F12 → Network，保留日志，关闭 Disable cache，正常导航；避免强制刷新附带 no-cache。
2. 选择首页或目标页的主文档请求，记录 URL、方法、Request Headers 的 Cookie 名称，以及响应 X-Page-Cache / X-Page-Cache-Version、Cache-Control、Set-Cookie、CF-Cache-Status。不记录/共享 Cookie 值。
3. Application 是当前存储状态，不等于该请求发送的 Cookie：JavaScript 可能在响应后才写入，域名/路径可能使其不发送，HttpOnly Cookie 又不出现在 document.cookie 中。以主文档请求头为准。
4. Cookie 命中内置或该店额外规则，BYPASS 是预期结果；GA/广告/未知 Cookie 本身不再构成绕过原因。
5. 还需排查查询参数、私有页面、Authorization、客户端 no-cache、Coming soon、非公开站点、地理定位，以及响应 Set-Cookie/private/no-store、非 200/HTML。MISS 不代表已写入，需后续 GET HIT；HEAD 未命中不写入。

## 新增个性化功能

上线前在本地测试首页 → 商品 → 加购/清空 → 登录/退出，以及实际存在的币种/语言/会员/推荐流程。比较每步新增 Cookie、页面内容和响应头，追查写入方与服务端读取方；不能仅根据名字判断。

凡 Cookie 会改变公开 HTML，先到店铺「工具 → Page Cache → Cookie 绕过规则」添加名称或末尾 * 前缀。保存会更新当前店铺版本，不需 reload；内置项保留。对于没有 Cookie 就按 IP/地区/请求头变化的功能，应先禁用该店公共 HTML 缓存或开发变体适配。

验收须覆盖已有 HIT 与冷请求：访客 A、访客 B、匿名、功能 Cookie + GA。确认不复用姓名/评论预填/价格/币种/会员内容，购物车与账户继续动态。Cookie 原样传递，不为统计标识拆分缓存。

当前没有新增 Cookie 值日志或诊断响应头。新增第三方个性化插件时按此流程补规则，官方 Cookie 文档作为有来源的基线，不是所有插件的穷举保证。
