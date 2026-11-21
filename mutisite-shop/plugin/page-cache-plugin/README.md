# page-cache-plugin

独立的 WordPress Multisite / WooCommerce 页面缓存协调插件。基于 Tikool 的按版本失效思路重新实现，使用 **Nginx FastCGI Cache + 官方 njs 动态读取版本**。商品更新不需要监听脚本或重载 Nginx，不依赖 tikool-plugin。

## 缓存哪些页面

匿名、无 Cookie、无查询参数、没有 Authorization 的公开 GET HTML 页面：**首页、Shop 页、商品分类页、商品详情页，以及 About / FAQ 等普通页面**。只存储 HTTP 200 HTML。

购物车、结账、账户、登录/后台、REST / WooCommerce API、带参数请求、POST、Range、密码保护页面和 404 不缓存。WooCommerce 自定义购物车/结账/账户网址也自动识别。Coming soon、非公开站点、WooCommerce 地理定位模式不写入页面缓存。响应中的 `Set-Cookie`、`private` / `no-cache` / `no-store`、`Vary` 仍由 Nginx 正常处理。

默认所有 Cookie 都绕过，包含统计或第三方 Cookie，优先保证个性化页面正确；“匿名访客”不代表一定能 HIT。不要单独放宽 Nginx 或 PHP 一侧的 Cookie 规则。

## 自动失效

商品、价格、库存、变体、定时促销、商品分类、公开文章/页面、导航、评论、主题/软件更新及常见显示设置变化，会在当前请求结束时合并更新版本。

一次商品修改会让**当前店铺整站的 HTML 缓存**失效，包括首页、Shop、分类页和商品详情页。A 店版本变化不会改变 B、C 店版本。网络级软件和站点拓扑变化会同步网络。

每店状态在共享卷中的 `site-<ID>.json`，路由在 `routes.json`。插件原子写入数据；njs 在请求中读当前路由和版本，将版本加入缓存 key。旧缓存文件留给 Nginx 按 TTL、闲置时间和容量限制回收。删除站点保留禁用路由记录，防止子目录落到主店缓存。

Nginx 每个符合条件的动态请求读取两个小 JSON 文件，不进入 PHP 就能 HIT；没有定时轮询、外部监听进程或配置文件生成。普通商品更新无需 reload；首次部署、修改 Nginx/njs 代码或环境开关时仍需校验并重载/重建容器。

## 安装前提

**只在后台安装 ZIP 不会启用页面缓存。** 还需部署项目的：

- `nginx/nginx.conf`：加载 `ngx_http_js_module.so`，保留环境变量。
- `nginx/conf.d/page-cache.conf`：HTTP 层缓存区、动态版本和绕过规则。
- `nginx/conf.d/default.conf`：PHP location 中启用 FastCGI Cache。
- 本插件 `nginx/page-cache.mjs`，及 Compose 中独立的状态卷和缓存卷。

当前项目默认镜像 `nginx:1.28-alpine` 已实测含官方 njs 模块（Nginx 1.28.3 / njs 0.9.6）。自定义镜像必须自行提供兼容的模块，否则 `nginx -t` 会失败。

部署包中的 `nginx/examples/` 由打包脚本自动附带当前项目配置，便于查看；实际服务器应使用项目 Compose 挂载配置。

```bash
# 在 mutisite-shop 项目目录生成安装包。
./scripts/package-page-cache.sh
./scripts/wp.sh plugin install /opt/mutisite/packages/page-cache-plugin.zip --activate-network
./scripts/wp.sh page-cache status --all --format=json
```

默认 `PAGE_CACHE_ENABLED=0`。完整的首次部署、正式站更新、启用与回退步骤见项目 `DEPLOYMENT.md` 的 Page Cache 章节。

## 管理

后台：单店 **工具 → Page Cache**；网络后台 **设置 → Page Cache**。管理员可清当前店，超级管理员可清全网络。界面“状态已发布”表示 JSON 写入成功，实际缓存仍需检查 HTTP 响应头。

```bash
./scripts/wp.sh --url=https://www.courtvoro.com page-cache status
./scripts/wp.sh --url=https://www.courtvoro.com page-cache purge
./scripts/wp.sh page-cache purge --all
./scripts/wp.sh --url=https://www.courtvoro.com page-cache disable
./scripts/wp.sh --url=https://www.courtvoro.com page-cache enable
```

批量导入前可 `disable` 当前店，完成后 `enable`；禁用期间普通内容变化不反复生成版本，重新启用会发布新版本，读取最新内容。

`purge` / `enable` / `disable` 的 `--all` 作用于全网络；不传 `--all` 只操作 `--url` 指定店铺。CLI 不传 URL 时是默认主站。状态目录位于 Web 根目录之外，PHP 用户可写、Nginx 只读；Nginx 缓存卷不交给 PHP 删除。

## 验收

用无 Cookie 的 GET 连续访问同一 URL，不带 `?`：

```bash
curl -sS -D - -o /dev/null https://www.courtvoro.com/
curl -sS -D - -o /dev/null https://www.courtvoro.com/
```

`X-Page-Cache: MISS` → `HIT` 表示写入并命中；`BYPASS` 表示请求绕过。重复 MISS 通常表示响应不允许存储，应检查 Coming soon、站点公开状态、地理定位、Cache-Control 和 Set-Cookie。

`X-Page-Cache-Version` 为“店铺 ID-版本”。修改商品后应改变，同时首页/Shop/分类页重新 MISS → HIT；另一个店铺应保持原版本。HEAD 可读已有 GET 缓存，HEAD 未命中不写入，避免空响应污染 GET。

默认有效期 10 分钟、缓存上限 512 MB、闲置清理 60 分钟；不在错误时继续提供 stale 价格。Redis Object Cache、浏览器静态资源缓存和 Cloudflare CDN 是不同层，页面 purge 不会清它们。

## 扩展与边界

使用专用数据表或直接 SQL 的自定义导入不会自动触发 WordPress 更新事件，完成后须手动调用 purge。调用 `wp_update_post`、WooCommerce CRUD/REST、原生价格/库存/图片元数据更新会触发自动失效。

动态推荐、地区定价、会员内容或会在 HTML 中输出一次性 nonce 的自定义页面，需要明确排除。插件允许额外收紧缓存范围：

```php
add_filter('pcp_cacheable_request', static function ($cacheable) {
    if (is_page('personal-recommendations')) {
        return false;
    }
    return $cacheable;
});
```

这个过滤器只能禁止额外页面，不能把已判定为私有的请求重新设为可缓存。更改自定义排除规则后执行 `page-cache purge`，清掉规则修改前的版本。

正常停用插件会发布禁用状态，下一请求即绕过旧缓存。不要直接删活跃插件文件而跳过停用；卸载保留选项。状态卷丢失/损坏时会绕过缓存，修复权限后执行 `page-cache purge --all` 重建；恢复数据库后也应执行该命令。
