# Auto Apply Coupons 替代评估

> 发布状态（2026-11-19）：已按本方案完成二次开发并部署 1.2.0-local.1。正式 A 站已迁移 47376 / 47377；B、C 保持空选择。`mutisite-promotions` 与 MU 兼容桥已移除，原生券数据保持一致。以下“尚未开发/替换”描述为发布前评估时点；当前以本文末尾验收记录为准。

核对日期：2026-11-19。范围：官方源码、当前站点只读核对、本地隔离购物车验证。本次未修改正式站优惠规则、插件启用状态或主题。

## 结论

可以把现有优惠功能合并到 Auto Apply Coupons 的本地分支，再移除 `mutisite-promotions`；原版 1.1.0 不能直接等价替换。目前不应直接停用旧插件，也不应把两张券的 ID 直接写成数组交给原版。

建议沿用截图中的 WooCommerce → Settings → Auto Apply Coupons 设置入口，将单选改为多选，以每个站点选择的优惠券列表作为唯一配置来源。金额、使用限制、有效期继续由原生优惠券管理，取消旧的“参与自动优惠”字段。仍需维护自动选券、展示和缓存的自定义代码。

## 已核对的正式站状态

- A 站 CourtVoro 使用主题 0.2.29，WooCommerce 11.2.2。
- `mutisite-promotions` 2.0.0 和 StoreApps `Auto Apply Coupons` 1.1.0 均为网络启用。
- A 站原版设置 `sa_aacscwc_auto_apply_coupons` 为空；B、C 站没有该设置。原版目前未配置自动券，实际折扣由旧插件处理。
- A 站两张参与自动优惠的原生百分比券：

| 优惠券 ID | 折扣 | 最低金额 | 最高金额 | 独享 |
| --- | --- | --- | --- | --- |
| 47376 | 15%（85 折） | $99 | $198.99 | 是 |
| 47377 | 20%（8 折） | $199 | 无上限 | 是 |

两张券均允许折扣商品、无到期时间；B、C 站没有被旧字段选中的自动券。金额门槛的实际计算继续服从 WooCommerce 原生验证规则。

## 原版能力与差异

