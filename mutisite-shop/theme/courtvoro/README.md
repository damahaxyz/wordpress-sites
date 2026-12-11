# courtvoro 0.2.34

## 0.2.34 Custom Jerseys 定制专题页

独立 `/custom-jerseys/` 使用 `page-templates/custom-jerseys.php` 和仅本页加载的 `assets/custom-jerseys.css`。黑、米白、球场橙的版式包含真实商品首图、快捷导航、八款商品、四步下单流程、数字/姓名/说明填写示例、随所选款式而定的工艺说明、核对清单、九个定制问答和客服入口。完整 FAQ 继续是独立 `/faq/` 页面，本页仅保留定制服务相关问题并链接过去。

`inc/custom-jerseys.php` 的商品列表读取本站原生 Custom Jerseys 分类，仅展示已发布、目录可见、有库存、可购买且启用 Product Personalization 的简单/可变商品。优先沿用 WooCommerce 商品 lookup 的实际销量排序；没有销量时以不同球队的最新款补足八款，页面使用精选语义。商品图、标题、价格、促销与详情链接使用原生商品模板。ID 选择结果缓存 30 分钟；商品、分类、库存或销量变化时清理，读缓存仍重新验证可售状态。商品不足八款时不重复填充，没有商品时保留分类与帮助入口。

主导航（桌面、手机及自动分类渲染）、页脚和普通页面正文中的未筛选 Custom Jerseys 分类入口改为先访问专题页。原生 `get_term_link()`、分类路由和筛选链接保持可用；专题页“View all custom jerseys”直接进入完整分类，不做 HTTP 重定向。后台仍维护原分类菜单项，不需要批量重写导航数据；专题页不存在/不公开时入口退回原分类。

商品详情页在原生必填 Personalization 字段前追加简短填写提示和教程链接，单独加载 `assets/custom-instructions.css`。保留现有 60 字符、一行输入、服务器校验、同款不同文字分行、订单元数据与支付逻辑；示例 `Number: 007; Name: TAYLOR; Notes: match this style` 同时包含数字与说明。缝制、热贴、印制均作按款式区分的介绍，不将所有产品承诺为刺绣、不增加固定生产时间或自动出稿步骤。

初始可编辑正文在 `content/custom-jerseys.html`，运行 `scripts-ai/container/publish-courtvoro-custom.php` 显式创建页面/分配模板；运行时不会覆盖后台修改过的正文。链接随本站生成，商品列表与首图通过两个短代码保持动态。发布脚本仅允许 A 店 CourtVoro，正式运行须提供匹配的页面前置快照并保留主题回退包。

## 0.2.33 FAQ 帮助中心

FAQ 从七个简短问题扩充为 40 个问题、8 个主题：认识店铺、商品尺码、定制、下单付款、配送追踪、退换与质量保障、护理送礼、账户客服。依据现有公开政策保留从送达起 30 天内申请退换及 365 天有限质量保障；没有新增固定配送时效、退款到账天数、客服响应时间或官方授权承诺。完整政策继续链接到原页面。

独立 `page-templates/faq.php` 和仅本页加载的 `assets/faq.css` / `faq.js` 提供品牌介绍、热门问题、靠前的页内搜索、主题导航、原生 details 折叠、全部展开/收起、问题直达链接和客服入口。搜索在浏览器中匹配问题与答案，支持空结果、清空、Escape 和状态播报，不发送查询或创建购物会话。无脚本时所有答案仍在服务端 HTML，原生折叠与主题锚点可用。

答案初始来源在 `data/faq.json`，版式在 `content/faq.html`。`scripts-ai/container/publish-courtvoro-faq.php` 仅在明确发布时将其生成到现有 FAQ 页，并分配专属模板；运行时不覆盖后台编辑过的正文。所有问题与答案可在 WordPress 页面内容中维护。HTML 内含搜索表单，受信任的 CLI 发布脚本在本次保存范围内保留该模板的表单控件，随后恢复原过滤器。

