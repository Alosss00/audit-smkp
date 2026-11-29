<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class TanggalIndonesia
{
    public const BULAN = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Format tanggal panjang Indonesia: '22 Desember 2019'.
     */
    public static function panjang(DateTimeInterface|string|null $date): string
    {
        $dt = self::toCarbon($date);
        if (! $dt) {
            return '';
        }

        $bulan = self::BULAN[(int) $dt->format('n')] ?? '';

        return (int) $dt->format('j') . ' ' . $bulan . ' ' . $dt->format('Y');
    }

    /**
     * Format tanggal kapital Indonesia: '22 DESEMBER 2019'.
     */
    public static function kapital(DateTimeInterface|string|null $date): string
    {
        $panjang = self::panjang($date);

        return $panjang !== '' ? mb_strtoupper($panjang, 'UTF-8') : '';
    }

    /**
     * Format rentang tanggal Indonesia. Bila tanggal mulai & selesai sama, tampilkan satu tanggal.
     */
    public static function rentang(
        DateTimeInterface|string|null $mulai,
        DateTimeInterface|string|null $selesai,
        bool $kapital = false
    ): string {
        $dtMulai = self::toCarbon($mulai);
        $dtSelesai = self::toCarbon($selesai);

        if (! $dtMulai && ! $dtSelesai) {
            return '';
        }

        $fmt = $kapital
            ? fn (?Carbon $d): string => self::kapital($d)
            : fn (?Carbon $d): string => self::panjang($d);

        if ($dtMulai && ! $dtSelesai) {
            return $fmt($dtMulai);
        }
        if (! $dtMulai && $dtSelesai) {
            return $fmt($dtSelesai);
        }
        if ($dtMulai->isSameDay($dtSelesai)) {
            return $fmt($dtMulai);
        }

        return $fmt($dtMulai) . ' - ' . $fmt($dtSelesai);
    }

    protected static function toCarbon(DateTimeInterface|string|null $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }
        if ($date instanceof Carbon) {
            return $date->copy();
        }
        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date);
        }

        try {
            return Carbon::parse($date);
        } catch (\Throwable) {
            return null;
        }
    }
}
