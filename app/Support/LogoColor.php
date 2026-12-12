<?php

namespace App\Support;

/** Picks a theme colour from an uploaded logo: the most common clearly-coloured pixel group. */
class LogoColor
{
    public static function fromFile(string $path): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! is_file($path)) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img) {
            return null;
        }
        $small = imagecreatetruecolor(40, 40);
        imagealphablending($small, false);
        imagecopyresampled($small, $img, 0, 0, 0, 0, 40, 40, imagesx($img), imagesy($img));
        $buckets = [];
        for ($x = 0; $x < 40; $x++) {
            for ($y = 0; $y < 40; $y++) {
                $c = imagecolorat($small, $x, $y);
                $a = ($c >> 24) & 0x7F;
                [$r, $g, $b] = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                if ($a > 60) {
                    continue; // transparent
                }
                $max = max($r, $g, $b);
                $min = min($r, $g, $b);
                $sat = $max ? ($max - $min) / $max : 0;
                if ($sat < 0.25 || $max < 40 || $min > 225) {
                    continue; // grey, black or white
                }
                $key = intdiv($r, 24).'-'.intdiv($g, 24).'-'.intdiv($b, 24);
                $buckets[$key] ??= ['n' => 0, 'r' => 0, 'g' => 0, 'b' => 0];
                $buckets[$key]['n'] += 1 + $sat;
                $buckets[$key]['r'] += $r;
                $buckets[$key]['g'] += $g;
                $buckets[$key]['b'] += $b;
            }
        }
        if (! $buckets) {
            return null;
        }
        usort($buckets, fn ($a, $b) => $b['n'] <=> $a['n']);
        $t = $buckets[0];
        $cnt = max(1, round($t['n'] / 1.5));
        [$r, $g, $b] = [$t['r'] / $cnt, $t['g'] / $cnt, $t['b'] / $cnt];
        // darken very light colours so white text stays readable on buttons
        $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        if ($lum > 0.6) {
            [$r, $g, $b] = [$r * 0.6, $g * 0.6, $b * 0.6];
        }

        return sprintf('#%02x%02x%02x', min(255, $r), min(255, $g), min(255, $b));
    }

    /** A soft background tint of the colour (cream-ish, never pure white). */
    public static function tint(string $hex, float $amount = 0.06): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $mix = fn ($c, $base) => (int) round($base + ($c - $base) * $amount);

        return sprintf('#%02x%02x%02x', $mix($r, 248), $mix($g, 246), $mix($b, 240));
    }
}
