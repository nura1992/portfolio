<?php
/**
 * Inline SVG icon library (stroke icons, 24x24, currentColor).
 *
 * Usage: icon('github', 'icon icon-sm')
 * Icons avoid external font requests so the site works offline and on
 * air-gapped intranet deployments.
 *
 * @package NuraPortfolio
 */

declare(strict_types=1);

if (!function_exists('icon_paths')) {
    /** @return array<string, string> */
    function icon_paths(): array
    {
        static $icons = null;
        if ($icons !== null) {
            return $icons;
        }
        $stroke = 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';
        $icons = [
            'layers'      => '<path ' . $stroke . ' d="M12 3 2.5 8 12 13l9.5-5L12 3Z"/><path ' . $stroke . ' d="m3.5 12.5 8.5 4.5 8.5-4.5"/><path ' . $stroke . ' d="m3.5 17 8.5 4.5 8.5-4.5"/>',
            'shield'      => '<path ' . $stroke . ' d="M12 3 4.5 6v5.5c0 4.6 3.1 8.3 7.5 9.5 4.4-1.2 7.5-4.9 7.5-9.5V6L12 3Z"/><path ' . $stroke . ' d="m9 12 2 2 4-4"/>',
            'trend'       => '<path ' . $stroke . ' d="M3 17.5 9 11l4 4 7.5-8"/><path ' . $stroke . ' d="M15 7h5.5v5.5"/>',
            'search'      => '<circle ' . $stroke . ' cx="11" cy="11" r="7"/><path ' . $stroke . ' d="m20 20-3.5-3.5"/>',
            'blueprint'   => '<path ' . $stroke . ' d="M4 20V5a1 1 0 0 1 1-1h9l6 6v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1Z"/><path ' . $stroke . ' d="M14 4v6h6"/><path ' . $stroke . ' d="M8 13h8M8 17h5"/>',
            'code'        => '<path ' . $stroke . ' d="m8 8-5 4 5 4"/><path ' . $stroke . ' d="m16 8 5 4-5 4"/><path ' . $stroke . ' d="m13 5-2 14"/>',
            'rocket'      => '<path ' . $stroke . ' d="M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2"/><path ' . $stroke . ' d="M9 15 4.5 10.5C6 8 8 6 11 4.5c4.5-2 8.5-1.5 8.5-1.5S20 7 18 11.5C16.5 14.5 14.5 16.5 12 18L7.5 13.5"/><circle ' . $stroke . ' cx="15" cy="9" r="1.6"/>',
            'database'    => '<ellipse ' . $stroke . ' cx="12" cy="6" rx="7.5" ry="3"/><path ' . $stroke . ' d="M4.5 6v12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3V6"/><path ' . $stroke . ' d="M4.5 12c0 1.7 3.4 3 7.5 3s7.5-1.3 7.5-3"/>',
            'server'      => '<rect ' . $stroke . ' x="3.5" y="4" width="17" height="6.5" rx="1.5"/><rect ' . $stroke . ' x="3.5" y="13.5" width="17" height="6.5" rx="1.5"/><path ' . $stroke . ' d="M7 7.2h.01M7 16.7h.01"/>',
            'monitor'     => '<rect ' . $stroke . ' x="3" y="4" width="18" height="12.5" rx="2"/><path ' . $stroke . ' d="M8.5 21h7M12 16.5V21"/>',
            'plug'        => '<path ' . $stroke . ' d="M9 3v5M15 3v5"/><path ' . $stroke . ' d="M6 8h12v3.5a6 6 0 0 1-12 0V8Z"/><path ' . $stroke . ' d="M12 17.5V21"/>',
            'compass'     => '<circle ' . $stroke . ' cx="12" cy="12" r="9"/><path ' . $stroke . ' d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>',
            'globe'       => '<circle ' . $stroke . ' cx="12" cy="12" r="9"/><path ' . $stroke . ' d="M3 12h18"/><path ' . $stroke . ' d="M12 3c2.5 2.5 3.8 5.6 3.8 9S14.5 18.5 12 21c-2.5-2.5-3.8-5.6-3.8-9S9.5 5.5 12 3Z"/>',
            'clock'       => '<circle ' . $stroke . ' cx="12" cy="12" r="9"/><path ' . $stroke . ' d="M12 7v5l3.5 2"/>',
            'landmark'    => '<path ' . $stroke . ' d="M3 9.5 12 4l9 5.5"/><path ' . $stroke . ' d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path ' . $stroke . ' d="M3 21h18M2.5 18.5h19"/>',
            'graduation'  => '<path ' . $stroke . ' d="m2.5 8.5 9.5-5 9.5 5-9.5 5-9.5-5Z"/><path ' . $stroke . ' d="M6.5 10.5v5c0 1.7 2.5 3 5.5 3s5.5-1.3 5.5-3v-5"/><path ' . $stroke . ' d="M21.5 8.5v6"/>',
            'credit-card' => '<rect ' . $stroke . ' x="3" y="5" width="18" height="14" rx="2.5"/><path ' . $stroke . ' d="M3 10h18M7 15h4"/>',
            'shopping-bag'=> '<path ' . $stroke . ' d="M5.5 8h13l-1 12.5h-11L5.5 8Z"/><path ' . $stroke . ' d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10"/>',
            'truck'       => '<path ' . $stroke . ' d="M3 7h11v9H3z"/><path ' . $stroke . ' d="M14 10h4l3 3v3h-7z"/><circle ' . $stroke . ' cx="7" cy="18" r="1.8"/><circle ' . $stroke . ' cx="17.5" cy="18" r="1.8"/>',
            'mail'        => '<rect ' . $stroke . ' x="3" y="5" width="18" height="14" rx="2"/><path ' . $stroke . ' d="m4 7 8 6 8-6"/>',
            'phone'       => '<path ' . $stroke . ' d="M6 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6.5 6.5l1.5-2 4 1.5v3a2.5 2.5 0 0 1-2.8 2.5C10.2 20 4 13.8 3.5 6.3A2.5 2.5 0 0 1 6 3.5Z"/>',
            'map-pin'     => '<path ' . $stroke . ' d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle ' . $stroke . ' cx="12" cy="10" r="2.6"/>',
            'linkedin'    => '<path fill="currentColor" d="M6.94 8.5H4.06V20h2.88V8.5ZM5.5 3.9a1.67 1.67 0 1 0 0 3.34 1.67 1.67 0 0 0 0-3.34ZM20 13.6c0-3.2-1.7-4.7-4-4.7a3.45 3.45 0 0 0-3.1 1.7V8.5H10V20h2.9v-6.1c0-1.6.7-2.5 2-2.5s1.9.9 1.9 2.5V20H20v-6.4Z"/>',
            'github'      => '<path fill="currentColor" d="M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.22.68-.48v-1.7c-2.78.6-3.37-1.34-3.37-1.34-.45-1.16-1.11-1.47-1.11-1.47-.9-.62.07-.6.07-.6 1 .07 1.53 1.03 1.53 1.03.9 1.53 2.34 1.09 2.91.83.09-.65.35-1.09.63-1.34-2.22-.25-4.56-1.11-4.56-4.94 0-1.09.39-1.98 1.03-2.68-.1-.25-.45-1.27.1-2.65 0 0 .84-.27 2.75 1.02a9.5 9.5 0 0 1 5 0c1.91-1.29 2.75-1.02 2.75-1.02.55 1.38.2 2.4.1 2.65.64.7 1.03 1.59 1.03 2.68 0 3.84-2.34 4.69-4.57 4.94.36.31.68.92.68 1.85v2.74c0 .27.18.58.69.48A10 10 0 0 0 12 2Z"/>',
            'x'           => '<path fill="currentColor" d="M17.5 3h3.2l-7 8 8.2 10h-6.4l-5-6.2L4.6 21H1.4l7.5-8.6L1.2 3h6.6l4.5 5.7L17.5 3Zm-1.1 16.1h1.8L6.6 4.8H4.7l11.7 14.3Z"/>',
            'arrow-right' => '<path ' . $stroke . ' d="M4 12h16"/><path ' . $stroke . ' d="m14 6 6 6-6 6"/>',
            'arrow-up-right' => '<path ' . $stroke . ' d="M7 17 17 7"/><path ' . $stroke . ' d="M8 7h9v9"/>',
            'chevron-down' => '<path ' . $stroke . ' d="m6 9 6 6 6-6"/>',
            'chevron-right' => '<path ' . $stroke . ' d="m9 6 6 6-6 6"/>',
            'download'    => '<path ' . $stroke . ' d="M12 3v12"/><path ' . $stroke . ' d="m7 10 5 5 5-5"/><path ' . $stroke . ' d="M4 20h16"/>',
            'external'    => '<path ' . $stroke . ' d="M14 4h6v6"/><path ' . $stroke . ' d="M20 4 10 14"/><path ' . $stroke . ' d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
            'check'       => '<path ' . $stroke . ' d="m4.5 12.5 5 5 10-11"/>',
            'star'        => '<path fill="currentColor" d="m12 3 2.7 5.9 6.3.6-4.8 4.3 1.4 6.2L12 16.8 6.4 20l1.4-6.2L3 9.5l6.3-.6L12 3Z"/>',
            'quote'       => '<path fill="currentColor" d="M9 6c-3 1.2-4.8 3.9-4.8 7.6V18h5.4v-5H6.3c0-2.1.9-3.6 2.7-4.5V6Zm10 0c-3 1.2-4.8 3.9-4.8 7.6V18h5.4v-5h-3.3c0-2.1.9-3.6 2.7-4.5V6Z"/>',
            'plus'        => '<path ' . $stroke . ' d="M12 5v14M5 12h14"/>',
            'calendar'    => '<rect ' . $stroke . ' x="3.5" y="5" width="17" height="15.5" rx="2"/><path ' . $stroke . ' d="M8 3v4M16 3v4M3.5 10h17"/>',
            'award'       => '<circle ' . $stroke . ' cx="12" cy="9" r="5.5"/><path ' . $stroke . ' d="m8.5 14-1.5 7 5-3 5 3-1.5-7"/>',
            'briefcase'   => '<rect ' . $stroke . ' x="3" y="7.5" width="18" height="12.5" rx="2"/><path ' . $stroke . ' d="M9 7.5V5.8A1.8 1.8 0 0 1 10.8 4h2.4A1.8 1.8 0 0 1 15 5.8v1.7M3 12.5h18"/>',
            'users'       => '<circle ' . $stroke . ' cx="9" cy="8" r="3.5"/><path ' . $stroke . ' d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path ' . $stroke . ' d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.1.7 3.5 2.5 3.5 5.7"/>',
            'settings'    => '<circle ' . $stroke . ' cx="12" cy="12" r="3"/><path ' . $stroke . ' d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
            'dashboard'   => '<rect ' . $stroke . ' x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect ' . $stroke . ' x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect ' . $stroke . ' x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect ' . $stroke . ' x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
            'file-text'   => '<path ' . $stroke . ' d="M6 3.5h8l4.5 4.5v12a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-15a1 1 0 0 1 1-1Z"/><path ' . $stroke . ' d="M14 3.5V8h4.5M8.5 12.5h7M8.5 16.5h5"/>',
            'image'       => '<rect ' . $stroke . ' x="3.5" y="4.5" width="17" height="15" rx="2"/><circle ' . $stroke . ' cx="8.8" cy="9.5" r="1.6"/><path ' . $stroke . ' d="m3.8 17 5-5 4 4 2.2-2.2 5 5"/>',
            'grid'        => '<rect ' . $stroke . ' x="3.5" y="3.5" width="17" height="17" rx="2"/><path ' . $stroke . ' d="M3.5 9.5h17M3.5 15h17M9.5 3.5v17M15 3.5v17"/>',
            'menu'        => '<path ' . $stroke . ' d="M4 7h16M4 12h16M4 17h16"/>',
            'close'       => '<path ' . $stroke . ' d="m6 6 12 12M18 6 6 18"/>',
            'logout'      => '<path ' . $stroke . ' d="M9 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H9"/><path ' . $stroke . ' d="M15 8l4 4-4 4M19 12H9"/>',
            'edit'        => '<path ' . $stroke . ' d="M4 20h4L20 8l-4-4L4 16v4Z"/><path ' . $stroke . ' d="m14 6 4 4"/>',
            'trash'       => '<path ' . $stroke . ' d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13"/>',
            'upload'      => '<path ' . $stroke . ' d="M12 20V8"/><path ' . $stroke . ' d="m7 13 5-5 5 5"/><path ' . $stroke . ' d="M4 4h16"/>',
            'eye'         => '<path ' . $stroke . ' d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle ' . $stroke . ' cx="12" cy="12" r="3"/>',
            'send'        => '<path ' . $stroke . ' d="m21 3-9.5 9.5"/><path ' . $stroke . ' d="m21 3-6.5 18-3.5-8.5L2.5 9 21 3Z"/>',
            'lock'        => '<rect ' . $stroke . ' x="4.5" y="10.5" width="15" height="10" rx="2"/><path ' . $stroke . ' d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
            'activity'    => '<path ' . $stroke . ' d="M3 12h4l2.5-7 4 14L16 12h5"/>',
            'backup'      => '<path ' . $stroke . ' d="M4 7.5C4 5.6 7.6 4 12 4s8 1.6 8 3.5S16.4 11 12 11 4 9.4 4 7.5Z"/><path ' . $stroke . ' d="M4 7.5v9C4 18.4 7.6 20 12 20s8-1.6 8-3.5v-9"/><path ' . $stroke . ' d="M4 12c0 1.9 3.6 3.5 8 3.5s8-1.6 8-3.5"/>',
            'message'     => '<path ' . $stroke . ' d="M21 12a8 8 0 0 1-8 8H4l2-3.5A8 8 0 1 1 21 12Z"/>',
            'quote-lines' => '<path ' . $stroke . ' d="M8 7H4.5A2.5 2.5 0 0 0 2 9.5v3A2.5 2.5 0 0 0 4.5 15H7v3l3-4V7H8ZM20 7h-3.5A2.5 2.5 0 0 0 14 9.5v3a2.5 2.5 0 0 0 2.5 2.5H19v3l3-4V7h-2Z"/>',
            'sparkles'    => '<path ' . $stroke . ' d="M12 3.5 13.8 8 18 9.5 13.8 11 12 15.5 10.2 11 6 9.5 10.2 8 12 3.5Z"/><path ' . $stroke . ' d="M18.5 15 19.3 17 21 17.6 19.3 18.2 18.5 20.2 17.7 18.2 16 17.6 17.7 17 18.5 15Z"/>',
            'filter'      => '<path ' . $stroke . ' d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
            'refresh'     => '<path ' . $stroke . ' d="M20 11a8 8 0 0 0-14.9-3.5L3 10"/><path ' . $stroke . ' d="M3 5v5h5"/><path ' . $stroke . ' d="M4 13a8 8 0 0 0 14.9 3.5L21 14"/><path ' . $stroke . ' d="M21 19v-5h-5"/>',
            'home'        => '<path ' . $stroke . ' d="m3 10.5 9-7 9 7V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1v-9.5Z"/>',
            'help'        => '<circle ' . $stroke . ' cx="12" cy="12" r="9"/><path ' . $stroke . ' d="M9.2 9a2.9 2.9 0 1 1 3.9 2.7c-.7.3-1.1 1-1.1 1.8v.5"/><path ' . $stroke . ' d="M12 17.2h.01"/>',
            'zoom'        => '<circle ' . $stroke . ' cx="11" cy="11" r="7"/><path ' . $stroke . ' d="m20 20-3.5-3.5M8.5 11h5M11 8.5v5"/>',
            'building'    => '<rect ' . $stroke . ' x="4" y="3.5" width="16" height="17" rx="1.5"/><path ' . $stroke . ' d="M8.5 7.5h1M14.5 7.5h1M8.5 11.5h1M14.5 11.5h1M8.5 15.5h1M14.5 15.5h1M10 20.5v-3h4v3"/>',
            'plus-circle' => '<circle ' . $stroke . ' cx="12" cy="12" r="9"/><path ' . $stroke . ' d="M12 8v8M8 12h8"/>',
            'copy'        => '<rect ' . $stroke . ' x="8.5" y="8.5" width="12" height="12" rx="1.5"/><path ' . $stroke . ' d="M15.5 8.5v-3a1.5 1.5 0 0 0-1.5-1.5H5A1.5 1.5 0 0 0 3.5 5.5V15A1.5 1.5 0 0 0 5 16.5h3.5"/>',
            'arrow-up'    => '<path ' . $stroke . ' d="M12 20V4"/><path ' . $stroke . ' d="m5 11 7-7 7 7"/>',
            'arrow-down'  => '<path ' . $stroke . ' d="M12 4v16"/><path ' . $stroke . ' d="m19 13-7 7-7-7"/>',
            'book'        => '<path ' . $stroke . ' d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15.5H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path ' . $stroke . ' d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>',
            'sun'         => '<circle ' . $stroke . ' cx="12" cy="12" r="4"/><path ' . $stroke . ' d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
            'moon'        => '<path ' . $stroke . ' d="M20 13.5A8 8 0 1 1 10.5 4a6.5 6.5 0 0 0 9.5 9.5Z"/>',
            'layout'      => '<rect ' . $stroke . ' x="3.5" y="3.5" width="17" height="17" rx="2"/><path ' . $stroke . ' d="M3.5 9h17M9 21V9"/>',
            'user'        => '<circle ' . $stroke . ' cx="12" cy="8" r="3.6"/><path ' . $stroke . ' d="M4.5 20.5c.6-3.6 3.8-5.6 7.5-5.6s6.9 2 7.5 5.6"/>',
            'zap'         => '<path ' . $stroke . ' d="M13 2.5 4.5 13.5H11L10 21.5l8.5-11H12l1-8Z"/>',
            'folder'      => '<path ' . $stroke . ' d="M3.5 6.5A1.5 1.5 0 0 1 5 5h4l2 2.5h8A1.5 1.5 0 0 1 20.5 9v9a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 18V6.5Z"/>',
            'inbox'       => '<path ' . $stroke . ' d="M3.5 13.5 6 5h12l2.5 8.5V19a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19v-5.5Z"/><path ' . $stroke . ' d="M3.5 13.5H8l1 2.5h6l1-2.5h4.5"/>',
            'align-left'  => '<path ' . $stroke . ' d="M4 6h16M4 10h10M4 14h16M4 18h8"/>',
            'split'       => '<rect ' . $stroke . ' x="3.5" y="4.5" width="17" height="15" rx="2"/><path ' . $stroke . ' d="M12 4.5v15"/>',
            'palette'     => '<path ' . $stroke . ' d="M12 3a9 9 0 1 0 0 18c1.4 0 2-.9 2-1.8 0-.6-.3-1-.6-1.4-.3-.4-.6-.8-.6-1.3 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4C21 6.2 17 3 12 3Z"/><circle ' . $stroke . ' cx="7.5" cy="11.5" r="1"/><circle ' . $stroke . ' cx="10" cy="7.5" r="1"/><circle ' . $stroke . ' cx="15" cy="7.5" r="1"/>',
            'history'     => '<path ' . $stroke . ' d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1L3.5 8.5"/><path ' . $stroke . ' d="M3.5 4v4.5H8"/><path ' . $stroke . ' d="M12 8v4.5l3 1.8"/>',
        ];
        return $icons;
    }
}

if (!function_exists('icon')) {
    function icon(string $name, string $class = 'icon', string $extra = ''): string
    {
        $icons = icon_paths();
        $svg = $icons[$name] ?? $icons['sparkles'];
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"' . ($extra !== '' ? ' ' . $extra : '') . '>' . $svg . '</svg>';
    }
}