FAQ 的配送优惠、已启用支付方式、币种及访客结账说明使用四个本站短代码读取当前设置；配送插件停用或未配置时有可读回退。客服邮箱来自已发布联系/退换政策，作为 FAQ 内容维护；店内页面链接用当前站点与 WooCommerce API 生成。

本地 WordPress 7.0.4 / WooCommerce 11.2.2 验收 40 条正文及链接、动态设置、320/390/768/1120/1440 布局、搜索、特殊字符、空结果、键盘、直达链接、无脚本与交易页面回归；其他店保持 Storefront。原 FAQ URL 与 ID 在正式发布时保留。原文及整个主题需先备份，回退只恢复主题与 FAQ 正文/模板元数据并刷新 A 店缓存，不回滚订单或其他页面。

## 0.2.32 页脚

页脚上部展示品牌简介、Audience、Edition、购物帮助与信息入口，下部按字母顺序展示 30 支球队。球队来自本站六个分区下的实际球队分类，沿用首页球队链接规则并避免重复；不将分区作为球队入口。桌面球队五列、平板三至四列、手机两列，手机链接至少 44px 高。

Audience 和 Edition 读取本站已发布商品的真实属性选项，生成仅包含所选属性的 Shop 筛选链接，并定位到商品列表。`inc/shop-filters.php` 补充 Edition 筛选，兼容商品自定义属性和原生全局属性，沿用组内 OR、组间 AND 的筛选规则。属性索引使用新缓存版本，避免旧索引漏掉 Edition。快捷入口不继承当前分类、搜索或其他筛选。

购物帮助继续使用原 `Footer menu`。可在「外观 → 菜单」通过 `Footer teams` 和 `Footer information` 单独维护球队与信息链接。未分配菜单时，仅链接已发布的本站页面，购物与账户地址读取 WooCommerce 页面分配，隐私政策读取 WordPress 设置。简介在「外观 → 自定义 → Footer → Store introduction」编辑；留空使用默认简介。

保留原菜单、页面和业务配置。版权名读取本站站点标题。源码入口为 `footer.php`、`inc/footer.php` 和全站加载的 `assets/footer.css`，无新增前台 JS 或外部资源。

## 0.2.29 购物车与数量气泡

页头购物袋右上角显示总件数，空车隐藏，超过 99 件显示 `99+`，读屏标签保留完整数量。`assets/cart.js` 订阅原生 Cart store 的已解析状态，并兼容经典加购/移除及 fragments 事件。跨页返回、标签页恢复及同源页面数量变化会从本站 Store API 读取当前会话；不在浏览器存储商品或数量。普通新访客无购物车 Cookie 时不额外请求购物车 API；服务端沿用 WooCommerce 会话与现有 Cookie 缓存绕过规则。

`assets/cart.css` 仅在购物车页加载。满车采用商品列表与订单汇总卡片，统一图片、长标题、价格、规格、定制文字、数量、移除、优惠券与结账按钮；手机使用单列布局和有安全区内边距的原生固定结账栏。空车通过 `render_block_woocommerce/empty-cart-block` 保留原生条件区块入口，展示购物引导、Shop/Teams 链接和四件本站可见新品，沿用主题商品卡片。页面内容、配置、商品、优惠、配送和付款规则均未迁移。

## 0.2.28 全站 Toast 通知

`inc/notices.php` 全站加载 `assets/toasts.css` 和 `assets/toasts.js`，将经典 WooCommerce 消息、错误、信息提示及区块 Notice Banner / Snackbar 统一为 Toast。保留原消息节点及业务状态，Toast 的操作按钮代理回原节点，兼容购物车链接、撤销、React 回调及字段跳转。原节点仅在成功适配后隐藏，无脚本时保留原生通知。

成功与普通信息在 6.5–18 秒后自动关闭，按文字长度延长；悬停、键盘聚焦和切至后台暂停计时。错误、警告和带操作链接的通知保留至手动关闭或原消息失效。支持同时通知去重、动态内容更新、关闭按钮和 Escape；键盘关闭后恢复焦点。经典消息由独立 live region 宣读，区块沿用 WooCommerce 的读屏播报。原生字段校验留在对应输入框，库存、支付和优惠业务逻辑保持原样。

