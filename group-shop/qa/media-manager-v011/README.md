# 多级逻辑文件夹：0.1.1 本地验收

2026-11-06，Asia/Taipei。media-manager-plugin 0.1.1；muti-storefront-plugin仍0.5.11。仅修改媒体插件的原生UI入口／目录路径和版本，服务端层级继承与授权规则沿用，未部署生产。

公共资源和每店目录内可继续新建文件夹并嵌套。原生媒体库／媒体选择弹窗增加“新建文件夹”，页面内表单显示父目录，创建后自动选中新目录；资源目录页面统一入口。媒体筛选显示完整路径，避免不同父目录的同名子目录混淆。文件仍是逻辑分类，媒体ID／物理路径／域名隔离保持。

本轮浏览器实际创建“公共资源 / QA_FOLDER_20261106_PUBLIC / QA_FOLDER_20261106_CHILD”和“Brand A / QA_FOLDER_20261106_A / QA_FOLDER_20261106_CHILD”，四次创建均成功且自动选中。重新打开资源目录确认完整树持久化。页面内表单取消正常，创建时无控制台错误。原生选图弹窗使用同一个AttachmentsBrowser工具栏实现，本轮直接操作验证的是媒体库网格和目录树，未在产品编辑页新增保存操作。

初版原生prompt在自动化中出现交互阻塞，最终新建改用HTML dialog，不保留该问题流程；名称输入可键盘操作和取消。没有改旧的重命名／删除功能。PHP／JS语法及git diff --check通过，没有为UI改动重跑媒体初始化或旧业务重置套件。

私有验收基线／清理脚本位于 /private/tmp/group-shop-manager-qa/.identity-private/media-folders-v011/；记录原posts、postmeta、terms、termmeta、term_taxonomy、term_relationships和完整文件索引摘要。按精确名称／四条记录／owner与parent关系核对，只删除本轮空合成目录，清理后六张原生表及文件索引摘要与开始完全一致。浏览器刷新后8个根目录正常，0个QA文件夹残留。结构继承和清理3项检查见result.json。

截图 folders.jpg 是清理前的本地验证示例；图中的QA目录已清理，不作为用户的正式目录。公共目录维护限总管理员，店铺目录按原有授权；所有子目录继承对应资源库的前台规则。本轮未改Nginx、数据库结构或其他插件源码，未操作生产。
