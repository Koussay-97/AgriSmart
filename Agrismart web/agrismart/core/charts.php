<?php
/**
 * core/charts.php - diagrammes aux couleurs AgriSmart, en HTML/SVG générés par PHP.
 * Aucune bibliothèque ni JavaScript (compatible avec la Content-Security-Policy). $data = [libellé => valeur].
 */
const CHART_COLORS = ['#2C7A46', '#E3A72F', '#17352A', '#8DB596', '#B5793B', '#C9C2A6'];

/** Diagramme en anneau avec légende et pourcentages. */
function chart_donut(array $data, string $unit = ''): string
{
    $total = array_sum($data);
    if ($total <= 0) {
        return '<p class="text-muted mb-0">Aucune donnée pour le moment.</p>';
    }
    $circles = $legend = '';
    $start = 0.0;
    $i = 0;
    foreach ($data as $label => $value) {
        $color = CHART_COLORS[$i++ % count(CHART_COLORS)];
        $pct = $value / $total * 100;
        $text = htmlspecialchars($label . ' : ' . chart_number($value) . $unit, ENT_QUOTES, 'UTF-8');
        // pathLength=100 : la longueur d'un arc s'exprime directement en pourcentage
        $circles .= sprintf('<circle cx="60" cy="60" r="45" fill="none" stroke="%s" stroke-width="22" pathLength="100" stroke-dasharray="%.3F %.3F" stroke-dashoffset="%.3F"><title>%s</title></circle>',
            $color, $pct, 100 - $pct, -$start, $text);
        $legend .= '<li class="mb-1"><span style="display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:8px;background:' . $color . '"></span>'
            . $text . ' <span class="text-muted">(' . round($pct) . '&nbsp;%)</span></li>';
        $start += $pct;
    }
    return '<div class="d-flex flex-wrap align-items-center gap-4">'
        . '<svg viewBox="0 0 120 120" width="160" height="160" role="img" aria-label="Diagramme en anneau">'
        . '<g transform="rotate(-90 60 60)">' . $circles . '</g>'
        . '<text x="60" y="66" text-anchor="middle" font-size="18" font-weight="700" fill="#17352A">' . chart_number($total) . '</text></svg>'
        . '<ul class="list-unstyled small mb-0">' . $legend . '</ul></div>';
}

/** Histogramme vertical. */
function chart_columns(array $data, string $unit = ''): string
{
    if (!$data || max($data) <= 0) {
        return '<p class="text-muted mb-0">Aucune donnée pour le moment.</p>';
    }
    $max = max($data);
    $html = '<div style="display:flex;align-items:flex-end;gap:12px;height:210px">';
    foreach ($data as $label => $value) {
        $html .= '<div style="flex:1;min-width:0;text-align:center">'
            . '<div class="small fw-bold">' . chart_number($value) . $unit . '</div>'
            . '<div style="height:' . (int) round($value / $max * 150) . 'px;max-width:56px;margin:4px auto;background:#2C7A46;border-radius:6px 6px 0 0"></div>'
            . '<div class="small text-muted text-truncate">' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</div></div>';
    }
    return $html . '</div>';
}

function chart_number($n): string
{
    return number_format((float) $n, floor((float) $n) == $n ? 0 : 1, ',', ' ');
}
