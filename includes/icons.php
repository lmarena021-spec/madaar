<?php
/**
 * موتور آیکون مَدار — PURE-ICON v6.0
 * ---------------------------------------------------------------
 * آیکون‌های برداری درون‌خطی، دو‌رنگ (duotone)، بدون فیلتر و بدون بک‌گراند.
 *
 *   icon('calendar', 22)                  → رنگ از currentColor
 *   icon('fire', 18, '', 'gold')          → تن طلایی
 *   icon('check', 20, 'me-2', 'sage')     → کلاس + تن سبز
 *
 * تن‌ها (tone): gold · sage · success · danger · warn · info · muted · blue · violet
 * اگر tone خالی باشد رنگ از CSS والد (currentColor) می‌آید.
 *
 * اصول:
 *   • viewBox در سیستم ۲۴×۲۴ — همهٔ گلیف‌ها روی شبکهٔ ریاضی
 *   • شکل «پر» لایهٔ کم‌رنگ پشت (opacity .22) — عمق بدون شلوغی
 *   • خط اصلی stroke 1.8، سر و گوشهٔ round
 *   • بدون <filter>، بدون سایه، بدون بک‌گراند
 */
declare(strict_types=1);

if (!function_exists('icon_tones')) {
    /** پالت تن‌ها — هم‌خوان با tokens.css */
    function icon_tones(): array
    {
        return [
            'gold'    => '#cbac80',
            'sage'    => '#8aa791',
            'success' => '#5fae7b',
            'danger'  => '#d97474',
            'warn'    => '#d9b25f',
            'info'    => '#6f9bc0',
            'muted'   => '#7f8d86',
            'blue'    => '#6f9bc0',
            'violet'  => '#9b8ac4',
            'rose'    => '#c98a9b',
            'teal'    => '#6bb5ac',
            'lime'    => '#9dbd6b',

/* ═══════════════ نصب و برند ═══════════════ */
'x' => [
  'fill'   => null,
  'stroke' => '<path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
],
'wifi-off' => [
  'fill'   => null,
  'stroke' => '<path d="M2.6 8.4a15 15 0 0 1 4.2-2.5"/><path d="M11.6 5.8a15 15 0 0 1 10 2.6"/><path d="M6.2 12a10 10 0 0 1 2.8-1.5"/><path d="M15.4 10.6a10 10 0 0 1 2.6 1.4"/><path d="M9.4 15.4a5 5 0 0 1 5.4 0"/><circle cx="12" cy="19" r="1.3" fill="currentColor" stroke="none"/><path d="M3 3l18 18"/>',
],
'pwa' => [
  'fill'   => '<path d="M3.4 6.2A2.6 2.6 0 0 1 6 3.6h12a2.6 2.6 0 0 1 2.6 2.6v8.4a2.6 2.6 0 0 1-2.6 2.6H6a2.6 2.6 0 0 1-2.6-2.6z"/>',
  'stroke' => '<rect x="3.4" y="3.6" width="17.2" height="13.6" rx="2.6"/><path d="M8.6 20.4h6.8M12 17.2v3.2"/><path d="M7.8 12.2V9M12 12.2V7.6M16.2 12.2V9"/>',
],
        ];
    }
}

