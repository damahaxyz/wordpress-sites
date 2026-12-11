# Network Order Hub

在 WordPress Multisite 的「网络后台 → 订单中心」查看各 WooCommerce 店铺的订单。默认显示处理中订单，可筛选店铺、状态、日期和 WooCommerce 内部订单 ID。列表以网络后台时区显示日期，金额使用原订单币种。

点击订单号会在新标签页打开对应店铺的原生订单编辑页。各店按现有会话、权限和后台 IP 白名单验证访问。处理订单后刷新列表即可读到当前状态。

## 安装

在 WooCommerce 已网络启用的 Multisite 环境中上传插件 ZIP，然后在网络后台启用 **Network Order Hub**。已有项目也可将 ZIP 放入 `runtime/packages/`，再从项目根目录运行以下命令。

```bash
./scripts-ai/wp.sh plugin install /opt/mutisite/packages/network-order-hub-1.0.0.zip --activate-network
```

已初始化且未停用的 WooCommerce 店铺会自动出现在筛选器中。网络超级管理员可使用订单中心。每次打开页面会从各店实时读取订单，WooCommerce 负责 HPOS 和传统订单的读写与后台链接。

如需打包更新，从项目根目录执行以下命令。

```bash
mkdir -p runtime/packages
(cd plugin && zip -q ../runtime/packages/network-order-hub-1.0.0.zip \
  network-order-hub/network-order-hub.php network-order-hub/README.md)
```
