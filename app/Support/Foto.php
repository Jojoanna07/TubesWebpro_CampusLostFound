<?php

namespace App\Support;

/**
 * Foto ilustrasi untuk barang yang belum punya foto unggahan.
 *
 * Dipilih per jenis ikon barang (lihat Icon::forItem), jadi "Payung Biru" dapat foto payung,
 * "Dompet Hitam" dapat foto dompet, dst. Semua foto dari Pexels (lisensi Pexels: bebas dipakai,
 * tidak wajib atribusi) dan dimuat langsung dari CDN Pexels, jadi tidak ikut hilang saat redeploy.
 * Di tampilan selalu diberi label "Foto ilustrasi" supaya tidak dikira foto barang aslinya.
 */
class Foto
{
    /** ikon => id foto Pexels */
    public const ILUSTRASI = [
        'idcard' => 8761297,   // kartu identitas dengan tali lanyard
        'umbrella' => 9055353, // payung biru basah
        'bottle' => 3737800,   // botol minum
        'wallet' => 7085787,   // dompet kulit hitam
        'plug' => 4865059,     // charger
        'laptop' => 20432916,  // laptop di meja kelas
        'phone' => 16168366,   // ponsel di meja
        'key' => 14721,        // kunci
        'shirt' => 9242075,    // jaket abu
        'book' => 3747513,     // tumpukan buku di perpustakaan
        'bag' => 17491913,     // tas ransel hitam
        'box' => 11781094,     // kardus barang
    ];

    public static function ilustrasi(string $ikon, int $lebar = 800): string
    {
        $id = self::ILUSTRASI[$ikon] ?? self::ILUSTRASI['box'];

        return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w={$lebar}";
    }
}
