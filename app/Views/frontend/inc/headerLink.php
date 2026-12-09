<!DOCTYPE html>
<html lang="zxx">
<head>
<?php
$seoData = $seo ?? [];
$metaTitle = trim((string) ($seoData['title'] ?? ($page ?? '')));
$metaDescription = trim((string) ($seoData['description'] ?? ''));
$metaKeywords = trim((string) ($seoData['keywords'] ?? ''));
$metaRobots = trim((string) ($seoData['robots'] ?? ''));
$canonicalUrl = trim((string) ($seoData['canonical'] ?? ''));
?>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1">
	<meta name="description" content="<?= esc($metaDescription) ?>">
	<meta name="keywords" content="<?= esc($metaKeywords) ?>">
<?php if ($metaRobots !== ''): ?>
	<meta name="robots" content="<?= esc($metaRobots) ?>">
<?php endif; ?>
	<meta name="author" content="Awaiken">
	<!-- Page Title -->
    <title><?= esc($metaTitle) ?></title>
<?php if ($canonicalUrl !== ''): ?>
	<link rel="canonical" href="<?= esc($canonicalUrl) ?>">
<?php endif; ?>
<?php if (!empty($seoData['og_title']) || !empty($seoData['og_description']) || !empty($seoData['og_image'])): ?>
	<!-- Open Graph -->
	<meta property="og:type" content="<?= esc($seoData['og_type'] ?? 'website') ?>">
	<meta property="og:title" content="<?= esc($seoData['og_title'] ?? $metaTitle) ?>">
<?php if (!empty($seoData['og_description'])): ?>
	<meta property="og:description" content="<?= esc($seoData['og_description']) ?>">
<?php endif; ?>
<?php if (!empty($seoData['og_url'])): ?>
	<meta property="og:url" content="<?= esc($seoData['og_url']) ?>">
<?php endif; ?>
<?php if (!empty($seoData['og_image'])): ?>
	<meta property="og:image" content="<?= esc($seoData['og_image']) ?>">
<?php endif; ?>
<?php if (!empty($seoData['og_site_name'])): ?>
	<meta property="og:site_name" content="<?= esc($seoData['og_site_name']) ?>">
<?php endif; ?>
	<!-- Twitter Card -->
	<meta name="twitter:card" content="<?= esc($seoData['twitter_card'] ?? 'summary') ?>">
	<meta name="twitter:title" content="<?= esc($seoData['twitter_title'] ?? ($seoData['og_title'] ?? $metaTitle)) ?>">
<?php if (!empty($seoData['twitter_description']) || !empty($seoData['og_description'])): ?>
	<meta name="twitter:description" content="<?= esc($seoData['twitter_description'] ?? $seoData['og_description']) ?>">
<?php endif; ?>
<?php if (!empty($seoData['twitter_image']) || !empty($seoData['og_image'])): ?>
	<meta name="twitter:image" content="<?= esc($seoData['twitter_image'] ?? $seoData['og_image']) ?>">
<?php endif; ?>
<?php endif; ?>
<?php if (!empty($seoData['json_ld']) && is_array($seoData['json_ld'])): ?>
	<script type="application/ld+json"><?= json_encode($seoData['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
	<!-- Favicon Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="<?= base_url('public/assets/template/') ?>images/favicon.png">
	<!-- Google Fonts Css-->
	<link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Marcellus&amp;family=Sora:wght@100..800&amp;display=swap" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
	<!-- Bootstrap Css -->
	<link href="<?= base_url('public/assets/template/') ?>css/bootstrap.min.css" rel="stylesheet" media="screen">
	<!-- SlickNav Css -->
	<link href="<?= base_url('public/assets/template/') ?>css/slicknav.min.css" rel="stylesheet">
	<!-- Swiper Css -->
	<link rel="stylesheet" href="<?= base_url('public/assets/template/') ?>css/swiper-bundle.min.css">
	<!-- Font Awesome Icon Css-->
	<link href="<?= base_url('public/assets/template/') ?>css/all.min.css" rel="stylesheet" media="screen">
	<!-- Animated Css -->
	<link href="<?= base_url('public/assets/template/') ?>css/animate.css" rel="stylesheet">
    <!-- Magnific Popup Core Css File -->
	<link rel="stylesheet" href="<?= base_url('public/assets/template/') ?>css/magnific-popup.css">
	<!-- Mouse Cursor Css File -->
	 	<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

	<!-- Main Custom Css -->
	<link href="<?= base_url('public/assets/template/') ?>css/custom.css" rel="stylesheet" media="screen">

</head>