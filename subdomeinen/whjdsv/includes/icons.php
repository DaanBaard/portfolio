<?php
// Kleine set inline SVG-iconen (geen externe bibliotheek nodig).
function icon(string $name, int $size = 20): string
{
    $p = [
        'facebook' => '<path fill="currentColor" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.6 23.1 24 18.1 24 12.07z"/>',
        'instagram' => '<path fill="none" stroke="currentColor" stroke-width="2.2" d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5z"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="17.6" cy="6.4" r="1.3" fill="currentColor"/>',
        'heart' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 20.5s-8.5-5.2-8.5-11A4.8 4.8 0 0 1 12 6.6a4.8 4.8 0 0 1 8.5 2.9c0 5.8-8.5 11-8.5 11z"/>',
        'cart' => '<path fill="currentColor" d="M1 2h3.2l3 12.5h11.6L22 6H7.1l-.6-2.5L5.8 1H1zM9 17.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm9 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/>',
        'star' => '<path fill="currentColor" d="M12 2l2.95 6.6 7.05.64-5.35 4.7 1.6 6.96L12 17.3l-6.25 3.6 1.6-6.96L2 9.24l7.05-.64z"/>',
        'star-o' => '<path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" d="M12 3.2l2.6 5.9 6.3.57-4.78 4.2 1.43 6.22L12 16.85l-5.55 3.24 1.43-6.22L3.1 9.67l6.3-.57z"/>',
        'shield' => '<path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 2.5l8 3v6.2c0 4.9-3.4 8.6-8 9.8-4.6-1.2-8-4.9-8-9.8V5.5z"/><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M8.2 12.2l2.6 2.6 5-5"/>',
        'award' => '<circle cx="12" cy="9" r="6.2" fill="none" stroke="currentColor" stroke-width="1.8"/><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M9.3 9.2l1.9 1.9 3.6-3.6M8.2 14l-1.9 7.5 5.7-2.6 5.7 2.6-1.9-7.5"/>',
        'mail' => '<path fill="currentColor" d="M2 5h20v14H2zm2 2v.4l8 5.1 8-5.1V7zm16 2.8l-8 5.1-8-5.1V17h16z"/>',
        'globe' => '<circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path fill="none" stroke="currentColor" stroke-width="1.8" d="M2.5 12h19M12 2.5c2.6 2.8 3.8 6 3.8 9.5s-1.2 6.7-3.8 9.5c-2.6-2.8-3.8-6-3.8-9.5S9.4 5.3 12 2.5z"/>',
        'arrow-up' => '<path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M12 19V5M5.5 11.5L12 5l6.5 6.5"/>',
        'menu' => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M3 6h18M3 12h18M3 18h18"/>',
        'chev-l' => '<path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M15 5l-7 7 7 7"/>',
        'chev-r' => '<path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>',
    ];
    return '<svg class="icon icon-' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($p[$name] ?? '') . '</svg>';
}