if (!function_exists('icon_map')) {
    /**
     * هر آیکون: [fill => شکل‌های پر (لایهٔ نرم), stroke => خط رویی]
     * null یعنی لایه‌ای وجود ندارد.
     */
    function icon_map(): array
    {
        return [

/* ═══════════════ ناوبری و حرکت ═══════════════ */
'home' => [
  'fill'   => '<path d="M4 11.2 12 4.4l8 6.8v8.1a1.6 1.6 0 0 1-1.6 1.6H5.6A1.6 1.6 0 0 1 4 19.3z"/>',
  'stroke' => '<path d="M4 11.2 12 4.4l8 6.8v8.1a1.6 1.6 0 0 1-1.6 1.6H5.6A1.6 1.6 0 0 1 4 19.3z"/><path d="M9.6 21v-6.2h4.8V21"/>',
],
'menu' => [
  'fill'   => null,
  'stroke' => '<path d="M4 7h16M4 12h16M4 17h10"/>',
],
'arrow-left' => [
  'fill'   => null,
  'stroke' => '<path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/>',
],
'arrow-right' => [
  'fill'   => null,
  'stroke' => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
],
'arrow-up' => [
  'fill'   => null,
  'stroke' => '<path d="M12 19V5"/><path d="M6 11l6-6 6 6"/>',
],
'arrow-down' => [
  'fill'   => null,
  'stroke' => '<path d="M12 5v14"/><path d="M18 13l-6 6-6-6"/>',
],
'chevron-left' => [
  'fill'   => null,
  'stroke' => '<path d="M14.5 5 8 12l6.5 7"/>',
],
'chevron-right' => [
  'fill'   => null,
  'stroke' => '<path d="M9.5 5 16 12l-6.5 7"/>',
],
'chevron-down' => [
  'fill'   => null,
  'stroke' => '<path d="M5 9.5 12 16l7-6.5"/>',
],
'chevron-up' => [
  'fill'   => null,
  'stroke' => '<path d="M5 14.5 12 8l7 6.5"/>',
],
'logout' => [
  'fill'   => null,
  'stroke' => '<path d="M14.5 8V6.2A1.7 1.7 0 0 0 12.8 4.5H6.2A1.7 1.7 0 0 0 4.5 6.2v11.6a1.7 1.7 0 0 0 1.7 1.7h6.6a1.7 1.7 0 0 0 1.7-1.7V16"/><path d="M19.5 12H9.5"/><path d="M16.5 9l3 3-3 3"/>',
],
'login' => [
  'fill'   => null,
  'stroke' => '<path d="M9.5 8V6.2a1.7 1.7 0 0 1 1.7-1.7h6.6a1.7 1.7 0 0 1 1.7 1.7v11.6a1.7 1.7 0 0 1-1.7 1.7h-6.6a1.7 1.7 0 0 1-1.7-1.7V16"/><path d="M4.5 12h10"/><path d="M11.5 9l3 3-3 3"/>',
],
'external' => [
  'fill'   => null,
  'stroke' => '<path d="M14 4h6v6"/><path d="M20 4l-8.5 8.5"/><path d="M18 14v4.3a1.7 1.7 0 0 1-1.7 1.7H5.7A1.7 1.7 0 0 1 4 18.3V7.7A1.7 1.7 0 0 1 5.7 6H10"/>',
],

/* ═══════════════ تأیید و بستن ═══════════════ */
'check' => [
  'fill'   => null,
  'stroke' => '<path d="M5 12.8l4.6 4.6L19 7"/>',
],
'check-circle' => [
  'fill'   => '<circle cx="12" cy="12" r="9"/>',
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.4l2.8 2.8L16.2 9.6"/>',
],
'close' => [
  'fill'   => null,
  'stroke' => '<path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
],
'x-circle' => [
  'fill'   => '<circle cx="12" cy="12" r="9"/>',
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M9.2 9.2l5.6 5.6M14.8 9.2l-5.6 5.6"/>',
],
'plus' => [
  'fill'   => null,
  'stroke' => '<path d="M12 5.5v13M5.5 12h13"/>',
],
'minus' => [
  'fill'   => null,
  'stroke' => '<path d="M5.5 12h13"/>',
],
'plus-circle' => [
  'fill'   => '<circle cx="12" cy="12" r="9"/>',
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M12 8.2v7.6M8.2 12h7.6"/>',
],
'minus-circle' => [
  'fill'   => '<circle cx="12" cy="12" r="9"/>',
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M8.2 12h7.6"/>',
],
'ban' => [
  'fill'   => null,
  'stroke' => '<circle cx="12" cy="12" r="8.6"/><path d="M6.1 6.1l11.8 11.8"/>',
],

/* ═══════════════ وضعیت تسک (سه‌حالته) ═══════════════ */
// کامل: دایرهٔ پر + تیک بریده — قاطع و خوانا
'status-full' => [
  'fill'   => '<circle cx="12" cy="12" r="9.4"/>',
  'stroke' => '<circle cx="12" cy="12" r="9.4"/><path d="M8 12.3l2.7 2.7 5.4-5.6"/>',
],
// ناقص: نیم‌دایرهٔ پر از راست + کمان کامل — مفهوم «نصفه»
'status-partial' => [
  'fill'   => '<path d="M12 3a9 9 0 0 1 0 18z" fill-opacity="1"/>',
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18"/>',
],
// عدم اجرا: دایره + خط مورب — «نشد»
'status-missed' => [
  'fill'   => null,
  'stroke' => '<circle cx="12" cy="12" r="9"/><path d="M8.6 8.6l6.8 6.8M15.4 8.6l-6.8 6.8"/>',
],
// در انتظار: کمان نقطه‌چین + نقطه
'status-pending' => [
  'fill'   => null,
  'stroke' => '<circle cx="12" cy="12" r="9" stroke-dasharray="2.4 3.4"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/>',
],
'circle' => [
  'fill'   => null,
  'stroke' => '<circle cx="12" cy="12" r="8.8"/>',
],
'dot' => [
  'fill'   => '<circle cx="12" cy="12" r="4.6"/>',
  'stroke' => '<circle cx="12" cy="12" r="4.6"/>',
],
'circle-dashed' => [
  'fill'   => null,
  'stroke' => '<circle cx="12" cy="12" r="8.8" stroke-dasharray="2.6 3.6"/>',
],

/* ═══════════════ وضعیت و بازخورد ═══════════════ */
'sparkles' => [
  'fill'   => '<path d="M12 3.5l1.9 4.9 4.9 1.9-4.9 1.9-1.9 4.9-1.9-4.9L5.2 10.3l4.9-1.9z"/>',
  'stroke' => '<path d="M12 3.5l1.9 4.9 4.9 1.9-4.9 1.9-1.9 4.9-1.9-4.9L5.2 10.3l4.9-1.9z"/><path d="M18.6 15.4l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/>',
],
'sparkle' => [
  'fill'   => '<path d="M12 4l2.2 5.8L20 12l-5.8 2.2L12 20l-2.2-5.8L4 12l5.8-2.2z"/>',
  'stroke' => '<path d="M12 4l2.2 5.8L20 12l-5.8 2.2L12 20l-2.2-5.8L4 12l5.8-2.2z"/>',
],
'zap' => [
  'fill'   => '<path d="M13.4 2.5 5 13.6h5.6L10 21.5l8.4-11.1h-5.6z"/>',
  'stroke' => '<path d="M13.4 2.5 5 13.6h5.6L10 21.5l8.4-11.1h-5.6z"/>',
],
'fire' => [
  'fill'   => '<path d="M12 21.2c3.7 0 6.3-2.5 6.3-5.9 0-4.3-4-6.6-4.6-11.3-2.2 1.9-3.4 4.3-3.4 6.3 0 1.2-.6 2-1.6 2s-1.4-.8-1.5-1.9C6.3 12.2 5.7 14 5.7 15.3c0 3.4 2.6 5.9 6.3 5.9z"/>',
  'stroke' => '<path d="M12 21.2c3.7 0 6.3-2.5 6.3-5.9 0-4.3-4-6.6-4.6-11.3-2.2 1.9-3.4 4.3-3.4 6.3 0 1.2-.6 2-1.6 2s-1.4-.8-1.5-1.9C6.3 12.2 5.7 14 5.7 15.3c0 3.4 2.6 5.9 6.3 5.9z"/><path d="M12 21.2a2.4 2.4 0 0 1-2.4-2.4c0-1.6 1.2-2.4 2.4-3.9 1.2 1.5 2.4 2.3 2.4 3.9a2.4 2.4 0 0 1-2.4 2.4z"/>',
],
'heart' => [
  'fill'   => '<path d="M12 20.8C12 20.8 3.6 15.2 3.6 9.4a4.6 4.6 0 0 1 8.4-2.6 4.6 4.6 0 0 1 8.4 2.6c0 5.8-8.4 11.4-8.4 11.4z"/>',
  'stroke' => '<path d="M12 20.8C12 20.8 3.6 15.2 3.6 9.4a4.6 4.6 0 0 1 8.4-2.6 4.6 4.6 0 0 1 8.4 2.6c0 5.8-8.4 11.4-8.4 11.4z"/>',
],
'star' => [
  'fill'   => '<path d="M12 3.3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.7l6.1-.8z"/>',
  'stroke' => '<path d="M12 3.3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.7l6.1-.8z"/>',
],
'trophy' => [
  'fill'   => '<path d="M7 4h10v5.5a5 5 0 0 1-10 0z"/>',
  'stroke' => '<path d="M7 4h10v5.5a5 5 0 0 1-10 0z"/><path d="M7 5.4H4.6v1.9A3.4 3.4 0 0 0 8 10.7M17 5.4h2.4v1.9a3.4 3.4 0 0 1-3.4 3.4"/><path d="M12 14.5V18M8.5 20.5h7"/>',
],
'medal' => [
  'fill'   => '<circle cx="12" cy="15.2" r="5.6"/>',
  'stroke' => '<circle cx="12" cy="15.2" r="5.6"/><path d="M8.6 10.2 6.2 3.2h3.4L12 6.6l2.4-3.4h3.4l-2.4 7"/><path d="M12 12.8l.9 1.8 2 .3-1.45 1.4.35 2-1.8-1-1.8 1 .35-2L9.1 14.9l2-.3z"/>',
],
'crown' => [
  'fill'   => '<path d="M3.6 7.6l3.9 3.1L12 4.6l4.5 6.1 3.9-3.1-1.4 9.3H5z"/>',
  'stroke' => '<path d="M3.6 7.6l3.9 3.1L12 4.6l4.5 6.1 3.9-3.1-1.4 9.3H5z"/><path d="M5.2 20.2h13.6"/>',
],
'flag' => [
  'fill'   => '<path d="M5.6 4.2h10.2l2.4 3.4-2.4 3.4H5.6z"/>',
  'stroke' => '<path d="M5.6 4.2h10.2l2.4 3.4-2.4 3.4H5.6z"/><path d="M5.6 21V3.2"/>',
],
'rocket' => [
  'fill'   => '<path d="M12 3.2c2.6 1.9 4 4.7 4 8v3.2H8v-3.2c0-3.3 1.4-6.1 4-8z"/>',
  'stroke' => '<path d="M12 3.2c2.6 1.9 4 4.7 4 8v3.2H8v-3.2c0-3.3 1.4-6.1 4-8z"/><circle cx="12" cy="9.6" r="1.8"/><path d="M8 12.6 5.4 16l3 .6M16 12.6l2.6 3.4-3 .6"/><path d="M10 18.6c0 1.4.8 2.4 2 2.4s2-1 2-2.4"/>',
],

/* ═══════════════ زمان و تاریخ ═══════════════ */
'calendar' => [
  'fill'   => '<rect x="3.4" y="5.2" width="17.2" height="5.4" rx="2"/>',
  'stroke' => '<rect x="3.4" y="5.2" width="17.2" height="15.4" rx="3"/><path d="M3.4 10.2h17.2M8 2.8v4M16 2.8v4"/>',
],
'clock' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M12 6.8V12l3.6 2.2"/>',
],
'timer' => [
  'fill'   => '<circle cx="12" cy="13.6" r="7.8"/>',
  'stroke' => '<circle cx="12" cy="13.6" r="7.8"/><path d="M12 9.4v4.2l2.8 1.7"/><path d="M9.4 2.6h5.2"/>',
],
'hourglass' => [
  'fill'   => '<path d="M7 4.6h10c0 3.3-2.2 5.2-5 7.4 2.8 2.2 5 4.1 5 7.4H7c0-3.3 2.2-5.2 5-7.4-2.8-2.2-5-4.1-5-7.4z"/>',
  'stroke' => '<path d="M7 4.6h10c0 3.3-2.2 5.2-5 7.4 2.8 2.2 5 4.1 5 7.4H7c0-3.3 2.2-5.2 5-7.4-2.8-2.2-5-4.1-5-7.4z"/><path d="M6 2.6h12M6 21.4h12"/>',
],
'sunrise' => [
  'fill'   => '<path d="M7.4 18a4.6 4.6 0 0 1 9.2 0z"/>',
  'stroke' => '<path d="M7.4 18a4.6 4.6 0 0 1 9.2 0"/><path d="M12 4.6v2.6M4.9 9.5l1.8 1.8M19.1 9.5l-1.8 1.8M3 18h18M6.4 21.2h11.2"/>',
],
'moon' => [
  'fill'   => '<path d="M20 14.8A8.6 8.6 0 0 1 9.2 4a8.6 8.6 0 1 0 10.8 10.8z"/>',
  'stroke' => '<path d="M20 14.8A8.6 8.6 0 0 1 9.2 4a8.6 8.6 0 1 0 10.8 10.8z"/>',
],
'refresh' => [
  'fill'   => null,
  'stroke' => '<path d="M20 12a8 8 0 1 1-2.5-5.8"/><path d="M20 3.4v4.2h-4.2"/>',
],
'repeat' => [
  'fill'   => null,
  'stroke' => '<path d="M17.2 2.6 20.6 6l-3.4 3.4"/><path d="M3.4 12V9.4A3.4 3.4 0 0 1 6.8 6h13.8"/><path d="M6.8 21.4 3.4 18l3.4-3.4"/><path d="M20.6 12v2.6a3.4 3.4 0 0 1-3.4 3.4H3.4"/>',
],
'history' => [
  'fill'   => null,
  'stroke' => '<path d="M20.2 12a8.2 8.2 0 1 1-2.6-6"/><path d="M20.4 3.4v3.8h-3.8"/><path d="M12 7.8V12l3.2 1.9"/>',
],

/* ═══════════════ کار و برنامه ═══════════════ */
'tasks' => [
  'fill'   => '<rect x="4.2" y="3.4" width="15.6" height="17.2" rx="3"/>',
  'stroke' => '<rect x="4.2" y="3.4" width="15.6" height="17.2" rx="3"/><path d="M8.2 8.4l1.5 1.5 2.6-2.8M8.2 14.4l1.5 1.5 2.6-2.8M15 9.2h1.6M15 15.2h1.6"/>',
],
'clipboard' => [
  'fill'   => '<path d="M7.6 5.4h8.8a1.8 1.8 0 0 1 1.8 1.8v12.4a1.8 1.8 0 0 1-1.8 1.8H7.6a1.8 1.8 0 0 1-1.8-1.8V7.2a1.8 1.8 0 0 1 1.8-1.8z"/>',
  'stroke' => '<path d="M7.6 5.4h8.8a1.8 1.8 0 0 1 1.8 1.8v12.4a1.8 1.8 0 0 1-1.8 1.8H7.6a1.8 1.8 0 0 1-1.8-1.8V7.2a1.8 1.8 0 0 1 1.8-1.8z"/><rect x="9.4" y="2.8" width="5.2" height="3.4" rx="1.4"/><path d="M9.2 11.4h5.6M9.2 15.4h3.6"/>',
],
'list' => [
  'fill'   => null,
  'stroke' => '<path d="M8.6 6.4h11.8M8.6 12h11.8M8.6 17.6h11.8"/><circle cx="4.6" cy="6.4" r="1.5" fill="currentColor" stroke="none"/><circle cx="4.6" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="4.6" cy="17.6" r="1.5" fill="currentColor" stroke="none"/>',
],
'note' => [
  'fill'   => '<path d="M6 6.2A2.6 2.6 0 0 1 8.6 3.6h6.8A2.6 2.6 0 0 1 18 6.2v11.6a2.6 2.6 0 0 1-2.6 2.6H8.6A2.6 2.6 0 0 1 6 17.8z"/>',
  'stroke' => '<rect x="6" y="3.6" width="12" height="16.8" rx="2.6"/><path d="M9.4 8.6h5.2M9.4 12.4h5.2M9.4 16.2h3"/>',
],
'notebook' => [
  'fill'   => '<rect x="6" y="3.4" width="13" height="17.2" rx="2.4"/>',
  'stroke' => '<rect x="6" y="3.4" width="13" height="17.2" rx="2.4"/><path d="M6 8h4.2M6 12h4.2M6 16h4.2"/><path d="M13 8.4h2.6M13 12.4h2.6"/>',
],
'book' => [
  'fill'   => null,
  'stroke' => '<path d="M12 6.4c-1.6-1.4-3.8-2-6.6-1.8v12.6c2.8-.2 5 .4 6.6 1.8"/><path d="M12 6.4c1.6-1.4 3.8-2 6.6-1.8v12.6c-2.8-.2-5 .4-6.6 1.8"/><path d="M12 6.4v12.6"/>',
],
'book-open' => [
  'fill'   => '<path d="M12 6.4C10.2 4.8 7.6 4.2 4 4.4v13.4c3.6-.2 6.2.4 8 2 1.8-1.6 4.4-2.2 8-2V4.4c-3.6-.2-6.2.4-8 2z"/>',
  'stroke' => '<path d="M12 6.4C10.2 4.8 7.6 4.2 4 4.4v13.4c3.6-.2 6.2.4 8 2 1.8-1.6 4.4-2.2 8-2V4.4c-3.6-.2-6.2.4-8 2z"/><path d="M12 6.4v13.4"/>',
],
'graduation' => [
  'fill'   => '<path d="M2.6 8.8 12 4.4l9.4 4.4L12 13.2z"/>',
  'stroke' => '<path d="M2.6 8.8 12 4.4l9.4 4.4L12 13.2z"/><path d="M6.6 10.8v4.6c0 1.5 2.4 2.8 5.4 2.8s5.4-1.3 5.4-2.8v-4.6"/><path d="M21.4 8.8v5.6"/>',
],
'plan' => [
  'fill'   => null,
  'stroke' => '<rect x="3.4" y="4.6" width="17.2" height="16" rx="3"/><path d="M3.4 9.6h17.2M8 2.8v4M16 2.8v4"/><path d="M8.2 13.6h2.4M13.4 13.6h2.4M8.2 17.2h2.4"/>',
],

/* ═══════════════ داده و تحلیل ═══════════════ */
'chart' => [
  'fill'   => null,
  'stroke' => '<path d="M4 3.4v15.2a1.6 1.6 0 0 0 1.6 1.6H20"/><path d="M8 15.4l3.4-4.2 3 2.6 4.4-6"/>',
],
'bar' => [
  'fill'   => '<rect x="4.4" y="12.6" width="4" height="7.4" rx="1.4"/><rect x="10" y="7.4" width="4" height="12.6" rx="1.4"/><rect x="15.6" y="3.4" width="4" height="16.6" rx="1.4"/>',
  'stroke' => '<rect x="4.4" y="12.6" width="4" height="7.4" rx="1.4"/><rect x="10" y="7.4" width="4" height="12.6" rx="1.4"/><rect x="15.6" y="3.4" width="4" height="16.6" rx="1.4"/>',
],
'pie' => [
  'fill'   => '<path d="M12 12V3.6a8.4 8.4 0 0 1 8.4 8.4z"/>',
  'stroke' => '<path d="M21.2 12a9.2 9.2 0 1 1-9.2-9.2"/><path d="M12 12V2.8A9.2 9.2 0 0 1 21.2 12z"/>',
],
'trend-up' => [
  'fill'   => null,
  'stroke' => '<path d="M3.4 17.4 9 11.8l3.4 3.4 7.8-7.8"/><path d="M15.4 7.4h4.8v4.8"/>',
],
'trend-down' => [
  'fill'   => null,
  'stroke' => '<path d="M3.4 6.6 9 12.2l3.4-3.4 7.8 7.8"/><path d="M15.4 16.6h4.8v-4.8"/>',
],
'gauge' => [
  'fill'   => '<path d="M4 17.4a8.6 8.6 0 0 1 16 0z"/>',
  'stroke' => '<path d="M3.6 17.4a8.4 8.4 0 0 1 16.8 0"/><path d="M12 17.4 16.6 12"/><circle cx="12" cy="17.4" r="1.5" fill="currentColor" stroke="none"/>',
],
'percent' => [
  'fill'   => '<circle cx="7.4" cy="7.4" r="3.4"/><circle cx="16.6" cy="16.6" r="3.4"/>',
  'stroke' => '<path d="M19.4 4.6 4.6 19.4"/><circle cx="7.4" cy="7.4" r="3.4"/><circle cx="16.6" cy="16.6" r="3.4"/>',
],
'target' => [
  'fill'   => '<circle cx="12" cy="12" r="3.4"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><circle cx="12" cy="12" r="4.8"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/>',
],
'database' => [
  'fill'   => '<ellipse cx="12" cy="5.6" rx="7.6" ry="2.8"/>',
  'stroke' => '<ellipse cx="12" cy="5.6" rx="7.6" ry="2.8"/><path d="M4.4 5.6v12.8c0 1.6 3.4 2.8 7.6 2.8s7.6-1.2 7.6-2.8V5.6"/><path d="M4.4 12c0 1.6 3.4 2.8 7.6 2.8s7.6-1.2 7.6-2.8"/>',
],
'signal' => [
  'fill'   => '<rect x="3.6" y="14.4" width="4" height="6" rx="1.4"/><rect x="10" y="9.6" width="4" height="10.8" rx="1.4"/><rect x="16.4" y="4.4" width="4" height="16" rx="1.4"/>',
  'stroke' => '<rect x="3.6" y="14.4" width="4" height="6" rx="1.4"/><rect x="10" y="9.6" width="4" height="10.8" rx="1.4"/><rect x="16.4" y="4.4" width="4" height="16" rx="1.4"/>',
],

/* ═══════════════ افراد ═══════════════ */
'user' => [
  'fill'   => '<circle cx="12" cy="8" r="4.2"/>',
  'stroke' => '<circle cx="12" cy="8" r="4.2"/><path d="M4.8 20.4c0-4 3.2-6.6 7.2-6.6s7.2 2.6 7.2 6.6"/>',
],
'user-2' => [
  'fill'   => null,
  'stroke' => '<circle cx="9.4" cy="7.8" r="3.7"/><path d="M2.6 19.8c0-3.6 3-5.8 6.8-5.8s6.8 2.2 6.8 5.8"/><circle cx="18" cy="8.4" r="2.4"/><path d="M16.6 14.6c2.6.4 4.6 2.2 4.6 5.2"/>',
],
'users' => [
  'fill'   => '<circle cx="8.6" cy="7.6" r="3.6"/><circle cx="17.2" cy="8.6" r="2.6"/>',
  'stroke' => '<circle cx="8.6" cy="7.6" r="3.6"/><path d="M2.4 19.6c0-3.5 2.8-5.6 6.2-5.6s6.2 2.1 6.2 5.6"/><circle cx="17.2" cy="8.6" r="2.6"/><path d="M16.6 14.4c2.6.3 4.6 2 4.6 5.2"/>',
],
'users-2' => [
  'fill'   => null,
  'stroke' => '<circle cx="8.8" cy="7.4" r="3.5"/><path d="M2.6 19.4c0-3.4 2.8-5.4 6.2-5.4s6.2 2 6.2 5.4"/><circle cx="17.4" cy="8.6" r="2.6"/><path d="M16.8 14.4c2.5.3 4.4 2 4.4 5"/>',
],
'user-plus' => [
  'fill'   => '<circle cx="10" cy="8.2" r="3.9"/>',
  'stroke' => '<circle cx="10" cy="8.2" r="3.9"/><path d="M3.2 20.4a6.8 6.8 0 0 1 13.6 0"/><path d="M18.6 6.4v5M16.1 8.9h5"/>',
],
'user-check' => [
  'fill'   => '<circle cx="10" cy="8.2" r="3.9"/>',
  'stroke' => '<circle cx="10" cy="8.2" r="3.9"/><path d="M3.2 20.4a6.8 6.8 0 0 1 13.6 0"/><path d="M16.4 9.6l1.8 1.8 3.4-3.6"/>',
],
'wave' => [
  'fill'   => null,
  'stroke' => '<path d="M8.2 12.6V7.2a1.5 1.5 0 0 1 3 0v4.4"/><path d="M11.2 11.6V5.6a1.5 1.5 0 0 1 3 0v6"/><path d="M14.2 11.6V6.6a1.5 1.5 0 0 1 3 0v8.6a6.2 6.2 0 0 1-6.2 6.2 6.2 6.2 0 0 1-5.8-4l-1.4-3.4a1.6 1.6 0 0 1 2.8-1.4l1.4 2"/>',
],
'key' => [
  'fill'   => '<circle cx="8" cy="8.4" r="4.2"/>',
  'stroke' => '<circle cx="8" cy="8.4" r="4.2"/><path d="M11 11.4l8.6 8.6"/><path d="M17 17.4l2-2M14.4 14.8l2-2"/>',
],
'shield' => [
  'fill'   => '<path d="M12 3.2l7.4 2.8v6.2c0 4.2-3 7.2-7.4 8.8-4.4-1.6-7.4-4.6-7.4-8.8V6z"/>',
  'stroke' => '<path d="M12 3.2l7.4 2.8v6.2c0 4.2-3 7.2-7.4 8.8-4.4-1.6-7.4-4.6-7.4-8.8V6z"/>',
],
'shield-check' => [
  'fill'   => '<path d="M12 3.2l7.4 2.8v6.2c0 4.2-3 7.2-7.4 8.8-4.4-1.6-7.4-4.6-7.4-8.8V6z"/>',
  'stroke' => '<path d="M12 3.2l7.4 2.8v6.2c0 4.2-3 7.2-7.4 8.8-4.4-1.6-7.4-4.6-7.4-8.8V6z"/><path d="M8.8 11.8l2.4 2.4 4-4.2"/>',
],

/* ═══════════════ ارتباطات ═══════════════ */
'message' => [
  'fill'   => '<path d="M4.6 8.4a3.6 3.6 0 0 1 3.6-3.6h7.6a3.6 3.6 0 0 1 3.6 3.6v5.2a3.6 3.6 0 0 1-3.6 3.6H10l-4.2 2.8v-2.8H8.2a3.6 3.6 0 0 1-3.6-3.6z"/>',
  'stroke' => '<path d="M4.6 8.4a3.6 3.6 0 0 1 3.6-3.6h7.6a3.6 3.6 0 0 1 3.6 3.6v5.2a3.6 3.6 0 0 1-3.6 3.6H10l-4.2 2.8v-2.8H8.2a3.6 3.6 0 0 1-3.6-3.6z"/><path d="M8.6 9.6h7M8.6 12.8h4.4"/>',
],
'inbox' => [
  'fill'   => '<path d="M3.4 12.6h4.4l1.6 2.6h5.2l1.6-2.6h4.4v5.6a2.4 2.4 0 0 1-2.4 2.4H5.8a2.4 2.4 0 0 1-2.4-2.4z"/>',
  'stroke' => '<path d="M3.4 12.6h4.4l1.6 2.6h5.2l1.6-2.6h4.4"/><path d="M5.8 4.6h12.4l2.4 8v5.6a2.4 2.4 0 0 1-2.4 2.4H5.8a2.4 2.4 0 0 1-2.4-2.4v-5.6z"/>',
],
'send' => [
  'fill'   => '<path d="M20.8 3.2 3.4 10.4l6.2 2.4z"/>',
  'stroke' => '<path d="M20.8 3.2 3.4 10.4l6.2 2.4 2.4 6.2z"/><path d="M20.8 3.2 9.6 12.8"/>',
],
'bell' => [
  'fill'   => '<path d="M6.4 9.6a5.6 5.6 0 0 1 11.2 0c0 3.8.9 5.2 1.6 6H4.8c.7-.8 1.6-2.2 1.6-6z"/>',
  'stroke' => '<path d="M6.4 9.6a5.6 5.6 0 0 1 11.2 0c0 3.8.9 5.2 1.6 6H4.8c.7-.8 1.6-2.2 1.6-6z"/><path d="M10.2 19a2.2 2.2 0 0 0 3.6 0"/><path d="M12 2.4v1.6"/>',
],
'megaphone' => [
  'fill'   => '<path d="M3.4 10.2 15 4.2v13.6L3.4 12.8z"/>',
  'stroke' => '<path d="M3.4 10.2 15 4.2v13.6L3.4 12.8z"/><path d="M3.4 10.2v2.6M18 8.4a3.4 3.4 0 0 1 0 6.2"/><path d="M6.6 12.2v4.4a2 2 0 0 0 4 0v-2.6"/>',
],
'phone' => [
  'fill'   => '<path d="M6.4 3.4h3.2l1.6 4-2.2 1.6a10.8 10.8 0 0 0 5.6 5.6l1.6-2.2 4 1.6v3.2a2 2 0 0 1-2.2 2A16 16 0 0 1 4.4 5.6a2 2 0 0 1 2-2.2z"/>',
  'stroke' => '<path d="M6.4 3.4h3.2l1.6 4-2.2 1.6a10.8 10.8 0 0 0 5.6 5.6l1.6-2.2 4 1.6v3.2a2 2 0 0 1-2.2 2A16 16 0 0 1 4.4 5.6a2 2 0 0 1 2-2.2z"/>',
],
'phone-off' => [
  'fill'   => null,
  'stroke' => '<path d="M7 3.6h3l1.4 3.6-2 1.4a10.6 10.6 0 0 0 4.9 4.9l1.4-2 3.6 1.4v3a2 2 0 0 1-2.2 2A15.6 15.6 0 0 1 5 5.8 2 2 0 0 1 7 3.6z"/><path d="M3 3l18 18"/>',
],
'video' => [
  'fill'   => '<rect x="2.8" y="6.2" width="12.8" height="11.6" rx="3"/><path d="M15.6 11.2l5-2.8v7.2l-5-2.8z"/>',
  'stroke' => '<rect x="2.8" y="6.2" width="12.8" height="11.6" rx="3"/><path d="M15.6 11.2l5-2.8v7.2l-5-2.8z"/>',
],
'mic' => [
  'fill'   => '<rect x="9" y="2.8" width="6" height="11.2" rx="3"/>',
  'stroke' => '<rect x="9" y="2.8" width="6" height="11.2" rx="3"/><path d="M5.6 11.4a6.4 6.4 0 0 0 12.8 0"/><path d="M12 17.8v3.4M9 21.2h6"/>',
],
'globe' => [
  'fill'   => null,
  'stroke' => '<path d="M12 3.2a8.8 8.8 0 1 1 0 17.6 8.8 8.8 0 0 1 0-17.6z"/><path d="M3.6 12h16.8"/><path d="M12 3.2c2.4 2.6 3.6 5.6 3.6 8.8s-1.2 6.2-3.6 8.8"/><path d="M12 3.2c-2.4 2.6-3.6 5.6-3.6 8.8s1.2 6.2 3.6 8.8"/>',
],

/* ═══════════════ پرونده و ابزار ═══════════════ */
'edit' => [
  'fill'   => '<path d="M4 20.2l1-4.4L15.6 5.2a2.2 2.2 0 0 1 3.1 3.1L8.1 18.9z"/>',
  'stroke' => '<path d="M4 20.2l1-4.4L15.6 5.2a2.2 2.2 0 0 1 3.1 3.1L8.1 18.9z"/><path d="M13.8 7l3.2 3.2"/>',
],
'trash' => [
  'fill'   => '<path d="M6 8.4h12l-.8 11a2 2 0 0 1-2 1.9H8.8a2 2 0 0 1-2-1.9z"/>',
  'stroke' => '<path d="M4.4 6.4h15.2"/><path d="M9.4 3.4h5.2a1.4 1.4 0 0 1 1.4 1.4v1.6H8v-1.6a1.4 1.4 0 0 1 1.4-1.4z"/><path d="M6.2 6.4l.6 12.4a2 2 0 0 0 2 1.8h6.4a2 2 0 0 0 2-1.8l.6-12.4"/><path d="M10 10.6v6.4M14 10.6v6.4"/>',
],
'copy' => [
  'fill'   => '<rect x="8.4" y="8.4" width="11.2" height="12.2" rx="2.6"/>',
  'stroke' => '<rect x="8.4" y="8.4" width="11.2" height="12.2" rx="2.6"/><path d="M15.6 8.4V6a2.4 2.4 0 0 0-2.4-2.4H6.4A2.4 2.4 0 0 0 4 6v8.2a2.4 2.4 0 0 0 2.4 2.4h2"/>',
],
'paperclip' => [
  'fill'   => null,
  'stroke' => '<path d="M18.4 10.6 11 18a4.5 4.5 0 0 1-6.4-6.4l7.6-7.6a3 3 0 0 1 4.2 4.2l-7.5 7.5a1.5 1.5 0 0 1-2.1-2.1l6.8-6.8"/>',
],
'image' => [
  'fill'   => '<path d="M3.4 8.2A2.6 2.6 0 0 1 6 5.6h12a2.6 2.6 0 0 1 2.6 2.6v7.6a2.6 2.6 0 0 1-2.6 2.6H6a2.6 2.6 0 0 1-2.6-2.6z"/>',
  'stroke' => '<rect x="3.4" y="5.6" width="17.2" height="12.8" rx="2.6"/><circle cx="8.6" cy="10.2" r="1.7"/><path d="M3.8 16.4l4.4-4 3.2 3 2.6-2.4 5.4 4.8"/>',
],
'search' => [
  'fill'   => '<circle cx="10.6" cy="10.6" r="6"/>',
  'stroke' => '<circle cx="10.6" cy="10.6" r="6"/><path d="M15.2 15.2l5 5"/>',
],
'filter' => [
  'fill'   => null,
  'stroke' => '<path d="M3.4 5.4h17.2l-6.6 7.8v6.2l-4-2.2v-4z"/>',
],
'settings' => [
  'fill'   => '<circle cx="12" cy="12" r="3.6"/>',
  'stroke' => '<circle cx="12" cy="12" r="3.4"/><path d="M12 2.6l1.5 2.1 2.5-.7.5 2.6 2.4 1.1-1 2.4 1.7 2-1.9 1.8.5 2.6-2.5.8-1 2.4-2.7-.7-2.7.7-1-2.4-2.5-.8.5-2.6-1.9-1.8 1.7-2-1-2.4 2.4-1.1.5-2.6 2.5.7z"/>',
],
'grid' => [
  'fill'   => '<rect x="3.6" y="3.6" width="7.2" height="7.2" rx="2.2"/><rect x="13.2" y="3.6" width="7.2" height="7.2" rx="2.2"/><rect x="3.6" y="13.2" width="7.2" height="7.2" rx="2.2"/><rect x="13.2" y="13.2" width="7.2" height="7.2" rx="2.2"/>',
  'stroke' => '<rect x="3.6" y="3.6" width="7.2" height="7.2" rx="2.2"/><rect x="13.2" y="3.6" width="7.2" height="7.2" rx="2.2"/><rect x="3.6" y="13.2" width="7.2" height="7.2" rx="2.2"/><rect x="13.2" y="13.2" width="7.2" height="7.2" rx="2.2"/>',
],
'dots' => [
  'fill'   => null,
  'stroke' => '<circle cx="5.4" cy="12" r="1.7" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.7" fill="currentColor" stroke="none"/><circle cx="18.6" cy="12" r="1.7" fill="currentColor" stroke="none"/>',
],
'hash' => [
  'fill'   => null,
  'stroke' => '<path d="M9.2 3.4 7.6 20.6M16.4 3.4l-1.6 17.2"/><path d="M3.6 8.6h17M3 15.4h17"/>',
],
'eye' => [
  'fill'   => '<circle cx="12" cy="12" r="3.4"/>',
  'stroke' => '<path d="M2.4 12S6 5.6 12 5.6 21.6 12 21.6 12 18 18.4 12 18.4 2.4 12 2.4 12z"/><circle cx="12" cy="12" r="3.2"/>',
],
'lock' => [
  'fill'   => '<rect x="5" y="10.4" width="14" height="10.4" rx="2.8"/>',
  'stroke' => '<rect x="5" y="10.4" width="14" height="10.4" rx="2.8"/><path d="M8.4 10.4V7.6a3.6 3.6 0 0 1 7.2 0v2.8"/><circle cx="12" cy="15.4" r="1.4" fill="currentColor" stroke="none"/>',
],
'unlock' => [
  'fill'   => '<rect x="5" y="10.4" width="14" height="10.4" rx="2.8"/>',
  'stroke' => '<rect x="5" y="10.4" width="14" height="10.4" rx="2.8"/><path d="M8.4 10.4V7.6a3.6 3.6 0 0 1 7-1.2"/><circle cx="12" cy="15.4" r="1.4" fill="currentColor" stroke="none"/>',
],
'pin' => [
  'fill'   => '<path d="M12 21.2c0 0 6.4-6.4 6.4-11.2A6.4 6.4 0 0 0 5.6 10c0 4.8 6.4 11.2 6.4 11.2z"/>',
  'stroke' => '<path d="M12 21.2c0 0 6.4-6.4 6.4-11.2A6.4 6.4 0 0 0 5.6 10c0 4.8 6.4 11.2 6.4 11.2z"/><circle cx="12" cy="9.8" r="2.4"/>',
],
'bank' => [
  'fill'   => '<path d="M2.8 9.8 12 4.2l9.2 5.6z"/>',
  'stroke' => '<path d="M2.8 9.8 12 4.2l9.2 5.6z"/><path d="M5.4 10.4v8M9.8 10.4v8M14.2 10.4v8M18.6 10.4v8"/><path d="M3 20.2h18"/>',
],
'building' => [
  'fill'   => '<path d="M5.4 4.2A1.8 1.8 0 0 1 7.2 2.4h9.6a1.8 1.8 0 0 1 1.8 1.8v17.4H5.4z"/>',
  'stroke' => '<rect x="5.4" y="2.4" width="13.2" height="19.2" rx="1.8"/><path d="M9.2 6.6h1.8M13 6.6h1.8M9.2 10.6h1.8M13 10.6h1.8M9.2 14.6h1.8M13 14.6h1.8"/><path d="M10.2 21.6v-3.4h3.6v3.4"/>',
],
'briefcase' => [
  'fill'   => '<rect x="2.8" y="7.4" width="18.4" height="13" rx="2.8"/>',
  'stroke' => '<rect x="2.8" y="7.4" width="18.4" height="13" rx="2.8"/><path d="M8.6 7.4V5.6a1.8 1.8 0 0 1 1.8-1.8h3.2a1.8 1.8 0 0 1 1.8 1.8v1.8"/><path d="M2.8 13h18.4"/>',
],
'desktop' => [
  'fill'   => '<rect x="2.8" y="4.2" width="18.4" height="12.6" rx="2.4"/>',
  'stroke' => '<rect x="2.8" y="4.2" width="18.4" height="12.6" rx="2.4"/><path d="M8.4 21h7.2M12 16.8V21"/>',
],
'smartphone' => [
  'fill'   => '<rect x="6.6" y="2.6" width="10.8" height="18.8" rx="2.8"/>',
  'stroke' => '<rect x="6.6" y="2.6" width="10.8" height="18.8" rx="2.8"/><path d="M10.4 5.6h3.2"/><circle cx="12" cy="18" r="1.2" fill="currentColor" stroke="none"/>',
],
'glasses' => [
  'fill'   => null,
  'stroke' => '<path d="M3.2 13.2a3.4 3.4 0 1 1 6.8 0 3.4 3.4 0 0 1-6.8 0"/><path d="M14 13.2a3.4 3.4 0 1 1 6.8 0 3.4 3.4 0 0 1-6.8 0"/><path d="M10 13.2h4"/><path d="M3.2 12 5 7.6h2.4"/><path d="M20.8 12 19 7.6h-2.4"/>',
],
'play' => [
  'fill'   => '<path d="M8.4 5.2 19 12 8.4 18.8z"/>',
  'stroke' => '<path d="M8.4 5.2 19 12 8.4 18.8z"/>',
],
'stop' => [
  'fill'   => '<rect x="6.4" y="6.4" width="11.2" height="11.2" rx="2.4"/>',
  'stroke' => '<rect x="6.4" y="6.4" width="11.2" height="11.2" rx="2.4"/>',
],
'mood' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.6 14.4a4.2 4.2 0 0 0 6.8 0"/><circle cx="9.2" cy="9.8" r=".9" fill="currentColor" stroke="none"/><circle cx="14.8" cy="9.8" r=".9" fill="currentColor" stroke="none"/>',
],
'smile' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.4 13.8a4.4 4.4 0 0 0 7.2 0"/><circle cx="9.2" cy="9.6" r="1" fill="currentColor" stroke="none"/><circle cx="14.8" cy="9.6" r="1" fill="currentColor" stroke="none"/>',
],
'info' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M12 11v5.2"/><circle cx="12" cy="8" r="1.1" fill="currentColor" stroke="none"/>',
],
'alert-circle' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M12 7.4v5"/><circle cx="12" cy="16" r="1.1" fill="currentColor" stroke="none"/>',
],
'alert-triangle' => [
  'fill'   => '<path d="M13.6 4.2 21.4 18a2 2 0 0 1-1.8 3H4.4a2 2 0 0 1-1.8-3l7.8-13.8a2 2 0 0 1 3.2 0z"/>',
  'stroke' => '<path d="M13.6 4.2 21.4 18a2 2 0 0 1-1.8 3H4.4a2 2 0 0 1-1.8-3l7.8-13.8a2 2 0 0 1 3.2 0z"/><path d="M12 9.4v4"/><circle cx="12" cy="17" r="1.1" fill="currentColor" stroke="none"/>',
],

