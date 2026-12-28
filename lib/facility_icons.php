<?php
/**
 * Built-in Facilities icons (no admin upload).
 * Stroke icons styled via CSS currentColor.
 */

function facility_icon_html(?string $slug): string
{
    $slug = (string) $slug;
    $icons = facility_icon_map();
    $svg = $icons[$slug] ?? $icons['default'];

    return '<span class="academic-icon" aria-hidden="true">' . $svg . '</span>';
}

function facility_icon_map(): array
{
    $stroke = 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" fill="none"';

    return [
        'emotional-guidance' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="14" r="5"/><path d="M14 40c2-10 5-14 10-14s8 4 10 14"/><path d="M18 28c2 2 4 3 6 3s4-1 6-3"/><path d="M24 22v3"/></svg>
SVG,
        'physics-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M16 12c0 8 12 8 12 16s-12 8-12 16"/><path d="M32 12c0 8-12 8-12 16s12 8 12 16"/><circle cx="24" cy="28" r="3"/><path d="M10 18l4 2M38 18l-4 2M10 38l4-2M38 38l-4-2"/></svg>
SVG,
        'chemistry-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="16" cy="18" r="4"/><circle cx="30" cy="14" r="3"/><circle cx="34" cy="28" r="5"/><path d="M16 22v4M30 17v6M20 20l8-3M22 28l7-2"/></svg>
SVG,
        'biology-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M18 10c8 6 8 22 0 28M30 10c-8 6-8 22 0 28"/><path d="M16 18h16M15 24h18M16 30h16"/><circle cx="24" cy="24" r="2"/></svg>
SVG,
        'computer-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="12" width="32" height="20" rx="2"/><path d="M16 38h16M24 32v6"/><path d="M14 18h8M14 22h12"/></svg>
SVG,
        'mathematics-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="10" width="14" height="14" rx="1"/><circle cx="34" cy="17" r="7"/><path d="M12 36l8-10 8 10z"/></svg>
SVG,
        'language-lab' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M10 14h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-6l-5 5v-5h-5a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z"/><path d="M24 22h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-4v5l-5-5h-5a2 2 0 0 1-2-2"/><path d="M16 18h4M30 28h4"/></svg>
SVG,
        'library' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M10 14h12v24H14a4 4 0 0 1-4-4V14zM26 14h12v20a4 4 0 0 1-4 4h-8V14z"/><path d="M30 20l6 8M28 24h10"/></svg>
SVG,
        'clubs-houses' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="16" cy="18" r="5"/><circle cx="32" cy="18" r="5"/><circle cx="24" cy="30" r="5"/><path d="M20 22l4 4 4-4"/></svg>
SVG,
        'class-academy' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 8l16 8v4H8v-4l16-8z"/><path d="M12 20v16M36 20v16"/><path d="M18 20v10a6 6 0 0 0 12 0V20"/><path d="M8 36h32"/></svg>
SVG,
        'school-radio' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="16" width="32" height="20" rx="3"/><circle cx="18" cy="26" r="5"/><path d="M28 22h8M28 26h8M28 30h5"/><path d="M14 16l8-6"/></svg>
SVG,
        'school-bus' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="14" width="32" height="18" rx="3"/><path d="M8 24h32"/><circle cx="16" cy="34" r="3"/><circle cx="32" cy="34" r="3"/><path d="M14 18h6M24 18h8"/><path d="M40 20v8"/></svg>
SVG,
        'infrastructure' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M12 36V18l12-8 12 8v18"/><path d="M20 36v-10h8v10"/><path d="M8 36h32"/><circle cx="36" cy="14" r="4"/></svg>
SVG,
        'soft-skill' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="16" cy="16" r="4"/><circle cx="32" cy="16" r="4"/><circle cx="24" cy="28" r="4"/><path d="M8 36c1-5 4-8 8-8M32 28c4 0 7 3 8 8"/><path d="M28 10h8v5l-3 2-3-2V10z"/><path d="M31 12.5h2M30.5 14h3"/></svg>
SVG,
        'attendance-committee' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="10" width="28" height="30" rx="2"/><path d="M10 18h28"/><path d="M18 8v6M30 8v6"/><path d="M17 26l3 3 6-7"/><path d="M17 34h14"/></svg>
SVG,
        'sports-corner' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="10" width="28" height="18" rx="2"/><path d="M22 17l8 4-8 4v-8z"/><circle cx="16" cy="38" r="3"/><circle cx="24" cy="38" r="3"/><circle cx="32" cy="38" r="3"/><path d="M18 30h12"/></svg>
SVG,
        'kg-classrooms' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="16" width="32" height="22" rx="2"/><path d="M16 16v-4h16v4"/><circle cx="18" cy="26" r="3"/><circle cx="30" cy="26" r="3"/><path d="M14 34c1-3 3-4 4-4s3 1 4 4M26 34c1-3 3-4 4-4s3 1 4 4"/></svg>
SVG,
        'kg-park' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M10 36h28"/><path d="M16 36V22l8-8 8 8v14"/><circle cx="24" cy="16" r="3"/><path d="M20 28h8"/></svg>
SVG,
        'vegetable-garden' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 38V22"/><path d="M24 26c-8-2-10-8-10-12 6 0 10 4 10 10"/><path d="M24 24c8-2 10-8 10-12-6 0-10 4-10 10"/><path d="M14 38h20"/></svg>
SVG,
        'school-canteen' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M12 20h24l-2 16H14L12 20z"/><path d="M16 20c0-6 4-10 8-10s8 4 8 10"/><path d="M18 28h12"/></svg>
SVG,
        'safety-security' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 8l14 6v10c0 9-6 15-14 18-8-3-14-9-14-18V14l14-6z"/><path d="M18 24l4 4 8-8"/></svg>
SVG,
        'abacus' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="10" width="32" height="28" rx="2"/><path d="M8 19h32"/><path d="M16 10v28M24 10v28M32 10v28"/><circle cx="16" cy="14.5" r="2"/><circle cx="24" cy="14.5" r="2"/><circle cx="32" cy="14.5" r="2"/><circle cx="16" cy="25" r="2"/><circle cx="16" cy="33" r="2"/><circle cx="24" cy="29" r="2"/><circle cx="24" cy="34" r="2"/><circle cx="32" cy="24" r="2"/><circle cx="32" cy="29" r="2"/></svg>
SVG,
        'skating' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="10" r="4"/><path d="M24 14v7"/><path d="M16 22h16"/><path d="M18 22l-2 10h8l2-10"/><path d="M30 22l4 10"/><path d="M12 38h10M28 38h10"/><circle cx="15" cy="38" r="2"/><circle cx="20" cy="38" r="2"/><circle cx="31" cy="38" r="2"/><circle cx="36" cy="38" r="2"/></svg>
SVG,
        'karate' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="11" r="4"/><path d="M24 15v8"/><path d="M16 20l8 3 8-3"/><path d="M18 38l6-15 6 15"/><path d="M14 28h8M26 26l8 4"/></svg>
SVG,
        'robotics' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="16" width="24" height="18" rx="3"/><circle cx="19" cy="24" r="2"/><circle cx="29" cy="24" r="2"/><path d="M20 30h8"/><path d="M24 16V10"/><circle cx="24" cy="8" r="2"/><path d="M12 22H8M40 22h-4M18 34v4M30 34v4"/></svg>
SVG,
        'default' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="12" width="28" height="24" rx="2"/><path d="M16 20h16M16 26h16M16 32h10"/></svg>
SVG,
    ];
}
