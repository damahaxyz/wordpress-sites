# 0.5.12 优惠设置本地验收

2026-11-06，Asia/Taipei。主插件0.5.12，媒体插件0.1.2及product-addon-plugin3.8.5保持。仅现有单站七个.local／loopback QA，未连接或发布生产。中央新增第六标签“优惠设置”，用户明确授权覆盖此前五标签限制。

- [runtime.json](runtime.json)：最终43项运行检查，覆盖配置完整性／revision／权限、最高档及临界金额、反复重算、加购排除、正常单独购买、手动券切换、跨店代码、折后免运／取消／缓存／继承、排期及原生订单商品／coupon行与快照。
- [http.json](http.json)：最终34项真实HTTP检查，含原生后台保存／错误保留／nonce／角色限制、现有购物车规则更新无旧码错误、A／B独立Store API、升降档及手动券、商品条、经典／mini／结账和Block资源加载。
- [browser.json](browser.json)：真实Chrome验证六标签、输入／增删档、活动条展开、经典85总额及Cart Blocks由15%／85升为18%／164，内部自动券不显示可移除技术code；最终浏览器测试购物车为空。
- [cleanup.json](cleanup.json)：43功能检查及2数据保留核对；清理5商品、5页面、6合成订单、2券、1配送区域及其方式配置、1员工和订单备注。原九表、配送表、HPOS行、身份与媒体索引摘要一致；七品牌业务配置保留。缓存清理时间／generation／原因保持最新，不恢复旧运行记录来伪造完全相同。

运行运费测试使用仅PHP进程内缓存指定合成AQ地址到测试区域，以免更改已有区域优先级；它验证原生报价和折后免运，不据此宣称新增HTTP区域匹配功能。真实HTTP购物车／结账测试没有付款；本地邮件和支付MU拦截保留。第三方优惠／税务／网关组合及外部强制缓存未作专项验收。

初轮浏览器发现活动revision变化后旧虚拟码先触发原生失效通知，已增加session恢复前重算并加入HTTP回归。初轮清理保护发现正常缓存记录变化，核查后改为只还原测试字段、保留最新缓存；HPOS遗留测试订单备注按精确订单ID清理后九表摘要通过。测试脚本保留可续跑清理及并发／引用保护。

私有SQL／源码、fixture及执行过程在/private/tmp/group-shop-manager-qa/.identity-private/promotions-v0512/，不提交。fixture成功清理后删除，不复用旧ID或旧备份覆盖未来业务。仍72公共＋72主店销售商品、72附件、2后台账号；测试档位已经移除，各店满折默认关闭、免运继承原生。用户可进入新标签自行配置。

## 页面截图

清理后实际主店设置：[settings.jpg](settings.jpg)。合成资料的活动条及区块计算示例：[product-banner.jpg](product-banner.jpg)、[block-cart.jpg](block-cart.jpg)。截图示例不代表已给业务商品启用活动。

最终只读核对：[final.json](final.json)确认七店满折默认关闭／免运继承、72公共＋72主店商品／72附件／2原账号；原账号usermeta相较启用前SQL仅wc_last_active正常更新，资料／权限／会话／持久购物车保持。[health.json](health.json)的七店首页200且普通首页不加载结账集成；[configuration.json](configuration.json)记录最终语法与diff通过。
