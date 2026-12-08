<?php

namespace App\Support;

/**
 * People's names in one style: the first letter of each word in capitals, the rest small
 * ("JUAN" / "juan" → "Juan", "DELA CRUZ" → "Dela Cruz", "MARAÑO" → "Maraño").
 * Letters after a hyphen, apostrophe or dot are capitals too ("Jay-Anthony", "O'Neil",
 * "Ma.Luisa"). Roman numerals stay in capitals ("Benjamin III"); Jr / Sr get a dot.
 */
class NameCase
{
    /** Roman numerals used in names (II … X). */
    private const ROMAN = ['ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    public static function format(?string $name): ?string
    {
        if ($name === null) return null;
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '') return $name;

        $lower = mb_strtolower($name, 'UTF-8');

        // Capital after the start, a space, hyphen, apostrophe or dot.
        $out = preg_replace_callback("/(^|[\\s\\-'’.])(\\p{L})/u",
            fn ($m) => $m[1] . mb_strtoupper($m[2], 'UTF-8'), $lower);

        // Whole words that are roman numerals stay in capitals; Jr / Sr get their dot.
        return preg_replace_callback('/(?<![\p{L}\'’])(\p{L}+)(\.?)(?!\p{L})/u', function ($m) {
            $w = mb_strtolower($m[1], 'UTF-8');
            if (in_array($w, self::ROMAN, true)) return mb_strtoupper($m[1], 'UTF-8') . $m[2];
            if (in_array($w, ['jr', 'sr'], true)) return ucfirst($w) . '.';
            return $m[1] . $m[2];
        }, $out);
    }

    /**
     * Put every stored name in a table in this style. Only rows that change are written
     * (dates left alone). Returns how many rows changed. Used by the migration and by
     * `php artisan citizens:format-names` (e.g. after importing citizens with SQL).
     */
    public static function formatTable(string $table, array $keys = ['fname', 'mname', 'lname', 'suffix']): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable($table)) return 0;
        $changed = 0;
        \Illuminate\Support\Facades\DB::table($table)->select(array_merge(['id'], $keys))->orderBy('id')
            ->chunkById(1000, function ($rows) use ($table, $keys, &$changed) {
                foreach ($rows as $r) {
                    $old  = (array) $r;
                    $diff = array_diff_assoc(self::fields($old, $keys), $old);
                    if ($diff) {
                        \Illuminate\Support\Facades\DB::table($table)->where('id', $r->id)->update($diff);
                        $changed++;
                    }
                }
            });
        return $changed;
    }

    /** The name fields of a person, each formatted (missing keys are left out). */
    public static function fields(array $data, array $keys = ['fname', 'mname', 'lname', 'suffix']): array
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $data) && is_string($data[$k])) $data[$k] = self::format($data[$k]);
        }
        return $data;
    }
}
