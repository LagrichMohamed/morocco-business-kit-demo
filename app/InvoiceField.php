<?php

namespace App;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;

class InvoiceField
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return array_map(self::describe(...), InvoiceItem::cases());
    }

    protected static function describe(InvoiceItem $item): array
    {
        return [
            'key' => $item->value,
            'name' => self::nameOnInvoice($item),
            'article' => $item->article(),
            'condition' => $item->condition()?->value,
            'labels' => Arr::mapWithKeys(['fr', 'en', 'ar'], fn (string $locale) => [$locale => $item->label($locale)]),
            'kind' => self::kind($item),
            'place' => self::place($item),
        ];
    }

    protected static function nameOnInvoice(InvoiceItem $item): string
    {
        $key = "invoice.names.{$item->value}";

        return Lang::has($key, 'fr') ? trans($key, locale: 'fr') : $item->label('fr');
    }

    protected static function kind(InvoiceItem $item): string
    {
        return match (true) {
            $item === InvoiceItem::Lines => 'lines',
            $item === InvoiceItem::Tva => 'calculated',
            $item === InvoiceItem::Date => 'date',
            $item->isIce() => 'ice',
            default => 'text',
        };
    }

    protected static function place(InvoiceItem $item): string
    {
        return match (true) {
            in_array($item, [InvoiceItem::Number, InvoiceItem::Date]) => 'heading',
            in_array($item, [InvoiceItem::Lines, InvoiceItem::Tva]) => 'table',
            str_starts_with($item->value, 'seller_') => 'seller',
            str_starts_with($item->value, 'client_') => 'client',
            default => 'end',
        };
    }
}
