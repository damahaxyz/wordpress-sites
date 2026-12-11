# Go Product

在启用此插件的 WooCommerce 店铺，外部链接可以通过 `/goproduct` 按来源编号跳转到本店商品页。来源字段可使用任意非空值，插件使用商品或变体的 `originId` 元数据查找商品。

## 生成链接

将来源域名和来源编号用 `#` 拼接，进行标准 Base64 编码，再将编码结果作为 URL 查询参数。通过 URL 编码保留 Base64 里的 `+`、`/` 和 `=`。

```javascript
const source = 'bballkits.com';
const originId = 'FJV-66264';
const bytes = new TextEncoder().encode(`${source}#${originId}`);
const param = btoa(Array.from(bytes, (byte) => String.fromCharCode(byte)).join(''));
const target = new URL('/goproduct', 'https://www.courtvoro.com');
target.searchParams.set('param', param);
console.log(target.href);
```

[正式站示例链接](https://www.courtvoro.com/goproduct?param=YmJhbGxraXRzLmNvbSNGSlYtNjYyNjQ%3D)

## 订单来源

跳转会将来源字段作为商品页的 `utm_source`。启用 WooCommerce 的 **订单归因** 后，WooCommerce 会按其会话归因规则将来源保存到订单的 `_wc_order_attribution_utm_source` 字段，并在订单列表的 **来源** 列和订单详情的 **订单归因** 面板中显示。例如从上述链接访问并在同一会话下单，来源会显示 `bballkits.com`。 [WooCommerce 订单归因](https://woocommerce.com/document/order-attribution-tracking/)

## 响应

| 状态 | 条件 |
|---|---|
| `302` | 匹配本店唯一已发布的商品，或匹配已发布变体并跳转到所属商品页。 |
| `400` | 缺少参数或编码格式不正确。 |
| `404` | 编号无法唯一匹配，或商品不可用于公开跳转。 |
| `405` | 请求方法应为 `GET` 或 `HEAD`。 |

来源编号按原值精确匹配。跳转响应带 `Cache-Control: no-store` 和 `X-Robots-Tag: noindex`。停用插件即可关闭入口。

维护来源编号时使用已认证的 WooCommerce 管理 API，提交 `{"meta_data":[{"key":"originId","value":"FJV-66264"}]}`。 [商品上传文档](../../docs/PRODUCT-MEDIA-API-GUIDE.md#courtvoro-的-sku-和-originid)
