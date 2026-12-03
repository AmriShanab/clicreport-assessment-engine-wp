<?php
/**
 * Centralized Payload Normalizer
 *
 * Cleans incoming assessment payloads, trims whitespace, strips empty optional
 * inputs (while preserving numeric 0 and booleans), and normalizes common
 * examinee metadata keys before archetype processing.
 *
 * @package ClicReport\AssessmentEngine\Services\Engine
 */

declare(strict_types=1);

namespace ClicReport\AssessmentEngine\Services\Engine;

defined( 'ABSPATH' ) || exit;

final class PayloadNormalizer {

    /**
     * Normalize incoming assessment payload data.
     *
     * @param array<string, mixed> $data Raw request payload.
     * @return array<string, mixed> Normalized payload.
     */
    public static function normalize( array $data ): array {
        $normalized = [];

        foreach ( $data as $key => $value ) {
            if ( is_string( $value ) ) {
                $trimmed = trim( $value );
                // Drop empty strings for score/optional fields so missing optional inputs
                // don't masquerade as invalid values; keep metadata keys if needed.
                if ( '' === $trimmed && ! in_array( $key, [ 'first_name', 'gender', 'template_slug' ], true ) ) {
                    continue;
                }
                $normalized[ $key ] = $trimmed;
            } elseif ( is_array( $value ) ) {
                $normalized[ $key ] = self::normalize( $value );
            } else {
                $normalized[ $key ] = $value;
            }
        }

        // Normalize examinee metadata fallbacks
        if ( empty( $normalized['first_name'] ) ) {
            if ( ! empty( $normalized['examinee_name'] ) ) {
                $normalized['first_name'] = $normalized['examinee_name'];
            } elseif ( ! empty( $normalized['examinee']['first_name'] ) ) {
                $normalized['first_name'] = $normalized['examinee']['first_name'];
            }
        }

        if ( empty( $normalized['gender'] ) && ! empty( $normalized['examinee']['gender'] ) ) {
            $normalized['gender'] = $normalized['examinee']['gender'];
        }

        return $normalized;
    }
}
