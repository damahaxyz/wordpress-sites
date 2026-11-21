# WP Media Folder 5.5.2 包评估

2026-11-06，针对用户给定 ZIP 的本地源码评估，不代表对当前厂商最新版或所有第三方扩展的判断。

文件：`WP Media folder5.5.2(CN).zip`，SHA256 `c46aa3e8584b00f0dc280c516009f4982aaa608955561f1e804340261ae1a019`。入口 wp-media-folder.php 自报 Version 5.5.2，readme 同版；是核心插件，早先“附件v5.4.7”包是另一扩展，不沿用其判断。原文件未改。

| 要求 | 给定包的能力／问题 | 决定 |
| --- | --- | --- |
| 公共与品牌逻辑目录 | wp-media-folder.php 的 wpmfRegisterTaxonomyForImages 注册 attachment 层级 taxonomy；class/class-main.php 的 startProcess 提供建目录、移动、权限等后台任务 | 可以做逻辑组织，但没有本项目品牌归属 |
| Administrator 查看全部品牌 | 内置 WordPress 用户／角色目录权限，使用 upload_files、administrator、全局管理能力等判断 | 必须重接本项目受控员工授权，不能给品牌管理员 activate_plugins 或 manage_options |
| A 域名不能读 B 原图、缩略图 | taxonomy 和后台 AJAX 不参与 Nginx 直接输出 uploads；未提供与本项目 Host、品牌注册表、附件归属一致的静态文件授权链路 | 不能直接满足；藏目录／筛选媒体列表不构成前台文件隔离 |
| 保留现有商品／页面与文件 | 具有较广的移动、删除、替换及导入功能，适配与复验范围超出当前资源管理需求 | 不直接启用旧包；新插件控制目录操作并固定根归属 |

结论：不直接使用该包。按用户授权开发 media-manager-plugin，使用 WordPress 原生附件、媒体库与 taxonomy，新增品牌归属、精确文件索引和 Nginx 门禁。最终项目没有保留或启用 WPMF 代码；临时审阅副本只在本机 tmp。没有运行其安装、卸载、云同步或授权入口；没有依据包内说明执行外部操作。本次没有声称此版本存在已证实的安全漏洞。
