# 后台 IP 白名单

适用于本项目 WordPress Multisite。Compose 将 MU 插件以只读方式挂载到 WordPress 和 WP-CLI。
「网络后台 → 设置 → 后台 IP 白名单」允许超级管理员维护全网共用的 IPv4、IPv6 和 CIDR 名单，
并显示当前请求的可信 IP。白名单仍需通过 WordPress 登录和权限检查。

## 请求规则

| 入口 | 强制模式下的处理 |
|---|---|
| 各店后台、网络后台及后台表单 | 校验 IP，拒绝时返回不缓存的 `403` |
| `wp-login.php` | 校验 IP。白名单外允许持有当前会话有效 `log-out` nonce 的退出动作，以及 WordPress 前台受密码保护内容的 `POST action=postpass` 表单。若退出目的地是登录页或后台，改为该站首页 |
| `admin-ajax.php` / `admin-post.php` | 未登录请求可调用在 `admin_init` 之前注册的公开 `nopriv` 动作。已登录的请求仅放行审查过的前台动作，包括 WooCommerce 的购物车、优惠券、配送、结账和变体 AJAX。管理动作继续校验 IP |
| 公开 REST、WooCommerce Store API、`?wc-ajax=`、支付回调、账户与结账页面 | 由现有 WordPress、WooCommerce 和支付插件处理。对外部 REST 请求，已认证的管理请求校验 IP |
| 商品及媒体自动化 | WooCommerce `/wc/v3` 的密钥认证和 `/media-manager/v1`、`/wp/v2/media` 的 WordPress 应用程序密码认证继续走现有路由权限 |
| 评论、计划任务、后台目录下的静态资源 | 由现有入口处理。Nginx 直接服务的静态资源无需加载 WordPress |

新增已登录顾客用的共享动作时，先检查处理函数和权限，再用
`mutisite_admin_ip_frontend_ajax_actions` 或 `mutisite_admin_ip_frontend_post_actions` 过滤器加入动作名。
例如在受控插件里将经审查的 `shop_frontend_profile` 加入 AJAX 名单。

```php
add_filter('mutisite_admin_ip_frontend_ajax_actions', static function (array $actions): array {
    $actions[] = 'shop_frontend_profile';
    return $actions;
});
```

公开回调由实现它的插件负责输入校验、nonce 或签名。顾客账户登录和密码重置使用 WooCommerce
「我的账户」入口。如果某个主题或插件改用 WordPress 核心登录表单，需先切到顾客入口再启用强制模式。

## 配置可信代理

1. 保持容器上游绑定到 `127.0.0.1:8087`。`contabo2` 的宿主 Nginx 在 A、B、C 三个域名的虚拟主机
   校验原始连接来源，保留 ACME 验证路径。使用 [Contabo2 宿主机代理配置](../../nginx-host/contabo2.animecats.online.conf) 前，
   从经核对的 `/etc/nginx/mutisite-shop-cloudflare-realip.inc` 生成
   `/etc/nginx/mutisite-shop-cloudflare-geo.inc`，将每条 `set_real_ip_from CIDR;` 转为 `CIDR 1;`。
   更新 Cloudflare 官方 IPv4、IPv6 网段时同时更新两份文件，验证 Nginx 配置后再重载。
   宿主 Nginx 仅在真实 IP 模块成功还原访客地址时设置 `X-Mutisite-Client-IP`，覆盖入站同名头。
2. 经宿主代理发一条真实请求，从 `docker compose logs --tail=30 nginx` 查容器 Nginx 看到的对端 IP，
   写入 `runtime/admin-ip/trusted-proxies.conf`。使用单个精确地址，IPv4 用 `/32`，IPv6 用 `/128`。
   文件采用 Nginx `geo` 格式，每行类似 `192.0.2.10/32 1;`。该 IP 是容器看到的宿主代理对端，
   管理员地址单独录入插件。Docker 网络重建后重新核对对端。
3. 在该环境的 `.env` 设置 `ADMIN_IP_TRUSTED_PROXIES_FILE=./runtime/admin-ip/trusted-proxies.conf`。
   使用 `docker compose run --rm --no-deps nginx nginx -t` 验证容器配置，再运行
   `docker compose up -d --wait wordpress nginx`。宿主 Nginx 配置也需通过 `nginx -t` 后重载。
   默认信任文件为空，PHP 只读容器 Nginx 写入的专用 FastCGI 参数。
4. Cloudflare 对后台、登录和管理 API 路径绕过缓存。若启用 Pseudo IPv4，应选择保留原始 IPv6 访客地址的模式。
   本地 Apache vhost 会覆盖同一头为真实连接对端地址，仅供本机测试。更新本地 Apache 配置需通过 `httpd -t` 后重载。

## 开关与验证

插件初始模式为 `off`。运行以下命令，把示例 IP 换成实际浏览器公网出口 IP。

```bash
./scripts-ai/wp.sh admin-ip add 203.0.113.42
./scripts-ai/wp.sh admin-ip observe
./scripts-ai/wp.sh admin-ip status
docker compose logs --tail=100 wordpress
```

`observe` 只记录本应拦截的入口类别、站点与可信 IP。用不同真实出口验证网络后台中的 IP、三店登录、
前台账户、退出、购物车、结账、支付回调及自动化，再执行 `./scripts-ai/wp.sh admin-ip enable`。
从白名单外验证后台拒绝且退出、前台 AJAX 正常。也应测试直连源站和伪造转发头。

## SSH 恢复

已有地址全失效时，SSH 到主机并进入项目目录，执行 `./scripts-ai/wp.sh admin-ip add 新出口IP`。
确认登录后可用 `./scripts-ai/wp.sh admin-ip remove 旧IP` 清理。强制模式下至少保留一条名单，
后台页面也会阻止删掉当前连接唯一匹配的地址。代理链故障时可先执行
`./scripts-ai/wp.sh admin-ip disable`，修复后重新观察并启用。

如果 MU 插件报错到 WP-CLI 无法启动，用已验证的版本回滚。需要临时停用时，以下方式可在 SSH 中
只为 WordPress 服务替换只读挂载。此时后台依赖原有 WordPress 登录权限，修复后立即恢复正常挂载。

```bash
mkdir -p runtime/admin-ip
printf '%s\n' '<?php' > runtime/admin-ip/recovery.php
ADMIN_IP_MU_PLUGIN_FILE=./runtime/admin-ip/recovery.php docker compose up -d --wait --no-deps --force-recreate wordpress
docker compose exec -T nginx nginx -s reload
# 修复后恢复原始挂载
docker compose up -d --wait --no-deps --force-recreate wordpress
docker compose exec -T nginx nginx -s reload
```

## 本地回归

在独立 Compose 环境使用 `COMPOSE_PROJECT_NAME=mutisite-ipqa-…`、独立端口、
`NETWORK_URL=https://admin-ip-a.test`、`WP_ADMIN_USER=admin` 和 `WP_ENVIRONMENT_TYPE=local`。
安装 Multisite 后建立映射站 `https://admin-ip-b.test` 和子目录站 `sub`。
测试以 loopback 发布端口模拟代理，可信代理文件填入容器日志中实际观察到的该连接对端。
在隔离环境网络启用 Media Manager 后运行以下命令。测试会改写测试网络的白名单并创建测试顾客和商品。

```bash
docker compose --env-file "$qa_env" cp tests/admin-ip/fixture.php wordpress:/var/www/html/wp-content/mu-plugins/ipqa-fixture.php
python3 tests/admin-ip/test-http.py "$qa_env"
```
