=== ClicReport Assessment & Clinical Narrative Engine ===
Contributors: clicreport
Tags: assessment, psychology, clinical reports, scoring, shortcode
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.1.43
License: Proprietary
License URI: https://clicreport.com

Enterprise psychoeducational assessment scoring, multi-rater clinical narrative generation across 201 templates (5 psychometric archetypes), and Psivey JWT integration for WordPress.

== Description ==

ClicReport Assessment & Clinical Narrative Engine moves psychometric scoring, multi-rater comparisons, and clinical narrative synthesis from client-side scripts into a secure WordPress MySQL + REST API architecture:

* 201 clinical templates & 114+ psychometric scales seeded transactionally into `{$wpdb->prefix}crae_*` tables.
* 5 Psychometric Archetypes (`t_score`, `dual_standard_scaled`, `clinical_cutoff`, `static_reference`, `qualitative_matrix`).
* Non-PII HIPAA/FERPA audit logging (no examinee names, DOBs, scores, or raw IPs stored in audit logs).
* Strict security layer: WordPress capability mapping (`read` / `manage_options`), `X-WP-Nonce` CSRF verification, `wp_kses()` output sanitization, sliding-window rate limiting, strict CORS, and HS256 JWT issuance/revocation for Psivey APIs.
* Drop-in shortcodes (`[clicreport_template]` and `[clicreport_sandbox]`) and universal JS client (`window.ClicReportAPI`).

== Installation ==

1. Upload the `clicreport-assessment-engine` folder to `/wp-content/plugins/clicreport-assessment-engine/` or upload the plugin `.zip` via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin via **Plugins -> Installed Plugins**.
3. Ensure **Settings -> Permalinks** uses a non-plain permalink structure (e.g., **Post name**) so `/wp-json/clicreport/v1/*` routes resolve.
4. Visit **ClicReport -> Dashboard** in WordPress Admin to confirm `201 / 201` templates are active, and configure **ClicReport -> Settings**.

== Shortcodes ==

* `[clicreport_template slug="report-basc-3-social-emotional"]` — Embeds a specific clinical assessment form and report generator.
* `[clicreport_sandbox]` — Embeds an interactive template picker across active clinical assessments.
* `[clicreport_demo]` — Interactive live plugin + code demo showing all 5 archetypes, live JS snippets, and request/response JSON.

== Changelog ==

= 1.1.43 - 2026-12-04 =
* added   border-top: 2.6px solid #6e767a !important;


= 1.1.42 - 2026-12-04 =
* removed !important tag from some classes


= 1.1.41 - 2026-12-04 =
* Plugin updates


= 1.1.40 - 2026-12-04 =
* Minor changes on archetypes


= 1.1.39 - 2026-12-04 =
* Plugin Changes for mismatch narrative generation of wisc-v-ancillary


= 1.1.38 - 2026-12-04 =
* CSS update


= 1.1.37 - 2026-12-04 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.36 - 2026-12-04 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.35 - 2026-12-04 =
* New CSS file added for template wisc-v-anxilary


= 1.1.34 - 2026-12-04 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.33 - 2026-12-04 =
* Bell Curve Design updated


= 1.1.32 - 2026-12-04 =
* ClickRepor's font updated and improve the bell curve design


= 1.1.31 - 2026-12-04 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.30 - 2026-12-04 =
* ClickReport's section font-family updated


= 1.1.29 - 2026-12-04 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.28 - 2026-12-04 =
* Update report-dunn-rankin.css styles


= 1.1.27 - 2026-12-03 =
* Redesign work of wicv-v and wisc-v-first-seven


= 1.1.26 - 2026-12-03 =
* copy button fixed


= 1.1.25 - 2026-12-03 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.24 - 2026-12-03 =
* fixing copy buttons


= 1.1.23 - 2026-12-03 =
* back to old version - GCSS


= 1.1.22 - 2026-12-03 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.21 - 2026-12-03 =
* added media query for copy buttons replacment


= 1.1.20 - 2026-12-03 =
* Copy bell curve design updated


= 1.1.19 - 2026-12-03 =
* New Bell desgin added


= 1.1.18 - 2026-12-03 =
* Bell Curve Redesignin added to global css


= 1.1.17 - 2026-12-03 =
* Bell Curve Redesignin added to global css


= 1.1.16 - 2026-12-03 =
* Design Chnages on wisc-v-report


= 1.1.15 - 2026-12-03 =
* The reverted style and do the style for copy btns stay aligned


= 1.1.14 - 2026-12-03 =
* Custom CSS file added for wisc-v-first-seven template


= 1.1.13 - 2026-12-03 =
* Merge branch 'main' of https://github.com/AmriShanab/clicreport-assessment-engine-wp


= 1.1.12 - 2026-12-03 =
* GCSS UPDATED - Score Table, Copy Buttons, All Device Responsive Media Query..


= 1.1.11 - 2026-12-03 =
* DualStandardProcessro has been updated due to the differences found on narratives of first-seven- template on WISC-V


= 1.1.10 - 2026-12-03 =
* Re-Evaluated the all templates again restructed the plugin here


= 1.1.9 - 2026-12-03 =
* Backend updated for report-wisc-v-first-seven template


= 1.1.8 - 2026-12-03 =
* Backend updated for report-wisc-v-first-seven template


= 1.1.7 - 2026-12-03 =
* New copy performance summary image and copy narrative images has been added


= 1.1.6 - 2026-12-03 =
* differences of narrative of wisc-v has been fixed


= 1.1.5 - 2026-12-03 =
* differences of narrative of wisc-v has been fixed


= 1.1.4 - 2026-12-03 =
* new copy images


= 1.1.3 - 2026-12-03 =
* fix(ci): pass --no-perms to lftp mirror for WP Engine SFTP


= 1.1.2 - 2026-12-03 =
* fix(ci): remove redundant mkdir -p on chrooted WP Engine SFTP


= 1.1.1 - 2026-12-03 =
* feat(ci): add automated WP Engine SFTP deployment and GitHub release updates


= 1.0.0 =
* Full WordPress MySQL `$wpdb` schema (`8` tables) and idempotent 201-template catalog seeding.
* Modular 5-Archetype scoring and `wp_kses()`-hardened narrative engine.
* REST API (`clicreport/v1` and `psivey/v1`), WordPress Admin UI, Shortcodes, and legacy bridge.

