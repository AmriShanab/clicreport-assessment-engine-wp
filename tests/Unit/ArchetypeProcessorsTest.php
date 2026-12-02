<?php
/**
 * Unit Tests: All 5 Clinical Archetype Processors + wp_kses Sanitization
 *
 * @package ClicReport\AssessmentEngine\Tests\Unit
 */

declare(strict_types=1);

use ClicReport\AssessmentEngine\Database\Repositories\NarrativeRuleRepository;
use ClicReport\AssessmentEngine\Database\Repositories\ScaleRepository;
use ClicReport\AssessmentEngine\Database\Repositories\TemplateRepository;
use ClicReport\AssessmentEngine\Services\Engine\ArchetypeFactory;
use ClicReport\AssessmentEngine\Services\Narrative\NarrativeInterpolator;

final class ArchetypeProcessorsTest {

    public function run(): void {
        global $wpdb;

        $templateRepo  = new TemplateRepository( $wpdb );
        $scaleRepo     = new ScaleRepository( $wpdb );
        $narrativeRepo = new NarrativeRuleRepository( $wpdb );

        $samples = [
            't_score'            => [
                'slug'  => 'report-basc-3-social-emotional',
                'input' => [
                    'first_name'    => 'Jordan',
                    'gender'        => 'they/them',
                    '0'             => 'Two-row',
                    'hyperactivity_0' => 74,
                    'depression_0'  => 65,
                ],
            ],
            't_score_self_report' => [
                'slug'  => 'report-basc-3-self-report',
                'input' => [
                    'first_name'            => 'Taylor',
                    'gender'                => 'male',
                    'school_problems_1'     => 50,
                    'attitude_to_school_1'  => 50,
                    'attitude_to_teachers_1'=> 50,
                    'sensation_seeking_1'   => 50,
                    'internalizing_problems_1' => 50,
                    'atypicality_1'         => 50,
                    'locus_of_control_1'    => 50,
                    'somatization_1'        => 50,
                    'social_stress_1'       => 50,
                    'anxiety_1'             => 50,
                    'depression_1'          => 50,
                    'sense_of_inadequacy_1' => 50,
                    'inattention_hyperactivity_1' => 50,
                    'attention_problems_1'  => 50,
                    'hyperactivity_1'       => 50,
                    'personal_adjustment_1' => 50,
                    'relations_with_parents_1' => 50,
                    'interpersonal_relations_1' => 50,
                    'selfesteem_1'          => 50,
                    'selfreliance_1'        => 50,
                    'selfre_1'              => 50,
                ],
            ],
            'dual_standard_scaled' => [
                'slug'  => 'report-wisc-v',
                'input' => [
                    'first_name' => 'Maya',
                    'gender'     => 'she/her',
                    'fsiq_0'     => 108,
                ],
            ],
            'clinical_cutoff'  => [
                'slug'  => 'report-scq',
                'input' => [
                    'first_name'   => 'Liam',
                    'gender'       => 'he/him',
                    'total_score_0' => 19,
                ],
            ],
            'static_reference' => [
                'slug'  => 'abasdescriptions',
                'input' => [
                    'first_name' => 'Elena',
                    'gender'     => 'she/her',
                ],
            ],
            'qualitative_matrix' => [
                'slug'  => 'eligibilitysld',
                'input' => [
                    'first_name' => 'Noah',
                    'gender'     => 'he/him',
                    'decisions'  => [
                        'exclusionary_factors' => 'ruled_out',
                    ],
                ],
            ],
        ];

        foreach ( $samples as $archetype => $spec ) {
            $tpl = $templateRepo->findBySlug( $spec['slug'] );
            CraeAssert::notEmpty( $tpl, 'Loaded seed template for ' . $archetype );

            $sections = $templateRepo->getSections( (int) $tpl['id'] );
            $scales   = $scaleRepo->getByTemplate( (int) $tpl['id'] );

            $processor = ArchetypeFactory::create( $archetype );
            $output    = $processor->process( $tpl, $sections, $scales, $spec['input'], $narrativeRepo );

            CraeAssert::true( array_key_exists( 'narrative_html', $output ), $archetype . ' returns narrative_html' );
            CraeAssert::notEmpty( $output['narrative_html'], $archetype . ' narrative_html non-empty' );
            CraeAssert::true( array_key_exists( 'scores_evaluated', $output ), $archetype . ' returns scores_evaluated' );
        }

        // Verify XSS sanitization strips dangerous tags & event handlers while preserving clinical structure.
        $dirty     = '<div class="clinical-section"><p>Score for <script>alert(1)</script>Alex</p><span onclick="evil()">Elevated</span></div>';
        $sanitized = NarrativeInterpolator::sanitizeClinicalHtml( $dirty );
        CraeAssert::notContains( '<script>', $sanitized, 'sanitizeClinicalHtml removes script tag' );
        CraeAssert::notContains( 'onclick=', $sanitized, 'sanitizeClinicalHtml removes inline JS handlers' );
        CraeAssert::contains( '<div class="clinical-section">', $sanitized, 'sanitizeClinicalHtml preserves clinical container' );

        // Verify BRIEF-2 processes raw HTML input IDs (including initiate_1_cri and global_executive_composite_gec_1)
        $brief2Tpl = $templateRepo->findBySlug( 'report-brief-2' );
        if ( ! empty( $brief2Tpl ) ) {
            $sections = $templateRepo->getSections( (int) $brief2Tpl['id'] );
            $scales   = $scaleRepo->getByTemplate( (int) $brief2Tpl['id'] );
            $brief2Input = [
                'first_name' => 'John',
                'gender'     => 'he/him',
                'behavioral_regulation_index_bri_1' => 55,
                'inhibit_1' => 60,
                'selfmonitor_1' => 52,
                'emotional_regulation_index_eri_1' => 58,
                'shift_1' => 54,
                'emotional_control_1' => 62,
                'cognitive_regulation_index_cri_1' => 65,
                'initiate_1_cri' => 68,
                'working_memory_1' => 70,
                'planorganize_1' => 66,
                'taskmonitor_1' => 64,
                'organization_of_materials_1' => 59,
                'global_executive_composite_gec_1' => 67,
            ];
            $processor = ArchetypeFactory::create( 't_score' );
            $output    = $processor->process( $brief2Tpl, $sections, $scales, $brief2Input, $narrativeRepo );
            CraeAssert::true( array_key_exists( 'initiate', $output['scores_evaluated'] ), 'BRIEF-2 evaluates initiate from initiate_1_cri' );
            CraeAssert::true( array_key_exists( 'gec', $output['scores_evaluated'] ), 'BRIEF-2 evaluates gec from global_executive_composite_gec_1' );
            CraeAssert::same( 68.0, (float) $output['scores_evaluated']['initiate']['raters'][1]['score'], 'Initiate score correctly extracted' );
            CraeAssert::same( 67.0, (float) $output['scores_evaluated']['gec']['raters'][1]['score'], 'GEC score correctly extracted' );
            CraeAssert::contains( 'Executive Functioning', $output['narrative_html'], 'BRIEF-2 includes Executive Functioning header' );
            CraeAssert::contains( 'Behavior Regulation Index:', $output['narrative_html'], 'BRIEF-2 includes Behavior Regulation Index synthesis' );
            CraeAssert::contains( 'Emotional Regulation Index:', $output['narrative_html'], 'BRIEF-2 includes Emotional Regulation Index synthesis' );
            CraeAssert::contains( 'Cognitive Regulation Index:', $output['narrative_html'], 'BRIEF-2 includes Cognitive Regulation Index synthesis' );
            CraeAssert::contains( 'The BRIEF-2 Rating Scales assess a rater\'s response pattern', $output['narrative_html'], 'BRIEF-2 includes validity scales interpretation' );
        }

        // Verify BASC-3 Social-Emotional with two parent raters (mother & father) omits N/A from teacher-only scales
        $basc3Tpl = $templateRepo->findBySlug( 'report-basc-3-social-emotional' );
        if ( ! empty( $basc3Tpl ) ) {
            $basc3Input = [
                'first_name'                 => 'AmriShanab',
                'gender'                     => 'male',
                '0'                          => 'Two-row',
                'informant_one'              => 'TestRater1',
                'informant_one_relationship' => 'mother',
                'informant_two'              => 'TestRater2',
                'informant_two_relationship' => 'father',
                'externalizing_problems_1'   => 50,
                'externalizing_problems_2'   => 50,
                'hyperactivity_1'            => 50,
                'hyperactivity_2'            => 50,
                'aggression_1'               => 50,
                'aggression_2'               => 50,
                'conduct_problems_1'         => 50,
                'conduct_problems_2'         => 50,
                'internalizing_problems_1'   => 50,
                'internalizing_problems_2'   => 50,
                'anxiety_1'                  => 50,
                'anxiety_2'                  => 50,
                'depression_1'               => 50,
                'depression_2'               => 50,
                'somatization_1'             => 50,
                'somatization_2'             => 50,
                'attention_problems_1'       => 50,
                'attention_problems_2'       => 50,
                'behavioral_symptoms_1'      => 50,
                'behavioral_symptoms_2'      => 50,
                'atypicality_1'              => 50,
                'atypicality_2'              => 50,
                'withdrawal_1'               => 50,
                'withdrawal_2'               => 50,
                'adaptive_1'                 => 50,
                'adaptive_2'                 => 50,
                'adaptability_1'             => 50,
                'adaptability_2'             => 50,
                'social_skills_1'            => 50,
                'social_skills_2'            => 50,
                'leadership_1'               => 50,
                'leadership_2'               => 50,
                'daily_living_1'             => 50,
                'daily_living_2'             => 50,
                'functional_communication_1' => 50,
                'functional_communication_2' => 50,
            ];
            $processor   = ArchetypeFactory::create( 't_score' );
            $basc3Output = $processor->process( $basc3Tpl, [], [], $basc3Input, $narrativeRepo );
            CraeAssert::true( 0 === preg_match( '/\b(N\/A|NA)\b/i', $basc3Output['narrative_html'] ), 'BASC-3 two-parent narrative contains no N/A' );
            CraeAssert::contains( 'his mother, TestRater1 and father, TestRater2.', $basc3Output['narrative_html'], 'BASC-3 intro reflects father relationship' );

            // Verify all relationship combinations (Parent/Teacher/Coach/Interventionist) produce zero N/A
            $relCombos = [
                [ 'mother', null, null ],
                [ 'curriculumcoach', null, null ],
                [ 'interventionist', 'father', null ],
                [ 'math teacher', 'english teacher', null ],
                [ 'aunt', 'uncle', 'curriculum coach' ],
            ];
            $isTeacherRole = static fn( string $rel ): bool => (bool) preg_match( '/teacher|coach|interventionist/i', $rel );
            foreach ( $relCombos as $combo ) {
                $comboInput = $basc3Input;
                unset( $comboInput['0'], $comboInput['informant_two'], $comboInput['informant_two_relationship'] );
                $roles = array_values( array_filter( $combo ) );
                if ( count( $roles ) >= 2 ) {
                    $comboInput['0'] = 'Two-row';
                    $comboInput['informant_two'] = 'Rater2';
                    $comboInput['informant_two_relationship'] = $roles[1];
                }
                if ( count( $roles ) >= 3 ) {
                    $comboInput['1'] = 'Three-row';
                    $comboInput['informant_three'] = 'Rater3';
                    $comboInput['informant_three_relationship'] = $roles[2];
                }
                $comboInput['informant_one_relationship'] = $roles[0];
                foreach ( $roles as $idx => $role ) {
                    $rNum = $idx + 1;
                    foreach ( [ 'externalizing_problems', 'hyperactivity', 'aggression', 'conduct_problems', 'internalizing_problems', 'anxiety', 'depression', 'somatization', 'attention_problems', 'behavioral_symptoms', 'atypicality', 'withdrawal', 'adaptive', 'adaptability', 'social_skills', 'leadership', 'functional_communication' ] as $k ) {
                        $comboInput[ "{$k}_{$rNum}" ] = 50;
                    }
                    if ( $isTeacherRole( $role ) ) {
                        $comboInput[ "school_problems_{$rNum}" ]   = 50;
                        $comboInput[ "learning_problems_{$rNum}" ] = 50;
                        $comboInput[ "study_skills_{$rNum}" ]      = 50;
                        unset( $comboInput[ "daily_living_{$rNum}" ] );
                    } else {
                        $comboInput[ "daily_living_{$rNum}" ] = 50;
                        unset( $comboInput[ "school_problems_{$rNum}" ], $comboInput[ "learning_problems_{$rNum}" ], $comboInput[ "study_skills_{$rNum}" ] );
                    }
                }
                $res = $processor->process( $basc3Tpl, [], [], $comboInput, $narrativeRepo );
                CraeAssert::true( 0 === preg_match( '/\b(N\/A|NA)\b/i', $res['narrative_html'] ), 'BASC-3 combo (' . implode( ',', $roles ) . ') has no N/A' );
            }
        }
    }
}
