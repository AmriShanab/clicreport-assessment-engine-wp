<?php
/**
 * BellCurveService
 *
 * Psychometric Normal Distribution & Bell Curve Visualization Engine.
 * Supports Standard Score based assessments (Mean = 100, SD = 15, Range: 40 - 160).
 *
 * @package ClicReport\AssessmentEngine\Services\Visuals
 */

namespace ClicReport\AssessmentEngine\Services\Visuals;

use ClicReport\AssessmentEngine\Services\Scoring\AssessmentScorer;

defined( 'ABSPATH' ) || exit;

final class BellCurveService {

    /**
     * Standard color palette matching legacy ClicReport template alternating bars.
     */
    public const LEGACY_BAR_COLORS = [
        0 => '#d9ead5', // Light green
        1 => '#cfcfcf', // Light gray
        2 => '#fff287', // Light yellow
    ];

    /**
     * Whitelist of standard score assessments that explicitly utilize the Bell Curve visualizer.
     * Archetype 1 (T-score / BASC-3), Archetype 3 (Cutoffs), and Archetype 5 (Qualitative) are excluded.
     */
    private const SUPPORTED_SLUGS = [
        'report-wisc-v',
        'report-wisc-v-first-seven',
        'report-wisc-v-ancillary',
        'wais5',
        'report-wais-iv',
        'report-wppsi-iv',
        'report-wppsi-iv-2',
        'report-wippsi-iv',
        'report-wiat-3',
        'report-wiat-4',
        'report-wiat-4-supplemental-battery',
        'report-wj-iv',
        'report-wj-cog',
        'report-wj-achievement-4th-edition',
        'wjfive_ach',
        'wjfive cognitie',
        'wjfive_giatemplate',
        'wjfirst7',
        'report-celf-5',
        'report-celf-5-page',
        'report-cas-2',
        'report-cas-2-ancillary',
        'report-casl-2',
        'report-casl-2-new',
        'report-das-ii',
        'report-kabc-ii-nu',
        'kabc2nunonverbalnew',
        'report-kabc-ii-nu-nvi',
        'report-ctopp-2-ages-4-6',
        'report-ctopp-2-ages-7-24',
        'report-ctoni-2',
        'report-dayc-2',
        'report-dp-3',
        'report-dp-4',
        'report-feifer-assessment',
        'feifer_assement',
        'report-gort-5',
        'report-ktea-3',
        'report-ktea-3-cross-domains',
        'report-rias-2',
        'report-sb-5',
        'report-taps-4',
        'report-tomal-2',
        'report-tomal-2-standard-battery',
        'ppvt-speech',
        'tvps',
        'report-wraml-3',
        'report-wraml-3-optional',
        'report-wrat-5',
        'report-wravma',
        'report-xbass',
        'xbassnew',
        'bayley4',
        'report-champ',
        'report-cefi',
        'report-cefi-self-report',
    ];

    /**
     * Determine if a template supports the Standard Score Bell Curve.
     */
    public function isSupported( string $templateSlug, string $archetype = '', ?array $config = null ): bool {
        // Explicit opt-out in template configuration.
        if ( isset( $config['has_bell_curve'] ) && false === $config['has_bell_curve'] ) {
            return false;
        }

        // Explicit opt-in in template configuration.
        if ( ! empty( $config['has_bell_curve'] ) ) {
            return true;
        }

        // Exclude non-standard-score archetypes (e.g. Archetype 1 T-score / BASC-3, Archetype 3 Cutoffs, Archetype 5 Qualitative).
        if ( in_array( $archetype, [ 't_score', 'clinical_cutoff', 'qualitative_matrix', 'static_reference' ], true ) ) {
            return false;
        }

        $normalizedSlug = strtolower( trim( $templateSlug ) );

        // Direct whitelist match
        if ( in_array( $normalizedSlug, self::SUPPORTED_SLUGS, true ) ) {
            return true;
        }

        // Suffix / variation matching (e.g. '-under-development')
        foreach ( self::SUPPORTED_SLUGS as $supported ) {
            if ( str_starts_with( $normalizedSlug, $supported ) ) {
                return true;
            }
        }

        // Generic fallback for any Archetype 2 template that hasn't disabled it
        return ( 'dual_standard_scaled' === $archetype );
    }

