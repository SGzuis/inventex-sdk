<?php

declare(strict_types=1);

namespace Bootstech\InventexSdk\Support;

/**
 * Único lugar responsável por "montar corpo de requisição só com os campos
 * que o caller realmente informou" — usa comparação estrita contra null
 * (não o array_filter() puro, que também removeria "0", "", false e 0,
 * valores legítimos como quantidade "0" ou um id 0).
 */
final class Payload
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withoutNulls(array $data): array
    {
        return array_filter($data, function ($value) {
            return $value !== null;
        });
    }

    /**
     * A API exige decimal como número JSON e recusa "7.5" em texto. Texto
     * numérico é convertido para não quebrar quem já passa string; o que não
     * for numérico segue intacto para a API validar.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function withNumericQuantity(array $item): array
    {
        if (isset($item['product_quantity']) && is_string($item['product_quantity']) && is_numeric($item['product_quantity'])) {
            $item['product_quantity'] = $item['product_quantity'] + 0;
        }

        return $item;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function withNumericQuantities(array $items): array
    {
        return array_map([self::class, 'withNumericQuantity'], $items);
    }
}
