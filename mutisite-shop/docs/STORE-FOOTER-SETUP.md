# 店铺静态页面与页脚设置

本指南适用于 mutisite-shop 的独立店铺。A 店品牌为 courtvoro，使用英文页面，客服邮箱为 `service@courtvoro.com`。各店的页面、菜单和 WooCommerce 页面分配分别维护。

## A 店页面与显示位置

| 页面 | 路径 | 入口 |
|---|---|---|
| Contact Us | `/contact-us/` | 页脚菜单、各政策页的联系入口 |
| FAQ | `/faq/` | 页脚菜单 |
| Size Guide | `/size-guide/` | 页脚菜单、FAQ |
| Shipping & Delivery | `/shipping-delivery/` | 页脚菜单、服务条款、FAQ |
| Returns & Refunds | `/returns-refunds/` | 页脚菜单、服务条款、FAQ |
| Terms of Service | `/terms-of-service/` | 页脚菜单、WooCommerce 结账 |
| Privacy Policy | `/privacy-policy/` | HoopVibe 页脚底栏、WooCommerce 结账 |

## 设置步骤

1. 进入目标店后台「页面」。优先复用系统生成的隐私和退款草稿。保留已经公开使用的固定链接和商家维护过的正文。每页使用页面标题作为一级标题，正文从二级标题开始，相关政策使用站内链接。
2. 在「设置 → 隐私」选择 Privacy Policy。在「WooCommerce → 设置 → 高级」选择 Terms of Service 作为条款页面。检查实际结账页面是否显示两个链接。使用区块结账时，在编辑器中核对条款与条件区块及其链接选项。[WooCommerce 结账区块](https://woocommerce.com/document/woocommerce-store-editing/customizing-cart-and-checkout/checkout-block/) · [账户与隐私设置](https://woocommerce.com/document/configuring-woocommerce-settings/accounts-and-privacy/)
3. 在「外观 → 菜单」维护 **HoopVibe Footer**，分配到主题的 **Footer menu** 位置。依序添加 Contact Us、FAQ、Size Guide、Shipping & Delivery、Returns & Refunds 和 Terms of Service。HoopVibe 从 WordPress 的隐私页面设置读取页脚底栏的 Privacy Policy 链接。
4. 在手机与桌面打开首页、一个商品详情和至少一个政策页。确认页脚可见、链接属于同一店铺、正文与菜单无断链。发布后清理目标店页面缓存，再从实际店铺域名复查。若店铺处于 Coming soon，可在已登录或现有私有预览会话中检查商品和交易页面。[页面缓存运维](../plugin/page-cache-plugin/README.md)

A 店已正常营业，原用于 Coming soon 期间放行隐私政策和条款页的 Store Policy Visibility 1.0.0 已于 2026-11-22 停用并移除。移除前后两个政策页均可公开访问，正文和页面分配不变；旧代码保存在发布备份中。以后重新启用“仅商店页面 Coming soon”时，应重新检查政策页可见性，再决定是否恢复该例外规则。

原生 Sitemap 由独立的 [Sitemap Control](../plugin/sitemap-control/README.md) 管理，A 店启用默认规则，排除 Cart、Checkout 和 My account；政策页、Shop、商品及分类继续保留。政策页访问与 Sitemap 收录是两项独立配置。

## 内容维护

- HoopVibe 为已配置的七个页脚页面使用独立阅读版式。正文使用二级标题，主题会据此生成页内目录。保留被 FAQ 等页面引用的段落锚点，例如 `#return-process` 和 `#quality-guarantee`。
- A 店提供签收后 30 天退货申请和 365 天质量保证。质量保证适用于正常使用中的材料或做工瑕疵，退货页列明申请方式和处理范围。维护政策时同步检查 FAQ 和服务条款。[FTC 产品保证指引](https://www.ftc.gov/business-guidance/resources/businesspersons-guide-federal-warranty-law) · [欧盟网上购物消费者权利](https://europa.eu/youreurope/citizens/consumers/shopping/shopping-consumer-rights/index_en.htm)
- 退货分四步。顾客发邮件提交订单号和原因，客服确认条件并发送寄回指引，顾客打包并保留追踪凭证，店铺验收后处理退款或换货。发布前确认是否提供预付标签、退货运费规则和承诺时限。到账时间按实际支付服务商说明维护。
- 配送地区、选项和费用以购物车地址及结账结果为准，预计时间以结账展示或订单通知为准。上线前核对实际履约时效、延迟处理和退货地址。按目标市场调整发货承诺及消费者披露。[美国 FTC 网上订单发货指引](https://www.ftc.gov/business-guidance/resources/business-guide-ftcs-mail-internet-or-telephone-order-merchandise-rule)
- 隐私页随支付、分析、邮件、配送和客服服务的使用更新。按实际销售市场核实商家法定名称与地址、适用隐私权利、数据保留期限和必要的 Cookie 披露。公开的客服邮箱可与 WooCommerce 发件配置分开维护。[ICO 隐私告知指引](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/the-right-to-be-informed/what-privacy-information-should-we-provide/)
