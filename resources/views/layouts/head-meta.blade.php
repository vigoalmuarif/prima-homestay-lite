@php
    $pageTitle = $title ?? null;

    if (!$pageTitle) {
        $segment = request()->segment(1) ?: 'Dashboard';
        $pageTitle = ucwords(str_replace(['-', '_'], ' ', $segment));
    }

    // Bersihkan kata bawaan template jika ada
    $pageTitle = str_ireplace(['TailAdmin', 'Laravel'], '', $pageTitle);
    $pageTitle = trim($pageTitle, " -|\t\n\r\0\x0B");

    if (empty($pageTitle)) {
        $pageTitle = 'Dashboard';
    }

    $browserTitle = $pageTitle . ' | Prima Homestay';
    $metaDescription = 'Prima Homestay — Sistem Manajemen Reservasi, Kamar, Layanan, dan Keuangan Homestay';
@endphp
<title>{{ $browserTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
