<?php
declare(strict_types=1);

namespace App;

/**
 * Grafici SVG generati sul server per il pannello statistiche.
 * Linee da 2px, griglia sottile, un solo asse, etichette dirette a fine linea;
 * il livello interattivo (mirino e tooltip) è in assets/js/pages/admin.js.
 */
final class Charts
{
    public const SERIES = ['#257de0', '#f47230'];
    private const GRID = '#e6eaf0';
    private const TEXT = '#47526a';

    /** Arrotonda il massimo dell'asse a un valore "comodo" e restituisce le tacche */
    private static function ticks(int $max, int $count = 4): array
    {
        if ($max <= 0) {
            return [0, 1];
        }
        $raw = $max / $count;
        $mag = 10 ** floor(log10($raw));
        $norm = $raw / $mag;
        $step = ($norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 5 ? 5 : 10))) * $mag;
        $step = max(1, (int) $step);
        $top = (int) (ceil($max / $step) * $step);
        return range(0, $top, $step);
    }

    /**
     * @param array<int,string> $labels etichette asse X (date Y-m-d)
     * @param array<int,array{name:string,values:array<int,int>}> $series
     */
    public static function line(array $labels, array $series, string $ariaLabel): string
    {
        $W = 900;
        $H = 260;
        $ml = 46;
        $mr = 120;
        $mt = 14;
        $mb = 30;
        $pw = $W - $ml - $mr;
        $ph = $H - $mt - $mb;
        $n = count($labels);
        $max = 0;
        foreach ($series as $s) {
            $max = max($max, $s['values'] ? max($s['values']) : 0);
        }
        $ticks = self::ticks($max);
        $top = max(1, end($ticks));
        $x = function (int $i) use ($n, $ml, $pw) {
            return $n <= 1 ? $ml + $pw / 2 : $ml + $pw * $i / ($n - 1);
        };
        $y = function (int $v) use ($top, $mt, $ph) {
            return $mt + $ph - $ph * $v / $top;
        };

        $svg = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . e($ariaLabel) . '" class="line-chart">';
        foreach ($ticks as $tv) {
            $ty = round($y((int) $tv), 1);
            $svg .= '<line x1="' . $ml . '" x2="' . ($ml + $pw) . '" y1="' . $ty . '" y2="' . $ty . '" stroke="' . self::GRID . '" stroke-width="1"/>';
            $svg .= '<text x="' . ($ml - 8) . '" y="' . ($ty + 4) . '" text-anchor="end" font-size="12" fill="' . self::TEXT . '">' . number_format((int) $tv, 0, ',', '.') . '</text>';
        }
        // etichette asse X: al massimo ~8
        $every = max(1, (int) ceil($n / 8));
        foreach ($labels as $i => $d) {
            $isLast = $i === $n - 1;
            // l'ultima data compare solo se non si sovrappone alla precedente
            if (($i % $every !== 0 && !$isLast) || ($isLast && $i % $every !== 0 && $i % $every < $every * 0.6)) {
                continue;
            }
            $svg .= '<text x="' . round($x($i), 1) . '" y="' . ($H - 8) . '" text-anchor="middle" font-size="12" fill="' . self::TEXT . '">' . e(date('d/m', (int) strtotime($d))) . '</text>';
        }
        foreach ($series as $si => $s) {
            $color = self::SERIES[$si % count(self::SERIES)];
            $pts = [];
            foreach ($s['values'] as $i => $v) {
                $pts[] = round($x($i), 1) . ',' . round($y((int) $v), 1);
            }
            if ($pts) {
                $svg .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>';
                $lastV = (int) end($s['values']);
                $lx = $x($n - 1) + 8;
                $ly = $y($lastV) + 4;
                // etichette dirette: si separano se troppo vicine
                if ($si === 1 && isset($series[0])) {
                    $other = $y((int) end($series[0]['values'])) + 4;
                    if (abs($other - $ly) < 14) {
                        $ly = $other + ($ly >= $other ? 14 : -14);
                    }
                }
                $svg .= '<line x1="' . round($lx, 1) . '" x2="' . round($lx + 10, 1) . '" y1="' . round($ly - 4, 1) . '" y2="' . round($ly - 4, 1) . '" stroke="' . $color . '" stroke-width="2"/>';
                $svg .= '<text x="' . round($lx + 14, 1) . '" y="' . round($ly, 1) . '" font-size="12" fill="#1c2333">' . e($s['name']) . '</text>';
            }
        }
        $svg .= '<g class="hover-layer"></g>';
        $svg .= '<rect class="hit" x="' . $ml . '" y="' . $mt . '" width="' . $pw . '" height="' . $ph . '" fill="transparent"/>';
        $svg .= '</svg>';

        $payload = [
            'labels' => array_map(function ($d) { return date('d/m/Y', (int) strtotime($d)); }, $labels),
            'series' => array_map(function ($s, $i) {
                return ['name' => $s['name'], 'values' => array_map('intval', $s['values']), 'color' => self::SERIES[$i % 2]];
            }, $series, array_keys($series)),
            'geom' => ['W' => $W, 'H' => $H, 'ml' => $ml, 'mt' => $mt, 'pw' => $pw, 'ph' => $ph, 'top' => $top],
        ];
        return '<div class="chart" data-line-chart="' . e(json_encode($payload)) . '">' . $svg
            . '<div class="chart-tip" role="status" hidden></div></div>';
    }

    /** @param array<int,array{label:string,value:int}> $items */
    public static function columns(array $items, string $ariaLabel, string $unit): string
    {
        $W = 900;
        $H = 200;
        $ml = 46;
        $mr = 10;
        $mt = 10;
        $mb = 26;
        $pw = $W - $ml - $mr;
        $ph = $H - $mt - $mb;
        $n = max(1, count($items));
        $max = 0;
        foreach ($items as $it) {
            $max = max($max, (int) $it['value']);
        }
        $ticks = self::ticks($max, 3);
        $top = max(1, end($ticks));
        $band = $pw / $n;
        $bw = min(24, $band * 0.7);
        $svg = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . e($ariaLabel) . '">';
        foreach ($ticks as $tv) {
            $ty = round($mt + $ph - $ph * $tv / $top, 1);
            $svg .= '<line x1="' . $ml . '" x2="' . ($ml + $pw) . '" y1="' . $ty . '" y2="' . $ty . '" stroke="' . self::GRID . '" stroke-width="1"/>';
            $svg .= '<text x="' . ($ml - 8) . '" y="' . ($ty + 4) . '" text-anchor="end" font-size="12" fill="' . self::TEXT . '">' . number_format((int) $tv, 0, ',', '.') . '</text>';
        }
        foreach ($items as $i => $it) {
            $v = (int) $it['value'];
            $cx = $ml + $band * $i + $band / 2;
            $h = $ph * $v / $top;
            $x0 = round($cx - $bw / 2, 1);
            $y0 = round($mt + $ph - $h, 1);
            $title = $it['label'] . ': ' . number_format($v, 0, ',', '.') . ' ' . $unit;
            $svg .= '<g class="col" tabindex="0" aria-label="' . e($title) . '" data-tip="' . e($title) . '">';
            $svg .= '<rect x="' . round($cx - $band / 2, 1) . '" y="' . $mt . '" width="' . round($band, 1) . '" height="' . $ph . '" fill="transparent"/>';
            if ($v > 0) {
                $r = min(4, $h, $bw / 2);
                // barra con angoli arrotondati solo in alto, base squadrata
                $svg .= '<path d="M' . $x0 . ',' . round($mt + $ph, 1) . ' V' . round($y0 + $r, 1)
                    . ' Q' . $x0 . ',' . $y0 . ' ' . round($x0 + $r, 1) . ',' . $y0
                    . ' H' . round($x0 + $bw - $r, 1) . ' Q' . round($x0 + $bw, 1) . ',' . $y0 . ' ' . round($x0 + $bw, 1) . ',' . round($y0 + $r, 1)
                    . ' V' . round($mt + $ph, 1) . ' Z" fill="' . self::SERIES[0] . '"/>';
            }
            $svg .= '</g>';
            if ($i % 3 === 0) {
                $svg .= '<text x="' . round($cx, 1) . '" y="' . ($H - 8) . '" text-anchor="middle" font-size="12" fill="' . self::TEXT . '">' . e($it['label']) . '</text>';
            }
        }
        $svg .= '<line x1="' . $ml . '" x2="' . ($ml + $pw) . '" y1="' . ($mt + $ph) . '" y2="' . ($mt + $ph) . '" stroke="#b7c3d6" stroke-width="1"/>';
        $svg .= '</svg>';
        return '<div class="chart chart-columns">' . $svg . '<div class="chart-tip" role="status" hidden></div></div>';
    }
}
