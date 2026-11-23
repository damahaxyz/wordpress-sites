# Tikool Page Cache 分析及独立版设计

## 原实现所在文件

- `tikool-shop/plugin/tikool-plugin/includes/class-page-cache.php`：内容更新事件、版本文件写入、后台工具和 CLI。
- `tikool-shop/plugin/tikool-plugin/includes/class-plugin.php`：插件激活和功能启动。
- `tikool-shop/nginx/conf.d/default.conf`：FastCGI 缓存区、缓存 key 和绕过条件。
- `tikool-shop/nginx/cache-watch.sh`：轮询版本文件校验值、校验 Nginx 配置后平滑重载。
- `tikool-shop/compose.yaml`：把同一状态目录挂载给 PHP、CLI、Nginx，将缓存文件放入独立卷。

本次只读取 Tikool 源码，没有修改 Tikool 的业务插件或线上服务。

## 原版如何工作、如何使用

缓存内容由 Nginx 存储，插件承担失效管理。原版缓存 key：

```nginx
fastcgi_cache_key "$scheme|$tikool_cache_method|$host|$request_uri|$tikool_cache_generation";
```

PHP 在保存公开文章/商品、分类、库存、菜单、主题设置或软件更新后，将同一请求内的多次变更合并到 `shutdown`，更新共享目录中的 `generation.conf`：

```nginx
set $tikool_cache_generation "时间戳-随机UUID";
```

这个文件是 Nginx 配置片段，保存缓存版本。URL 不变而版本改变时，后续请求使用新 key，原缓存无法命中。旧文件并未当场删除，由 Nginx 缓存管理器回收。

监听脚本每 2 秒比较文件 `cksum`，不是监听产品表或图片目录。有变化才执行 `nginx -t` 和 `nginx -s reload`。该 reload 是平滑换 worker，并非停止整个服务；但批量更新仍可能产生频繁重载。Nginx 配置不会自动随文件变化重新读取，所以原版这种实现需要监听者或等效的部署动作。

后台入口：**工具 → Tikool Page Cache**，另有管理员工具栏的 Clear page cache。CLI 在该 Compose 使用的官方 WP-CLI 镜像中要显式调用 `wp`：

```bash
cd /path/to/tikool-shop
docker compose --profile tools run --rm -T wpcli wp tikool page-cache status
docker compose --profile tools run --rm -T wpcli wp tikool page-cache purge
```

状态页/CLI 中版本已写入，不等于 Nginx 已读取；还应检查监听进程、配置语法和匿名 GET 的 `X-Tikool-Cache` 响应头。原版需要 Compose 中的 watcher 启动命令、可写共享版本目录和缓存卷同时部署。

## 原 Nginx 策略

| 设置 | 原值 / 行为 |
|---|---|
| 缓存区 | `TIKOOL_PAGE_CACHE:32m` |
| 磁盘容量 | 512 MB |
| 默认 200 响应 TTL | 10 分钟 |
| 闲置时间 | 60 分钟 |
| 方法 | GET / HEAD，HEAD 使用 GET 的 key |
| 绕过请求 | 非 GET/HEAD、任何 query string、Authorization、指定 WordPress/WooCommerce Cookie |
| 绕过 URL | 默认英文 cart、checkout、my-account、后台/登录/cron、wp-json、wc-api、根 feed |
| 更新并发 | cache lock，后台更新，错误/更新期间允许 stale |
| 失效范围 | 共用一个 generation，切换后所有域名的旧版本都不再使用 |

Nginx 默认会尊重 Set-Cookie、Cache-Control、Vary 等响应头；不能为追求 HIT 而忽略这些规则。原版额外的 Lightpanda / YITH 请求拦截及 Tikool 私有顾客照片路径属于特定业务，不应复制到别的店铺。

## 独立版的选择

无需照搬“改配置 + reload”。最终采用 **官方 njs 动态版本 + FastCGI Cache**：

```mermaid
flowchart LR
    A[商品/库存/内容修改] --> B[WordPress 合并当前请求的失效事件]
    B --> C[原子更新当前店铺 JSON 版本]
    D[匿名页面请求] --> E[njs 读取店铺路由及当前版本]
    C --> E
    E --> F[按域名 / URL / 店铺版本查 FastCGI Cache]
    F --> G[HIT 直接返回 HTML]
    F --> H[MISS 进入 PHP 生成新 HTML]
```

当前官方 `nginx:1.28-alpine` 镜像已经包含 njs 动态模块，实测版本 Nginx 1.28.3 / njs 0.9.6。无需增加 Lua、Python 监听进程、Docker socket、Nginx Plus 或第三方 purge 模块。