桌面右上角显示 420px 卡片，手机保留两侧 12px 边距，多条消息在受限高度内滚动，适配安全区域和减少动态效果偏好。本地资源版本附加文件修改时间，避免开发验收缓存旧脚本；正式资源使用主题版本。

## 0.2.27 商品描述与评论独立展示

商品详情取消标签切换，移除 Additional information 展示，Description 与 Reviews 按顺序直接展开。通过 `woocommerce_product_tabs` 获取原生回调，在 `template-parts/product-sections.php` 输出独立区块；保留评论权限、评分、分页、提交和扩展回调，以及原有 `#tab-description`、`#tab-reviews`、`#reviews` 锚点。

描述统一标题、正文、列表和表格样式。商品参数保留完整的行标题，尺码表增加清晰表头、分隔线和隔行底色；`assets/product-sections.js` 为宽表格添加局部滚动，溢出时可用键盘聚焦。无脚本时描述和评论仍直接显示，表格使用固定布局。评论区桌面并排显示评论列表与填写表单，900px 以下改为上下布局，保留原生必填和购买验证规则。

## 0.2.26 共用优惠插件

使用网络共用 `mutisite-promotions` 2.0.0 的展示 API。原生 Coupon 的“参与自动优惠并展示”决定参与范围；金额和配送规则仍读本店原生设置。

## 0.2.25 配置驱动优惠

首页、商品页、购物保障从 CourtVoro Promotions 1.1.0 读取原生优惠券与配送设置，不含固定优惠金额。有效卡片数量变化时自动调整布局；插件停用时不显示折扣卡片，配送说明使用通用文字。

## 0.2.24 主图吸顶边界

通过原生 WooCommerce hooks 将图库与购买摘要包在独立的 `.cv-product-purchase` 容器里。桌面图库在容器内吸顶，随右侧摘要底部离开，不进入下方详情 tabs 与相关商品区域。手机仍按正常文档顺序滚动。

## 0.2.23 主图正常滚动

移除 Short Description 上方的 Jersey details 标题，正文位置不变。取消商品图库的桌面 sticky 定位和 top 偏移，让主图随页面正常滚动，避免进入下方商品详情区域后继续覆盖内容；Sale 标签仍叠放在图库内。

## 0.2.22 简短描述与清除选择

Short Description 在优惠之后、Find your fit 之前展示。原生 Clear 链接移至 Size 标题右侧（无 Size 属性时使用首个属性标题），保留 WooCommerce 的选择重置与显隐行为，不额外占用一行。

## 0.2.21 商品促销标签

通过 WooCommerce 图库 hook 将原生 Sale 标签放到图库内，绝对定位在图片左上角。提高桌面图库 sticky 规则的选择器优先级，避免 WooCommerce 的 relative 定位叠加 top 偏移，使图片与购买区顶部对齐。

适用于 `mutisite-shop` 的独立 WordPress 经典主题。主题以黑、米白和球场橙为主，使用 courtvoro 字标和篮球图形。默认店面文案为英语，主题字符串可翻译。

## 安装和店铺配置

1. 在 WordPress Multisite 网络后台上传 `courtvoro.zip`。到「站点 → 编辑目标站点 → 主题」允许使用，再在该店「外观 → 主题」激活。各店分别激活，主题安装文件由网络共享。
2. 在目标店核对 WooCommerce 的商店、购物车、结账和账户页面分配。首页按主视觉、店铺优惠、购物保障、新品、热卖商品、全部球队和店铺简介排列。新品读取最新四件可见商品，热卖按 WooCommerce 实际销量排序，并避开新品模块中已经展示的商品；球队读取当前店铺六个分区下的全部球队及分类图片，重复的快船分类合并为一个购买入口。商品名称、售价、图片和库存从 WooCommerce 维护。
3. 在「外观 → 菜单」为主题的 `Primary menu` 和 `Footer menu` 分配菜单。使用默认导航时会显示首页、球衣商店和新品。隐私政策链接随 WordPress 的页面分配显示。