/* ═══════════════ حال و احساس (چهره‌ها) ═══════════════ */
'feel-great' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M7.6 13.4a4.8 4.8 0 0 0 8.8 0z"/><path d="M8.4 9.2a1.6 1.6 0 0 1 2.4 0M13.2 9.2a1.6 1.6 0 0 1 2.4 0"/>',
],
'feel-good' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.2 14.2a4.4 4.4 0 0 0 7.6 0"/><circle cx="9.2" cy="9.6" r="1" fill="currentColor" stroke="none"/><circle cx="14.8" cy="9.6" r="1" fill="currentColor" stroke="none"/>',
],
'feel-hard' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.4 15.6a4.4 4.4 0 0 1 7.2 0"/><circle cx="9.2" cy="9.8" r="1" fill="currentColor" stroke="none"/><circle cx="14.8" cy="9.8" r="1" fill="currentColor" stroke="none"/>',
],
'feel-tired' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.2 9.8h2.4M13.4 9.8h2.4"/><path d="M9 14.8h6"/>',
],
'feel-bad' => [
  'fill'   => '<circle cx="12" cy="12" r="8.8"/>',
  'stroke' => '<circle cx="12" cy="12" r="8.8"/><path d="M8.4 16.4a4.4 4.4 0 0 1 7.2 0"/><path d="M8.2 9.4l2.4.9M15.8 9.4l-2.4.9"/>',
],

