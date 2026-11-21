# Media manager 工作约定

继承项目根 AGENTS.md，先读本目录 README.md 和 CHANGELOG.md。当前 0.1.2 仅本地启用，依赖 muti-storefront-plugin 的品牌和身份；没有独立身份系统。

管理员跨品牌查看不等于编辑或前台直链授权。文件隔离必须同时保留 Nginx uploads auth_request、只读挂载的 security/gsm-media-auth.php、插件及精确文件索引；任何一层缺失必须拒绝。不得用浏览器传来的品牌 ID 或登录身份绕过实际 Host。

保留附件 ID、物理文件、原生引用与业务数据；不自动迁移、不自动删除、不跨根改变归属。首次归类只准显式受控迁移并先备份。未知历史附件不能默认公共；新文件必须登记原图、缩略图、scaled／original_image、编辑备份的准确路径。停用／卸载保留数据，不能以停用代替安全回滚。

仅使用本地合成资料验证并按私有清单清理。测试入口及备份见 README 和主插件 OPERATIONS；不要重跑旧安装器或重置套件，不连接生产。功能、限制、权限和配置变化同步本插件与主插件 HANDOFF／CHANGELOG，记录真实结果。

当前入口统一为原生媒体库：左侧文件夹树、顶部只按公共／品牌筛选。独立资源目录页面已移除，禁止恢复重复入口。gsm_media_scope仅允许固定根目录ID，和gsm_folder强制AND交集；两个参数均不是授权。右键／省略号菜单沿用归属和nonce验证，不新增权限编辑。