WooCommerce 提供商品模板和表单、区块购物车及结账、Thank You、补付和账户端点。HoopVibe 通过主题 hooks 和样式调整呈现。启用 Product Personalization 后，原有球衣定制字段仍在标准商品表单中。事务邮件样式可单独按项目指南配置。[主题开发规范](../../docs/THEME-DEVELOPMENT.md) · [事务邮件指南](../../docs/EMAIL-STYLING.md)

0.2.0 统一首页、目录和交易页的视觉样式。商品详情购买区省略 SKU、分类和标签。尺码等变体选项直接展开，选中状态、库存、价格、清除和加购沿用 WooCommerce 原生表单。

## 本地验收

在 WordPress 7.0.4、WooCommerce 11.1.2 的隔离子站，使用 Chromium 验收 320、390、768、1200 和 1440 像素宽度的首页和商品搜索。通过了移动端商品目录、变体和定制加购、区块购物车和结账、测试付款方式下单、Thank You 刷新和错误订单 key、补付、账户登录入口、找回密码、404、Coming soon 和商品 Sitemap 检查。验收使用测试商品和本地付款方式。生产支付和邮件投递需以目标店的实际配置验收。

## 首页主视觉

使用内置 ImageGen 生成 `assets/courtside-jersey.webp` 的原图，并为网页压缩为 WebP。商品卡片使用店铺上传的商品图。

生成提示词

> Create a 3:2 landscape photorealistic editorial sportswear campaign image for the right-hand hero panel of the HoopVibe basketball jersey storefront. A single hanging sleeveless basketball jersey, centered and fully visible from collar through hem, facing camera with slight turn. Bright burnt-orange textured mesh, cream trim and a single cream athletic numeral 23 on the chest, no brand or team logo. Dark charcoal indoor basketball court, subtle painted court lines and warm directional arena lighting. Premium catalog photography, sharp fabric detail, generous dark space around the silhouette so it survives a narrower mobile crop. Avoid people, extra garments, banners, typography other than 23, real league marks and watermarks.

## 0.2.15 首页

新增专属响应式样式 `assets/homepage.css`。店铺照片由用户提供，压缩为 1000×750 WebP，位于 `assets/courtvoro-storefront-day.webp`。商品卡片沿用原生模板且不显示底部加购按钮。优惠文案对应共用 `mutisite-promotions` 插件及本店原生包邮设置，业务规则不放在主题中。

## 0.2.18 About Us

`/aboutus/` 使用 `page-templates/about-us.php`，独立加载 `assets/about-us.css`。页面内容可在 WordPress 页面编辑器修改；初始版本来自 `content/about-us.html`，由 `scripts-ai/container/publish-courtvoro-about-us.php` 解析本站链接后发布。三张用户提供的店内照片压缩为最大 1000px WebP。首页店铺简介图片与文字入口均使用页面 permalink 跳转。沿用已有主导航的 `/aboutus` 地址。

## 0.2.19 Size Guide

保留 `/size-guide/` 页面 ID 和入口。使用 `page-templates/size-guide.php` 及独立 CSS/JS，页面文字和表格保存在原生页面内容中，可在后台编辑。参考数据快照位于 `data/size-guide.json`（2026-11-18 读取 Pro Kit Vault 指定 Size Guide：7 表、44 行）；通过 `scripts-ai/container/publish-courtvoro-size-guide.php` 渲染。六类页签、cm/kg 与 in/lb 切换、局部横向滚动、测量说明和联系入口。无 JS 时显示全部表与两种单位。数值沿用参考原始值，不重新四舍五入，也不外推 3XL 以上测量。仅作为身体尺寸参考，商品特定尺码优先。

## 0.2.20 商品购买区

通过 `inc/product-page.php` 的单品摘要 hooks 添加优惠、尺码指南和购物保障，将简短介绍放到购买区之后。`assets/product-page.css` 仅在单品页加载；保留 WooCommerce 变体、价格、库存、数量及定制输入。尺码弹窗读取现有已发布 Size Guide 的页面内容，复用原有单位与分类组件；支持 Escape、关闭按钮、遮罩关闭及原生焦点管理。无脚本时入口链接直接打开完整指南。弹窗内切换分类不更改商品页 URL。
