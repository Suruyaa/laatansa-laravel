<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Mempertahankan urutan nilai Cache-Control persis seperti yang diset aplikasi
 * (tanpa dinormalisasi ulang/ditambah "private" oleh Symfony).
 */
class PreservingResponseHeaderBag extends ResponseHeaderBag
{
    private ?string $rawCacheControl = null;

    public function __construct(array $headers = [])
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'cache-control') {
                $this->rawCacheControl = is_array($value) ? implode(', ', $value) : (string) $value;
                unset($headers[$key]);
            }
        }

        parent::__construct($headers);

        if ($this->rawCacheControl !== null && $this->rawCacheControl !== '') {
            $this->set('Cache-Control', $this->rawCacheControl);
        }
    }

    public function set(string $key, string|array|null $values, bool $replace = true): void
    {
        if (strtolower($key) === 'cache-control') {
            $this->rawCacheControl = is_array($values) ? implode(', ', $values) : (string) $values;
        }

        parent::set($key, $values, $replace);
    }

    protected function computeCacheControlValue(): string
    {
        if ($this->rawCacheControl !== null && $this->rawCacheControl !== '') {
            return $this->rawCacheControl;
        }

        return parent::computeCacheControlValue();
    }
}
