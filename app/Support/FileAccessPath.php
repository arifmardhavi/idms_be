<?php

namespace App\Support;

class FileAccessPath
{
    /**
     * Normalisasi path request sebelum dicocokkan dengan prefix folder sensitif.
     *
     * Server bawaan PHP menyajikan path apa adanya, jadi varian seperti
     * `//p_id/file.pdf`, `/./p_id/file.pdf`, atau `/x/../p_id/file.pdf` bisa
     * lolos dari pencocokan prefix jika path tidak dinormalisasi lebih dulu.
     * Backslash ikut diubah menjadi slash karena Windows memperlakukannya
     * sebagai pemisah direktori.
     *
     * @return array{path: string, traversal: bool}
     *   `traversal` bernilai true jika `..` mencoba keluar dari root public.
     */
    public static function normalize(string $uri): array
    {
        $segments = [];
        $traversal = false;

        foreach (explode('/', str_replace('\\', '/', $uri)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($segments === []) {
                    $traversal = true;
                } else {
                    array_pop($segments);
                }

                continue;
            }

            $segments[] = $segment;
        }

        return [
            'path' => '/'.implode('/', $segments),
            'traversal' => $traversal,
        ];
    }
}
