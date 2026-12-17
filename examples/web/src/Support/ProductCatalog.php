<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Support;

/** Small deterministic catalog for the web example; it intentionally has no persistence. */
final class ProductCatalog
{
    /** @var list<array{id: int, name: string, summary: string, price: string}> */
    private array $products = [
        ['id' => 101, 'name' => 'Desk Lamp', 'summary' => 'Warm, focused light for a quiet workspace.', 'price' => '$48.00'],
        ['id' => 202, 'name' => 'Field Notebook', 'summary' => 'A durable notebook for daily project notes.', 'price' => '$12.00'],
        ['id' => 303, 'name' => 'Canvas Tote', 'summary' => 'A reusable carryall made for everyday errands.', 'price' => '$24.00'],
    ];

    /** @return list<array{id: int, name: string, summary: string, price: string}> */
    public function all(): array
    {
        return $this->products;
    }

    /** @return array{id: int, name: string, summary: string, price: string}|null */
    public function find(int $id): ?array
    {
        foreach ($this->products as $product) {
            if ($product['id'] === $id) {
                return $product;
            }
        }

        return null;
    }
}