官方插件为 [Auto Apply Coupons by Smart Coupons for WooCommerce](https://wordpress.org/plugins/auto-apply-coupons-by-smart-coupons-for-woocommerce/)，发布者 StoreApps。本次获取的官方稳定版为 1.1.0。官方说明支持 WooCommerce Blocks，但免费版同一时间只选择一张自动券；“可以创建无限张券”不代表多张同时参与自动选券。

| 需求 | 原版 1.1.0 | 替换时需要的处理 |
| --- | --- | --- |
| 选一张原生券自动应用 | 支持 | 保留原生有效性检查 |
| 99 / 199 两档自动切换 | 不支持，设置及执行器均只接受单张 | 多选候选券，按现有最低消费门槛排序，从高到低选择有效券；同门槛沿用现有 ID 排序以保持确定性 |
| 金额下降、清空配置或取消参与后撤销自动券 | 没有完整的已应用自动券跟踪 | 会话跟踪和同步移除，再按当前购物车重选 |
| 保留用户手动输入的独享券 | 原版可能将其替换 | 沿用现有手动券优先的冲突处理 |
| 网络启用 WooCommerce | 原版依赖单站 `active_plugins` 检测 | 原生支持网络激活；替代当前 MU 兼容桥 |
| 首页、商品页优惠卡片及包邮文案 | 不提供现有接口 | 迁移旧插件展示功能与主题调用 |
| 优惠过期后展示及页面缓存同步 | 不提供现有的过期调度 | 迁移过期刷新、响应缓存期限及对应清理逻辑 |

源码依据：入口文件中的 `sa_aacscwc_coupons_initialize()`；`includes/class-sa-aacscwc-auto-apply-coupons.php` 中的 `sa_aacscwc_get_settings()`、设置保存、`sa_aacscwc_auto_apply_coupons()`；`assets/js/sa-aacscwc-admin.js` 中的单选控件。原版遇到非标量设置会提前返回，修改前端为多选仍不足以实现多档。

## 本地实测

执行环境为本地 WordPress 7.0.4 / WooCommerce 11.1.2；未激活原版插件，只在独立 WP-CLI 进程加载原样源码，使用临时商品、临时券和不持久化的访客会话。旧引擎只在该进程内暂时移除。测试后恢复设置、清理临时数据；没有下单或发信。

| 场景 | 原版实测结果 |
| --- | --- |
| 单选 15% 券，购物车 $150 | 折扣 $22.50，正常 |
| 上述购物车保持不变，清空设置并重算 | 15% 券仍在，折扣仍为 $22.50 |
| 设置同时写入两张券 ID 数组，购物车 $250 | 不应用任何券 |
| 单选 20% 券，购物车 $250 | 折扣 $50，正常 |
| 先手动应用独享 $10 券，再执行 15% 自动券 | 手动券被替换，改为折扣 $22.50 |
| WooCommerce 仅网络启用，无兼容桥 | 自动券主类未加载 |
| 同进程补上现有桥等价检测 | 主类正常加载 |

审计脚本：`scripts-ai/container/audit-auto-apply-upstream-local.php`。结果：`qa/auto-apply-source-audit/runtime.log`。这是上述具体路径的验证，不等同于已通过新版本正式站或所有浏览器流程验收。

## 必须一起迁移的旧功能

旧插件不是单独一个复选框。`plugin/mutisite-promotions/` 还提供：

- `mutisite_offer_cards()`、`mutisite_offer_note()` 和 `mutisite_free_shipping_copy()`，被主题首页、商品优惠区和保障区调用。
- `[mutisite_offers]`、`[mutisite_shipping_offer]` 短代码，供页面内容使用。
- 分站点、币种、有效期、使用限制和包邮区域一致性判断；原生 `WC_Discounts` 验证；自动券会话状态。
- 券更新、重命名、过期和配送变化后的缓存刷新、定时清理和 `X-Accel-Expires` 限制。

Page Cache 已经监听 `sa_aacscwc_auto_apply_coupons` 配置变化和一般优惠券文章变化，不需要重复实现这一层；但不能据此省略旧插件额外的元数据变化、优惠到期及展示缓存处理。

旧会话键为 `mutisite_promotions_auto_codes`。新引擎应只迁移其跟踪的自动券，不清空其他手动券。旧的 `_mutisite_promotion_enabled`、`_mutisite_promotion_managed` 以及历史配置应先保留为回退依据，验收后再按明确清单清理，不能删除原生券、使用次数或历史订单。

## 二次开发方案

1. 基于下载的官方原样源码建立可维护分支，保留 GPLv2+ 许可证、原作者和来源记录。明确本地版本后缀及更新策略，避免上游升级覆盖二次开发代码。
2. 在原设置页改成多选，后端校验 ID、发布状态、重复项；配置保持分站点隔离。为优惠券搜索增加明确的 WooCommerce 管理权限检查，并保留 nonce 验证。
3. 用一次统一的购物车同步流程替换原版的页面入口式应用：覆盖经典购物车、AJAX、Blocks / Store API；实现高档优先、仅一张自动券、降档、清除、过期、无效券移除和重入保护。先保留现有“公开百分比券”范围，不无意扩展业务规则。
4. 保留手动券冲突策略；不要直接依赖 `add_discount()`，使自动独享券默默覆盖手动独享券。跟踪自动券来源，清理时只处理属于自动引擎的券。
5. 将展示、包邮与过期缓存功能合入该插件。主题改用新接口；原短代码可在新插件中提供兼容别名，之后再迁移页面内容，避免旧插件停用后展示缺失。
6. 在本地迁移 A 站券 47376 / 47377 的选择关系；B、C 保持空。记录旧设置和会话键的迁移版本，允许重复运行但不重复加入券。
7. 沿用现有本地优惠回归脚本的验收场景，并增加多选权限/保存、取消参与、手动券、独享冲突、临界金额、退档、空购物车、折扣商品、过期/耗尽、不同币种与站点、Store API 数量变化、优惠展示及缓存过期检查。页面流程按目标实际 WooCommerce 版本验收。

## 切换与回退

先完成本地开发和验收，再在受控切换窗口备份插件文件、各站配置、相关优惠券元数据及所改页面内容。正式切换时暂停旧自动引擎，安装本地分支，迁移候选券及旧会话来源，并验证前端展示、购物车、结账和订单折扣。任何时刻只保留一个自动引擎运行。

确认新版本正常后停用并移除 `mutisite-promotions`，同时移除不再需要的 `mutisite-auto-apply-compat.php` MU 桥及旧部署挂载。不要误删原版插件目录中已经替换的本地分支。旧标记的最终清理应单独记录，以免妨碍回退。

若出现问题，恢复旧代码和配置、恢复旧引擎并停用新引擎，重算购物车；无需回滚整库或覆盖期间新产生的订单。

## 已准备的本地文件

- 开发源码：`plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce/`，10 个文件，与官方包逐文件内容一致，尚未二次开发。
- 官方 ZIP：`runtime/packages/auto-apply-coupons-by-smart-coupons-for-woocommerce.1.1.0.official.zip`。
- 下载地址：<https://downloads.wordpress.org/plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce.1.1.0.zip>。
- SHA-256：`a88a6479748eadeddcfc2121fa5cf7233fbb5f9fbf82b2acaa95e722d403a447`。
- 来源清单：`runtime/packages/auto-apply-upstream-manifest.json`。

本次止于分析、官方源码下载和隔离审计。正式站未替换插件，旧优惠继续由现有引擎提供。


## 实施与验收记录（2026-11-19）

- 发布版本：1.2.0-local.1；源码与维护说明见 `plugin/auto-apply-coupons-by-smart-coupons-for-woocommerce/FORK.md`。保留 GPLv2+ 来源，设置 Update URI 并关闭该插件的自动更新，防止官方单券版覆盖。
- 统一配置：原设置页多选；旧原生 Coupon 复选框已去除。旧字段只保留为回退数据，迁移标记存在后不再读取它作为选券配置。原生券的金额、状态、限制、使用次数、日期、元数据在正式切换前后完全一致。
- 主题 0.2.29 无需改动：`compat.php` 在新插件内部提供旧展示函数和短代码别名，实际读取新多选配置；首页、商品页、政策页及包邮展示继续可用。
- 本地 WordPress 7.0.4：先在 WooCommerce 11.1.2 验证初始场景，再安装与正式相同的 11.2.2 完成完整回归。覆盖迁移幂等、多选保存/回显、权限与 nonce、无效类型/草稿拒绝、金额临界值、折扣商品、升降档、取消选择、手动券优先、重命名、到期/耗尽、停用优惠、空车、旧会话转移、包邮前后折扣门槛、Store API GET 与真实 POST 数量更新、跨站同代码/不同币种/缓存隔离和跨站到期调度。
- Chrome 桌面浏览器：搜索并重选第二张券、保存与回显；商品页两档优惠；$99 → $198 → $297 时自动券及总额；手动独享 $10 券替换自动券；移除手动券后恢复自动档；区块结账、待付款订单 $14.85 折扣 / $84.15 总额、空车和账户。没有支付或发送邮件。视口能力未实际改变 Chrome 尺寸，因此没有将本次截图记为移动端验收；本次没有主题样式改动。
- 本地商品、优惠券、待付款及 checkout-draft 订单已清理，Coming soon 恢复。没有新增管理员；使用已有本地管理员登录。
- 正式 WordPress 7.1.4 / WooCommerce 11.2.2：仅用内存购物车核验 98.99 / 99 / 198.99 / 199 / 250 / 降至 150 / 再降至 98.99，以及空车。没有创建正式订单或持久化测试购物车。
- 正式切换完成后 A 设置为 `[47376,47377]`，B/C 为 `[]`；原生券数据、首页/商品优惠卡片、主题、币种、店铺可见性和其他单站插件配置前后相同。旧插件、MU 桥与旧定时任务已移除，维护模式已退出。
- ZIP：`runtime/packages/auto-apply-coupons-1.2.0-local.1.zip`；SHA-256：`e87c09dba0610610ee75c8d38b861d54d71720fc30351eb40f32f6a24c14fa6d`。
- 正式回退备份：`/root/wordpress-sites/mutisite-shop/backups/auto-apply-1.2.0.yQSGlp/`，包括旧插件归档、MU 桥、切换前后配置、迁移和计算核验记录。只需恢复旧插件代码和相应插件配置，不回滚订单或整库。
- 本地旧源码归档为 `runtime/packages/mutisite-promotions-2.0.0-retired.tar.gz`，旧桥归档为 `runtime/packages/mutisite-auto-apply-compat-retired.php`，已移出运行源码目录。源码来源清单保留官方包校验，并标记当前工作副本已修改。
- 验收日志与截图：`qa/auto-apply-1.2.0/`。发布脚本为 `scripts-ai/deploy-auto-apply-local-fork.sh`，包含前置规则核对、备份、维护模式、失败回退、原生数据/展示对比及移除步骤；发布辅助脚本只允许 CLI。该脚本用于本次受控切换，不应对已迁移站点重复运行。
