<?php
$taal = klal_taal();
$welkom = is_front_page() || is_page_template('sjabloon-welkom.php');
$titel = $welkom ? klal_tekst('naam', $taal) : get_the_title() . ' · ' . klal_tekst('naam', $taal);
$oms = klal_tekst('oms', $taal);
?><!doctype html>
<html lang="<?php echo $taal; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title><?php echo esc_html($titel); ?></title>
<meta name="description" content="<?php echo esc_attr($oms); ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo esc_attr($titel); ?>">
<meta property="og:description" content="<?php echo esc_attr($oms); ?>">
<meta property="og:image" content="<?php echo esc_url(klal_asset('beeld/deel.jpg')); ?>">
<meta property="og:url" content="<?php echo esc_url(is_singular() ? klal_link(get_post()) : home_url('/')); ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url(klal_asset('beeld/icoon-32.png')); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url(klal_asset('beeld/icoon-180.png')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(klal_asset('stijl.css')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(klal_asset('wp.css')); ?>">
<?php wp_head(); ?>
</head>
<body<?php if (is_admin_bar_showing()) echo ' class="admin-bar"'; ?>>
<?php wp_body_open(); ?>
<a class="naar-inhoud" href="#inhoud"><?php echo esc_html(klal_tekst('naar', $taal)); ?></a>

<?php klal_kop(); ?>


<main id="inhoud">
