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

        // Batch 1 (Wechsler Cognitive): WAIS-IV / WAIS-V / WPPSI-IV
        $dualProc = ArchetypeFactory::create( 'dual_standard_scaled' );
        foreach ( [ 'report-wais-iv', 'wais5', 'report-wppsi-iv', 'report-wppsi-iv-2', 'report-wippsi-iv' ] as $wechslerSlug ) {
            $tpl = $templateRepo->findBySlug( $wechslerSlug );
            if ( ! empty( $tpl ) ) {
                $out = $dualProc->process( $tpl, [], [], [
                    'first_name'    => 'Alex',
                    'gender'        => 'male',
                    'full_scale_iq' => 65,
                    'similarities'  => 10,
                ], $narrativeRepo );
                CraeAssert::contains( 'Full Scale IQ', $out['narrative_html'], $wechslerSlug . ' formats Full Scale IQ' );
                CraeAssert::contains( 'Significantly Below Average', $out['narrative_html'], $wechslerSlug . ' uses Wechsler <70 classification' );
                CraeAssert::contains( 'Scaled Score of 10', $out['narrative_html'], $wechslerSlug . ' classifies subtest 1-19 as Scaled Score' );
            }
        }

        // Dedicated WISC-V Ancillary Indices test
        $ancillaryTpl = $templateRepo->findBySlug( 'report-wisc-v-ancillary' );
        if ( ! empty( $ancillaryTpl ) ) {
            $out = $dualProc->process( $ancillaryTpl, [], [], [
                'first_name'              => 'Alex',
                'gender'                  => 'male',
                'show_auditory'           => true,
                'auditory_working_memory' => 65,
            ], $narrativeRepo );
            CraeAssert::contains( 'Auditory Working Memory:', $out['narrative_html'], 'report-wisc-v-ancillary formats Auditory Working Memory' );
            CraeAssert::contains( 'Significantly Below Average', $out['narrative_html'], 'report-wisc-v-ancillary uses Wechsler <70 classification' );
        }

        // Batch 2 (BASC-3 Remaining): Adaptive reversed T-scores & multi-rater agreement
        $tProc = ArchetypeFactory::create( 't_score' );
        foreach ( [ 'report-basc-3-adaptive', 'report-basc-3-combo-table', 'basc4', 'report-basc-3-graphs' ] as $bascSlug ) {
            $tpl = $templateRepo->findBySlug( $bascSlug );
            if ( ! empty( $tpl ) ) {
                $out = $tProc->process( $tpl, [], [], [
                    'first_name'    => 'Alex',
                    'gender'        => 'male',
                    '0'             => 'Two-row',
                    'informant_one' => 'Mom',
                    'informant_two' => 'Dad',
                    'adaptive_1'    => 28,
                    'adaptive_2'    => 50,
                ], $narrativeRepo );
                CraeAssert::same( 'Clinically Significant', $out['scores_evaluated']['adaptive']['raters'][1]['range'], $bascSlug . ' classifies adaptive T=28 as Clinically Significant' );
                CraeAssert::contains( 'Mom', $out['narrative_html'], $bascSlug . ' includes Rater 1' );
                CraeAssert::contains( 'Dad', $out['narrative_html'], $bascSlug . ' includes Rater 2' );
            }
        }

        // Batch 3 (Behavioral / Emotional Rating): ASRS, Conners, SRS-2, MASC-2, CDI-2, EDDT, SPM, MMPI-2, TrailsX
        foreach ( [ 'report-asrs', 'report-asrs-2-5', 'report-conners-3', 'report-conners-4-new', 'report-srs-2', 'report-masc-2', 'report-cdi-2', 'report-eddt', 'report-spm', 'mmpi2', 'report-trailsx' ] as $behSlug ) {
            $tpl = $templateRepo->findBySlug( $behSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $bInput = [
                    'first_name'    => 'Alex',
                    'gender'        => 'male',
                    '0'             => 'Two-row',
                    'informant_one' => 'Mom',
                    'informant_two' => 'Dad',
                    'total_score_1' => 68,
                    'total_score_2' => 52,
                ];
                foreach ( $scales as $sc ) {
                    $bInput[ $sc['scale_key'] . '_1' ] = 68;
                    $bInput[ $sc['scale_key'] . '_2' ] = 52;
                }
                $out = $tProc->process( $tpl, [], $scales, $bInput, $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $behSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $behSlug . ' has no N/A' );
            }
        }

        // Batch 4 (Adaptive & Developmental): ABAS-3, VABS-3, Bayley-4, DAYC-2, DP-3, DP-4
        foreach ( [ 'report-abas-3', 'report-vabs-3-over-3', 'report-vabs-3-under-3', 'report-vineland3-domain-only', 'bayley4', 'report-dayc-2', 'report-dp-3', 'report-dp-4' ] as $adpSlug ) {
            $tpl = $templateRepo->findBySlug( $adpSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $aInput = [
                    'first_name'                 => 'Alex',
                    'gender'                     => 'male',
                    'general_adaptive_composite' => 75,
                    'receptive'                  => 15,
                ];
                foreach ( $scales as $sc ) {
                    $aInput[ $sc['scale_key'] ] = in_array( $sc['scale_type'], [ 'scaled_score', 'v_scale' ], true ) ? 10 : 75;
                }
                $out = $dualProc->process( $tpl, [], $scales, $aInput, $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $adpSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $adpSlug . ' has no N/A' );
            }
        }

        // Batch 5 (Woodcock-Johnson WJ-IV / WJ-V / ECAD): Standard Score clusters & subtests
        foreach ( [ 'report-wj-iv', 'report-wj-cog', 'report-wj-achievement-4th-edition', 'report-wj-extended-battery', 'report-wj-cross-domain-cluster', 'report-wj-ecad-cog', 'report-wj-ecad-ach', 'report-wjiv-ol', 'wjfirst7', 'wjfive cognitie', 'wjfive_ach', 'wjfive_giatemplate' ] as $wjSlug ) {
            $tpl = $templateRepo->findBySlug( $wjSlug );
            if ( ! empty( $tpl ) ) {
                $out = $dualProc->process( $tpl, [], [], [
                    'first_name'                   => 'Alex',
                    'gender'                       => 'male',
                    'general_intellectual_ability' => 82,
                    'comprehension_knowledge'      => 75,
                    'fluid_reasoning'              => 105,
                ], $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $wjSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $wjSlug . ' has no N/A' );
            }
        }

        // Batch 6 (Academic Achievement & Reading): WIAT, KTEA, WRAT, Feifer, GORT, CTOPP, TOD-S
        foreach ( [ 'report-wiat-3', 'report-wiat-4', 'report-wiat-4-supplemental-battery', 'report-ktea-3', 'report-ktea-3-cross-domains', 'report-wrat-5', 'feifer_assement', 'report-feifer-assessment', 'report-gort-5', 'report-ctopp-2-ages-4-6', 'report-ctopp-2-ages-7-24', 'tod_s' ] as $achSlug ) {
            $tpl = $templateRepo->findBySlug( $achSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $achIn  = [
                    'first_name'             => 'Alex',
                    'gender'                 => 'male',
                    'total_achievement'      => 78,
                    'reading_comprehension'  => 84,
                    'oral_reading_index'     => 80,
                    'phonological_awareness' => 76,
                ];
                foreach ( $scales as $sc ) {
                    $achIn[ $sc['scale_key'] ] = ( 'scaled_score' === $sc['scale_type'] ) ? 7 : 78;
                }
                $out = $dualProc->process( $tpl, [], $scales, $achIn, $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $achSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $achSlug . ' has no N/A' );
            }
        }

        // Batch 7 (Speech, Language & Motor): CASL-2, PPVT-5, TAPS-4, BOT-2, PDMS-2, WRAVMA, TVPS-4
        foreach ( [ 'report-casl-2', 'report-casl-2-new', 'ppvt-speech', 'report-taps-4', 'report-bot-2', 'report-pdms-2', 'report-wravma', 'tvps' ] as $slSlug ) {
            $tpl = $templateRepo->findBySlug( $slSlug );
            if ( ! empty( $tpl ) ) {
                $out = $dualProc->process( $tpl, [], [], [
                    'first_name'               => 'Alex',
                    'gender'                   => 'male',
                    'general_language_ability' => 76,
                    'total_motor_composite'    => 80,
                ], $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $slSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $slSlug . ' has no N/A' );
            }
        }

        // Batch 8 (Cognitive, Memory & Executive): CAS-2, CEFI, DAS-II, KABC-II, RIAS-2, SB-5, TOMAL-2, WRAML-3, XBASS, GARS-3, SAED-3, CHAMP, CTONI-2
        foreach ( [ 'report-cas-2', 'report-cefi', 'report-das-ii', 'report-kabc-ii-nu', 'report-rias-2', 'report-sb-5', 'report-tomal-2', 'report-wraml-3', 'report-xbass', 'report-gars-3', 'report-saed-2', 'report-champ', 'report-ctoni-2' ] as $cogSlug ) {
            $tpl = $templateRepo->findBySlug( $cogSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $cIn    = [
                    'first_name'    => 'Alex',
                    'gender'        => 'male',
                    'full_scale'    => 78,
                    'subtest_score' => 7,
                ];
                foreach ( $scales as $sc ) {
                    $cIn[ $sc['scale_key'] ] = ( 'scaled_score' === $sc['scale_type'] ) ? 7 : 78;
                }
                $out = $dualProc->process( $tpl, [], $scales, $cIn, $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $cogSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $cogSlug . ' has no N/A' );
            }
        }

        // Batch 9 (Clinical Cutoffs): ADI-R, MOD-1, MOD-2, MOD-3, SCQ, Vanderbilt-2
        $cutProc = ArchetypeFactory::create( 'clinical_cutoff' );
        foreach ( [ 'adir', 'report-mod-1', 'report-mod-2', 'report-mod-3', 'report-scq', 'report-vanderbilt-2' ] as $cutSlug ) {
            $tpl = $templateRepo->findBySlug( $cutSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $cutIn  = [
                    'first_name'  => 'Alex',
                    'gender'      => 'male',
                    'total_score' => 18,
                ];
                foreach ( $scales as $sc ) {
                    $cutIn[ $sc['scale_key'] ] = 18;
                }
                $out = $cutProc->process( $tpl, [], $scales, $cutIn, $narrativeRepo );
                CraeAssert::contains( 'Diagnostic Impression:', $out['narrative_html'], $cutSlug . ' evaluates cutoff & builds Diagnostic Impression' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $cutSlug . ' has no N/A' );
            }
        }

        // Batch 10 (Qualitative Matrices & Eligibility): Kennedy Axis V, Dunn-Rankin, Eligibility, EBR, FBA, etc.
        $qualProc = ArchetypeFactory::create( 'qualitative_matrix' );
        foreach ( [ 'eligibility template', 'eligibilityohi', 'eligibilitysld', 'eligibilityspeech2', 'report-afrt', 'report-dunn-rankin', 'report-ebr-behaviour', 'report-fba-tool', 'report-kennedy-axis-v-tool', 'report-progress-monitoring', 'report-social-dev', 'report-strengths-vulnerabilities', 'report-test-observation', 'summary', 'teacherinterview' ] as $qSlug ) {
            $tpl = $templateRepo->findBySlug( $qSlug );
            if ( ! empty( $tpl ) ) {
                $scales = $scaleRepo->getByTemplate( (int) $tpl['id'] );
                $qIn    = [
                    'first_name' => 'Alex',
                    'gender'     => 'male',
                    'scores'     => [ 'psychological' => 75, 'social' => 80 ],
                    'selections' => [ 'criterion_1' => 'met' ],
                ];
                foreach ( $scales as $sc ) {
                    $qIn[ $sc['scale_key'] ] = 3;
                }
                $out = $qualProc->process( $tpl, [], $scales, $qIn, $narrativeRepo );
                CraeAssert::notEmpty( $out['narrative_html'], $qSlug . ' generates non-empty narrative' );
                CraeAssert::true( 0 === preg_match( '/\bN\/A\b/i', $out['narrative_html'] ), $qSlug . ' has no N/A' );
            }
        }
    }
}