    /**
     * Compute positioning and styling metrics for a single Standard Score bar.
     * Formula: percentage = ((score - 40) / 120) * 100, clamped to [0, 100].
     */
    public function computeMetrics(
        float|int $standardScore,
        string $scaleKey = '',
        string $title = '',
        int $index = 0
    ): array {
        $score        = (float) $standardScore;
        $clampedScore = max( 40.0, min( 160.0, $score ) );
        $percentage   = round( ( ( $clampedScore - 40.0 ) / 120.0 ) * 100.0, 2 );
        $offsetPx     = round( $percentage / 10.0, 2 );
        $widthCss     = "calc({$percentage}% - {$offsetPx}px)";

        $lookupKey  = (int) round( $clampedScore );
        $percentile = AssessmentScorer::STANDARD_SCORE_PERCENTILES[ $lookupKey ] ?? '50';
        $color      = self::LEGACY_BAR_COLORS[ $index % 3 ];
        $sdOffset   = round( ( $score - 100.0 ) / 15.0, 2 );

        return [
            'scale_key'          => $scaleKey,
            'title'              => $title ?: $scaleKey,
            'score'              => $score,
            'clamped_score'      => $clampedScore,
            'percentage'         => $percentage,
            'offset_px'          => $offsetPx,
            'width_css'          => $widthCss,
            'percentile'         => $percentile,
            'percentile_ordinal' => AssessmentScorer::formatOrdinal( $percentile ),
            'color'              => $color,
            'sd_offset'          => $sdOffset,
        ];
    }

    /**
     * Generate HTML matching ClicReport template DOM structure with scalable vector SVG.
     */
    public function generateHtml( string $templateName, array $bars ): string {
        $safeName = esc_html( $templateName );
        $html     = "<div class='summary-title bell-curve-header'>";
        $html    .= "<div class='copying-bell-curve' style='display:none;'>Copying...</div>";
        $html    .= "<div class='copied-bell-curve' style='display:none;'>Copied!</div>";
        $html    .= "<h1><span class='text-white bold mvboli'>ClickReport's</span> {$safeName} Bell Curve:";
        $html    .= "<button type='button' class='copy-bell-curve' id='copy-bell-curve'>Copy Bell Curve</button>";
        $html    .= "</h1></div>";

        $html .= "<div class='bell-curve cr-bell-curve-card' id='bell-curve'>";
        $html .= $this->generateSvg( $templateName, $bars );
        $html .= "</div>";
        return $html;
    }

