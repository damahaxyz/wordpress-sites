# mutiple-site-shop 正式环境

部署日期：2026-11-06（Asia/Taipei）。

| 项目 | 值 |
| --- | --- |
| SSH | `root@contabo2` |
| 项目目录 | `/root/wordpress-sites/mutisite-shop` |
| Compose 项目名 | `mutisite-shop` |
| Nginx 上游 | `127.0.0.1:8087` |
| MariaDB / SSH Tunnel | `127.0.0.1:3313` |
| 管理员 | `network_admin` |
| 管理员及各站管理邮箱 | `damaha.xyz@gmail.com` |

| 站点 ID | 原本地地址 | 正式地址 |
| --- | --- | --- |
| 1，网络主站 | `http://www.mangaproduct.lcom` | <https://www.mangaproduct.com> |

网络后台：<https://www.mangaproduct.com/wp-admin/network/。>
各店后台在其域名的 `/wp-admin/`，Cookie 分属各自域名，需分别登录。

## 凭据

正式数据库、数据库 root 和管理员密码独立生成，未沿用本地测试密码。
服务器环境文件为 `/root/wordpress-sites/mutisite-shop/.env`；本机对应文件为
`/Users/dodo/Documents/wordpress-sites/mutisite-shop/.env.contabo2`，均为 `0600`，不提交 Git。
管理员初始密码是 `WP_ADMIN_PASSWORD`。在后台更改密码后需以实际账号密码为准。

## 数据与插件

迁移自本地备份 `20261106T094440Z`，包括整个网络数据库和 `wp-content`。
保留三个站点的 ID、商品/订单/页面及配置，进行支持序列化数据的域名替换。
文章 GUID 保留原值，不作为站点访问地址。正式环境模式为 `production`，本地仍为 `local`。

网络启用的插件：WooCommerce `11.1.2`、Redis Object Cache `3.0.0`、
FluentSMTP `2.4.5`、Google Analytics for WooCommerce `2.4.4`。
首次部署时各店使用 Storefront `4.6.2`。A 店已切换到 courtvoro。

FluentSMTP 发信服务凭据和各店 GA4 Measurement ID 尚未配置。
管理员邮箱已设置；实际邮件投递需配置发信服务。
三个店铺均保留 `Coming soon` 状态（`woocommerce_coming_soon=yes`）。
支付、税费、物流和正式开放营业由各店后台设置。

2026-11-06 已从本机通过公网 HTTPS 完成 34 项检查，包括三个店铺的首页、商店、
购物车、账户、REST 身份、静态资源、管理员登录和受保护路径，以及主站网络后台。
结果存于服务器 `runtime/contabo2-smoke-results.json`。
服务器出口对部分后台路径的自动化请求被 Cloudflare 拦截；本机公网后台登录已验证通过。

## Boston Celtics 商品导入（2026-11-06）

A 店已导入 126 个可变商品、874 个尺码变体和 413 张去重原图，分类为
`ATLANTIC → Boston Celtics`（term ID 17）。币种保持 USD，按用户指定的
`1 USD = 7.8 HKD` 换算原价与促销价，保留两位小数。
英文标题及长描述已优化，优化后的副标题写入 WooCommerce 简短描述。
原文与来源 ID、原币价格保存在 `_pkv_*` 元数据中。

源数据中多数字段为“可售但库存 0”，本次保留其可售状态，未启用库存数量扣减。
16 款定制商品仅导入源数据提供的尺码，姓名/号码输入组件需另配置。
A 店仍保留 Coming soon 状态。

导入前备份：`backups/*20261106T101106Z*`。
导入包、进度日志、逐件核验 JSON 和报告位于 `runtime/boston-celtics-import/`。
导入脚本为 `scripts-ai/container/import-boston-celtics-products.php`，限定 A 店，
按源商品/变体 ID 查重，已完成记录会跳过；图片按 SHA-256 复用。
全量核验及实际 HTTPS 商品页的长短描述、美元价格、尺码选择检查已通过。

## 自动优惠券插件

当前使用 2026-11-19 发布的本地维护版 **1.2.0-local.1**，详见文末同名发布记录。以下 1.1.0 单券配置和 MU 桥说明为历史部署记录；旧桥和 `mutisite-promotions` 现已移除。

已安装用户提供的 StoreApps **Auto Apply Coupons for WooCommerce 1.1.0**，并网络启用，
现有与新增店铺均可使用。各店设置独立，A 店已配置优惠；B / C 未选择自动优惠券。
本机原始安装包保存在 `runtime/packages/auto-apply-coupons-by-smart-coupons-for-woocommerce.1.1.0.zip`。

设置入口：各店后台 `WooCommerce → Settings → Auto Apply Coupons`，
URL 参数为 `page=wc-settings&tab=sa-aacscwc-auto-apply`。
自动应用的券 ID 存于该店的 `sa_aacscwc_auto_apply_coupons` option。
优惠金额与门槛由对应店铺的 WooCommerce 优惠券管理。

2026-11-07：A 店已自动应用 `auto100-10`（coupon ID `1424`）：

- 当前商品价格合计满 `100 USD`，商品金额优惠 `10%`。
- 促销价商品参与，在当前促销价上继续减免；未限制商品或分类。
- 运费不计入满额门槛，不参与百分比折扣，优惠券不附送免费配送。
- 当前未设置过期日期或使用次数限制。
- B / C 的自动优惠选择仍为空。

通过仅使用内存访客购物车的 WooCommerce 原生计算核验：`99.99` 不触发、
`100` 减 `10`、`120` 减 `12`，再降到 `80` 自动取消，测试运费始终不变。
未创建订单或保存顾客购物车，优惠券使用次数未增加。
记录为 `runtime/auto-promotion-verification-20261107.txt`。
配置/核验源码为 `scripts-ai/container/configure-a-auto100-10.php` 和 `check-a-auto100-10.php`。

1.1.0 的依赖检查只读取单站 `active_plugins`，不能识别网络启用的 WooCommerce。
已安装 MU 兼容文件 `wp-content/mu-plugins/mutisite-auto-apply-compat.php`，
源码为 `php/mutisite-auto-apply-compat.php`。它仅在启用此附加插件的店铺，将网络启用
的 WooCommerce 补入该插件使用的依赖检查过滤器，不修改第三方插件原文件。
该 MU 文件保存在本项目 WordPress 数据卷中，`backup.sh` 会随 `wp-content` 一并备份。

## HTTPS 与路由

当前 `mutisite-shop` 的源站 TLS 由容器 Nginx 提供。`NGINX_ORIGIN_TLS_BINDING` 启用
`nginx/origin-tls/` 中的 TLS 监听和代理来源限制，证书与私钥通过 `runtime/origin-tls/` 挂载。
`NGINX_GZIP_ENABLED` 由 `nginx/startup/40-mutisite-origin-options.sh` 处理。

### AlexHost 宿主机代理

AlexHost 上 CourtVoro 和 HoopVero 的线上配置保存在 [nginx-host/alexhost/](nginx-host/alexhost/)，
目录结构对应服务器的 `/etc/nginx/`。`conf.d/` 下的 4 份站点配置处理 HTTP 跳转、ACME 验证以及到
Mutisite Shop 源站的 HTTPS 转发。`courtvoro/` 下的 2 份文件用于核对 Cloudflare 连接来源及还原访客 IP。

代理依赖服务器的 `/etc/letsencrypt/live/` 站点证书和私钥、`/etc/nginx/courtvoro/upstream.crt` 源站信任证书，
以及 `/var/www/courtvoro-acme` 和 `/var/www/hoopvero-acme` 验证目录。证书与私钥在服务器上单独管理。

### Contabo2 宿主机代理

以下是旧源站宿主机的配置记录。Contabo2 仍加载该站点配置。

宿主配置：`/etc/nginx/conf.d/mutisite-shop.conf`。
对应源码见 [Contabo2 宿主机代理配置](nginx-host/contabo2.animecats.online.conf)。
A、B、C 的正式域名通过 `127.0.0.1:8087` 保留 Host 和 HTTPS 协议转发。旧 A 域名 `a.animecats.online` 以 HTTPS 308 跳转到 `www.courtvoro.com`，保留请求路径和查询参数。
Cloudflare 真实 IP 信任列表为 `/etc/nginx/mutisite-shop-cloudflare-realip.inc`，
由服务器已有且受信任的 Cloudflare 列表复制。

Let’s Encrypt 的原证书覆盖旧 A 域名和 B、C 两店：

- 证书链：`/root/ssl/mutisite-shop/fullchain.pem`
- 私钥：`/root/ssl/mutisite-shop/privkey.pem`
- 本次有效期至：2027-02-04
- ACME 记录：`/root/.acme.sh/a.animecats.online_ecc/`

新 A 域名 `www.courtvoro.com` 使用独立证书，证书链和私钥位于 `/root/ssl/mutisite-shop-courtvoro/`。ACME 记录位于 `/root/.acme.sh/www.courtvoro.com_ecc/`。

两张证书均复用现有 ACME 定时续期任务，续期后执行：

```sh
/usr/sbin/nginx -t && /usr/sbin/nginx -s reload
```

服务器宿主 Nginx 由现有进程运行，实际重载使用 `nginx -s reload`。
HTTP 的 `/.well-known/acme-challenge/` 保留 `/var/www/acme` 验证路径，其他请求跳转 HTTPS。

后台 IP 白名单在这三个域名的宿主 Nginx 虚拟主机校验 Cloudflare 原始连接来源，
WordPress 再以经过代理验证的访客地址校验管理入口。参见 [插件部署与恢复步骤](plugin/admin-ip-allowlist/README.md)。

## A 店切换域名和主题目录（2026-11-17，Asia/Taipei）

A 店及网络后台已切换到 `www.courtvoro.com`。A 店启用 `courtvoro` 0.2.4，并继承旧 `hoopvibe` 的主题设置及菜单分配。安装包为 `runtime/packages/courtvoro.zip`。B、C 两店继续使用各自域名和 Storefront。

切换前的数据库、Compose 环境文件、Nginx 配置和旧主题归档位于服务器私有目录 `backups/courtvoro-cutover.zHasva/`。如需单独回退主题，将 `hoopvibe-theme.tar.gz` 解包到 WordPress 主题目录，再为 A 店允许并激活 `hoopvibe`，然后清理 A 店整页缓存。涉及域名回退时，协调恢复 Nginx、Compose 和 WordPress 的站点映射，避免用切换前的数据库快照覆盖新订单。

## 后台 IP 白名单上线（2026-11-10，Asia/Taipei）

- A、B、C 共用 MU 插件 1.0.0。正式网络已录入用户指定的三条地址并开启 `enforce`。
  当前名单和模式可用 `./scripts-ai/wp.sh admin-ip status` 核对。
- 三个域名的宿主 Nginx 校验 Cloudflare 官方 IPv4、IPv6 网段，并保留 ACME 验证路径。
  直连源站的站点请求返回 `403`。整机防火墙规则仍由独立的主机运维流程管理。
- 通过 Cloudflare 从白名单出口验收三店登录入口、网络后台跳转、首页、账户、购物车、结账入口和公开 REST。
  通过受控代理探测逐一验证三条地址，非白名单管理入口返回 `403`，前台 WooCommerce AJAX 通过。
- 部署前备份位于 `backups/admin-ip-before-20261110T095424Z.kbmhtX/`，数据库和内容归档已通过完整性校验。
  配置回滚目录由 `runtime/admin-ip/last-deploy-path` 记录。换网后可经 SSH 执行 `./scripts-ai/wp.sh admin-ip add <IP>`。

## 发布单个主题

在项目目录运行以下命令，将 `courtvoro` 换成 `theme/` 下要发布的目录名。

```sh
./scripts/deploy-theme.sh --dry-run courtvoro
./scripts/deploy-theme.sh courtvoro
```

预检会列出使用该主题或将它用作父主题的站点。发布会完整替换线上同名目录，包括删除本地已移除的旧文件。发布范围仅包含该主题，所有使用它的站点会同时收到更新。新上传的主题需要另外启用或激活。

脚本会保存原主题和发布记录到服务器项目的 `backups/theme-<主题名>.*`。PHP 检查通过后才会切换目录。切换后，如果站点验证失败，脚本会恢复之前的主题文件。

## 发布单个插件

从项目目录运行，将 `seo-control` 换成 `plugin/` 下的插件目录名。

```sh
./scripts/deploy-plugin.sh --dry-run seo-control
./scripts/deploy-plugin.sh seo-control
```

预检显示正式站已安装版本、网络启用状态和使用该插件的站点。发布将 `plugin/<目录名>/<目录名>.php` 所在的整个目录安装或替换到 WordPress 插件目录。既有启用范围会保留，首次发布的插件可在 WordPress 后台另行启用。

切换前使用目标 PHP 校验文件，并把旧插件和发布记录保存到 `backups/plugin-<目录名>.*`。切换后核对已安装版本、启用范围和受影响站点的插件加载。验证失败时恢复插件文件。涉及数据库升级的版本按插件自己的发布与回退步骤处理。

后台 IP 白名单属于 Compose 挂载的 MU 插件。Page Cache 同时使用 Compose 挂载的 njs。两者分别按各自的上线步骤发布。 [后台 IP 白名单](plugin/admin-ip-allowlist/README.md) · [Page Cache](plugin/page-cache-plugin/README.md)

## 运维与恢复

```sh
ssh root@contabo2
cd /root/wordpress-sites/mutisite-shop
docker compose ps
docker compose logs --tail=100
./scripts-ai/wp.sh site list --fields=blog_id,url
./scripts-ai/wp.sh plugin list --status=active-network
./scripts-ai/wp.sh redis status
./scripts/backup.sh
```

上线后的首份正式备份为 `backups/*20261106T095652Z*`，包含数据库、所有站点
`wp-content` 和 SHA-256 校验文件。首次导入的原始快照位于私有目录 `runtime/migration/`。
另需安全保留 `.env`、本项目源代码和 Nginx/证书配置。

`scripts-ai/container/finalize-contabo2.php` 是首次迁移工具，会设置域名、邮箱并重设
管理员密码，不应作为日常部署命令重复运行。
已导入标记为 `runtime/.import-complete`。日常代码更新不要重新导入首次数据库快照。

本项目容器、数据库卷和 Redis 与服务器现有店铺独立。更新时仅在本项目目录执行 Compose。
`docker compose down` 保留数据卷；`down -v` 会删除本项目数据库及 WordPress 文件。

## Media Manager — 2026-11-07（Asia/Taipei）

独立实现的 `media-manager-plugin` 1.0.1 已网络启用，A / B / C 均可使用。
实现源码为 `plugin/media-manager-plugin/`，不依赖或修改 Group Shop 插件。
发布包 `runtime/packages/media-manager-plugin-1.0.1.zip` 的 SHA-256：
`6ebe50a475a4754a3d15942d1b1d9d656adfaac3c386eedc3245178aaa48e665`。