/* ═══════════════ پیشرفت و مسیر ═══════════════ */
'medal-star' => [
  'fill'   => '<circle cx="12" cy="14.6" r="6"/>',
  'stroke' => '<circle cx="12" cy="14.6" r="6"/><path d="M12 11.8l1 2 2.2.3-1.6 1.5.4 2.2-2-1.1-2 1.1.4-2.2-1.6-1.5 2.2-.3z"/><path d="M8.4 9.4 6 3h4l2 3.4L14 3h4l-2.4 6.4"/>',
],
'leaf' => [
  'fill'   => '<path d="M4.6 20c0-8 5.4-14 15.4-14.6.6 8.4-5 15.4-12.4 15.4z"/>',
  'stroke' => '<path d="M4.6 20c0-8 5.4-14 15.4-14.6.6 8.4-5 15.4-12.4 15.4z"/><path d="M4.6 20c2.4-4.6 6-8 10.6-10.2"/>',
],
'seedling' => [
  'fill'   => '<path d="M12 12.6c-3.6 0-6-2.2-6-5.6 3.6-.6 6 1.8 6 5.6z"/>',
  'stroke' => '<path d="M12 12.6c-3.6 0-6-2.2-6-5.6 3.6-.6 6 1.8 6 5.6z"/><path d="M12 12.6c0-4 2.4-6.4 6-6.4.4 3.6-2 6.4-6 6.4z"/><path d="M12 12.6V21"/>',
],
'progress' => [
  'fill'   => '<path d="M2.8 12a9.2 9.2 0 0 1 9.2-9.2V12z"/>',
  'stroke' => '<path d="M12 2.8a9.2 9.2 0 1 1-9.2 9.2"/><path d="M12 2.8a9.2 9.2 0 0 1 9.2 9.2"/><path d="M12 12l6.5-6.5"/>',
],
'route' => [
  'fill'   => '<circle cx="6" cy="5.6" r="2.8"/><circle cx="18" cy="18.4" r="2.8"/>',
  'stroke' => '<circle cx="6" cy="5.6" r="2.8"/><circle cx="18" cy="18.4" r="2.8"/><path d="M6 8.4v5.2a3.2 3.2 0 0 0 3.2 3.2h5.6"/>',
],
'review' => [
  'fill'   => '<path d="M3.4 5.6A2.2 2.2 0 0 1 5.6 3.4h10.2a2.2 2.2 0 0 1 2.2 2.2v12.8a2.2 2.2 0 0 1-2.2 2.2H5.6a2.2 2.2 0 0 1-2.2-2.2z"/>',
  'stroke' => '<path d="M3.4 5.6A2.2 2.2 0 0 1 5.6 3.4h10.2a2.2 2.2 0 0 1 2.2 2.2v12.8a2.2 2.2 0 0 1-2.2 2.2H5.6a2.2 2.2 0 0 1-2.2-2.2z"/><path d="M18 16.2h.4a2.2 2.2 0 0 0 2.2-2.2V6.4a2.8 2.8 0 0 0-2.8-2.8"/><path d="M7 8.4h5.6M7 12.2h5.6M7 16h3"/>',
],
'streak' => [
  'fill'   => '<path d="M12 21.2c3.7 0 6.3-2.5 6.3-5.9 0-4.3-4-6.6-4.6-11.3-2.2 1.9-3.4 4.3-3.4 6.3 0 1.2-.6 2-1.6 2s-1.4-.8-1.5-1.9C6.3 12.2 5.7 14 5.7 15.3c0 3.4 2.6 5.9 6.3 5.9z"/>',
  'stroke' => '<path d="M12 21.2c3.7 0 6.3-2.5 6.3-5.9 0-4.3-4-6.6-4.6-11.3-2.2 1.9-3.4 4.3-3.4 6.3 0 1.2-.6 2-1.6 2s-1.4-.8-1.5-1.9C6.3 12.2 5.7 14 5.7 15.3c0 3.4 2.6 5.9 6.3 5.9z"/>',
],
        ];
    }
}

