# Mutisite Shop

独立的 WordPress Multisite + WooCommerce 环境，沿用本仓库的 Docker Compose 架构。
保留用户创建的目录名 `mutisite-shop`。默认以子目录建立子店铺，也支持首次安装时选择子域名。

正式环境已部署至 `root@mutisite-shop`，主站为 https://www.courtvoro.com，子店铺为
https://www.hoopvero.com 和 https://c.animecats.online。
正式凭据、HTTPS、备份及运维方式见 [DEPLOYMENT.md](DEPLOYMENT.md)。

## 当前本地环境

已按本机测试用途初始化并启动，底层为子目录网络，两个子站通过原生域名映射使用独立域名：

| 站点 | 地址 | 角色 |
|---|---|---|
| Brand X | http://www.brandx.local | 主店铺 / 网络主站 |
| Brand Y | http://www.brandy.local | 独立域名子店铺 |
| Brand Z | http://www.brandz.local | 独立域名子店铺 |

网络后台为 http://www.brandx.local/wp-admin/network/，各店后台在各自域名的 `/wp-admin/`。
超级管理员用户名 `network_admin`，随机密码保存在本机 `.env` 的 `WP_ADMIN_PASSWORD`。
三个站点使用共享网络用户表，登录 Cookie 分属各自域名，需要分别登录。
当前管理员邮箱为本地测试占位地址 `admin@brandx.local`；实际接收邮件前需在后台改为真实邮箱。

本机 `/etc/hosts` 原已包含这三个域名指向 `127.0.0.1`，因此无需改动 hosts。
本机 Homebrew Apache 通过 `/opt/homebrew/etc/httpd/httpd.conf` 中的 Include 加载本地虚拟主机。
仓库源码位于 [nginx-host/apache.local-domains.conf](nginx-host/apache.local-domains.conf)，
将上述三个域名转发至 `127.0.0.1:8087`。安装到新路径时，Include 使用该文件的绝对路径。
当前测试环境使用 HTTP，`.env` 中的 `WP_ENVIRONMENT_TYPE=local`。
容器内域名解析通过 `NETWORK_INTERNAL_HOST`、`STORE_Y_INTERNAL_HOST`、`STORE_Z_INTERNAL_HOST`
三个 Nginx 网络别名提供。

已安装 WooCommerce `11.1.2`、Redis Object Cache `3.0.0` 和 Storefront `4.6.2`。
另已安装并网络启用 FluentSMTP `2.4.5`、Google Analytics for WooCommerce `2.4.4`，
Brand X / Y / Z 均可使用；发信服务凭据及各店铺的 GA4 Measurement ID 待在后台配置。
三个店铺均已建立商店、购物车、结账、账户页面；币种、税费、物流和支付仍可在各店后台配置。

| 服务 | 默认地址 |
|---|---|
| Nginx HTTP，上层 HTTPS 代理的 upstream | `127.0.0.1:8087` |
| MariaDB，供 SSH Tunnel | `127.0.0.1:3313` |
| Redis | 仅容器内部可访问 |

项目名、数据库、数据卷和 Redis 前缀独立于其他 shop。现有 `group-shop` 的配置和数据不参与初始化。

## 脚本目录

| 目录 | 用途 | 常用入口 |
|---|---|---|
| [`scripts/`](scripts/) | 发布与备份 | `deploy-theme.sh` 发布主题，`deploy-plugin.sh` 发布插件，`backup*.sh` 备份与传输 |
| [`scripts-ai/`](scripts-ai/) | 初始化与维护 | 环境初始化、建站、WP-CLI、打包、数据迁移、固定版本发布和验收 |

容器辅助脚本集中在 `scripts-ai/container/`，由 Compose 以只读方式挂载到 `/opt/mutisite/scripts-ai`。

## 首次安装

需要 Docker Engine、Docker Compose v2、Bash、Python 3、curl。

```bash
cd /Users/dodo/Documents/wordpress-sites/mutisite-shop
./scripts-ai/init-env.sh
```

