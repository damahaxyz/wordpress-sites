# Variation Spec (`variation-spec`)

通用 WooCommerce 变体规格副标题插件，适用于 `mutisite-shop` 所有子站（可按站启用或全网启用，未填写该字段的站点零影响）。

## 功能概述

- **存储字段**：变体 `postmeta` 键 `_mshop_variation_spec`（纯文本单行，最长 80 字符），不占用也不污染 WooCommerce 原生变体 `description`。
- **后台可视化编辑**：在 **商品 → 编辑商品 → Variations** 展开任意变体，直接提供 **Option Spec / Subtitle** 单行输入框（如 `38–40" Chest`、`122–128 cm`、`EU 40–42`），点击 Save changes 即保存。
- **REST API 读写**：在 `/wp-json/wc/v3/products/<id>/variations` 读写顶层字段 `variation_spec`（更新时省略则保留原值，提交 `""` 清空）。
- **主题零耦合数据接口**（插件不输出任何前端样式，由各店主题自主渲染）：
  - 前端 WooCommerce `available_variations` JSON 自动附带 `variation_spec` 字段；
  - PHP 只读函数：
    - `mutisite_variation_spec( int $variation_id ): string`
    - `mutisite_product_variation_specs( int $product_id ): array`
      返回结构：
      ```php
      [
          'by_variation_id' => [ 23 => '104 cm', 24 => '110 cm' ],
          'by_attribute'    => [ 'pa_size' => [ '3-4y' => '104 cm', '4-5y' => '110 cm' ] ],
      ]
      ```

## 主题接入示例（样式 B 双行尺码卡片）

```php
$specs = function_exists('mutisite_product_variation_specs')
    ? mutisite_product_variation_specs($product->get_id())
    : ['by_variation_id' => [], 'by_attribute' => []];

$size_specs = $specs['by_attribute']['pa_size'] ?? [];
// 渲染按钮：主行显示 term->name (如 "M")，副行显示 $size_specs[$term->slug] (如 '38–40" Chest')
```

## 发布

```bash
./scripts/deploy-plugin.sh --dry-run variation-spec
./scripts/deploy-plugin.sh variation-spec
```