if (!function_exists('icon_tint')) {
    /** تن پیش‌فرض هر آیکون — رنگ پایه حتی وقتی tone پاس داده نشود */
    function icon_tint(string $name): string
    {
        static $m = [
            // طلایی — دستاورد، اعتبار، امنیت، محتوای اصلی
            'trophy' => 'gold', 'medal' => 'gold', 'medal-star' => 'gold', 'crown' => 'gold',
            'star' => 'gold', 'sparkles' => 'gold', 'sparkle' => 'gold', 'key' => 'gold',
            'bank' => 'gold', 'lock' => 'gold', 'unlock' => 'gold', 'shield' => 'gold',
            'shield-check' => 'gold', 'bell' => 'gold', 'megaphone' => 'gold', 'flag' => 'gold',
            'graduation' => 'gold', 'clipboard' => 'gold', 'note' => 'gold', 'notebook' => 'gold',
            'book' => 'gold', 'book-open' => 'gold', 'edit' => 'gold', 'pin' => 'gold',
            'hash' => 'gold', 'calendar' => 'gold', 'briefcase' => 'gold', 'building' => 'gold',
            // نارنجی گرم — انرژی، هدف، اقدام
            'fire' => 'warn', 'streak' => 'warn', 'zap' => 'warn', 'sunrise' => 'warn',
            'rocket' => 'warn', 'target' => 'warn', 'send' => 'warn', 'play' => 'warn',
            'trend-up' => 'success', 'progress' => 'warn', 'route' => 'warn',
            'plan' => 'warn', 'tasks' => 'warn', 'filter' => 'warn', 'gauge' => 'warn',
            'percent' => 'warn', 'hourglass' => 'warn',
            // سبز — رشد، افراد، زمان
            'home' => 'sage', 'leaf' => 'sage', 'seedling' => 'sage', 'review' => 'sage',
            'refresh' => 'sage', 'repeat' => 'sage', 'inbox' => 'sage', 'users' => 'sage',
            'users-2' => 'sage', 'user' => 'sage', 'user-2' => 'sage', 'user-plus' => 'sage',
            'user-check' => 'sage', 'wave' => 'sage', 'signal' => 'sage', 'history' => 'sage',
            'clock' => 'sage', 'timer' => 'sage', 'desktop' => 'sage', 'smartphone' => 'sage',
            'glasses' => 'sage', 'moon' => 'sage',
            // سبز تأیید
            'check' => 'success', 'check-circle' => 'success', 'status-full' => 'success',
            'status-partial' => 'warn', 'status-missed' => 'danger',
            // قرمز — خطر، حذف، نبود
            'x-circle' => 'danger', 'ban' => 'danger', 'trash' => 'danger',
            'alert-circle' => 'danger', 'alert-triangle' => 'danger', 'close' => 'danger',
            'x' => 'danger', 'phone-off' => 'danger',
            // آبی — داده، جست‌وجو، فهرست
            'chart' => 'info', 'bar' => 'info', 'pie' => 'info', 'database' => 'info',
            'search' => 'info', 'list' => 'info', 'grid' => 'info', 'dots' => 'info',
            'image' => 'info', 'globe' => 'info', 'video' => 'info', 'mic' => 'info',
            'eye' => 'info', 'settings' => 'info', 'message' => 'info', 'phone' => 'info',
            'paperclip' => 'info', 'copy' => 'info', 'external' => 'info', 'info' => 'info',
            'menu' => 'muted', 'minus' => 'muted', 'plus' => 'muted',
            'minus-circle' => 'muted', 'plus-circle' => 'muted', 'circle' => 'muted',
            'circle-dashed' => 'muted', 'status-pending' => 'muted', 'dot' => 'muted',
            'login' => 'sage', 'logout' => 'muted',
            'arrow-left' => 'muted', 'arrow-right' => 'muted', 'arrow-up' => 'muted',
            'arrow-down' => 'muted', 'chevron-left' => 'muted', 'chevron-right' => 'muted',
            'chevron-up' => 'muted', 'chevron-down' => 'muted', 'stop' => 'muted',
            // حال و احساس
            'smile' => 'gold', 'mood' => 'gold', 'feel-great' => 'success',
            'feel-good' => 'success', 'feel-hard' => 'warn', 'feel-tired' => 'info',
            'feel-bad' => 'danger', 'heart' => 'danger',
            'pwa' => 'gold',
        ];
        return $m[$name] ?? 'sage';
    }
}

