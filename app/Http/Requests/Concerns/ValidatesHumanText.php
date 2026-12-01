<?php

namespace App\Http\Requests\Concerns;

use Closure;

/**
 * Helper penutupan validasi (validation closure) untuk memastikan input teks
 * publik seperti nama, model kendaraan, dan ulasan berisi teks manusia yang wajar.
 */
final class ValidatesHumanText
{
    private const HUMAN_NAME_PATTERN = '/^[\p{L}\s.,\'\-\x{2019}]+$/u';

    private const REPEATED_FIVE_PATTERN = '/([^\s])\1{4,}/u';

    private const REPEATED_SIX_PATTERN = '/([^\s])\1{5,}/u';

    /**
     * Memastikan nama hanya menggunakan karakter nama yang wajar, minimal 2 huruf,
     * dan tidak mengandung pengulangan karakter ekstrem.
     */
    public static function nameClosure(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $text = trim((string) $value);

            if (! preg_match(self::HUMAN_NAME_PATTERN, $text) || preg_match_all('/\p{L}/u', $text) < 2) {
                $fail('Nama harus berisi huruf yang valid, bukan sekadar angka atau simbol.');

                return;
            }

            if (preg_match(self::REPEATED_FIVE_PATTERN, $text)) {
                $fail('Nama tidak valid karena mengandung pengulangan karakter berlebihan.');
            }
        };
    }

    /**
     * Memastikan model kendaraan memuat minimal satu huruf (tetap mengizinkan
     * kode seperti 350Z atau GT-R) dan tidak berupa angka/karakter berulang saja.
     */
    public static function vehicleModelClosure(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $text = trim((string) $value);

            if (! preg_match('/\p{L}/u', $text)) {
                $fail('Model kendaraan harus mencantumkan huruf nama kendaraan yang valid.');

                return;
            }

            if (preg_match(self::REPEATED_FIVE_PATTERN, $text)) {
                $fail('Model kendaraan tidak valid karena mengandung pengulangan karakter berlebihan.');
            }
        };
    }

    /**
     * Menolak pengulangan karakter non-spasi 6 kali atau lebih berturut-turut.
     */
    public static function noExtremeRepeatClosure(string $message): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            $text = trim((string) $value);

            if (preg_match(self::REPEATED_SIX_PATTERN, $text)) {
                $fail($message);
            }
        };
    }
}
