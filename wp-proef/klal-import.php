<?php
/* Proef in WordPress Playground: zet pagina's, formulieren en menu's uit klal-import.json in een lege WordPress.
   Niet bedoeld voor klal-israel.nl zelf (daar bestaan de Nederlandse pagina's al). */
require_once '/wordpress/wp-load.php';
/* slot: dit script wist alle pagina's en berichten, en mag dus alleen in een proef-WordPress van Playground draaien */
if (!preg_match('#^https?://(wpsandbox|playground)\.wordpress\.net/#', home_url('/'))) exit("Gestopt: dit script is alleen voor WordPress Playground.\n");
wp_set_current_user(1);
kses_remove_filters();

$d = json_decode(file_get_contents('/wordpress/klal-import.json'), true);
$home = home_url('/');
$thema = home_url('/wp-content/themes/klal-yisrael/');

/* voorbeeldinhoud van WordPress weg */
foreach (get_posts(['post_type' => ['page', 'post'], 'numberposts' => -1, 'post_status' => 'any']) as $p) wp_delete_post($p->ID, true);

/* formulieren */
$form = [];
foreach ($d['formulieren'] as $sleutel => $f) {
    $cf = WPCF7_ContactForm::get_template(['title' => $f['titel'], 'locale' => $f['taal'] === 'en' ? 'en_US' : 'nl_NL']);
    $props = $cf->get_properties();
    $props['form'] = $f['form'];
    $cf->set_properties($props);
    $form[$sleutel] = $cf->save();
}

/* pagina's */
$id = [];
foreach ($d['paginas'] as $p) {
    $inhoud = str_replace(['{{HOME}}', '{{THEMA}}'], [$home, $thema], $p['inhoud']);
    $inhoud = preg_replace_callback('/\{\{FORM:([a-z-]+)\}\}/', function ($m) use ($form) { return $form[$m[1]]; }, $inhoud);
    $meta = ['_klal_taal' => $p['taal'] === 'en' ? 'en' : '', '_klal_paar' => $p['paar'], '_klal_rubriek' => $p['rubriek'] ?? ''];
    if (!empty($p['foto'])) {
        $meta['_klal_foto'] = str_replace('{{THEMA}}', $thema, $p['foto']);
        $meta['_klal_foto_alt'] = $p['foto_alt'];
        $meta['_klal_foto_plaats'] = $p['foto_plaats'];
        $meta['_klal_foto_bijschrift'] = $p['foto_bijschrift'];
    }
    $nieuw = ['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['titel'], 'post_name' => $p['slug'],
              'post_content' => $inhoud, 'meta_input' => $meta];
    if (!empty($p['sjabloon'])) $nieuw['page_template'] = $p['sjabloon'];
    $id[$p['slug']] = wp_insert_post(wp_slash($nieuw), true);
    if (is_wp_error($id[$p['slug']])) { echo 'FOUT ' . $p['slug'] . ': ' . $id[$p['slug']]->get_error_message() . "\n"; }
}

/* menu's */
$plekken = [];
$namen = ['hoofd_nl' => 'Hoofdmenu (Nederlands)', 'hoofd_en' => 'Hoofdmenu (Engels)', 'voet_nl' => 'Voetmenu (Nederlands)', 'voet_en' => 'Voetmenu (Engels)'];
foreach ($d['menus'] as $plek => $items) {
    $bestaand = wp_get_nav_menu_object($namen[$plek]);
    if ($bestaand) wp_delete_nav_menu($bestaand->term_id);
    $menu = wp_create_nav_menu($namen[$plek]);
    $voeg = function ($item, $ouder) use ($menu, $id, &$voeg) {
        $a = ['menu-item-title' => $item['titel'], 'menu-item-status' => 'publish', 'menu-item-parent-id' => $ouder,
              'menu-item-classes' => $item['klassen'] ?? '', 'menu-item-attr-title' => $item['kort'] ?? ''];
        if (isset($item['pagina'])) {
            $a += ['menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $id[$item['pagina']]];
        } else {
            $a += ['menu-item-type' => 'custom', 'menu-item-url' => $item['url']];
        }
        $nieuw = wp_update_nav_menu_item($menu, 0, $a);
        foreach ($item['kinderen'] ?? [] as $k) $voeg($k, $nieuw);
    };
    foreach ($items as $item) $voeg($item, 0);
    $plekken[$plek] = $menu;
}
set_theme_mod('nav_menu_locations', $plekken);
update_user_meta(1, 'nav_menu_recently_edited', $plekken['hoofd_nl']);   // Weergave > Menu's opent met het Nederlandse hoofdmenu

/* instellingen */
update_option('blogname', 'OJG Klal Yisrael');
update_option('blogdescription', '');
update_option('show_on_front', 'page');
update_option('page_on_front', $id[$d['voorpagina']]);
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules();
echo 'klaar: ' . count($id) . " pagina's, " . count($form) . " formulieren\n";