/**
 * ساخت یک آیکون SVG.
 *
 * @param string $name  نام آیکون از icon_map()
 * @param int    $size  اندازه به پیکسل
 * @param string $cls   کلاس‌های CSS اضافه
 * @param string $tone  تن رنگی؛ خالی = ارث‌بری از currentColor
 */
function icon(string $name, int $size = 22, string $cls = '', string $tone = ''): string
{
    $map = icon_map();
    $def = $map[$name] ?? $map['info'];

    // tone:
    //   ''  → تنِ خودکار همان آیکون (رنگی، پیش‌فرض)
    //   'inherit' → رنگ از CSS والد (currentColor) — برای کارت‌های خالی و متن‌ها
    //   نام تن   → همان تن صریح
    $toneMap = icon_tones();
    if ($tone === 'inherit') {
        $color = 'currentColor';
    } else {
        $autoTone = $tone !== '' ? $tone : icon_tint($name);
        $color    = $toneMap[$autoTone] ?? 'currentColor';
    }

    // لایهٔ نرم پشت — همان رنگ با شفافیت کم، برای عمق بدون شلوغی
    $backOpacity = $tone === 'inherit' ? 0.14 : 0.22;
    $back = '';
    if (!empty($def['fill'])) {
        $back = '<g fill="' . $color . '" fill-opacity="' . $backOpacity . '" stroke="none">'
              . $def['fill'] . '</g>';
    }

    $classes = trim('ic ' . $cls);
    $attrs   = 'class="' . e($classes) . '"';

    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '"'
         . ' viewBox="0 0 24 24" data-icon="' . e($name) . '" ' . $attrs . ' aria-hidden="true" focusable="false"'
         . ' stroke-linecap="round" stroke-linejoin="round">'
         . $back
         . '<g fill="none" stroke="' . $color . '" stroke-width="1.8">' . $def['stroke'] . '</g>'
         . '</svg>';
}
