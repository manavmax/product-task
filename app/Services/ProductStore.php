<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class ProductStore
{
    private string $path;

    public function __construct()
    {
        $this->path = storage_path('app/products.json');
    }

    public function all(): array
    {
        $items = $this->read();

        usort($items, fn (array $a, array $b) => strcmp($a['submitted_at'], $b['submitted_at']));

        return array_map(fn (array $item) => $this->withTotal($item), $items);
    }

    public function create(array $data): array
    {
        return $this->withTotal($this->transaction(function (array $items) use ($data) {
            $record = [
                'id' => (string) Str::uuid(),
                'name' => $data['name'],
                'quantity' => (int) $data['quantity'],
                'price' => round((float) $data['price'], 2),
                'submitted_at' => now()->format('Y-m-d H:i:s'),
            ];

            $items[] = $record;

            return [$items, $record];
        }));
    }

    public function update(string $id, array $data): ?array
    {
        $record = $this->transaction(function (array $items) use ($id, $data) {
            $found = null;

            foreach ($items as &$item) {
                if ($item['id'] === $id) {
                    $item['name'] = $data['name'];
                    $item['quantity'] = (int) $data['quantity'];
                    $item['price'] = round((float) $data['price'], 2);
                    $item['updated_at'] = now()->format('Y-m-d H:i:s');
                    $found = $item;
                    break;
                }
            }
            unset($item);

            return [$items, $found];
        });

        return $record ? $this->withTotal($record) : null;
    }

    private function withTotal(array $item): array
    {
        $item['total_value'] = round($item['quantity'] * $item['price'], 2);

        return $item;
    }

    private function read(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $handle = fopen($this->path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the product file.');
        }

        flock($handle, LOCK_SH);
        $raw = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        return $this->decode($raw);
    }

    private function transaction(callable $callback): mixed
    {
        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($this->path, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the product file.');
        }

        try {
            flock($handle, LOCK_EX);

            [$items, $result] = $callback($this->decode(stream_get_contents($handle)));

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode(
                array_values($items),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return $result;
    }

    private function decode(string|false $raw): array
    {
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