上线前备份（UTC 时间戳）：`backups/*20261106T164102Z*`，含 SQL、wp-content 和校验文件。
通过 `scripts-ai/container/organize-a-celtics-media.php check` 预检后，执行 `apply`，
只将 `_pkv_asset_sha256` 标记的 413 张既有 Celtics 图片归类。
整理后对全部 413 张原文件的字节、文件路径、URL、图片元数据及全店商品/变体主图、相册引用做前后快照比较，结果一致。

| 店铺 | 文件夹 | 媒体数量 | 未分类 |
| --- | --- | --- | --- |
| A | ATLANTIC（77）→ Boston Celtics（78） | 414，其中 Celtics 413 | 1 个原有占位图 |
| B | 无，自行创建 | 1 | 1 |
| C | 无，自行创建 | 1 | 1 |

A 店分类文件夹 API：`https://www.courtvoro.com/wp-json/media-manager/v1/folders`。
图片列表示例：`/wp-json/media-manager/v1/media?folder_id=78&per_page=40`。
认证、上传、移动、目录管理和商品筛选的调用方式见插件 README。
文件夹与商品分类独立，不自动随商品分类变更；后续 API 上传请传 `media_folder=78`，或导入后批量归类。

验证：本地 28 项原生 REST/权限/隔离/图片引用回归及 13 项真实 HTTP 应用密码/上传/增改删检查通过；
浏览器验证目录创建、重命名、调整层级、网格和列表筛选、商品图片弹窗、批量移动、上传自动归类及刷新。
全部本地测试商品、图片、目录、临时用户和应用密码已清理，保留原有 1 个附件。
本地验证记录保存在 `qa/media-manager/`；正式整理报告为
`runtime/media-folders-initialization-20261107.json`，接口检查记录为
`runtime/media-manager-verification-20261107.json` 及
`runtime/media-manager-pagination-20261107.json`（下一页仍使用插件端点及相同筛选/响应字段）。
A 店现有自动优惠仍保留 coupon 1424。

插件停用或卸载保留图片和目录数据；正常回退只需网络停用该插件，图片 URL 及商品图片继续可用。
如需恢复整理前的文件夹关联，可从此次数据库备份恢复相关 taxonomy 关系；
不要为撤销逻辑归类而整体回滚上线之后产生的订单数据。

## Media Manager 1.0.2 — 2026-11-07 右侧操作区

将「按商品查看图片」、目标文件夹和「移动所选图片」移到媒体区右侧，左侧只保留文件夹导航。
列表模式使用右侧操作栏；商品图片/相册弹窗整合到原生右侧详情栏顶部，选择图片后原生详情继续保留。
窄屏自动调整排列。API、分类关联和商品图片数据没有变更。

发布包：`runtime/packages/media-manager-plugin-1.0.2.zip`。
SHA-256：`e94763feefef964f278731ab20f0cad05845dec32b92b7cd86acda640f0892c6`。
已从已知 1.0.1 更新并保持网络启用；如需回退，可重装保留的 1.0.1 发布包。
已验证本地网格、列表、商品相册弹窗、选图后移动按钮状态和窄屏排列；
并登录正式 A 店验证右侧模块和 Celtics 商品筛图。
本地临时测试商品、目录和账号均已清理，原有占位图保留。

## Media Manager 1.1.3 — 2026-11-12（Asia/Taipei）

