<?php
/** Stable WooCommerce catalog identifiers for CourtVoro. */
declare(strict_types=1);

function courtvoro_catalog_sku(int $id, bool $variation): string {
    if ($id <= 0) {
        throw new InvalidArgumentException('A saved WooCommerce product ID is required.');
    }
    return sprintf('CV-%s%07d', $variation ? 'V' : 'P', $id);
}