初始化脚本生成权限为 `0600` 的 `.env`，内含三个不同的随机密码。已存在的文件会保留。
本目录已运行过此步骤并完成上面的本地初始化。以下是新环境的安装说明。
数据库和管理员密码保存在本机 `.env`，不提交 Git。

编辑 `.env`：

```dotenv
NETWORK_URL=https://your-domain.com
WP_ADMIN_EMAIL=you@your-domain.com
NETWORK_TITLE="Your Store Network"
SUBDOMAIN_INSTALL=0
```

`NETWORK_URL` 必须为根域名 URL，不附加端口。`SUBDOMAIN_INSTALL=0` 产生
`your-domain.com/shop-a/`；`1` 产生 `shop-a.your-domain.com`，需要额外的泛域名 DNS 和证书。
选好后再安装，已有网络不能通过修改这个值切换网址结构。

```bash
docker compose config --quiet
docker compose pull
./scripts-ai/setup.sh
```

`setup.sh` 先检查域名、管理员邮箱和密码，从官方源下载所需 ZIP 包至忽略 Git 的
`runtime/packages/`，再启动数据库、Redis 和 WordPress，使用
`wp core multisite-install` 建立真正的网络数据库；随后安装并网络启用 WooCommerce、
Redis Object Cache，安装并网络允许 Storefront，初始化主店铺。
最后启动 Nginx。重复运行会保留已有管理员、商品、订单和已初始化店铺的设置。
脚本拒绝自动转换已有单站点，也会检查数据库中的域名、协议及网络模式是否与配置一致。

网络后台：`https://your-domain.com/wp-admin/network/`。管理员用户名见
`WP_ADMIN_USER`，首次密码见 `.env` 的 `WP_ADMIN_PASSWORD`。
安装后修改 `.env` 密码不会重置现有管理员密码；请在后台重置。

## HTTPS 与域名