    /**
     * Generate a responsive, standalone, vector SVG Bell Curve graph with overlaid score bars.
     */
    public function generateSvg( string $templateName, array $bars, int $width = 800, int $height = 330 ): string {
        $curveTop    = 24;
        $curveBottom = 228;
        $leftPad     = 36;
        $rightPad    = 764;
        $plotWidth   = $rightPad - $leftPad; // 728px (covers SS 40 to 160)

        // Normal distribution Gaussian curve path (SS 40..160 => z -4..+4, with SD=15 => z=(ss-100)/15)
        $pathData = [];
        for ( $x = 0; $x <= $plotWidth; $x += 4 ) {
            $plotX    = $leftPad + $x;
            $ss       = 40.0 + ( ( $x / $plotWidth ) * 120.0 );
            $z        = ( $ss - 100.0 ) / 15.0;
            $gaussian = exp( -0.5 * ( $z * $z ) );
            $plotY    = $curveBottom - ( $gaussian * 185.0 );
            $pathData[] = ( 0 === $x ? "M {$plotX},{$plotY}" : "L {$plotX},{$plotY}" );
        }
        $curvePath = implode( ' ', $pathData );

        $svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 {$width} {$height}' width='100%' height='auto' style='font-family:Arial,Helvetica,sans-serif;'>";
        $svg .= "<rect x='0' y='0' width='{$width}' height='{$height}' rx='8' fill='#ffffff'/>";

        // Vertical SD divider lines under the curve (55, 70, 85, 100, 115, 130, 145)
        foreach ( [ 55, 70, 85, 100, 115, 130, 145 ] as $sdScore ) {
            $pct      = ( $sdScore - 40.0 ) / 120.0;
            $tx       = round( $leftPad + ( $pct * $plotWidth ), 1 );
            $z        = ( $sdScore - 100.0 ) / 15.0;
            $topY     = round( $curveBottom - ( exp( -0.5 * ( $z * $z ) ) * 185.0 ), 1 );
            $svg     .= "<line x1='{$tx}' y1='{$topY}' x2='{$tx}' y2='{$curveBottom}' stroke='#64748b' stroke-width='1.1' />";
        }

        // Normal curve outline & baseline
        $svg .= "<path d='{$curvePath}' fill='none' stroke='#0f172a' stroke-width='2.2' />";
        $svg .= "<line x1='{$leftPad}' y1='{$curveBottom}' x2='{$rightPad}' y2='{$curveBottom}' stroke='#0f172a' stroke-width='1.8' />";

        // Percentage region labels just above baseline
        $regions = [
            [ 'ss' => 47.5,  'txt' => '0.13%' ],
            [ 'ss' => 62.5,  'txt' => '2.15%' ],
            [ 'ss' => 77.5,  'txt' => '13.59%' ],
            [ 'ss' => 92.5,  'txt' => '34.13%' ],
            [ 'ss' => 107.5, 'txt' => '34.13%' ],
            [ 'ss' => 122.5, 'txt' => '13.59%' ],
            [ 'ss' => 137.5, 'txt' => '2.15%' ],
            [ 'ss' => 152.5, 'txt' => '0.13%' ],
        ];
        foreach ( $regions as $reg ) {
            $rx   = round( $leftPad + ( ( ( $reg['ss'] - 40.0 ) / 120.0 ) * $plotWidth ), 1 );
            $svg .= "<text x='{$rx}' y='" . ( $curveBottom - 6 ) . "' font-size='11' font-weight='700' text-anchor='middle' fill='#0f172a'>{$reg['txt']}</text>";
        }

        // "Average" label + scale axis (40 to 160 by 10)
        $centerX = round( $leftPad + ( 0.5 * $plotWidth ), 1 );
        $axisY   = $curveBottom + 28;
        $svg    .= "<text x='{$centerX}' y='" . ( $curveBottom + 17 ) . "' font-size='12' font-weight='600' text-anchor='middle' fill='#334155'>Average</text>";
        $svg    .= "<line x1='{$leftPad}' y1='{$axisY}' x2='{$rightPad}' y2='{$axisY}' stroke='#0f172a' stroke-width='1.6' />";

        for ( $s = 40; $s <= 160; $s += 10 ) {
            $tx   = round( $leftPad + ( ( ( $s - 40.0 ) / 120.0 ) * $plotWidth ), 1 );
            $svg .= "<line x1='{$tx}' y1='" . ( $axisY - 4 ) . "' x2='{$tx}' y2='" . ( $axisY + 4 ) . "' stroke='#0f172a' stroke-width='1.4' />";
            $svg .= "<text x='{$tx}' y='" . ( $axisY + 18 ) . "' font-size='11' font-weight='600' text-anchor='middle' fill='#0f172a'>{$s}</text>";
        }

        // Overlaid horizontal score bars inside the Bell Curve with distinct per-row colors
        $rowPalette = [ '#d1d5db', '#d9ead3', '#fff29c', '#cfe2f3', '#ead1dc', '#fce5cd' ];
        $barStartY  = 46;
        $barHeight  = 21;
        $barGap     = 5;

        foreach ( $bars as $idx => $b ) {
            $currentY = $barStartY + ( $idx * ( $barHeight + $barGap ) );
            $scorePct = max( 0.0, min( 1.0, ( ( $b['clamped_score'] ?? 100 ) - 40.0 ) / 120.0 ) );
            $bWidth   = max( 8.0, round( $scorePct * $plotWidth, 1 ) );
            $bColor   = $rowPalette[ $idx % count( $rowPalette ) ];
            $bTitle   = esc_html( (string) ( ! empty( $b['title'] ) ? $b['title'] : ( $b['label'] ?? '' ) ) );
            $bScore   = esc_html( (string) ( $b['score'] ?? '' ) );

            $svg .= "<g>";
            $svg .= "<rect x='{$leftPad}' y='{$currentY}' width='{$bWidth}' height='{$barHeight}' rx='2' fill='{$bColor}' fill-opacity='0.92' stroke='#94a3b8' stroke-width='0.6' />";
            $svg .= "<text x='" . ( $leftPad + 6 ) . "' y='" . ( $currentY + 14.5 ) . "' font-size='12' font-weight='600' fill='#0f172a'>{$bTitle} ({$bScore})</text>";
            $svg .= "</g>";
        }

        $svg .= "</svg>";
        return $svg;
    }
}

