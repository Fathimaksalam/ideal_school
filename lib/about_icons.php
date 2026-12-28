<?php
/**
 * Built-in About / Ideal Family icons (no admin upload).
 */

function about_icon_html(?string $slug): string
{
    $slug = (string) $slug;
    $icons = about_icon_map();
    $svg = $icons[$slug] ?? $icons['default'];

    return '<span class="academic-icon" aria-hidden="true">' . $svg . '</span>';
}

function about_icon_map(): array
{
    $stroke = 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" fill="none"';

    return [
        'ideal-school' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 8l16 8v4H8v-4l16-8z"/><path d="M12 20v14M20 20v14M28 20v14M36 20v14"/><path d="M8 34h32"/><path d="M24 8v4"/></svg>
SVG,
        'iems-family' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="16" cy="14" r="4"/><circle cx="32" cy="14" r="4"/><circle cx="24" cy="12" r="4"/><path d="M6 36c1-6 4-9 10-9s9 3 10 9M22 36c1-6 4-9 10-9s9 3 10 9"/></svg>
SVG,
        'inspiration' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 8l3.2 8.2H36l-6.8 5.2 2.6 8.4L24 25.2 16.2 29.8l2.6-8.4L12 16.2h8.8L24 8z"/><path d="M14 36h20"/><path d="M18 40h12"/></svg>
SVG,
        'manager' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="15" r="6"/><path d="M10 38c2-8 6-12 14-12s12 4 14 12"/><path d="M8 12h6M34 12h6M11 12v6M37 12v6"/></svg>
SVG,
        'principal' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="16" r="6"/><path d="M10 38c2-9 7-13 14-13s12 4 14 13"/><path d="M20 10l4-4 4 4"/></svg>
SVG,
        'finance-administrator' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="14" width="28" height="20" rx="2"/><path d="M16 22h16M16 28h10"/><circle cx="34" cy="30" r="6"/><path d="M34 27v6M31 30h6"/></svg>
SVG,
        'teaching-staff' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="18" cy="14" r="5"/><path d="M8 36c1.5-6 5-9 10-9s8.5 3 10 9"/><rect x="28" y="12" width="12" height="16" rx="1"/><path d="M30 16h8M30 20h8M30 24h5"/></svg>
SVG,
        'event-management-committee' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="8" y="12" width="22" height="18" rx="2"/><path d="M14 32v6M24 32v6M12 38h16"/><circle cx="36" cy="22" r="7"/><path d="M33 22h6M36 19v6"/></svg>
SVG,
        'vice-principal' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="16" r="6"/><path d="M10 38c2-9 7-13 14-13s12 4 14 13"/><path d="M34 18h8M38 14v8"/></svg>
SVG,
        'vision-mission' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="24" r="8"/><path d="M8 24c4-8 10-12 16-12s12 4 16 12c-4 8-10 12-16 12s-12-4-16-12z"/><circle cx="24" cy="24" r="3"/></svg>
SVG,
        'non-teaching-staff' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="16" cy="16" r="5"/><circle cx="32" cy="16" r="5"/><path d="M6 36c1-7 5-10 10-10s9 3 10 10M22 36c1-7 5-10 10-10s9 3 10 10"/></svg>
SVG,
        'our-motto' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 6l4 8h9l-7 6 3 9-9-5-9 5 3-9-7-6h9l4-8z"/></svg>
SVG,
        'school-parliament' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M8 20h32v4H8z"/><path d="M12 24v12M20 24v12M28 24v12M36 24v12"/><path d="M8 36h32"/><path d="M24 10l14 10H10l14-10z"/></svg>
SVG,
        'student-supporting-cell' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 38s-12-7-12-16a8 8 0 0 1 14-5 8 8 0 0 1 14 5c0 9-12 16-12 16z"/></svg>
SVG,
        'student-strength' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="10" width="28" height="28" rx="3"/><circle cx="24" cy="20" r="5"/><path d="M16 34c1.5-5 4.5-7 8-7s6.5 2 8 7"/><path d="M32 14l3 3 5-6"/></svg>
SVG,
        'dress-code' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M16 14l8-6 8 6 6 4-4 4-4-2v18H18V20l-4 2-4-4 6-4z"/></svg>
SVG,
        'affiliation-status' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M14 8h16l6 6v26H14V8z"/><path d="M30 8v6h6"/><path d="M20 24h10M20 30h8"/><circle cx="34" cy="34" r="7"/><path d="M31 34l2 2 4-4"/></svg>
SVG,
        'self-affidavit-about' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M14 8h16l6 6v26H14V8z"/><path d="M30 8v6h6"/><path d="M19 24h4v10h-4zM25 28h4v6h-4zM31 22h4v12h-4z"/></svg>
SVG,
        'school-timings' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="24" r="14"/><path d="M24 14v10l7 4"/></svg>
SVG,
        'events' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="10" y="14" width="22" height="16" rx="2"/><path d="M16 30v6M26 30v6M14 36h14"/><circle cx="36" cy="20" r="6"/><path d="M36 17v3l2 2"/></svg>
SVG,
        'moral-education' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M24 38s-12-7-12-16a8 8 0 0 1 14-5 8 8 0 0 1 14 5c0 9-12 16-12 16z"/><path d="M24 16v10M19 21h10"/></svg>
SVG,
        'default' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="8" width="24" height="32" rx="2"/><path d="M18 18h12M18 24h12M18 30h8"/></svg>
SVG,
    ];
}
