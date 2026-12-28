<?php
/**
 * Built-in Academics icons (no admin upload).
 * Stroke icons styled via CSS currentColor.
 */

function academic_icon_html(?string $slug): string
{
    $slug = (string) $slug;
    $icons = academic_icon_map();
    $svg = $icons[$slug] ?? $icons['default'];

    return '<span class="academic-icon" aria-hidden="true">' . $svg . '</span>';
}

function academic_icon_map(): array
{
    $stroke = 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" fill="none"';

    return [
        'new-admission' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M14 8h16l6 6v26H14V8z"/><path d="M30 8v6h6"/><path d="M20 22h12M20 28h12M20 34h8"/><circle cx="34" cy="34" r="7"/><path d="M34 31v6M31 34h6"/></svg>
SVG,
        'academic-calendar' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="9" y="12" width="30" height="28" rx="3"/><path d="M9 20h30M17 8v8M31 8v8"/><path d="M18 28l4 4 8-9"/></svg>
SVG,
        'annual-pedagogical-plan' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M14 8h14l8 8v24H14V8z"/><path d="M28 8v8h8"/><circle cx="24" cy="30" r="8"/><path d="M24 22v8l5 3"/></svg>
SVG,
        'curriculum' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="18" cy="14" r="5"/><path d="M10 34c1.5-6 5-9 8-9s6.5 3 8 9"/><rect x="28" y="12" width="12" height="16" rx="1"/><path d="M30 16h8M30 20h8M30 24h5"/></svg>
SVG,
        'book-prescribed' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M10 14c6 0 8-2 14-2s8 2 14 2v22c-6 0-8-2-14-2s-8 2-14 2V14z"/><path d="M24 12v22"/><circle cx="24" cy="8" r="3"/><path d="M24 5V3"/></svg>
SVG,
        'extra-curricular-activities' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="24" cy="10" r="4"/><path d="M24 14v8M18 40l6-18 6 18M14 24h20"/><circle cx="36" cy="34" r="6"/></svg>
SVG,
        'self-affidavit' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M14 8h16l6 6v26H14V8z"/><path d="M30 8v6h6"/><path d="M19 24h4v10h-4zM25 28h4v6h-4zM31 22h4v12h-4z"/><circle cx="36" cy="36" r="6"/><path d="M34 36l1.5 1.5 3-3"/></svg>
SVG,
        'tc-sample' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="8" width="24" height="32" rx="2"/><path d="M18 16h12M18 22h12M18 28h8M18 34h10"/></svg>
SVG,
        'general-rules' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="8" width="24" height="32" rx="2"/><path d="M18 16h4M26 16h6M18 24h4M26 24h6M18 32h4M26 32h6"/><path d="M18 16l1.5 1.5L22 15M18 24l1.5 1.5L22 23"/></svg>
SVG,
        'library-rules' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><path d="M10 14h12v24H14a4 4 0 0 1-4-4V14zM26 14h12v20a4 4 0 0 1-4 4h-8V14z"/><path d="M32 20l4 10M30 26h8"/></svg>
SVG,
        'parental-co-operation' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="17" cy="16" r="5"/><circle cx="31" cy="16" r="5"/><path d="M8 36c1-7 5-10 9-10s8 3 9 10M22 36c1-7 5-10 9-10s8 3 9 10"/></svg>
SVG,
        'removal-from-the-rolls' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><circle cx="20" cy="16" r="6"/><path d="M8 38c1.5-8 6-12 12-12s10.5 4 12 12"/><circle cx="34" cy="30" r="8"/><path d="M31 27l6 6M37 27l-6 6"/></svg>
SVG,
        'homework-balancing' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="8" width="24" height="32" rx="2"/><path d="M18 16h4M26 16h6M18 24h4M26 24h6M18 32h12"/><path d="M18 16l1.5 1.5L22 15"/><path d="M18 24l6 0"/></svg>
SVG,
        'default' => <<<SVG
<svg viewBox="0 0 48 48" {$stroke}><rect x="12" y="8" width="24" height="32" rx="2"/><path d="M18 18h12M18 24h12M18 30h8"/></svg>
SVG,
    ];
}
