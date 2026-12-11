# Product Personalization

WooCommerce 商品定制文字插件，适用于 Multisite。支持普通商品和可变商品，可变商品在父商品统一设置，全部变体继承。

在商品后台 **商品数据 → 库存 → Personalization** 勾选并保存。默认关闭。开启后，顾客在商品详情页填写必填的一行文字或数字，最多 60 个字符。比如 `007` 会作为文字保存。同款商品填写不同内容时会分成独立购物车行。订单商品行会保存定制内容，后台订单详情和订单 API 可读取。

## 商品 API

使用目标店铺自己的 WooCommerce REST API 凭证和现有 `wc/v3/products` 接口。创建、更新和批量操作均支持顶层布尔字段 `personalization_enabled`。省略字段保留原设置，`false` 关闭。返回的商品对象也包含此字段。

```json
{
  "name": "Custom jersey",
  "type": "simple",
  "regular_price": "49.00",
  "personalization_enabled": true
}
```

- 创建商品使用 `POST /wp-json/wc/v3/products`。
- 更新商品使用 `PUT /wp-json/wc/v3/products/123`，请求体可仅包含 `{"personalization_enabled":true}`。
- 批量操作使用 `POST /wp-json/wc/v3/products/batch`，在各 `create` 或 `update` 商品对象内传入该字段。

可变商品使用父商品的产品 ID 设置开关。单独修改变体无需传开关。

## 购物车 API

传统商品详情页表单直接提交 `personalization_text`。自定义前端可以调用 WooCommerce Store API 的 `POST /wp-json/wc/store/v1/cart/add-item`，按 WooCommerce 规则传入 `Cart-Token` 或 `Nonce`，并在请求体中传入文字。使用变体 ID 和所选变体属性时，仍按 WooCommerce 的格式提交。

```json
{"id": 123, "quantity": 1, "personalization_text": "007"}
```

定制内容随 WooCommerce 的 `item_data` 出现在购物车响应中。订单 REST API 的 `line_items[].meta_data` 以 `product_personalization` 为键返回原始定制文字。插件不调整商品价格。

## 安装

将 ZIP 上传到 WordPress，或使用 WP-CLI 安装。在 Multisite 网络后台可网络启用，各店铺商品设置独立。商品页输入框使用 WooCommerce 标准加购表单挂钩，适用于本项目的 Storefront 商品页。

```bash
./scripts-ai/wp.sh plugin install /opt/mutisite/packages/product-personalization-plugin-1.0.0.zip --activate-network
```