在 contabo2 将 `media-manager-plugin` 从 1.0.2 升级到 1.1.3，并确认在 A / B / C 网络启用。
生产网络后台的入口为[设置 → 共享图片](https://www.courtvoro.com/wp-admin/network/settings.php?page=mmp-shared-media)。

发布包为 `runtime/packages/media-manager-plugin-1.1.3.zip`。
SHA-256 为 `eb30ae21f4ad4bd2d43e74b6db9b81cc8be26f7a90828c8f211b315472fbed70`。
部署前备份位于 `backups/media-manager-1.1.3-before-20261112T105316Z.KMTAVl/`，
数据库及 `wp-content` 归档均已通过 SHA-256 校验。需要回退插件时，从现有 1.0.2 安装包重新网络启用。

已通过公网 HTTPS 验证三店首页、REST 路由和认证批量哈希查询，并登录确认共享图片页面正常显示。
共享库初始为空。验收只查图，未迁移既有媒体，也未创建或删除生产图片。临时验收会话和应用密码均已撤销。

## Media Manager 1.1.4 — A 店旧图登记（2026-11-12，Asia/Taipei）

生产网络升级至 1.1.4，并通过 `wp mmp shared-index` 为 A 店已有图片补建共享索引。
12,142 个附件全部通过校验。按 SHA-256 去重后，共享库保存 10,085 张原图，原图合计 1,869,907,400 字节。
每批比对了原附件 ID、图片 URL、哈希和媒体元数据。迁移前后 5,918 条 WooCommerce 图片引用的校验值一致。
A 店仍使用原附件和原缩略图。B 店已确认能查到共享原图，可按哈希为本店登记。

生产批次清单、校验报告及汇总保存在 `runtime/shared-index-a-20261112/`。
索引迁移前的数据库备份位于 `backups/shared-index-a-before-20261112T110753Z.WJh7zq/`，已通过 SHA-256 校验。
发布包为 `runtime/packages/media-manager-plugin-1.1.4.zip`，
SHA-256 为 `b10ef5f91d2e9fda622f37af73e83bb17647d8eae5087b8ad1dacc9b58eae21c`。

## Media Manager 1.1.5 — 公开图片地址（2026-11-13，Asia/Taipei）

网络启用 1.1.5，并更新容器 Nginx 路由。公开图片使用各店的 `/media/` 地址，已有图片链接在源站以 301 跳转。三店 HTML 缓存版本已更新。
本次变更保留原文件和附件记录。上传目录禁止列目录，WooCommerce 私有下载和共享原图目录仍受保护。
已通过公网校验样例新图字节与原文件一致、未缓存旧链接返回 301，以及 A / B / C REST 入口均返回 200。Cloudflare 缓存的旧图可继续返回 200，直至缓存过期。

生产回退配置为 `runtime/media-url-before-20261113T040346Z.YOjB1Z/default.conf`，插件回退包为 `runtime/packages/media-manager-plugin-1.1.4.zip`。回退时先恢复插件和 Nginx 配置，再更新三店页面缓存版本。

## Page Cache：独立插件与 Nginx njs 部署

本次代码新增 `plugin/page-cache-plugin/`，插件名称 **page-cache-plugin**，版本 1.0.0。
最终使用 **Nginx FastCGI Cache + 官方 njs 动态读取店铺版本**，没有 generation.conf、监听脚本或商品更新时的 reload。
Tikool 原实现、使用方式和方案取舍见 [页面缓存分析](docs/PAGE-CACHE-ANALYSIS.md)；日常使用见 [插件 README](plugin/page-cache-plugin/README.md)。

**当前状态（2026-11-07，Asia/Taipei）：已部署至 contabo2，A / B / C 店网络启用，正式 `.env` 为 `PAGE_CACHE_ENABLED=1`。三店保留 WooCommerce Coming soon 状态，公开 HTML 暂不写入缓存；店铺开放后，符合条件的页面自动缓存。本地默认开关仍为 0。**
下面是实际部署步骤。插件安装、Nginx 配置、共享卷和环境开关需要一起发布，单装 ZIP 不会产生页面缓存。

### 配置组成

| 文件 / 卷 | 作用 |
| --- | --- |
| `nginx/nginx.conf` | 加载 `/usr/lib/nginx/modules/ngx_http_js_module.so`，声明 `env PAGE_CACHE_ENABLED` |
| `nginx/conf.d/page-cache.conf` | 在 **http** 上下文定义缓存区、njs 变量、请求及响应的绕过规则 |
| `nginx/conf.d/default.conf` | 在已有 **PHP location** 中启用 FastCGI Cache，保留 Multisite rewrite 和私有下载目录保护 |
| `plugin/page-cache-plugin/nginx/page-cache.mjs` | Nginx 请求中读取、校验路由和版本；按最长路径定位子站，错误时绕过缓存 |
| `page_cache_state` 命名卷 | PHP / WP-CLI 读写，Nginx 只读；挂载 `/var/run/page-cache/state` |
| `page_cache` 命名卷 | Nginx 缓存 HTML，挂载 `/var/cache/nginx/page-cache`；不提供给 PHP |
| `page-cache-init` 一次性服务 | 初始化状态目录为 UID/GID 33、0755；状态 JSON 为 0644，让 Nginx worker 能只读访问 |

当前官方 `nginx:1.28-alpine` 镜像已验证自带兼容 njs（1.28.3 / 0.9.6），不需要构建自定义镜像。替换镜像时须重新执行 `nginx -t` 检查模块。
PHP 与 Nginx 的 `PAGE_CACHE_ENABLED` 必须一致，Compose 已使用同一环境变量。状态文件位于 Web 根目录之外，不要映射成公开 HTTP 路径。

核心配置已放入上述文件，以下节选用于理解位置，不应重复粘贴到现有配置中：

```nginx
# nginx.conf 顶层，不在 http / server / location 内。
load_module /usr/lib/nginx/modules/ngx_http_js_module.so;
env PAGE_CACHE_ENABLED;

# http 上下文，由 conf.d/page-cache.conf 提供。
fastcgi_cache_path /var/cache/nginx/page-cache levels=1:2
    keys_zone=MULTISITE_PAGE_CACHE:32m max_size=512m inactive=60m use_temp_path=off;
js_import pcp from /etc/nginx/page-cache.mjs;
js_var $pcp_request_state;
js_set $pcp_namespace pcp.namespace;
js_set $pcp_route_enabled pcp.enabled;
js_set $pcp_private_path pcp.privatePath;

# 原有 PHP location 内，完整的请求/响应检查见 default.conf。
fastcgi_cache MULTISITE_PAGE_CACHE;
fastcgi_cache_key "$pcp_scheme|$pcp_method|$host|$request_uri|$pcp_namespace";
fastcgi_cache_bypass $pcp_skip_cache;
fastcgi_no_cache $pcp_skip_cache $pcp_response_private $pcp_response_mismatch
    $pcp_non_html $pcp_bad_status $pcp_head_no_store;
fastcgi_cache_valid 200 10m;
fastcgi_cache_lock on;
fastcgi_cache_use_stale off;
add_header X-Page-Cache $pcp_cache_status always;
add_header X-Page-Cache-Version $pcp_namespace always;
```

默认只缓存匿名、无 query string / Authorization，且无 Cookie 或仅含指定 7 个 WooCommerce 来源追踪 Cookie 的 GET 200 HTML，支持首页、Shop、商品分类、详情和普通公开页面。
HEAD 可以读已有 GET 缓存，未命中不写入。购物车、结账、账户、自定义 WooCommerce 私有页面、后台和 API 绕过。
Coming soon、非公开站点及 WooCommerce 地理定位模式不存储页面。不要忽略 Set-Cookie、Cache-Control 或 Vary 来强行获得 HIT。

### 本地打包并发送到现有 contabo2

在本机项目目录执行，发布包只包含页面缓存相关代码及配置，**不包含 `.env`、订单、数据库、uploads 或其他店铺代码**：

```sh
cd /Users/dodo/Documents/wordpress-sites/mutisite-shop
./scripts-ai/package-page-cache.sh
scp runtime/packages/page-cache-deploy.tar.gz root@contabo2:/root/page-cache-deploy.tar.gz
```

再在服务器执行。先备份当前数据和配置，保留正式 `.env`，以关闭状态安装和验收配置：

```sh
ssh root@contabo2
cd /root/wordpress-sites/mutisite-shop
./scripts/backup.sh
umask 077
rollback_dir="runtime/page-cache-before-$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p "$rollback_dir"
cp -p compose.yaml "$rollback_dir/compose.yaml"
cp -p nginx/conf.d/default.conf "$rollback_dir/default.conf"
cp -p .env "$rollback_dir/env.before"
printf '%s\n' "$rollback_dir" > runtime/page-cache-last-rollback-path

tar -xzf /root/page-cache-deploy.tar.gz --no-same-owner -C /root/wordpress-sites/mutisite-shop
docker compose config --quiet
# nginx -t 在一次性容器内校验新配置，现有服务仍运行。
PAGE_CACHE_ENABLED=0 docker compose run --rm --no-deps -T nginx nginx -t
PAGE_CACHE_ENABLED=0 docker compose up -d --wait --wait-timeout 120 wordpress nginx
./scripts-ai/wp.sh plugin install /opt/mutisite/packages/page-cache-plugin.zip --force --activate-network
./scripts-ai/wp.sh page-cache purge --all
./scripts-ai/wp.sh page-cache status --all --format=json
docker compose exec -T nginx nginx -t
```

不要重复执行首次数据库迁移或 `finalize-contabo2.php`，本功能只更新配置和安装独立插件。
新环境仍可使用 `scripts-ai/setup.sh`：已集成本插件打包和网络启用，全局缓存保持默认关闭。

### 启用及验收

在正式 `.env` 中设置（首次阶段保持 0，准备启用时改为 1）：

```dotenv
PAGE_CACHE_ENABLED=1
```

然后让 PHP 和 Nginx 一起使用新环境变量，并发布全部店铺版本：

```sh
docker compose config --quiet
docker compose up -d --wait --wait-timeout 120 wordpress nginx
./scripts-ai/wp.sh page-cache purge --all
./scripts-ai/wp.sh page-cache status --all --format=json
```

后台「工具 → Page Cache」可管理当前店铺；网络后台「设置 → Page Cache」可清全网络。
“状态已发布”是文件发布状态，不能替代真实 HTTP 验收。管理员登录或浏览器已有 Cookie 时看到 BYPASS 是正常行为。
若 WooCommerce 仍为 Coming soon，本插件不会将首页等页面存入缓存；店铺正式开放须按原有业务安排操作。

先针对首页执行两次**无 Cookie 的 GET**（不要只用 `curl -I` 预热，也不要附加随机参数）：

```sh
curl -sS -D - -o /dev/null https://www.courtvoro.com/
curl -sS -D - -o /dev/null https://www.courtvoro.com/
# 同样检查实际 Shop URL、一个商品分类 URL、一个商品 URL。
```

预期 `X-Page-Cache: MISS` → `HIT`，`X-Page-Cache-Version: 1-...`。
修改 A 店商品价格后，A 店首页、Shop、分类和详情应切换新版本、重新 MISS → HIT；B 店版本及 HIT 不变。
错误响应、私有 Cache-Control / Set-Cookie 或 HTML 之外的响应不会存储，可能持续 MISS。

检查必须绕过的请求：

```sh
curl -sS -D - -o /dev/null -H 'Cookie: wp_woocommerce_session_test=1' https://www.courtvoro.com/
curl -sS -D - -o /dev/null https://www.courtvoro.com/cart/
curl -sS -D - -o /dev/null https://www.courtvoro.com/checkout/
curl -sS -D - -o /dev/null https://www.courtvoro.com/my-account/
curl -sS -D - -o /dev/null https://www.courtvoro.com/wp-json/
```

应为 `BYPASS`，并按业务核对自定义私有网址。若网站 Cookie 策略使 HIT 较少，不应单独在 Nginx 放宽规则，需同时审计 PHP、njs 和 Nginx 的个性化判断。

外层宿主 Nginx 的已有 HTTPS 代理保持不变，继续传递正确的 `Host` 和 `X-Forwarded-Proto https`，上游只监听 loopback 8087。
宿主层不再增加 `proxy_cache`；Cloudflare 不应强制缓存整站 HTML。若已有此类边缘规则，需协调停用或实现其清理，否则源站更新不能清除边缘旧页面。

### 日常维护、导入、回退

```sh
# 单店清理；商品/库存/普通页面修改会自动执行等效失效。
./scripts-ai/wp.sh --url=https://www.courtvoro.com page-cache purge
# 整个网络。
./scripts-ai/wp.sh page-cache purge --all
# 大批导入：禁用当前店，完成后重新启用并切换新版本。
./scripts-ai/wp.sh --url=https://www.courtvoro.com page-cache disable
# 执行导入……
./scripts-ai/wp.sh --url=https://www.courtvoro.com page-cache enable
```

直接 SQL 更新不会触发 WordPress 事件，导入完成后必须手动 purge。数据库恢复、主题/插件部署完成后也应执行 `purge --all`。
Nginx 自动回收旧版本 HTML，状态卷损坏/缺失则绕过缓存；修复目录权限并执行 `purge --all` 可重建状态。
只改商品内容无需 reload；更改 Nginx 配置、njs 代码或环境变量属于部署更新，需要 `nginx -t`，并重载或重建 Nginx 使代码生效。

临时关闭整站缓存：将 `.env` 的 `PAGE_CACHE_ENABLED` 改为 0，然后执行：

```sh
docker compose up -d --wait --wait-timeout 120 wordpress nginx
# 可继续正常使用插件管理，也可按正常流程网络停用。
./scripts-ai/wp.sh plugin deactivate page-cache-plugin --network
```

不要在仍引用 njs 文件的 Nginx 配置下直接删除该文件。完整回到改造前配置，可恢复本次保存的三个文件：

```sh
rollback_dir="$(cat runtime/page-cache-last-rollback-path)"
cp -p "$rollback_dir/compose.yaml" compose.yaml
cp -p "$rollback_dir/default.conf" nginx/conf.d/default.conf
cp -p "$rollback_dir/env.before" .env
docker compose config --quiet
docker compose up -d --wait --wait-timeout 120 wordpress nginx
```

回退只恢复代码和配置，不回滚上线后产生的订单数据库。两个缓存相关卷均为可重建数据，无需删除任何数据库卷。

### 本地验证记录（2026-11-07）

本地真实 HTTP 集成检查 **44 项通过**，包括：首页、Shop、分类页 HIT；改价后这些页面立即 MISS 并显示新价格；库存、定时促销和原生展示元数据更新失效；A / B 域名与子目录站隔离；私有请求绕过；损坏状态文件失效关闭；禁用/启用与正常网络停用；Nginx worker PID 在内容失效时保持不变。

测试源码位于 `tests/page-cache/`，结果为忽略 Git 的 `qa/page-cache/http-results.json`。
临时页面、商品、分类、子站及修改过的选项均已清理/恢复；全局开关恢复为 0，本地保留插件网络启用以便后续部署。

需要重新运行时：

```sh
node --test tests/page-cache/test-runtime.mjs
python3 tests/page-cache/test-http.py
```

HTTP 测试只允许本地 `www.brandx.local`，会短暂开启本地缓存，结束恢复关闭。不要在正式环境运行测试夹具。

### 正式上线记录（2026-11-07，Asia/Taipei）

已在 `root@contabo2:/root/wordpress-sites/mutisite-shop` 安装并网络启用
`page-cache-plugin` 1.0.0，PHP-FPM / WP-CLI / 容器 Nginx 均使用 `PAGE_CACHE_ENABLED=1`。
缓存配置位于 **Docker Compose 的 Nginx 容器**（`mutisite-shop-nginx-1`）；
主机 Nginx 保持原有 HTTPS 代理，没有新增主机级页面缓存。

上线前备份：`backups/*20261106T174903Z*`（UTC，数据库、wp-content 和校验文件）。
配置回退目录：`runtime/page-cache-before-20261106T174925Z`，含原 Compose、PHP location 配置和私有 `.env` 副本。
本次使用的部署包 SHA-256：
`183ef0e75abbc75f1a201ba7c8a5cf9f9cc431f1350e565a108b9a250b345af6`。
插件安装包 SHA-256：
`8f22b0ff2100c12bb82e729de899424cd7f6415c69a7f0c2330840593102e167`。
后续仅更新文档再打包时，部署包校验值会变化；本记录指实际首次上线使用的归档。

正式验证：

- A / B / C 的全局和单店开关均为 true，状态已发布，无写入错误。
- 公网 HTTPS 共 24 个页面/请求检查通过；购物车、结账、账户、REST、Cookie 和 query string 为 BYPASS。
- 清理 A 店后，A 店版本立即变化，B / C 版本不变；Nginx worker PID 保持不变。
- 三店 `woocommerce_coming_soon=yes` 保留，首页为 MISS，未缓存 Coming soon 内容；Cloudflare 为 DYNAMIC。

上线状态记录：`runtime/page-cache-status-20261107.json`；隔离与不重载验证记录：
`runtime/page-cache-invalidation-20261107.json`；公网响应记录：`runtime/page-cache-http-20261107.json`。
店铺正式开放后，再按上一节对首页、Shop、分类及商品页验证 MISS → HIT。

## mutisite-promotions 2.0.0 / CourtVoro 0.2.26（2026-11-18）

将 `courtvoro-promotions` 重命名为 `mutisite-promotions` 并网络启用，旧插件停用后移除。取消独立 CourtVoro Offers 页面，原生 Coupon → General 增加「参与自动优惠并展示」。A 店 47376 / 47377 已迁移为勾选状态；B/C 无勾选券。原生券金额、门槛、有效期、状态及各站币种核对未变，A 店内存购物车的原有边界、数量、降档与免邮检查通过，无订单或持久购物车。

主题使用通用展示 API；页面短代码更新为 `mutisite_*`，不注册旧 `courtvoro_*` 短代码。旧独立配置地址转到原生 Coupons 列表。优惠勾选元数据、历史代码、会话记录、缓存和过期任务按站点隔离。

备份：`/root/wordpress-sites/mutisite-shop/backups/mutisite-promotions-2.0.0.WMdc9i/`，含主题 0.2.25、旧插件 1.1.0、网络/单站启用状态、各站原 option / Coupon 元数据 / 原短代码页面正文（state.json）。回退需停用新网络插件，恢复旧插件/主题与 state.json 对应各站状态，然后清缓存。

本地验收脚本：`check-courtvoro-promotions-local.php`、`check-mutisite-promotions-local.php`。包括原生勾选保存/权限/Nonce、私人券手动使用、取消参与、迁移、展示、过期和使用量、跨站同代码不同金额/币种、B 修改不刷新 A 缓存、跨站 Cron 调度。

## CourtVoro 0.2.27 商品描述与评论（2026-11-19，Asia/Taipei）

A 店主题升级至 0.2.27。商品页移除 Additional information，将 Description 与 Reviews 直接上下展开，优化描述表格、窄屏显示、评论列表和原生评分表单。业务插件和店铺配置保持原值，B/C 继续使用 Storefront 4.6.2。正式实际版本为 WordPress 7.1.4 / WooCommerce 11.2.2，本地为 7.0.4 / 11.1.2。

发布包：`runtime/packages/courtvoro-0.2.27.zip`；SHA-256：`53ea53ba45cbe38eccbe9cd4d3d78d916cf008894fee2c13133156a879236f8a`。更新前核对主题文件与旧包一致，备份保存在服务器 `backups/courtvoro-sections-0.2.27.dbvYWl/`，含 `courtvoro-0.2.26.tar.gz`、校验值与各站主题及页面分配快照。回退恢复该主题归档，再清理 A 店页面缓存；无需恢复数据库。

本地验收真实评分评论提交、变体 M 和定制 `007` 加购、区块购物车与结账、隔离待付款订单确认和账户页面；临时数据已清理，Coming soon 已恢复。正式商品页只读检查 320、390、1440px 布局，保留商品数据和原生评论权限。主题 PHP 语法检查通过，部署后已清理 A 店页面缓存。截图与验收记录位于 `qa/courtvoro-0.2.27/`。

## CourtVoro 0.2.28 全站 Toast（2026-11-19，Asia/Taipei）

A 店升级至 0.2.28，经典 WooCommerce 通知及区块 Notice Banner / Snackbar 统一为 Toast，覆盖加购、优惠券、账户和交易页面。成功及普通信息按长度自动收起；错误、警告、带操作链接的通知保留至关闭或失效。支持暂停计时、消息去重、动态更新、原生操作代理及键盘关闭。字段校验仍留在对应输入框。B/C 继续使用 Storefront 4.6.2。

发布包为 `runtime/packages/courtvoro-0.2.28.zip`，SHA-256 为 `091afb51300c87d417730d546992b8c899d6e471a1c4bfe444d4411e03618f5f`。更新前版本及原文件校验通过；服务器备份目录为 `backups/courtvoro-toasts-0.2.28.j3kjrx/`，含 `courtvoro-0.2.27.tar.gz`、校验和与页面/主题配置快照。回退恢复该主题归档并清理 A 店缓存，无需恢复数据库。

本地完成真实加购、优惠券应用/移除、账户错误、区块结账错误、待付款订单确认及 320/390/1440px 检查。临时数据和测试脚本已移除，原设置恢复。正式浏览器与源站只读验收通过，购物车、结账、账户、REST 均绕过缓存；空车访问结账正常跳转至购物车。正式安装后 SSH 曾中断，重连已确认 0.2.28 并完成 A 店缓存清理。记录位于 `qa/courtvoro-0.2.28/`。

## CourtVoro 0.2.29 购物车（2026-11-19，Asia/Taipei）

A 店升级至 0.2.29。购物袋右上角按商品总件数显示气泡，空车隐藏；兼容原生区块数量更新、经典加购及跨页/同源页面同步。满车使用商品列表与汇总卡片，手机保留原生固定结账入口；空车使用购物引导和主题新品卡片。购物车、结账页面内容及分配、商品与优惠/支付业务规则保持原样。B/C 未启用 CourtVoro。

发布包：`runtime/packages/courtvoro-0.2.29.zip`；SHA-256：`41d6efb8c3e34ef27cdb5ef0f89f35adb39dc7f69be9c49ca965cdf04ee5045f`。更新前旧版本和四个修改文件的校验值匹配。服务器备份目录为 `backups/courtvoro-cart-0.2.29.2JijdY/`，含 `courtvoro-0.2.28.tar.gz`、校验和与各站页面/主题配置快照。回退恢复主题归档并清理 A 店页面缓存，无需回滚数据库。

本地验证总件数 0/1/2/3/4/101、跨页更新、最后一件移除、优惠券金额、定制 `007`、结账、账户及游客验证后的订单确认。临时数据已清理，Coming soon 恢复。正式空车在 1440/390/320px 浏览器和源站 HTTP 验收通过；原生购物车 API、购物车、结账及账户绕过缓存，独立匿名数量为 0，首页不新增购物车会话 Cookie。正式订单和购物车未用于写入测试。记录与截图见 `qa/courtvoro-0.2.29/`。

## Auto Apply Coupons 1.2.0-local.1（2026-11-19）

已网络发布 StoreApps Auto Apply Coupons 的本地维护版，接管原 `mutisite-promotions` 2.0.0。设置入口保持 WooCommerce → Settings → Auto Apply Coupons，原单选改多选，存储每站原生优惠券 ID 数组。自动选取符合原生限制的最高门槛档位，升降档、撤销、手动券优先和旧会话迁移均由统一 totals 同步处理，兼容区块 Store API。保留原生券数据、订单和用量。

A 店 47376 / 47377 已迁移，继续满 $99 优惠 15%、满 $199 优惠 20%；B/C 均为空选择。旧 Coupon 复选框已去除，原元数据只保留供回退。展示和配送文案、缓存及到期处理合入新插件；内部兼容旧主题/政策短代码，CourtVoro 仍为 0.2.29，B/C 主题未变。设置 Update URI，防止官方单券版自动覆盖本地代码。

`mutisite-promotions` 已停用并从正式 WordPress 和本地运行源码移除；`mutisite-auto-apply-compat.php` MU 桥与旧 Cron 同时移除。正式站退出维护模式，插件目录与原生券/展示前后对比检查通过。

回退备份：`backups/auto-apply-1.2.0.yQSGlp/`，含 `plugins.tar.gz`、旧 MU 桥、`state.json`、`after.json`、`migration.log` 和 `verification.json`。回退仅恢复插件代码与插件配置；不要恢复整库覆盖新订单。发布脚本带失败回退，入口为 `scripts-ai/deploy-auto-apply-local-fork.sh`。

发布 ZIP：`runtime/packages/auto-apply-coupons-1.2.0-local.1.zip`，SHA-256 `e87c09dba0610610ee75c8d38b861d54d71720fc30351eb40f32f6a24c14fa6d`。源码及许可证说明见 `plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce/FORK.md`。完整回归在本地 WooCommerce 11.2.2 完成；正式 WooCommerce 11.2.2 以非持久内存购物车核验边界及降档，无正式订单或测试券写入。浏览器覆盖多选搜索/保存、商品优惠、区块购物车和结账、待付款订单明细、空车与账户。测试数据已清理，Coming soon 恢复。详见 `docs/AUTO-APPLY-COUPONS-REPLACEMENT.md` 和 `qa/auto-apply-1.2.0/`。

## CourtVoro 0.2.30：Checkout（2026-11-19）

A 店原生 WooCommerce 11.2.2 Checkout 区块保持不变，主题新增只在主结账表单加载的 `assets/checkout.css`、`inc/checkout.php` 和 `template-parts/checkout-heading.php`。标题/留白与购物车统一，表单按原生步骤呈现白色圆角卡片，国家/州下拉、浮动标签、焦点及错误样式统一；桌面使用 836px / 400px 双栏，摘要固定在可视区，手机保留原生摘要展开、配送及付款控件。长商品名、尺码、定制文字、折扣与运费完整呈现。确认页、补付、购物车及账户不加载这份专用 CSS。

本地 WordPress 7.0.4 / WooCommerce 11.2.2 验收 1440 / 390 / 320px，无横向溢出；覆盖游客、空表单错误、无效券、不同账单地址切换、数量及自动优惠、免邮、COD 本地下单与订单返回。实测商品 $138.60、折扣 $20.79、运费 $0、总额 $117.81，订单保留 M / `007`。测试邮件拦截，无真实付款。正式验收为只读资源/页面和配置核对；外部支付网关未做实付测试。

2026-11-19 用户明确授权上传并发布后部署，正式 WordPress 7.1.4 / WooCommerce 11.2.2，A 主题 0.2.30，B/C 仍为 Storefront 4.6.2。原生券、优惠展示、插件、币种、可见性和页面分配前后未变。CSS 线上字节校验一致，仅主结账加载；匿名空车访问 Checkout 302 返回 Cart，BYPASS 正常。

发布包：`runtime/packages/courtvoro-0.2.30.zip`；SHA-256：`66d3085150d746f5fe9ef56130007b3b9c762805d3acacca8d74ca8997188bba`。从正式主题原样归档叠加六个结账相关文件打包，保留工作区既有 `assets/cart.css` 修改，本次未将其发布；不打包 `.DS_Store`。`runtime/packages/courtvoro.zip` 指向本次正式包。

正式备份：`backups/courtvoro-checkout-0.2.30.PrAi6z/`，含 `courtvoro-0.2.29.tar.gz`、`state.json`、`after.json` 和 `verification.json`。发布脚本 `scripts-ai/deploy-courtvoro-checkout-0.2.30.sh` 校验旧源文件并在失败时回退。回退恢复该主题归档、清主题信息缓存与 A 店页面缓存，无需回滚订单或整库。记录及截图见 `qa/courtvoro-0.2.30/`。

## CourtVoro 0.2.31：个人中心（2026-11-20，Asia/Taipei）

用户明确授权上传发布/回退脚本并更新 A 店后，已通过 `scripts-ai/deploy-courtvoro-account-0.2.31.sh` 发布。正式 WordPress 7.1.5 / WooCommerce 11.2.2，A 店主题为 CourtVoro 0.2.31，B/C 保持 Storefront 4.6.2。A 店发布前已有的注册开启设置保持开启；本次未修改注册、页面分配、优惠券、展示优惠或网络插件配置。

个人中心沿用原生 My Account 短代码和端点，无 WooCommerce 模板覆盖。主题增加账户专用样式、用户侧栏和快捷入口，统一登录/注册、订单、地址、个人资料、找回密码及空列表的卡片、输入框和移动布局。空订单/下载列表作为持久内容展示，操作与错误通知继续使用全站 Toast。

本地在 1440 / 390 / 320px 验证登录/退出、错误 Toast、注册开启/关闭布局、原生资料及地址保存、订单明细（M / `007`）、跨客户订单访问拒绝、空订单/下载与找回密码请求。找回邮件由本地拦截器捕获，无真实邮件或付款。临时客户、订单、商品、邮件拦截器及捕获文件均已移除，本地 Coming soon=yes、registration=no 已恢复，见 `qa/courtvoro-0.2.31/cleanup.json`。

正式站只读验收：个人中心 HTTP 200、缓存 BYPASS；账户 CSS 和 Toast JS 与发布源码字节一致。1440px 登录/注册双栏、390px 单栏，无横向溢出；未登录真实客户或访问正式订单。截图和核对记录见 `qa/courtvoro-0.2.31/`。

发布包 `runtime/packages/courtvoro-0.2.31.zip`，SHA-256：`a517ea970d6a76c44b9d4b25362d95e8942ddf4672928a46ffa61f307f02a2cd`；`runtime/packages/courtvoro.zip` 已同步。归档从已发布 0.2.30 叠加七个账户相关文件构建，保留工作区原有 `assets/cart.css` 修改且不将其发布，排除 `.DS_Store`。

正式备份：`/root/wordpress-sites/mutisite-shop/backups/courtvoro-account-0.2.31.Rqj4na/`，含 `courtvoro-0.2.30.tar.gz`、`state.json`、`after.json` 和 `verification.json`。发布前旧主题源文件校验及发布后配置一致性检查均通过。回退恢复该主题归档，再清主题信息缓存与 A 店页面缓存，无需回滚订单或数据库。

## CourtVoro 0.2.32：页脚与 Edition 筛选（2026-11-22，Asia/Taipei）

用户明确要求修订后直接发布线上，A 店已更新至 CourtVoro 0.2.32。正式 WordPress 7.1.5 / WooCommerce 11.2.2，B/C 保持 Storefront 4.6.2。页脚上部为品牌简介、5 个 Audience、11 个 Edition、购物帮助及静态信息入口，下部为 30 支球队的字母序目录。默认球队取本店实际分类映射并避免重复；不以分区替代球队。简介通过原生自定义器 Footer 编辑，原 Footer menu 保留，新增可选 Footer teams / Footer information 菜单位置。

Shop 与商品分类页共用 Edition / Audience / Size / Season 筛选，支持原生自定义及全局属性；组内 OR、组间 AND，分类页保留当前分类范围。属性索引缓存升级版本，避免旧缓存漏掉 Edition。页脚属性入口从本店 Shop 页面生成，仅带所选属性并定位商品列表，不继承当前页面的分类、搜索或其他筛选。

本地验收 1440 / 768 / 390 / 320px，宽度无溢出，手机链接至少 44px 高。30 个球队分类链接返回 200；16 个属性快捷链接与预期商品精确匹配，含组合及空结果共 18 例。先前页脚稿还检查了商品、区块购物车/结账和原生账户页面。临时球队、商品、页面和菜单已全部清理，Coming soon/菜单分配恢复；未下单或发邮件。

正式只读验收：57 个页脚链接全部 200，CSS 与发布源码字节一致。Shop 的 16 个属性链接与 Boston Celtics 分类的 Audience=Men + Edition=Icon Edition 组合结果，共 174 个不同商品 ID 已与原生属性逐项核对，分类结果也均属于 Boston Celtics。浏览器验证分类筛选复选框、活动条件和手机双列球队目录；购物车、账户及 REST 均为 BYPASS。截图与核验结果位于 `qa/courtvoro-0.2.32/`。

发布包：`runtime/packages/courtvoro-0.2.32.zip`；SHA-256：`76b00611b2032a4e57f5d225a3d85884669f29d9558c9eb55f7f4ffe6b0014a9`。从 0.2.31 原包叠加 functions.php、footer.php、style.css、inc/footer.php、assets/footer.css、inc/shop-filters.php 和 README.md 构建，保留工作区既有 cart.css 修改而不发布。canonical `runtime/packages/courtvoro.zip` 已同步最终包。

正式备份：`/root/wordpress-sites/mutisite-shop/backups/courtvoro-footer-0.2.32.3W1Ayq/`，含 `courtvoro-0.2.31.tar.gz`、菜单/页面/设置快照、优惠业务快照及发布核验 JSON。发布前旧主题全文件校验及发布后菜单、页面、配置、优惠券和其他店主题一致性检查通过。脚本 `scripts-ai/deploy-courtvoro-footer-0.2.32.sh` 带失败回退。人工回退恢复主题归档，再清主题元数据与 A 店页面缓存，无需回滚订单或整库。

## Sitemap Control 1.0.0 / 移除 Store Policy Visibility（2026-11-22，Asia/Taipei）

用户授权删除旧插件并发布后，Sitemap Control 1.0.0 已仅在 A 店启用，不网络启用；B/C 保持原插件、主题和 Coming soon 设置。正式 WordPress 7.1.5 / WooCommerce 11.2.2，CourtVoro 保持 0.2.32。新插件使用默认规则，自动排除当前分配的 Cart、Checkout、My account；手动排除为空，内容类型、分类及作者地图保留，手动 noindex 关闭。

旧 store-policy-visibility 1.0.0 备份后先停用，确认隐私和条款页正常返回，再删除正式 WordPress 插件目录。本地源目录也已移除并保存退休归档。政策正文校验、页面分配、站点可见性、主题、优惠业务与其他店配置均保持原样，A 店 active_plugins 仅发生预期的一出一进变化。

公网验收：页面地图从 13 条变为 10 条，差异恰为 /cart/、/checkout/、/my-account/。索引保持五份子图：页面 10 条、商品 2000 + 1040 条、商品分类 31 条、作者 1 条，均为有效 XML、本站 URL 和 BYPASS。robots.txt 保留 Sitemap 声明，隐私和条款页公开正常。没有正式客户登录、订单或购物车写入。证据见 qa/sitemap-control-1.0.0/production-*。

发布包 runtime/packages/sitemap-control-1.0.0.zip；SHA-256：24d3e771b60a6b76f96657665c0e4bf918743ced29ef208a0eaf24c16820267b。本地通过 39 项核心检查、6 项权限/nonce 检查，以及 XML/noindex、无 WooCommerce 独立进程和多站隔离。发布脚本 scripts-ai/deploy-sitemap-control-1.0.0.sh 包含校验、备份、配置对比和失败回退；辅助入口 scripts-ai/container/sitemap-control-release.php。

正式备份：/root/wordpress-sites/mutisite-shop/backups/sitemap-control-1.0.0.kDpyTU/，含旧插件归档、before.json / after.json、优惠业务快照、政策页响应及 verification.json。回退先恢复旧文件，再按 before.json 恢复 A 店 active_plugins 与原 Sitemap Control 选项，停用/移除新插件并清理 A 店缓存；无需回滚订单或整库。辅助脚本 rollback 模式可恢复 A 店原插件和选项状态。本地旧代码备份为 runtime/packages/store-policy-visibility-1.0.0-retired.tar.gz。

## Sitemap Control 1.1.0 / 精选 URL 白名单（2026-11-22，Asia/Taipei）

根据用户“测试没问题后更新线上，并加入 footer Audience / Edition 链接”的授权，A 店正式从 1.0.0 更新为 1.1.0，保持单店启用。WordPress 7.1.5 / WooCommerce 11.2.2 / CourtVoro 0.2.32 均未升级。B/C 的插件、Storefront 主题、Coming soon 及各站原配置保持原样。

从实际公网 footer HTML 提取并与主题 `courtvoro_footer_links()` 输出交叉核对，共 Audience 5 条（Kids、Men、Unisex、Women、Youth）、Edition 11 条；去除锚点并保留筛选参数后，手动添加到 A 店 `featured_urls`。只新增该设置字段，原有配置完整保留，包括发布前已关闭的作者地图。不自动同步后续 footer 变化。

本地验收：39 项原规则 + 39 项精选 URL 功能检查、6 项权限/nonce 检查通过；后台单条添加/批量编辑/删除/清空、1440/390 宽布局、HTTP XML、空图 404、无 WooCommerce、多站隔离通过。临时测试数据及凭证已清理。最终 ZIP 九个文件与本地及线上安装哈希一致。

正式公网验收：索引有效，页面 10 条、商品 2000 + 1040 条、商品分类 31 条、精选 URL 16 条，各地图 BYPASS，作者地图仍关闭。所有精选落地页 HTTP 200 且对应筛选已选中，无 noindex；交易页仍排除，Shop 保留，robots.txt 的 Sitemap 声明正常。白名单只控制 sitemap，未修改标题或 canonical；提交不保证收录。没有正式客户登录、订单、支付、购物车或邮件操作。

精选子地图：<https://www.courtvoro.com/wp-sitemap-scfeatured-1.xml> 。发布包 `runtime/packages/sitemap-control-1.1.0.zip`，SHA-256 `9e1c59b7432f8ae9ad9f9f992bd5324803cd909352d4a7fe9953d8974c8e1793`。发布脚本 `scripts-ai/deploy-sitemap-control-1.1.0.sh`，辅助 `scripts-ai/container/sitemap-control-featured-release.php`，公网验收 `scripts-ai/verify-sitemap-control-1.1.0.py`。

正式备份 `/root/wordpress-sites/mutisite-shop/backups/sitemap-control-1.1.0.74lC1S/`，含 1.0.0 文件归档、before/after 配置、应用和公网验收结果。失败自动回退；手动回退先恢复归档插件目录，再用原 `sitemap-control-release.php rollback` 恢复 before.json 内 A 店设置并清理 A 店缓存，无需回滚订单或整库。证据 `qa/sitemap-control-1.1.0/production/`。

XSLT 浏览器弃用提示仅涉及人工查看地图的表格渲染；原始 XML 和搜索引擎读取正常。本次保留 WordPress 原生输出，没有通过禁用 XML、屏蔽抓取或安装浏览器扩展处理警告。官方背景：<https://developer.chrome.com/docs/web-platform/deprecating-xslt> 。

## Page Cache 1.0.1 / WooCommerce 来源追踪 Cookie（2026-11-22，Asia/Taipei）

修复匿名访客首页首次 MISS、浏览器写入 Sourcebuster Cookie 后持续 BYPASS 的问题。精确放行 `sbjs_current`、`sbjs_current_add`、`sbjs_first`、`sbjs_first_add`、`sbjs_migrations`、`sbjs_session`、`sbjs_udata`；不使用前缀通配。格式异常、任一未知或私有 Cookie（包含 `_ga`）仍绕过。Cookie 不被剥离，订单归因脚本保留。Nginx `$pcp_skip_cookie` 改为 njs 函数，与路由解析共用判断；PHP 独立校验原始头及解析后的 Cookie。所有端点、查询参数、响应 Set-Cookie / Cache-Control、版本和 HTML 准入规则保持。

本地 54 项运行时检查、51 项 PHP 检查、80 项 FastCGI HTTP 检查通过；fixture 内容/分类/子站已清理，A/B/C 设置和默认全局 OFF 恢复。首次尝试发布因检查脚本错误地把响应头值转为小写而触发保护回退；已修正并验证只规范化头名称，随后重新发布成功。实现代码未因该检查器问题更改。

正式网络插件从 1.0.0 更新至 1.0.1，PHP/njs/Nginx 同步更新，先独立容器 `nginx -t`，再在原绑定文件 inode 上更新配置并平滑 reload。没有重建正式 PHP/DB 容器，没有修改 `.env`、主题、Coming soon、店铺可见性、WooCommerce 页面分配、优惠券或 Sitemap 设置。只更新缓存版本；没有正式订单、支付、登录或购物车写入。

19 项公网检查通过：首页、Shop、商品和分类页的追踪 Cookie 冷请求可缓存、后续不同追踪值 HIT，匿名请求共享同一公开 HTML，归因脚本存在。追踪 Cookie 混入登录、Woo 会话、购物车、币种、`_ga`、未知或近似名称仍 BYPASS；私有端点、XML 和筛选参数保持 BYPASS。B/C Coming soon 页面不 HIT，所有站点设置前后逐项一致。

最终安装 ZIP `runtime/packages/page-cache-plugin-1.0.1.zip`，SHA-256 `3b2c65194a9c6f4f686f948acad55122cb88359a031c5a6684446c9a2adc85f6`。完整修复发布包 `runtime/packages/page-cache-1.0.1-cookie-fix.tar.gz`，SHA-256 `0dabe2baca2157ba372efa880f85f0a015246ea04007f10d242b6d026d92e1bb`。源发布脚本 `scripts-ai/deploy-page-cache-1.0.1.sh` 和只读 HTTP 校验 `scripts-ai/verify-page-cache-1.0.1.py`。

成功发布备份 `/root/wordpress-sites/mutisite-shop/backups/page-cache-1.0.1.CWifha/`，含 host 文件、原运行时归档、before/after 和 HTTP 结果。首次保护回退备份 `page-cache-1.0.1.XQ6kKr/` 保留。回退将 host 文件内容写回原 inode、恢复运行时插件归档，校验并 reload Nginx，再网络清缓存；不需要恢复整库。正式实际执行脚本位于 `/root/wordpress-sites/mutisite-shop/runtime/page-cache-1.0.1.9rPkul/`（以 deploy 日志为准）。本地证据 `qa/page-cache-1.0.1/`。

Cookie 配置审计与后续排查见 `docs/PAGE-CACHE-COOKIE-AUDIT.md`。本次没有添加 Cookie 值日志或诊断响应头。

## Page Cache 1.1.0 / 私有状态 Cookie 绕过策略（2026-11-23，Asia/Taipei）

按本次重构请求，将已知 Cookie 放行名单改为私有状态绕过名单：WordPress 登录/认证/密码保护/评论预填/用户设置、WooCommerce 会话/购物车/最近浏览/公告、PHP 会话，以及官方资料已记录的 Polylang/WPML/WCML/Aelia 语言币种状态内置保护。其余合法 Cookie（含 GA、广告、Sourcebuster 和未列出项）默认允许。Cookie 原样传递，不按统计标识建立访客独立缓存。

新增每店「工具 → Page Cache → Cookie 绕过规则」，支持名称或末尾 * 前缀，保存校验、去重、管理员/nonce 控制，不可移除内置项。PHP 编译内置/实际改名/自定义/扩展规则到 state v2，njs 从同一数据读取。保存当前店规则即更换该店版本，无需 reload，其他店不变。v1/损坏状态不服务 HIT；PHP 自动迁移旧状态。非法策略发布失败时撤下可撤下的旧状态并报告错误。

本地 121 项 njs/Node、131 项 PHP、93 项真实 FastCGI HTTP、12 项后台保存/权限检查通过。另验证非法扩展策略失败撤下状态与恢复、真实后台保存截图。临时内容/分类/子站/用户/凭证/规则已清理，店铺原设置与全局 OFF 恢复。本地 Compose 重建后漏连 frontend 网络的问题已恢复，不涉及正式服务。

正式 PHP/njs 同步更新后先发布所有店 v2 状态，再校验并平滑 reload Nginx。没有重建正式 PHP/数据库容器，没有修改环境变量、主题、Coming soon、GA、优惠或 Sitemap 配置。27 项公网检查通过：首页/Shop/商品/分类携带 GA 和未知 Cookie 可 HIT，匿名共享同一公开 HTML，统计/归因脚本保留；15 类私有 Cookie、Cart/Checkout/Account/REST/XML/筛选查询均 BYPASS，B/C Coming soon 不 HIT。前后各店业务选项与激活集合逐项一致。

最终 ZIP `runtime/packages/page-cache-plugin-1.1.0.zip`，SHA-256 `65a24de8e9f8feccb1cd931f12d2e3c3d4efb23ebc7c29e58e77b7cf5c4e4691`；完整发布包 `runtime/packages/page-cache-1.1.0-private-cookie-fix.tar.gz`，SHA-256 `d40c904bff0286a4ec3f63aa1089c769634455482cfbdd8b7c4a594e39886437`。所有 14 个安装包文件及挂载 njs/Nginx 与线上哈希一致。官方 Cookie 清单随 ZIP 分发：`plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md`，区分官方缓存建议与本项目根据用途采取的保守绕过。

正式备份 `/root/wordpress-sites/mutisite-shop/backups/page-cache-1.1.0.Qh3Bpk/`，含旧 host 文件、运行时插件归档、before/after 及 HTTP 验收。执行脚本阶段目录 `/root/wordpress-sites/mutisite-shop/runtime/page-cache-1.1.0.wO0nUn`；源脚本 `scripts-ai/deploy-page-cache-1.1.0.sh`。失败自动回退；手动回退恢复 host 原文件内容（保留绑定 inode）、移除本次新增文件、恢复运行时归档，生成旧版状态并校验/reload。无需回滚整库。证据 `qa/page-cache-1.1.0/`。

没有正式客户登录、订单、支付或购物车写入。该策略不自动覆盖未知插件的个性化；新增个性化功能须先补充 Cookie/路径规则。无 Cookie 首访按 IP/地区/请求头变化的内容须禁用该店 HTML 缓存或另做变体适配。

## FJV 商品批量改价（2026-11-24，Asia/Taipei）

按用户授权更新正式 A 店 SKU 以 `FJV-` 开头的商品：319 款可变商品、1,595 个尺码变体。Regular Price = 修改前 Regular Price × 3.5，Sale Price = 修改前实际售价 × 2.2；两项均取乘积整数部分加 0.90（非四舍五入）。例如 21.98 → Regular 76.90 / Sale 48.90；26.00 → 91.90 / 57.90；39.89 → 139.90 / 87.90。全部目标修改前无促销价或促销日期，实际售价与 Regular 相同。

固定明细 `qa/fjv-price-update/plan.json`，SHA-256 `6f551934bef9ce89444aba7ed64a4463378a18377113f8bd5d21d3e485aa889e`；便于人工查看的明细 `qa/fjv-price-update/preview.csv`。辅助 `scripts-ai/container/update-fjv-prices-20261124.php` 校验站点、币种、完整 SKU 范围及旧价，使用 WooCommerce CRUD 写变体，原生价格同步更新父商品，不重复乘算。脚本 `scripts-ai/update-fjv-prices-20261124.sh` 先落盘快照，失败回退固定旧价，成功验收后恢复原缓存设置。

本地临时商品验证精确十进制计算、促销价即时生效、父商品价格范围、非价格业务字段及原价回退，通过后自动删除测试商品与临时脚本。正式全量核对 1,595 个变体的 Regular/Sale/实际价、促销日期、319 个父商品 min/max 价格及非价格字段；A 店其他 SKU、B/C 店价格哈希和各店主题、可见性、插件与业务设置前后一致。改价期间仅 A 店临时绕过 Page Cache，完成后恢复原启用值并刷新 A 店缓存版本。公网抽查三种价位共 15 个变体，商品页面划线原价、促销价与原生变体 JSON 均正确，第二次请求均 HIT。无订单、支付、客户或购物车写入。

正式备份 `/root/wordpress-sites/mutisite-shop/backups/fjv-prices-20261124.aKPfAu/`，包含不可变计划、helper、执行脚本、before.json、进度及校验结果。本地证据 `qa/fjv-price-update/production-backup/` 和 `public-verification.json`。如需回退，将备份中的 helper.php、plan.json、before.json 复制到 WordPress 容器 `/tmp/fjv-price-update-20261124/`，先暂时关闭 A 店 Page Cache，再运行 helper 的 `rollback` 模式和 `finish` 模式（第二参数均为该容器目录）。回退拒绝覆盖与本次旧价/新价均不一致的并发改价，禁止重新执行乘算或恢复整库。

## CourtVoro Email Style 1.0.0 / 已发布 A 店（2026-12-01，Asia/Taipei）

按用户授权发布独立邮件插件 `plugin/courtvoro-email-style/` 到 A 店 <www.courtvoro.com。采用与网站一致的黑、米白、球场橙和现有> Logo。只映射 WooCommerce 经典邮件头尾，追加原生内联 CSS；订单、金额、退款、地址、商品行和账户模板仍使用上游。新增每店开关，A 店启用；Block Email Editor 开启时退出自定义布局。WordPress 当前店顾客的找回密码邮件保留原收件人、主题、正文和 URL，仅包装 HTML；非顾客核心通知不改。

正式 WordPress 7.1.5 / WooCommerce 11.2.2，Email improvements ON、Block Email Editor OFF。只修改 A 店邮件品牌开关、Logo/宽度和调色板及本店插件激活，保留页脚内容、所有通知开关和内容、发件人及 FluentSMTP 设置。B/C 原邮件设置、主题、Coming soon 和激活状态、网络插件集合逐项一致；设置中的 SMTP 和通知内容仅保存哈希比较，未输出连接密钥或收件人。

本地 WordPress 7.0.4 / WooCommerce 11.2.2 共 67 项集成检查通过：实际状态转换通知捕获、部分及全额退款、注册、WooCommerce / WordPress 顾客找回密码、原生重置 key 有效性、付款及访客链接、定制 007、尺码、优惠、运费、总额、地址、纯文本不变、B/C 隔离、扩展模板及区块模式退出。15 封 HTML × 320/390/1120px 布局、深色及屏蔽图片预览通过并人工检查。真实 Gmail/Outlook/移动邮箱投递尚未验证。临时订单、退款、商品、优惠券和顾客已清理，测试邮件全部本地捕获；预览令牌脱敏。

首次发布因 CLI 的 `plugins_url()` 生成 HTTP Logo 地址，公网返回 301 而导致严格二进制校验失败，已自动回退并逐项确认原配置一致（备份 `backups/courtvoro-email-style-1.0.0.qqraq6/`）。修正为跟随本站 HTTPS 协议并追加版本参数，公网校验支持重定向后重发。本次最终全部 7 个安装文件与 ZIP 哈希一致，线上纯渲染和纯文本检查通过，公网 HTTPS Logo 在服务器及本地网络均与源 PNG 哈希一致。未读取真实客户订单，未创建线上测试订单或账号，未发送正式测试邮件，未重启容器或更改 Nginx。

最终 ZIP `runtime/packages/courtvoro-email-style-1.0.0.zip`，SHA-256 `17f393f32198784646ca9dc164b755b05928cbac2d24263abb20f53baa9a3f01`。正式备份 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-email-style-1.0.0.prdYcD/`，含 before/after、最终 ZIP、helper、发布脚本、HTML 与公网校验。正式 Logo `https://www.courtvoro.com/wp-content/plugins/courtvoro-email-style/assets/courtvoro-logo.png?ver=1.0.0`，PNG SHA-256 `4f1380f1c17454b281c8ba31daff73ba8dc5aa6150be3ecf1ffddce01300bbc8`。源码入口 `scripts-ai/container/courtvoro-email-style-release.php`、`scripts-ai/deploy-courtvoro-email-style-1.0.0.sh`；本地证据 `qa/email-style-1.0.0/production-backup/`。

手动回退：将该次备份的 helper.php 和 before.json 复制到 WordPress 容器 `/tmp/cve-email-release/`，运行 `php /tmp/cve-email-release/helper.php rollback /tmp/cve-email-release`，仅停用 A 店本插件并恢复该次邮件品牌选项，校验 SMTP、通知及其他店一致；无需恢复整库或回滚订单。helper 固定校验 A 店、CourtVoro 主题与 WC 11.2.2，未来升级后回退需先重新核对兼容性。

## CourtVoro FAQ 0.2.33 / 随 0.2.34 发布 A 店（2026-12-01，Asia/Taipei）

只读核对正式 FAQ（ID 2553）、配送、退换、联系、条款、尺码与 About 页面及当前 WooCommerce 规则。FAQ 原有 7 问，扩充为 40 问、8 主题；保留既有 30 天退换申请及 365 天有限质量保障条件，未新增固定配送/退款/客服时效、官方授权或无条件退货承诺。FAQ 正文和搜索/导航布局可在现有页面编辑，专属模板与 CSS/JS 仅该页加载。

原生 details 保留无脚本访问；页内搜索匹配问题和答案，支持空结果、清除、Escape、全部展开/收起、直达问题锚点和读屏状态。支付方式、币种、访客结账、配送优惠从当前店读取，付款和访客配置变更会请求更新本站缓存。所有店内链接由本站 API 生成，客服邮箱取现有公开政策。

本地 WP 7.0.4 / WC 11.2.2 的 79 项内容/链接检查及 118 项浏览器/回归检查通过，覆盖 320/390/768/1120/1440、键盘、无脚本和交易页；11 个线上政策/账户落地页 HTTP 200，退换流程锚点有效。测试参考页已删除，原本地 Coming soon 与店名恢复；新 FAQ 保留。没有线上改价、订单、账号、邮件或配置写入。

候选主题包 `runtime/packages/courtvoro-0.2.33.zip`，SHA-256 `6a69f54f8cd9c15ff8a57558444aa1a70b0da7dead21ddb5eb18353220d8fd49`；只覆盖 FAQ 相关 8 个代码/内容文件的增量包 `runtime/packages/courtvoro-faq-0.2.33.tar.gz`，SHA-256 `b3cbd8cc61a895b53d64281173cd9637758cff17c099818cba5d03b003ff6fb2`。现有线上 functions/style 哈希与验收基线一致，新增路径不存在；原运行时 README 与本地文档不同，增量部署不覆盖该文件。发布必须先备份完整主题及 FAQ 正文/模板元数据，保留原 URL、ID 和其他政策页面；如审阅后正文有变应停止覆盖。

证据与可独立审阅的预览 `qa/faq-0.2.33/`；初始内容在 `theme/courtvoro/data/faq.json`，显式发布入口 `scripts-ai/container/publish-courtvoro-faq.php`。已随下述 0.2.34 服务页更新发布至正式 A 店。

## CourtVoro Custom Jerseys 0.2.34 / 已发布 A 店（2026-12-01，Asia/Taipei）

按用户要求新增独立定制服务专题 `/custom-jerseys/`，详细说明数字与说明的提交位置、60 字符示例、下单核对、按所选球衣其他版本匹配的工艺、交付沟通、护理与质量保障。页面约 1,286 个英文词，含八款商品、四步流程和九个定制问答。完整 FAQ 继续是独立页面，采用与 About Us / Size Guide 一致的品牌样式，40 问/8 主题；专题页链接到完整 FAQ，不替代它。

只读核对正式定制分类 584 款，均启用 Personalization，但记录销量均为 0。动态列表按原生 lookup 销量优先，没有销量时按不同球队的最新款补足八款，使用精选文案；不虚构畅销数据。只显示已发布、可见、有库存、可购买且启用定制的简单/可变商品。8 个代表商品的公开图片与原生属性/价格仅导入本地验收，运行时代码不固定正式商品 ID、域名或价格。

主导航（桌面/手机、分类专属渲染和普通菜单）、页脚及正文的 Custom Jerseys 未筛选分类链接先进入专题；专题“查看全部”直接进入原分类。没有改写 `get_term_link()`、没有重定向分类，没有修改线上菜单数据。缺少专题或分类时保留原入口/Shop 回退，防止误将所有 Shop 入口导向专题。定制商品旁的说明复用现有字段与校验；未改插件业务、定制值、订单、支付或邮件发送逻辑。

本地 WP 7.0.4 / WC 11.2.2 通过 45 项内容/商品/订单集成检查、103 项浏览器检查及 FAQ 79 项内容回归。覆盖 320/390/768/1120/1440、图片、长标题/按钮对齐、导航和更多分类路径、键盘、无脚本、简单与可变商品、空/超长/非法定制值、007 前导零、同款不同内容分行、真实浏览器加购至区块购物车、原生 HPOS 订单项持久化、缺货/隐藏/未启用定制排除、销量更新/缓存失效、空列表及 B/C 隔离。购物车需等待原生 Store API 商品行渲染完成后核对，不能仅以 networkidle 判断已可读。

临时商品、变体、媒体、菜单、参考页、订单和 5 个测试购物车会话已删除；原本地 About 正文、菜单、Coming soon 与店名恢复，保留新定制页（本地 ID 679）及独立 FAQ（ID 622）。正式站没有本次写入或订单/邮件操作。测试脚本 `scripts-ai/container/courtvoro-custom-qa.php`、`scripts-ai/verify-courtvoro-custom.mjs`，证据、清理结果、可独立打开的桌面/手机预览在 `qa/custom-0.2.34/`；FAQ 单页预览在 `qa/faq-0.2.33/preview.html`。

候选完整主题包 `runtime/packages/courtvoro-0.2.34.zip`，SHA-256 `6307a9556afc8f5f1463a04a4e016e5c9108e605acf4863541040d394c8bec80`；服务页发布材料 `runtime/packages/courtvoro-service-pages-0.2.34.tar.gz`，SHA-256 `299b880308ed43a12b14c0f5fe6e58acba0a6e85885b1d4256faa030b8b53af6`。包含 FAQ 0.2.33 源码；旧 0.2.33 包保留，不可用新源码覆盖旧版本包。

本次服务页更新已获用户明确授权并完成正式发布。发布前核对所有店铺主题、当前文件哈希、FAQ 正文/模板/菜单及 Custom Jerseys slug 冲突，备份完整主题、FAQ 正文和两页元数据。`publish-courtvoro-custom.php` 的正式快照路径为 `/tmp/courtvoro-custom-release/before.json`，其 `custom_page` 为不存在时的 null，或现有管理页的 `id` 和 `content_sha256`；现有非管理页会拒绝覆盖。FAQ 发布仍使用对应 before 快照并保留正式 ID 2553。两个脚本仅显式发布时写内容，平时编辑器维护的正文不会被运行时刷新。回退仅恢复主题及本次两页正文/模板（新创建的定制页按快照移除），刷新 A 店 Page Cache；不恢复整库、不回滚订单，B/C 继续 Storefront。

### 0.2.34 正式发布结果

按用户“确认，发布线上”授权，发布至 <www.courtvoro.com。正式> WP 7.1.5 / WC 11.2.2，CourtVoro 从 0.2.32 更新为 0.2.34；FAQ 保留 ID 2553 与 `/faq/`，新定制专题 ID 47390，URL `/custom-jerseys/`。既有 Custom Jerseys 分类和全部 584 款商品保持原有分类地址。桌面/手机主导航、页脚及 About Us 的定制入口进入新专题，专题“View all”进入完整分类。

线上发布清单仅包含 15 个相关主题路径。未覆盖完整 ZIP 中与本次无关的 README 和 Cart CSS；其余主题文件与发布前逐项哈希一致。发布前快照与发布后比对确认全部店的主题选择、菜单、其他页面、WooCommerce/账户/支付/邮件设置及网络插件激活保持一致；B/C 继续 Storefront 和 Coming soon。没有创建线上测试账号、订单、购物车或发送测试邮件。

正式服务器 19 项完整性与页面检查通过；公网 390/1440px 浏览器 59 项只读检查通过，涵盖独立 FAQ 的 40 问/8类、搜索/空结果/Escape、展开收起/键盘/无脚本、8款真实定制商品图/价格/卡片对齐、导航及分类路由、原生商品定制栏/60字符限制和教程链接。FAQ 与定制专题均 HTTP 200，重复 GET 为 Page Cache HIT；首页、Shop、购物车、结账、账户、About、Size Guide、原分类响应正常。Sitemap 已包含 FAQ 与新专题，Cart/Checkout/My Account 继续排除。

正式备份 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-service-pages-0.2.34.jPBUvx/`，包含完整原主题、before/after 页面和配置哈希、15 文件清单、脚本及 HTTP 校验。独立执行目录 `/root/wordpress-sites/mutisite-shop/runtime/service-pages-0.2.34-20261201/`。本地完整副本 `qa/custom-0.2.34/production-backup/`；截图、浏览器及 Sitemap 验收在 `qa/custom-0.2.34/production/`。发布清单 SHA-256 `744aa275ae0250644f8c21910c0668518f4784d2de8f2e11576765f64cea48a5`。

发布入口 `scripts-ai/deploy-courtvoro-service-pages-0.2.34.sh`，状态/验证/内容回退 helper `scripts-ai/container/courtvoro-service-release.php`。异常时脚本恢复原 FAQ 正文与模板、删除本次新增专题页、恢复受影响主题路径并刷新 A 缓存；未触发回退。日后手动回退前应重新核对页面和主题没有后续编辑，对照备份 before/after，仅恢复本次页面及主题，不恢复整库或订单。完整 ZIP 保留为候选源码包，正式文件状态以 15 文件发布清单及 after.json 为准。

## SEO Control 1.2.0 正式发布

2026-12-02（Asia/Taipei）在 `root@mutisite-shop` 将 Sitemap Control 1.1.0 升级为 SEO Control 1.2.0。正式网络为 WordPress 7.1.5、WooCommerce 11.3.1。插件沿用 `sitemap-control/sitemap-control.php` 和原网络启用状态。A 店 CourtVoro 0.2.34 同时更新 `inc/seo.php`，B 店 HoopGrid 和 C 店 Storefront 继续使用各自的主题和 Coming soon 设置。

三个站已验证商品编辑页 SEO 面板的注册及 WooCommerce API 的 `meta_description` 字段。A 店验证了现有描述的读回、自动摘要和新字段输出，并对比两个商品页及 FAQ、About Us、Size Guide 的公网 HTML。描述和 canonical 与发布前一致。16 条精选 Sitemap 链接及各站 Sitemap 配置保持原值，购物车、结账和账户页面继续绕过缓存。已刷新 A 店页面缓存。线上验收使用现有数据和请求内模拟字段，保存和清空场景已在本地验收。

正式备份为 `/root/wordpress-sites/mutisite-shop/backups/seo-control-1.2.0.SS3MZE/`，内含原插件及主题 SEO 文件、状态快照和验收结果。首次命令行后台检查缺少 WordPress screen 上下文，发布脚本恢复了上一版文件并通过哈希核对。补齐后在隔离容器用正式版本复测三站，再部署并通过公网验收。手动回退可参考 `previous-files.tar.gz` 和 `previous-files.list`，比对后续修改后恢复更新过的文件、移除本次新增的 `class-product-seo.php`，再刷新 A 店页面缓存。 [商品 API 说明](docs/PRODUCT-MEDIA-API-GUIDE.md#商品-seo-描述)

## SEO Control 1.3.0 商品分类 SEO

2026-12-02（Asia/Taipei）升级正式网络至 1.3.0，分类 SEO 开关仅在 CourtVoro 启用。按 38 个有商品的分类写入独立标题和描述，包括 30 个球队、6 个赛区、NBA Hub 和定制球衣分类。文案按正式商品目录核对，既有分类名称、正文和链接保持原值。后续在 **商品 → 分类 → 编辑** 维护。

公网验证 38 个分类的标题、描述、分享标签和 canonical，分类 Sitemap 由 31 条增至 38 条。空的 Uncategorized 和未列入精选地图的抽查筛选、排序链接输出 `noindex`。正常分页保留各自的 canonical，原有 16 条精选 Sitemap 链接保持。A 店缓存已刷新。本地通过分类 SEO、CourtVoro 和 Storefront 单品 SEO 以及 80 项原 Sitemap 回归检查。

发布包 `runtime/packages/seo-control-1.3.0.zip` 的 SHA-256 为 `b0c1b57a290ae3155d8dc9c02c9103442185399e70646048132df2c94fa6889e`。正式备份 `/root/wordpress-sites/mutisite-shop/backups/seo-control-1.3.0.X4nf4I/` 保存旧插件、分类 SEO 和本站设置快照、发布文案及公网验证结果。回退时对照备份与当前设置，恢复本次写入的字段和分类开关，再按需恢复原插件并刷新 A 店缓存。

## SEO Control 1.4.0 商品 SEO 标题

2026-12-02（Asia/Taipei）升级正式网络至 1.4.0。商品编辑页的 SEO 面板新增 **SEO title**，WooCommerce 单个商品和批量接口支持顶层 `seo_title`。读取旧商品时沿用主题已有标题。提交空字符串恢复店铺的自动标题规则。 [商品 API 用法](docs/PRODUCT-MEDIA-API-GUIDE.md#商品-seo-标题)

CourtVoro 同步更新 `inc/seo.php`，商品 HTML 标题和分享标题读取同一字段。正式三站验收了面板注册和 API 字段。A 店验证 Jaylen Brown 样板的旧标题可从新面板和 API 读回，并使用请求内模拟值核对自定义标题和清空行为。公网抽查 6 页及 38 条分类 Sitemap、16 条精选链接。实际保存、批量写入和清空在本地验收，正式商品数据保持原值。

正式备份为 `/root/wordpress-sites/mutisite-shop/backups/seo-control-1.4.0.llk0BC/`，含原插件、主题 SEO 文件、状态快照及验收记录。发布包 `runtime/packages/seo-control-1.4.0.zip` 的 SHA-256 为 `bc0abd1c891e631a618815b64a55d555b367d9aa33daad2c426d6ee89c041f3f`。

## SEO Control 1.4.1 插件路径迁移

源码目录为 `plugin/seo-control/`，WordPress 新入口为 `wp-content/plugins/seo-control/seo-control.php`。本地从 1.1.0 迁移，Brand X 继续单站启用，Brand Y/Z 保持停用。正式从 1.4.0 迁移，原网络启用记录与 CourtVoro 单站记录均已更新为新路径。迁移前后比较了每店的 SEO 设置与启用状态。旧安装文件归档到发布前的备份。

本地通过两种主题的商品 SEO、分类 SEO 和 80 项 Sitemap 回归。正式三站验证了新入口和商品 API 字段，公网核对了样板商品标题、canonical、新路径的后台样式以及 38 条分类和 16 条精选 Sitemap 链接。

本地备份为 `runtime/backups/seo-control-path.zo5EaH/`。正式备份为 `/root/wordpress-sites/mutisite-shop/runtime/backups/seo-control-path.9T3SzP/`，包含旧插件归档及激活记录。迁移脚本以 `before.json` 对照状态。恢复旧版时需要同时恢复旧文件路径和对应激活记录。 [迁移脚本](scripts-ai/migrate-seo-control-path.sh)

## SEO Control 1.4.2 自动标题后缀

2026-12-02（Asia/Taipei）升级本地及正式网络插件，正式 CourtVoro 同步更新 `inc/seo.php`。插件按当前站点名称处理手工和默认商品 SEO 标题，以及启用分类 SEO 的分类标题。已有站名时原样输出，否则在拼接后不超过 70 字符时附上站名。商品名称、手工保存值和 API 读回语义保持原有行为。

本地验证了 Unicode、HTML 实体、长度边界、已有站名、分类分页和两种主题输出，并通过 80 项 Sitemap 回归。正式三站核对实际站名、短标题、长标题和已有站名。CourtVoro 抽查 6 个公网页面、商品 API、38 条分类 Sitemap 和 16 条精选链接。正式备份为 `/root/wordpress-sites/mutisite-shop/backups/seo-control-1.4.2.RMwMye/`，包含上一版插件及主题 SEO 文件。 [商品 API 用法](docs/PRODUCT-MEDIA-API-GUIDE.md#商品-seo-标题)

## CourtVoro 商品目录 REST 访问限制（已撤回）

Catalog REST Access 1.0.0 仅在 CourtVoro 正式站作为单站插件启用。WooCommerce Store API 的商品列表和详情、WordPress `/wp/v2/product` 列表和详情，以及 WordPress REST 搜索中的商品结果，限制为有商品编辑权限的账号。WooCommerce `/wc/v3` 上传继续使用各站的 API 密钥。

公网验证无凭据访问两套目录接口、商品 ID、商品 slug 及 `rest_route` 形式均返回 `401`。商店、商品 HTML、结构化数据、购物车 REST 和筛选汇总继续响应。本地验收了匿名与编辑权限、批量请求、实际加购、购物车推荐和结账页面。正式验证仅使用读取操作。

正式启用记录及验收输出位于 `/root/wordpress-sites/mutisite-shop/backups/catalog-rest-access.6c3y84/`。

按用户要求，已在 CourtVoro 正式站和本地 WordPress 停用并删除 Catalog REST Access。正式旧文件备份位于 `/root/wordpress-sites/mutisite-shop/backups/catalog-rest-access-removed.Rmep9c/`。商品目录接口恢复原有公开访问方式，WooCommerce 管理接口继续使用 API 密钥。

## CourtVoro 商品 SKU 与 originId（2026-12-02，Asia/Taipei）

正式 A 店共迁移 3,040 件商品和 18,621 个变体。先将每条记录原有的 SKU 写入自己的 `originId`，核对全量数据后，再用 WooCommerce 原生商品接口写入按该记录 ID 生成的 SKU。商品使用 `CV-P%07d`，变体使用 `CV-V%07d`。B/C 店不在迁移范围内。

正式库逐条核对了新 SKU、来源编号、WooCommerce SKU 索引、商品状态与父子关系。管理 API 抽查商品 `6979` 与变体 `6981`，分别读回 `CV-P0006979` 和 `CV-V0006981` 及对应的原始编号。公开商品页及 Store API 显示新 SKU。正式 A 店已刷新页面缓存，本地隔离商品通过管理 API 创建、更新、批量写入和回退验收。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-sku.2QFAPG/`，包含 `before.json`、校验和、进度日志和 `courtvoro-sku-mapping.csv`。回退使用同一快照按批执行 `rollback`，再运行 `verify-rollback`。本地对照表位于 `runtime/courtvoro-sku-mapping.csv`。 [商品上传 API](docs/PRODUCT-MEDIA-API-GUIDE.md#courtvoro-的-sku-和-originid) · [迁移脚本](scripts-ai/container/migrate-courtvoro-skus.php)

## Go Product 1.0.0（2026-12-02，Asia/Taipei）

正式环境仅在 CourtVoro 启用。公开入口 `/goproduct?param=…` 接受 Base64 编码的 `buzzergoods.com#originId`，按已有商品或变体元数据匹配，使用 302 跳至该店商品页。正式公网验证 `FJV-66264` 及其变体均跳至商品 `5250`，目标页返回 200。抽查无效编码及未知来源、编号分别返回 400 和 404，入口返回 `noindex` 并绕过页面缓存。

发布快照位于 `/root/wordpress-sites/mutisite-shop/backups/go-product.hNlob8/`。在 CourtVoro 停用 Go Product 即可关闭入口。 [外部链接接入说明](plugin/go-product/README.md)

## Go Product 1.1.0（2026-12-02，Asia/Taipei）

CourtVoro 正式站接受任意非空来源字段，按 `originId` 查找商品或变体。跳转将来源带入商品页的 `utm_source`，WooCommerce 按原生归因规则将其保存到订单来源字段。

正式站验证了 `bballkits.com`、`buzzergoods.com` 和另一来源的变体链接，均返回 `302` 并打开商品页。商品页输出无跟踪参数的 canonical 并加载归因脚本。本地使用区块结账完成测试订单，验证订单元数据和后台来源列均显示对应来源。

上一版插件文件备份在 `/root/wordpress-sites/mutisite-shop/backups/go-product-1.1.0.PqrLGU/`。 [外部链接接入说明](plugin/go-product/README.md)

## CourtVoro 2026 节日活动与 Campaign Manager 1.2.0（2026-12-03，Asia/Taipei）

Campaign Manager 1.2.0 已网络启用。CourtVoro 的 0.2.39 已具备活动首页接入，HoopGrid 1.0.0 合入固定首屏和活动模块的首页补丁，Storefront 通过插件钩子接入。B/C 保留各自的 Coming soon 配置，三项活动配置在 A 店。

| 正式专题 | 页面 / 活动 / 图片 ID | 本次首页展示窗口（台北时间） |
|---|---|---|
| Holiday Jersey Gift Guide | 47396 / 47397 / 47395 | 已上线至 2026-12-16 13:00 |
| Christmas Matchup Picks | 47399 / 47400 / 47398 | 2026-12-16 13:00 至 2026-12-26 16:00 |
| Year-End Jersey Picks | 47402 / 47403 / 47401 | 2026-12-26 16:00 至 2027-01-04 13:00 |

三个活动为单次排期，在活动后台以 `America/New_York` 查看。12 月 16 日是首页内容切换日。礼物指南按团队、$50 以下、青少年款与定制分组，配送说明使用结账预计时间。圣诞专题覆盖官方的五场对阵。年末专题按实际商品提供同队及成人与青少年搭配，优惠区读取现有 Auto Apply Coupons。

用 ImageGen 生成三张活动图，压缩为 1536 × 1024 WebP 并通过 WordPress 媒体库上传。三个公开页面逐页核对 SEO 标题、描述、canonical、Sitemap、商品卡片与图片。公网首页已显示礼物指南且命中 Page Cache，交易路径绕过缓存。正式服务内按各时间边界比对活动选取及结束行为。

备份及发布记录在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-holiday-2026.QFhQ5U/`，含主题文件归档、站点设置快照、实际发布脚本和活动 ID。停用这些首页促销时在 A 店后台暂停对应三条活动；如需恢复 HoopGrid 的原始首页，可从本次主题归档取回对应文件并刷新该店缓存。 [活动管理](https://www.courtvoro.com/wp-admin/edit.php?post_type=mshop_campaign)

## Campaign Manager 2.0.0（2026-12-03，Asia/Taipei）

正式 WordPress 网络已从 1.2.0 升级至 2.0.0。兼容旧活动的模块文案和现有专题链接。发布前后核对了三站配置、CourtVoro 三个活动的排期与数据、原有专题内容和主题启用状态。

公网验证 CourtVoro 首页显示节日礼物指南且重复请求命中 Page Cache，三个原专题均返回 200，`/campaign/` 跳转至当前活动专题。购物车和账户页均返回 200 并绕过缓存。

上一版插件、发布文件、发布前后快照和校验清单保存于 `/root/wordpress-sites/mutisite-shop/backups/campaign-manager-2.0.0.TgSQE9/`。候选包 `runtime/packages/campaign-manager-2.0.0.zip` 的 SHA-256 为 `57824feb8d12afcf62c6532a9702289acbd914fb066b551b62eeb34d7cf5820d`。

## CourtVoro 0.2.42 首页首屏轮播（2026-12-03，Asia/Taipei）

CourtVoro 正式首页用品牌图展示当前店铺优惠，进行中的活动按 Campaign Manager 排序接在后面。重复主图合并为一张，手机图随对应活动响应式切换。单张首屏不加载轮播脚本。多张时每 8 秒切换，提供暂停、键盘操作与图片滑动，并遵循系统减少动态效果设置。

本地 Brand X 使用 WooCommerce 11.2.2 验证重叠排期、重复图、响应式图片、单张回退、加购和 15% 自动优惠，检查区块购物车、区块结账、订单确认与账户。测试数据已清理，原本地主题和可见性已恢复。正式 A 店 WooCommerce 11.3.1 已验证 320、390、768 和 1440 像素首屏、首页缓存、SEO 标签、Sitemap、REST 与交易路径缓存绕过。B 店 HoopGrid 和 C 店 Storefront 的启用状态已复核。

发布备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-home-hero-0.2.42.rZ6ktA/`，包含 0.2.41 主题归档、七个发布文件、前后校验及发布脚本。回退前先核对受影响文件是否有后续修改，按发布清单恢复 `style.css`、`functions.php`、`front-page.php`、`inc/homepage.php` 和 `assets/homepage.css`，移除本次新增的 `assets/home-hero.js` 与 `template-parts/home-hero.php`，再清理 CourtVoro 整页缓存。

## Campaign Manager 2.0.1 落地页 HTML 编辑器（2026-12-03，Asia/Taipei）

活动编辑页接入 WordPress 代码编辑器，提供语法高亮、行号、自动换行和 **Format HTML**。**Preview saved page** 在编辑器旁打开最近保存的版本。本地以编辑账号验证格式化、撤销、短代码、响应式图片属性、HTML 保存过滤、草稿预览、手机宽度及纯文本回退。正式后台编辑器注册及三条活动表单已核对。活动正文和配置哈希发布前后相同，三个公开落地页及新版静态资源均可访问。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/campaign-manager-2.0.1-editor.YcVYx5/`，含 2.0.0 插件归档、四个发布文件及核验记录。回退时核对后续修改，恢复 `campaign-manager.php`、`includes/admin.php` 和 `assets/admin.css`，移除本次新增的 `assets/landing-editor.js`。

## CourtVoro 14 档年度活动与 0.2.43 海报显示（2026-12-03，Asia/Taipei）

沿用礼物指南、圣诞大战、年末搭配的活动 ID 和专题地址，新增 11 档，全部启用美东时间年度重复。原有三档按 2026 已排期的首轮窗口运行，后续轮次采用配置的月日。开季与万圣节重叠时，开季排序靠前。圣诞大战当前专题注明 2026 赛程，并链接 NBA 官方日程。

用 52 款在售商品配置首页选品和落地页商品卡。14 张 ImageGen 活动海报以目录商品图为参考，压缩成 1536 × 1024 WebP 后绑定至各自活动。CourtVoro 0.2.43 在首页完整显示活动海报。正式 14 页已验收商品卡片、主图、canonical、索引指令和媒体可访问性，礼物指南的精选 Sitemap 条目通过。首页、活动入口和交易路径缓存通过，覆盖 320、390 和 1440 像素。隔离本地通过商品、自动优惠、购物车、结账、订单确认和账户。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-annual-campaigns.clcsXn/`，含 0.2.42 主题归档、发布包、原有记录快照、新增活动及海报 ID 和核验结果。回退前核对后续编辑，按快照恢复原三条活动与两个主题文件，移除本次新增记录或附件时仅使用发布清单列出的 ID，再清理 CourtVoro 缓存。海报、生成提示词和校验记录位于本地 `runtime/courtvoro-annual-campaigns/`。

## CourtVoro 0.2.44 首页独立活动区（2026-12-03，Asia/Taipei）

首屏固定展示店铺优惠。首屏下方的 **Current campaigns** 按 Campaign Manager 的排期和优先级展示进行中的活动，包含完整海报及专题入口。旧活动商品卡片和首屏轮播已移除。14 个活动配置和正文的校验值在发布前后相同。

本地验证多活动、单活动、无海报、无活动及 WooCommerce 交易流程。正式首页通过 320、390、768、1440 像素验收，活动海报可打开专题。首页缓存、canonical、索引、Sitemap、14 个落地页及交易路径的缓存绕过已核对。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-home-campaigns-0.2.44.3NV060/`，含 0.2.43 主题归档、发布包、文件校验及站点快照。回退前核对后续修改，按主题文件校验清单恢复 0.2.43 文件，移除 `template-parts/home-campaigns.php`，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.45 首页购物保障（2026-12-03，Asia/Taipei）

购物保障移到首屏和活动区之间，增加退货资格、有限质保范围和安全结账说明。三个入口直接跳到已发布的退货及退款政策和 FAQ 对应段落。桌面并排展示，手机按顺序纵向排列。

隔离本地验证首页及商品、自动优惠、购物车、结账、订单确认和账户。正式站点验证 320、390、680、768、1440 像素的显示、政策链接、首页 SEO 和交易路径缓存绕过，并复核 HoopVero 的主题隔离。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-home-assurance-0.2.45.uuV1l5/`，含 0.2.44 主题归档和发布清单。回退前核对后续修改，恢复旧版 `front-page.php`、`assets/homepage.css` 和 `style.css`，移除新增的 `template-parts/home-assurance.php`，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.46 首页定制球衣（2026-12-03，Asia/Taipei）

移除首页活动区的 **Current campaigns** 通用标题，活动卡继续显示专题名称与入口。**Best sellers** 后新增 **Custom jerseys**，复用现有定制选品逻辑展示最多两款在售商品，并链接至定制专题。

隔离本地验证两款、单款、无可售款式、通过商品页加购时保留号码 `007`，以及购物车、结账、订单确认和账户。正式首页通过 320、390、768、1440 像素验收，两个商品的定制输入框、专题链接、首页 SEO 和缓存已核对。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-home-custom-0.2.46.nt2WwD/`。回退前核对后续修改，按发布清单恢复 0.2.45 的四个原文件，移除新增的 `template-parts/home-custom-jerseys.php`，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.47 首页定制流程与分类入口（2026-12-03，Asia/Taipei）

首页 **Custom jerseys** 分为三步定制说明和精选商品。**How it works** 跳到定制专题的 `#cv-custom-process`，**Shop all custom jerseys** 直接进入指定 WooCommerce 分类。商品卡沿用原商品链接，并在卡内标注 **Personalize**。

本地核对定制号码、购物车、结账、订单确认和账户。正式首页通过 320 至 1440 像素验收，复核键盘打开流程锚点、分类直达、两款商品表单、首页 SEO 及缓存。旧版主题归档在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-home-custom-0.2.47.fpgeBI/`。回退前核对后续修改，按发布清单恢复三个旧版文件，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.48 十四档活动专题改版（2026-12-03，Asia/Taipei）

14 个专题的 HTML 保存在 Campaign Manager，主题仅在专题页加载 `assets/campaign-editorial.css`。每页有独立选购文案、配色、海报和商品编排。圣诞大战按赛程逐场对比，父亲节和年末按尺码或配色配对，季后赛按分区、独立日按红白蓝展示。各商品模块链接相关球队、主题筛选或定制页，并提供继续去 Shop 的入口。黑五和年末读取现有 WooCommerce 优惠。原专题地址、旧锚点、排期、海报和既有活动选品设置经核对。

14 页分别验收搜索标题、描述、canonical、分享图和索引。13 个全年可复用的专题进入 CourtVoro 精选 Sitemap，含明确 2026 赛程的圣诞大战页保留 `noindex`，下年度赛事内容在官方赛程发布后更新。35 个站内浏览目标通过只读检查。正式站逐页验收 1440 和 390 像素，圣诞大战和万圣节另验收 320 和 768 像素。本地检查商品、优惠、购物车、结账、确认及账户，正式检查首页缓存、交易路径绕过及 HoopVero 隔离。

发布和改版前后快照在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-campaign-editorial-0.2.48.OENH6I/`。回退前核对后续后台编辑，再按发布快照恢复涉及的活动 HTML、字段、精选 Sitemap 和主题文件。可编辑文案源、生成后的 HTML 和验收记录位于本地 `runtime/courtvoro-campaign-editorial/`。

## CourtVoro 0.2.49 首页活动倒计时与优惠（2026-12-04，Asia/Taipei）

首页活动卡使用 Campaign Manager 的 `ends_at` 显示逐秒倒计时，同时展示活动排期时区的结束时间。单个活动在卡内显示当前店铺优惠，多个活动共用一组提示。折扣、包邮门槛和适用说明都读取 Auto Apply Coupons 的显示接口。倒计时结束后显示 **Campaign ended**，禁用 JavaScript 时可直接查看后台排定的结束时间。

本地验证重叠活动独立结束、规则修改、仅显示配送优惠、无活动及购物车和结账。正式首页通过 320、390、768、1440 像素验收，核对了优惠明细、缓存、SEO 标签及其他站点隔离。前后快照确认 14 个活动记录、现有优惠配置和页面分配一致。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-campaign-countdown-0.2.49.i9tD9M/`。回退前核对后续修改，恢复发布清单中的 0.2.48 文件，移除新增的脚本和优惠模板，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.50 首页活动卡紧凑排版（2026-12-04，Asia/Taipei）

宽屏活动卡将完整海报贴齐上下边缘，右栏依次显示活动介绍、倒计时、当前店铺优惠和专题按钮。窄屏将海报和内容上下排列，并按实际布局选择响应式图片。正式站在 1280 和 1440 像素测得海报上下无空隙，另复核平板及手机、倒计时、优惠、专题跳转和首页缓存。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-campaign-layout-0.2.50.uICvcA/`。回退前核对后续修改，按发布清单恢复四个 0.2.49 文件，再清理 CourtVoro 整页缓存。

## CourtVoro 0.2.51 首页选购入口与主导航（2026-12-04，Asia/Taipei）

正式主机 `root@mutisite-shop` 的 A 店已升级到 0.2.51。首页首屏突出按队选购与定制，接续六支精选球队、可展开的 30 队目录、四个系列入口、四款跨球队精选和按时间排列的新品。当期活动及购物保障位于商品区之后。主菜单按球队、球衣与定制组织，球队档案页显示有匹配商品的城市版、复古、青少年和定制快捷筛选。

源站 WordPress 7.1.5 / WooCommerce 11.3.1 验收通过。确认首页缓存命中，购物车、结账、账户和 REST 绕过缓存。公网复核 320、390、768 和 1440 像素布局、键盘菜单、手机湖人／青少年／定制路径，以及现有搜索标题、描述、canonical、索引指令和 Sitemap 条目。发布前后主题分配、页面分配、店铺配置与网络插件快照一致，B 店使用 HoopGrid，C 店使用 Storefront。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-discovery-0.2.51.fVrbVn/`。该目录含 0.2.50 主题归档、11 个文件的发布包、前后校验清单、配置快照及源站验收记录。发布包 SHA-256 为 `7e11c2f68f6b62f5163f43abd9ed9f85542197cab24b0bc731e8eee4467f8e8b`。回退前核对发布后文件是否有更新，按清单从主题归档恢复原有九个文件，移除新增的 `template-parts/home-teams.php` 和 `template-parts/shop-navigation-panel.php`，再清理 A 店整页缓存。

## CourtVoro 0.2.52–0.2.53 桌面页头与首页优惠视觉（2026-12-04，Asia/Taipei）

A 店的桌面 Logo、主导航和操作图标同排。0.2.52 将实时包邮与阶梯优惠移到 Hero 第一张，与原品牌图轮播，支持手动切换和暂停。购物保障紧接 Hero，四个商品系列改用文字叠在上方的竖向图卡，球队和系列区保留可访问区域名称。0.2.53 仅调整 `style.css`，收紧 881–960 像素桌面页头的标志宽度和菜单间距。

源站首页缓存命中，购物车、结账、账户和 REST 绕过缓存。公网复核 320、390、881、900、940、960、961、1024 和 1440 像素布局、桌面键盘菜单、两张 Hero 切换与暂停、四张系列图片、首页 canonical 与 Sitemap。两次发布的站点配置、页面分配及网络插件快照一致。

0.2.52 发布备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-homepage-0.2.52.D9UfNh/`，包含 0.2.51 主题归档及 14 个文件的发布清单。0.2.53 发布备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-homepage-0.2.53.FAkCWe/`，包含 0.2.52 主题归档与单文件发布清单。若回退窄桌面修正，核对 `style.css` 的发布后校验值，再从 0.2.52 归档恢复该文件并清理 A 店整页缓存。

## CourtVoro 0.2.54 球队菜单图标与展开优惠说明（2026-12-04，Asia/Taipei）

正式 A 店的桌面和手机 **Shop by Team** 菜单从 WooCommerce 球队分类读取已配置的图标，覆盖 30 支球队及精选队伍。首页促销轮播的 **Offer details** 默认展开，按现有优惠配置展示说明，访客可手动折叠。

隔离店铺已验证商品、购物车、结账、订单确认和账户。正式站验收包括 1280 像素桌面菜单的 30 支球队图标、390 像素手机菜单及优惠说明的默认展开和折叠、首页 canonical 和 Sitemap、首页缓存命中及交易路径绕过缓存。首次发布因源站仍返回旧菜单自动回退。再次发布在清理整页缓存前先绕过缓存验证两个新版 PHP 模板，再通过源站和公网检查。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-homepage-0.2.54.1Pgv66/`，包含 0.2.53 主题归档、四个文件的发布清单、配置快照和源站验收结果。回退前核对是否有后续修改，从归档恢复清单内的四个文件，确认旧版模板已从源站返回，再清理 A 店整页缓存。

## CourtVoro 0.2.55 商品列表系列横幅与导购（2026-12-05，Asia/Taipei）

正式 A 店为 14 个球衣版本和 Youth 的商品列表第一页加上系列横幅与页尾导购。City Edition、Hardwood Classics 和 Youth 使用首页系列图，其他版本取筛选结果中有图商品的主图。单一版本搭配尺码、球队或受众等条件时显示该版本横幅，同时选择多个版本时显示通用列表。全站系列入口沿用原 Shop 筛选参数，打开后从横幅开始浏览。

源站验证 15 个系列、复合筛选、分页、商品详情、首页缓存和交易路径绕过缓存。12 个原有精选系列的独立 canonical、索引和 Sitemap 条目通过检查，其余 3 个保留通用 Shop canonical 和 `noindex`。公网检查了 1280 和 390 像素城市版横幅、页尾导购、手机筛选抽屉、Statement Edition 与 Youth 组合的商品图、实际分页链接与精选 Sitemap。发布前后站点配置、页面分配、主题分配和 SEO 设置快照一致。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-collections-0.2.55.6Ir82P/`，包含 0.2.54 主题归档、七个发布文件、源码校验和源站验收结果。回退前核对后续修改，按归档恢复五个原有文件，待 PHP 返回旧版模板后移除 `inc/shop-collections.php` 和 `template-parts/shop-collection-banner.php`，再清理 A 店整页缓存。

## CourtVoro 0.2.56 系列专属图与通用横幅（2026-12-05，Asia/Taipei）

正式 A 店新增 12 张系列专属图和 1 张通用横幅。15 个系列各自使用固定图，单一版本叠加其他条件时沿用该系列图。普通 Shop、仅按尺码等条件筛选或同时选择多个版本时显示通用横幅。横幅显示在商品列表第一页，系列导购继续跟随已识别的系列。

隔离本地通过桌面、手机、筛选、排序、分页、商品、购物车、结账、待付款订单确认和账户验收。源站核对全部 13 个新增 WebP、15 个系列、通用横幅、复合筛选、12 个已有精选系列 canonical 和 Sitemap、首页缓存及交易路径绕过。公网复核 1280 像素 Association Edition 专属图及多版本通用图、390 像素 Shop 通用图和筛选抽屉、Statement Edition 与 Youth 组合及精选 Sitemap。发布前后站点配置、页面分配和 SEO 设置快照一致。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-collection-art-0.2.56.AcJIIT/`，包含 0.2.55 主题归档、17 个发布文件、校验及源站验收结果。回退前核对后续修改，按归档恢复四个旧文件及移除本轮清单列出的 13 张新增图片，确认旧版模板从源站返回后清理 A 店整页缓存。

## CourtVoro 系列精选 Sitemap（2026-12-05，Asia/Taipei）

在正式 A 店的 SEO Control **Featured URL whitelist** 追加 NBA x KidSuper Hometown、Select Series 和 Select Series Rookie of the Year。原有 29 条链接全部保留。精选 Sitemap 现在包含 32 条链接，包括全部 14 个球衣版本及 Youth。

逐页公网检查确认 15 个系列均返回 200，具备独立搜索标题、描述、指向自身的 canonical，且可供搜索引擎索引。未进入名单的复合筛选仍保留 `noindex` 和通用 Shop canonical。正式配置备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-series-sitemap.50OeLg/`。回退前核对后续后台编辑，只移除本次追加的三个地址。

## CourtVoro 0.2.57 系列选购指南与常见问题（2026-12-05，Asia/Taipei）

正式 A 店在 15 个系列商品列表第一页的底部展示系列介绍、3 条选购建议及 4 个可展开的常见问题。桌面并排显示建议与问答，手机按阅读顺序排列，并提供返回商品及尺码指南入口。

隔离本地通过商品、购物车、结账、待付款订单确认和账户验收。正式源站及公网逐页核对 15 个指南、45 条建议、60 个问题，以及原有搜索标题、描述、canonical 和精选 Sitemap。公网验证了 1280 像素 City Edition 的键盘展开与关闭，以及 390 像素 Youth 的触摸展开、尺码入口和返回商品。源站检查首页缓存命中及交易路由绕过缓存。前后快照确认主题分配、页面分配及 SEO 设置一致。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-buying-guides-0.2.57.lpNbJi/`，包含 0.2.56 主题归档、三个发布文件及源站验收结果。回退前核对后续修改，按归档恢复 `inc/shop-collections.php` 和 `style.css`，确认旧版模板从源站返回后移除新增的 `inc/shop-collection-guides.php`，再清理 A 店整页缓存。

## CourtVoro 0.2.58 商品列表分页横幅和指南（2026-12-05，Asia/Taipei）

Shop 的第 2 页及以后继续渲染对应顶部横幅。有明确系列时，页尾同时保留选购指南和常见问题。翻页沿用原生 WooCommerce 分页及筛选参数。

源站核对 City Edition 第 1 至第 3 页及前后页链接、Youth 第 2 页、通用 Shop 和多版本筛选的第 2 页，以及首页缓存、交易路径和 15 个精选系列的 Sitemap。公网通过 1280 像素桌面翻到 City Edition 第 2 页，再用 390 像素手机视口翻到第 3 页并展开问答。第 2、3 页保持既有 `noindex` 和 Shop canonical。发布前后站点设置、主题分配和交易页分配一致。

正式备份在 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-pagination-0.2.58.Ls0cbE/`，包含 0.2.57 主题归档、三个发布文件和源站验收结果。回退前核对后续修改，按发布清单恢复三个文件并清理 A 店整页缓存。

## CourtVoro 0.2.59 购物车和结账优惠展示（2026-12-05，Asia/Taipei）

正式 A 店的 Cart totals 和 Order summary 在合计上方显示 **Shipping & savings**，读取现有 Auto Apply Coupons 和配送配置。发布时展示折扣前满 $29.90 包邮、$99–$198.99 自动减 15%、$199 起自动减 20%。实际资格和金额由 WooCommerce 计算。

本地用 320、390 和 1440 像素验收显示、手机摘要展开、数量变化与折扣升降档、空购物车、账户及订单确认。正式 WordPress 7.1.5 / WooCommerce 11.3.1 从源站逐个渲染两个已分配的摘要区块。公网核对购物车优惠文案、样式文件、空购物车的结账跳转和交易路径缓存绕过。发布前后站点、优惠、主题分配及交易页分配快照一致。正式验收采用只读请求。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-transaction-offers-0.2.59.AI4YRn/`，包含 0.2.58 主题归档、四个发布文件和源站验收结果。回退前核对后续修改，按校验清单从归档恢复 `functions.php` 和 `style.css`，移除 `inc/transaction-offers.php` 和 `assets/transaction-offers.css`，再清理 A 店页面缓存。

同日将正式 A 店的购物车和结账优惠卡片精简为两行，分别显示包邮门槛和两档折扣。以 320、390 和 1440 像素验证两行文案及原生金额显示。源站复核两个交易区块和原有优惠配置，样式资源单独刷新版本。精简前的备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-compact-transaction-offers.Ucp1c8/`。回退前核对后续修改，从备份恢复 `inc/transaction-offers.php` 和 `assets/transaction-offers.css`，然后清理 A 店页面缓存。

## CourtVoro 0.2.60 分类页与选购指南（2026-12-05，Asia/Taipei）

正式 A 店完整发布 114 个主题文件。6 个赛区页增加带队徽的球队入口、球队筛选和选购指南。30 个球队页增加商品横幅、款式卡、可用的球员筛选和页尾指南。定制球衣页增加三步购买说明及商品入口，NBA Hub 增加子分类入口。

在隔离测试店通过商品表单、加购、区块购物车、结账、订单确认和账户验收。正式源站和公网逐一验证 38 个分类的页面、搜索标题、描述、canonical、索引指令和分类 Sitemap。公网浏览器验证赛区队徽、390 像素凯尔特人页、City Edition 筛选翻页后保留横幅与问答，以及从定制分类进入正式商品的个性化输入框。正式检查使用只读请求。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-category-archives-0.2.60.LURXym/`，包含完整 0.2.59 主题、全量发布包、配置快照、校验清单和源站验收结果。回退前核对后续修改，从备份恢复原主题目录并清理 A 店整页缓存。发布包 SHA-256 为 `fbfbd2b1e8459d7643d5b5f00df62d92b124106e9b8a234f07be1df83e37dbcc`。

## CourtVoro 0.2.61 分类页顶部间距（2026-12-05，Asia/Taipei）

正式 A 店的分类页将面包屑与横幅间距收至 8 像素。赛区球队卡片移到横幅下方 14 像素处，保留导航的无障碍名称。大西洋赛区在 1280 和 390 像素视口的页头至横幅距离分别为 36 和 35 像素。公网验证五张球队卡片、队徽、球队链接及面包屑返回。源站与公网复核了 38 个分类的标题、描述、canonical、索引指令、筛选和分页。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-compact-category-0.2.61.8hrxwA/`，包含完整 0.2.60 主题、发布包、配置快照和源站验收结果。回退前核对后续修改，从备份恢复主题目录并清理 A 店整页缓存。

## CourtVoro 0.2.62 球队横幅（2026-12-05，Asia/Taipei）

正式 A 店完整发布 144 个主题文件。30 支球队的分类页按分类 slug 读取 `assets/team-banners/` 中的专用图。每张为 1200 × 675 的 WebP。横幅图片从右侧渐变融入背景，队徽继续读取分类缩略图。款式导航移除可见标题，保留无障碍名称。

源站与公网核对了 30 张图片的 URL、媒体类型和内容校验和，以及 38 个分类的 SEO 标题、描述、canonical、索引状态和分类 Sitemap。浏览器抽查凯尔特人桌面版及湖人手机版的图片、队徽和款式卡片。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-team-banners-0.2.62.SLoKyg/`，包含完整 0.2.61 主题、发布包、配置快照及源站验收结果。回退前核对后续修改，从备份恢复主题目录并清理 A 店整页缓存。

## CourtVoro 0.2.63 与 SEO Control 1.5.1 球队精选落地页（2026-12-08，Asia/Taipei）

正式 A 店为球队的款式和球员入口提供专属标题、简介、选购说明和 FAQ。精选白名单加入 80 条款式链接和 49 条球员链接，保留已有的 32 条，合计 161 条。精选首页提供独立搜索标题、Meta Description 和自指 canonical。未入选的筛选、复合筛选、排序和筛选分页继续使用既有索引规则。

源站和公网逐页复核 129 个新增页面及全部 161 条精选 Sitemap 链接。源站检查了首页、购物车、结账、订单确认、账户和其他子站。桌面与手机浏览器分别核对篮网 City Edition 和 Kevin Durant 落地页。首次验收因直弯撇号比较触发自动回退，修正后重新发布并通过验收。

正式备份位于 `/root/wordpress-sites/mutisite-shop/backups/courtvoro-team-seo-0.2.63.TfoLnq/`，含 0.2.62 主题、SEO Control 1.5.0、发布包、配置快照和验收记录。回退前核对后续修改，从备份恢复对应目录，按发布清单移除本次追加的白名单 URL，并清理 A 店整页缓存。