容器 Nginx 配置位于 `nginx/`，宿主机代理配置位于 `nginx-host/`。
AlexHost 上 CourtVoro 和 HoopVero 的站点配置位于 [nginx-host/alexhost/](nginx-host/alexhost/)。
正式源站由容器内的 Nginx 提供 TLS，部署依赖见 [HTTPS 与路由](DEPLOYMENT.md#https-与路由)。
如由宿主机代理终止 HTTPS，在代理上配置域名和证书，保留 `Host` 和 `X-Forwarded-Proto`，
再转发至 `127.0.0.1:8087`。容器内已有子目录 Multisite 的后台和静态资源重写规则。

仅内层 Nginx 接受可信主机代理转发的协议头。保持默认 loopback 监听；如把
`HTTP_BIND_IP` 改为外部地址，需要在外层建立等效的可信代理边界。
新增独立映射域名时，也要将该域名的 DNS、证书和主机代理指向本环境，再在网络后台更改子站地址。

## 新增店铺

```bash
./scripts-ai/create-site.sh shop-a "Shop A"
./scripts-ai/wp.sh site list --fields=blog_id,url
```

脚本创建子站、初始化 WooCommerce 数据表和商店/购物车/结账/账户页面，并启用 Storefront。
WooCommerce 网络启用使新站能载入插件，但每个店铺的币种、地区、税费、物流、支付方式
仍需到该店后台分别配置。直接从网络后台创建的子站，可补跑：

```bash
./scripts-ai/wp.sh --require=/opt/mutisite/scripts-ai/prepare-store.php --url=https://your-domain.com/shop-a/ eval-file /opt/mutisite/scripts-ai/configure-site.php
```

创建具有独立域名的子店铺可传第三个参数，脚本同时写入子站域名和该站的 `home` / `siteurl`：

```bash
./scripts-ai/create-site.sh shop-b "Shop B" https://another-domain.com
```

DNS、主机代理和证书须覆盖新域名。上面的三个本地域名已完成对应的 hosts、代理和域名映射。

各店铺商品、订单、库存和商店设置独立保存；此初始化不提供跨店铺同步或统一购物车。
WordPress 用户表由网络共享，用户的站点权限分别分配。

## 自定义代码

开发或修改店铺主题前，先读 [主题开发与验收规范](docs/THEME-DEVELOPMENT.md)。
订单通知、找回密码等邮件的品牌样式与投递流程见 [事务邮件样式与投递指南](docs/EMAIL-STYLING.md)。

`theme/` 和 `plugin/` 预留自定义代码，目前不挂载空目录覆盖 WordPress 内置目录。
默认 Storefront、WooCommerce 和 Redis Object Cache 安装在本项目的 `wordpress_data` 卷中。
增加自定义主题/插件时，将其子目录分别挂载到 `wordpress` 与 `wpcli`；Nginx 也需只读挂载，
以便读取静态资源。主站和子站的 URL 由数据库分别维护，配置中不固定 `WP_HOME` / `WP_SITEURL`。

默认只有 Redis 对象缓存，没有 Nginx 整页缓存，购物车、结账、账户和 REST 请求直接进入 WordPress。
首次下载安装的插件/主题版本由 `.env` 中的 `*_VERSION` 决定，默认 `latest`；需要可重现部署时
在首次运行前改为已验证版本。下载包由主机 curl 获取，再由 WP-CLI 从挂载的本地 ZIP 安装，
避免本地代理/Docker DNS 返回的特殊地址被 WordPress 下载校验拒绝。
同名缓存包会复用；重复 setup 不自动更新已安装插件或主题。

WP-CLI 只连接 backend 网络，以兼容本机旧版 Docker Compose 的临时容器多网络连接时序。
数据库绑定 loopback，Redis 不发布宿主机端口。

## 运维

```bash
docker compose ps
docker compose logs --tail=100
./scripts-ai/wp.sh core is-installed --network
./scripts-ai/wp.sh plugin list
./scripts-ai/wp.sh redis status
./scripts/backup.sh
```

备份包括整个网络数据库、所有店铺的 `wp-content` 及 SHA-256 校验文件，写入忽略 Git 的
`backups/`。另行安全保存 `.env` 和部署配置。数据库与文件并非同一时刻快照，有订单写入时
应在维护窗口做一致性备份。`docker compose down` 保留数据；`down -v` 会删除本项目的数据卷。

高级：`MUTISITE_ENV_FILE=/absolute/path/to/test.env ./scripts-ai/setup.sh` 可为脚本指定独立环境文件；
该文件务必使用独立 Compose 项目名、端口和凭据。直接执行 Docker Compose 时也要显式指定
相同的 `--env-file`。

## 官方参考

- [WordPress Multisite 安装命令](https://developer.wordpress.org/cli/commands/core/multisite-install/)
- [WordPress Nginx Multisite 重写规则](https://developer.wordpress.org/advanced-administration/server/web-server/nginx/)
- [WooCommerce 多站点安装](https://woocommerce.com/document/installing-uninstalling-woocommerce/)

## SEO Control

[SEO Control](plugin/seo-control/README.md) 管理 WordPress 原生 Sitemap、WooCommerce 商品标题与描述和分类 SEO。正式网络使用 1.4.2，插件入口为 `seo-control/seo-control.php`。通过商品编辑器的 **SEO** 面板或商品 API 维护手工 SEO 标题和描述，各店可在 **设置 → SEO Control** 启用分类 SEO。 [商品 API 用法](docs/PRODUCT-MEDIA-API-GUIDE.md#商品-seo-标题) · [发布记录](DEPLOYMENT.md#seo-control-142-自动标题后缀)

## 媒体文件夹插件

交给 AI 或脚本的商品上传、媒体管理及定制接口说明见 [商品与媒体 API 交接手册](docs/PRODUCT-MEDIA-API-GUIDE.md)。

正式 A / B / C 店及本地测试网络已启用 `media-manager-plugin` 1.1.5。
各店独立管理分层逻辑文件夹，支持原生媒体网格、列表、商品图片选择弹窗、批量移动及按商品查看主图/相册/变体图。
A 店已有的 413 张 Celtics 导入图片已归入 `ATLANTIC / Boston Celtics`；文件 URL、附件 ID、商品图片引用保持不变。

源码与 API 使用说明见 [plugin/media-manager-plugin/README.md](plugin/media-manager-plugin/README.md)。
1.1.2 支持上传前按 SHA-256 批量查图，每次最多 200 个哈希。可复用本店附件、按哈希登记跨店共享原图，或上传并指定本店文件名，见[商品上传前按 SHA-256 查图](docs/PRODUCT-MEDIA-API-GUIDE.md#商品上传前按-sha-256-查图)。
1.1.3 在网络后台的「设置 → 共享图片」提供预览、哈希搜索、引用店铺和删除操作。详见[网络后台管理共享图片](plugin/media-manager-plugin/README.md#网络后台管理共享图片)。
1.1.4 已为线上 A 店 12,142 个旧附件补建共享索引，按 SHA-256 去重后有 10,085 张共享原图，见[线上迁移记录](DEPLOYMENT.md#media-manager-114--a-店旧图登记2026-11-12asiataipei)。
1.1.5 将公开上传图片的 URL 改为各店的 `/media/`。旧图片 URL 在源站以 301 跳转，图片和缩略图仍由 Nginx 从原存储位置提供。
接口使用各店域名的 `/wp-json/media-manager/v1/`，认证为 WordPress 应用密码；
A 店文件夹 ID 为 `77`（ATLANTIC）和 `78`（Boston Celtics）。目录与商品分类独立，后续导入/上传应显式指定目录。

## 独立页面缓存

新增 `plugin/page-cache-plugin/`，支持首页、Shop、分类、商品及普通公开页面的 Nginx FastCGI 缓存。
采用官方 njs 动态读取店铺版本，商品/库存更新自动使当前店整站页面缓存失效，不需要监听进程或 reload Nginx。
本地已网络安装并验证，默认 `PAGE_CACHE_ENABLED=0`；正式 A / B / C 已网络启用且全局开关为 1。A 店已开放，B/C 保持 Coming soon。2026-11-23 更新至 1.1.0，采用已知私有状态绕过、其余合法 Cookie 默认允许的策略，GA 无需逐项放行；后台可按店铺添加个性化 Cookie 名称/前缀。[官方规则参考](plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md)。[Cookie 排查方法](docs/PAGE-CACHE-COOKIE-AUDIT.md)。正式环境部署及上线记录见
[DEPLOYMENT.md](DEPLOYMENT.md#page-cache独立插件与-nginx-njs-部署)，设计与原 Tikool 用法见
[页面缓存分析](docs/PAGE-CACHE-ANALYSIS.md)，日常管理及排除规则见
[插件说明](plugin/page-cache-plugin/README.md)。

## 后台 IP 白名单

网络级 MU 插件统一保护各店和网络后台，初始状态为关闭。设置在「网络后台 → 设置 → 后台 IP 白名单」。
前台共享入口的放行规则、可信代理配置和 SSH 恢复见 [后台 IP 白名单](plugin/admin-ip-allowlist/README.md)。

## 多站自动优惠

网络共用插件为 [Auto Apply Coupons 本地维护版 1.2.0-local.1](plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce/FORK.md)。在各站 WooCommerce → Settings → Auto Apply Coupons 多选公开百分比券，自动应用符合条件的最高门槛档位，不叠加自动档位；金额、限制和有效期仍由原生 Coupon 管理，免邮仍由本店配送区域管理。清空选择会撤销自动优惠，手动券冲突时优先保留手动券。各站优惠、币种、会话、缓存及到期任务独立。`mutisite-promotions` 和旧 MU 兼容桥已移除；主题和政策页的旧展示接口由新插件内部兼容。详见[迁移与测试记录](docs/AUTO-APPLY-COUPONS-REPLACEMENT.md)。