| 项目 | Tikool 原版 | page-cache-plugin |
|---|---|---|
| 产品变更后的通知 | 写 Nginx 配置片段 | 原子写每店 JSON |
| 版本生效 | 监听约 2 秒并 reload | 后续请求直接读取 |
| 商品更新是否重载 worker | 是 | 否，已实测 worker PID 不变 |
| 店铺隔离 | key 有 Host，共用失效版本 | 独立店铺版本，支持域名映射及子目录 |
| 首页 / Shop / 分类 | 按匿名请求规则缓存 | 明确支持，商品变化让当前店全部页面失效 |
| Cookie | 已知会话 Cookie 绕过 | 已知私有状态 Cookie 绕过，其他合法 Cookie 默认允许；各店可补充规则 |
| 私有 WC URL | 固定英文前缀 | 固定前缀 + 自动读取 WooCommerce 当前页面 URL + PHP 语义判断 |
| 缓存准入 | Nginx 请求条件与原响应头 | 再要求 PHP 明确允许、店铺版本匹配、200、HTML |
| 过期商品价格 | 可能使用 stale | 不启用错误/更新期间的 stale 返回 |
| 安全边界 | PHP 写入可被 Nginx include 的文本 | PHP 只写严格校验的数据，配置只由部署提供 |

JSON 状态目录在 Web 根目录外，UID 33 可写，Nginx 只读挂载。文件为 0644、目录为 0755：内容仅为公开域名/路径和版本元数据，需要让 Nginx worker 读取，不含账号密码。Nginx 的 HTML 缓存卷不挂给 PHP。

`routes.json` 按最长路径匹配店铺，避免子目录请求误用主店。匹配店铺的状态文件缺失、损坏或不匹配会绕过，不能回退到主店缓存。注册表采用锁和原子替换，避免两店同时修改造成路由丢失。

版本号在缓存 key 中保留了并发优势：正在生成旧页面的请求仍属于旧 key，后续请求不再使用它。存储响应还须匹配 PHP 返回的店铺版本，版本切换中的不一致响应不会写入新版本。

## 其他方案的取舍

- **直接删除缓存目录**：实现看似简单，但要求共享 Nginx 写权限，存在正在生成旧页面的请求在删除之后重新写回的问题；按店铺精确删除也需要目录布局配合。
- **Nginx purge 接口**：可以避免 reload，但需要商业功能或额外的 purge 模块，并维护接口授权及 URL / 关联页面失效关系。
- **WordPress 静态 HTML 插件**：也是可行方案，但要更换缓存写入/读取、过期回收和 Multisite 适配方式。现有环境已经使用 FastCGI Cache，动态版本改动更集中。

njs 方案的代价是请求中读取小状态文件，而不进入 PHP；本实现每个符合条件的动态请求读取路由与当前店铺两个 JSON，适合当前少量店铺。站点数量大到路由文件明显增大时，应基于实际压测再优化共享内存路由索引，避免盲目扩大规模。

## 适用范围和实际状态

缓存对象是匿名公开 HTML，包括首页。站点 Coming soon 未关闭时，功能不会把该店页面写入缓存。登录、会话或未知 Cookie、query string、账户/购物车/结账/API、密码保护、404 等保持动态。1.0.1 精确放行 WooCommerce 的 `sbjs_current`、`sbjs_current_add`、`sbjs_first`、`sbjs_first_add`、`sbjs_migrations`、`sbjs_session`、`sbjs_udata`；Nginx 请求准入和 njs 路由共用判断，PHP 独立校验一致规则。Cookie 原样保留，来源追踪继续工作。自定义地区/会员/一次性 nonce 内容须通过额外排除规则处理。

缓存不是 Redis 对象缓存，也不是 CDN 缓存。外层 Nginx 保持仅做 HTTPS 代理，勿再叠加未协调清理的 `proxy_cache`；Cloudflare 不应另外强制缓存整站 HTML，否则源站 purge 无法清掉边缘副本。静态图片、CSS、JS 的缓存可继续保留。

本地验证后，已于 2026-11-07（Asia/Taipei）部署并网络启用正式 A / B / C 的插件及容器 Nginx 配置。正式全局缓存开关为 1；三店 Coming soon 状态保留，公开 HTML 暂不写入缓存。部署及上线记录见 [DEPLOYMENT.md](../DEPLOYMENT.md)。

2026-11-22 更新：正式网络插件已升级至 1.0.1，精确放行 7 个 WooCommerce 来源追踪 Cookie。A 店已开放、B/C 保持 Coming soon；本地 80 项与正式 19 项 HTTP 检查通过。后续排查见 [Cookie 排查说明](PAGE-CACHE-COOKIE-AUDIT.md)。

## 官方依据

- [Nginx FastCGI 模块：缓存 key、绕过、响应头和回收](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html)
- [Nginx njs 安装与动态模块加载](https://nginx.org/en/docs/njs/install.html)
- [ngx_http_js_module：js_import / js_set / js_var](https://nginx.org/en/docs/http/ngx_http_js_module.html)
- [njs File System API](https://nginx.org/en/docs/njs/reference.html#fs)

2026-11-23 更新：1.1.0 已正式采用私有状态绕过名单，规则由 PHP 编译到每店 state v2，njs 查缓存前使用同一份规则。内置及自定义私有项优先于 GA/统计 Cookie；详见 [官方 Cookie 参考](../plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md)。
