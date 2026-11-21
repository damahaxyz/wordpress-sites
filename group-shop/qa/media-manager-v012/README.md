# 媒体库左侧文件夹树和右键菜单：0.1.2

2026-11-06，Asia/Taipei。media-manager-plugin 0.1.2；muti-storefront-plugin仍0.5.11。仅本地，未部署生产。

按用户截图将目录管理整合到原生媒体库。网格、列表及选图弹窗左侧显示公共／品牌多级文件夹树，支持搜索、展开／折叠、后代计数和右侧面包屑。顶部自定义筛选只有全部／公共／品牌；原生类型、日期、搜索继续可用。子目录不再放进顶部下拉框。独立“资源目录”菜单和页面已移除；旧GET302到媒体库，旧POST410。

右键或“…”提供新建子文件夹、重命名、删除空文件夹，使用页面内表单。品牌根目录不能改名／删除，非空不能删除；未授权库只读。没有新增颜色管理或权限编辑。文件夹继承原资源库归属，附件ID、物理文件、品牌文件门禁保持。gsm_media_scope是根目录ID，与gsm_folder以AND交集限制查询；非法范围拒绝，这些参数不授予权限。

## 验证

- runtime-cleanup.json：16项运行检查通过，涵盖三类目录继承、各品牌根包含后代、范围／目录交集、跨范围组合与非法范围不返回资源、管理员全库查看及编辑白名单。
- http.json：27项通过、0失败。独立CookieJar登录本机总管理员与合成A Administrator，原生query-attachments按品牌取合成资源；非法组合为空，外店／根目录修改及坏nonce403，只读库配置正确，旧页面GET302，公共／A／B图片域名边界保持。finally只退出本轮自己的会话，未输出密码／Cookie／nonce。
- browser.json：实际验证网格树、9个品牌选项、目录点击／面包屑／图片域名、搜索与展开、右键新建／重命名／删除取消、列表保留品牌／目录条件、原生Logo选图弹窗布局与详情区；未保存品牌或原业务附件字段。清理后8根目录、72附件、无独立目录菜单。
- 三个相关PHP文件语法、JS语法及git diff --check通过；CSS通过真实浏览器布局核对。本轮未改Nginx或Compose，不宣称重跑历史267项验收或生产检查。

私有清单位于/private/tmp/group-shop-manager-qa/.identity-private/media-layout-v012/。先捕获7张原生表（posts、postmeta、terms、termmeta、term_taxonomy、term_relationships、users）及身份索引／媒体文件索引完整摘要，再创建3张80px合成PNG、5个目录和1名临时A员工。浏览器另建1个空目录并立即登记清单。清理只针对前缀和ID匹配的3图／6目录／1用户，目录确认无额外内容；原7表、身份索引和文件索引摘要与开始一致。fixture.json成功清理后删除。

可复验入口：tests/group-shop-manager/media-layout-v012.php prepare／cleanup，必须现有local＋gsm_qa＋总管理员＋0.1.2版本，存在私有fixture时拒绝重建；每次新建基线，不复用旧业务快照。HTTP探针probe.py在同一私有目录，报告只保留非敏感结果。

library-tree.jpg是清理后的实际界面；context-menu.jpg是清理前合成空目录的右键示例，图中QA目录已清理。生产未访问，原文件权限／Nginx门禁结构、身份授权规则与数据存储结构未改变。
