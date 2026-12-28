<?php
/**
 * Thema Klal Yisrael: dezelfde HTML en opmaak als het voorstel (klal-israel.github.io/voorstel).
 *
 * Wat de beheerder zelf regelt:
 *  - Menu's (Weergave > Menu's): hoofdmenu en voetmenu, elk in het Nederlands en het Engels.
 *    Hoofdmenu: een item met onderliggende items wordt een uitklapgroep; extra CSS-klassen per item:
 *      'taal'  = taalknop (gaat naar dezelfde pagina in de andere taal),
 *      'knop'  = omlijnde knop, 'knop vol' = gevulde knop. De 'titelattribuut' van een knop
 *                is de korte tekst voor telefoon en tablet (bijv. 'Aanmelden').
 *    Voetmenu: elk hoofditem is een kolom met kop; klasse 'tekst' = gewone tekst zonder link (adres).
 *  - Per pagina (vak 'Klal Yisrael' onder de editor): taal, tegenhanger in de andere taal,
 *    rubriek boven de titel, en de plaatsing van de uitgelichte afbeelding (rechts, portret of breed).
 */

if (!defined('ABSPATH')) exit;

/* ---------- basis ---------- */
add_action('after_setup_theme', function () {
    add_theme_support('post-thumbnails');
    add_theme_support('editor-styles');
    add_editor_style('editor.css');                          // de blokeditor in dezelfde letters en kleuren als de site
    register_nav_menus([
        'hoofd_nl' => 'Hoofdmenu (Nederlands)',
        'hoofd_en' => 'Hoofdmenu (Engels)',
        'voet_nl'  => 'Voetmenu (Nederlands)',
        'voet_en'  => 'Voetmenu (Engels)',
    ]);
});

/* WordPress-toevoegingen die de opmaak van het voorstel zouden veranderen */
add_filter('run_wptexturize', '__return_false');              // aanhalingstekens en streepjes blijven zoals getypt
remove_filter('the_content', 'convert_smilies', 20);
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'rest_output_link_wp_head');
remove_action('wp_head', 'wp_oembed_add_discovery_links');
add_filter('wpcf7_autop_or_not', '__return_false');         // Contact Form 7: geen extra <p> en <br>
remove_filter('the_content', 'wp_filter_content_tags', 12);  // geen decoding/loading/srcset op afbeeldingen in de tekst

/* Tekstblokken (alinea, kop, lijst, scheidingslijn) zonder de klassen die WordPress eraan hangt
   (wp-block-paragraph, wp-block-heading, wp-block-list, wp-block-separator): de opmaak komt uit stijl.css. */
function klal_zonder_blokklassen($html) {
    $p = new WP_HTML_Tag_Processor($html);
    while ($p->next_tag()) {
        foreach (iterator_to_array($p->class_list() ?? []) as $klasse) {
            if (str_starts_with($klasse, 'wp-block-') || str_starts_with($klasse, 'has-')) $p->remove_class($klasse);
        }
    }
    return $p->get_updated_html();
}
foreach (['paragraph', 'heading', 'list', 'list-item', 'separator'] as $blok) {
    add_filter('render_block_core/' . $blok, 'klal_zonder_blokklassen', 1000);
}
add_filter('should_load_separate_core_block_assets', '__return_false');
remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
add_action('wp_enqueue_scripts', function () {
    foreach (['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports', 'wp-img-auto-sizes-contain'] as $h) {
        wp_dequeue_style($h);
    }
    /* Contact Form 7 alleen laden op pagina's met een formulier */
    $post = get_post();
    if (!$post || !has_shortcode($post->post_content, 'contact-form-7')) {
        wp_dequeue_style('contact-form-7');
        wp_dequeue_script('contact-form-7');
        wp_dequeue_script('swv');
    }
}, 100);

function klal_asset($pad) {
    return trailingslashit(get_template_directory_uri()) . $pad;
}

/* ---------- taal ---------- */
function klal_taal($post = null) {
    $post = get_post($post);
    return ($post && get_post_meta($post->ID, '_klal_taal', true) === 'en') ? 'en' : 'nl';
}

function klal_tekst($sleutel, $taal) {
    static $t = [
        'nl' => [
            'sub' => 'Open Joodse Gemeente · Delft',
            'naam' => 'Open Joodse Gemeente Klal Yisrael · Delft',
            'oms' => 'Open Joodse Gemeente in Delft, sinds 2007 in de synagoge aan de Koornmarkt. Aangesloten bij Reconstructing Judaism.',
            'hoofdmenu' => 'Hoofdmenu', 'open' => 'Menu', 'sluit' => 'Sluiten', 'steunen' => 'Steunen',
            'naar' => 'Naar de inhoud', 'privacy' => 'Privacybeleid', 'privacy_slug' => 'privacybeleid',
            'aangesloten' => 'Aangesloten bij',
        ],
        'en' => [
            'sub' => 'Open Jewish Community · Delft',
            'naam' => 'Open Jewish Community Klal Yisrael · Delft',
            'oms' => 'Open Jewish Community in Delft, the Netherlands, based in the synagogue on the Koornmarkt since 2007. Affiliated with Reconstructing Judaism.',
            'hoofdmenu' => 'Main menu', 'open' => 'Menu', 'sluit' => 'Close', 'steunen' => 'Support us',
            'naar' => 'Skip to content', 'privacy' => 'Privacy policy', 'privacy_slug' => 'en-privacy-policy',
            'aangesloten' => 'Affiliated with',
        ],
    ];
    return $t[$taal][$sleutel];
}

/* startpagina per taal: Nederlands = de ingestelde voorpagina, Engels = de pagina die daar de tegenhanger van is */
function klal_thuis($taal) {
    if ($taal === 'nl') return home_url('/');
    $voor = (int) get_option('page_on_front');
    $paar = $voor ? get_post_meta($voor, '_klal_paar', true) : '';
    $p = $paar ? get_page_by_path($paar) : null;
    return $p ? get_permalink($p) : home_url('/');
}

function klal_link($post) {
    $post = get_post($post);
    if (!$post) return home_url('/');
    if ((int) get_option('page_on_front') === $post->ID) return home_url('/');
    return get_permalink($post);
}

/* dezelfde pagina in de andere taal, anders de startpagina van die taal */
function klal_paar_url($post = null) {
    $post = get_post($post);
    $ander = klal_taal($post) === 'en' ? 'nl' : 'en';
    if ($post && is_singular()) {
        $slug = get_post_meta($post->ID, '_klal_paar', true);
        $p = $slug ? get_page_by_path($slug) : null;
        if ($p) return klal_link($p);
    }
    return klal_thuis($ander);
}

/* ---------- menu's ---------- */
function klal_menu($plek) {
    $plekken = get_nav_menu_locations();
    if (empty($plekken[$plek])) return [];
    $items = wp_get_nav_menu_items($plekken[$plek]) ?: [];
    $boom = [];
    $kinderen = [];
    foreach ($items as $i) {
        $i->klassen = array_values(array_filter((array) $i->classes));
        if ((int) $i->menu_item_parent) $kinderen[(int) $i->menu_item_parent][] = $i;
        else $boom[] = $i;
    }
    foreach ($boom as $i) $i->kinderen = $kinderen[$i->ID] ?? [];
    return $boom;
}

function klal_is_huidig($item) {
    return $item->object === 'page' && is_page((int) $item->object_id);
}
function klal_cur($item) {
    return klal_is_huidig($item) ? ' aria-current="page"' : '';
}
function klal_href($item) {
    if ($item->object === 'page') return esc_url(klal_link((int) $item->object_id));
    return esc_url($item->url);
}
function klal_heeft($item, $klasse) {
    return in_array($klasse, $item->klassen, true);
}

/* rubriek boven de paginatitel: eigen veld, anders de groep in het hoofdmenu waaronder de pagina staat */
function klal_rubriek($post = null) {
    $post = get_post($post);
    $eigen = get_post_meta($post->ID, '_klal_rubriek', true);
    if ($eigen !== '') return $eigen;
    foreach (klal_menu('hoofd_' . klal_taal($post)) as $groep) {
        foreach ($groep->kinderen as $k) {
            if ($k->object === 'page' && (int) $k->object_id === $post->ID) return $groep->title;
        }
    }
    return '';
}

function klal_kop() {
    $taal = klal_taal();
    $ander = $taal === 'en' ? 'nl' : 'en';
    $menu = klal_menu('hoofd_' . $taal);
    $paar = esc_url(klal_paar_url());
    $li = [];
    $mob = [];
    $knop = null;
    $vol = null;
    $taalnaam = $ander === 'en' ? 'English' : 'Nederlands';
    foreach ($menu as $i) {
        $titel = esc_html($i->title);
        if ($i->kinderen) {
            $sub = [];
            $mobsub = [];
            foreach ($i->kinderen as $k) {
                $sub[] = '            <li><a href="' . klal_href($k) . '"' . klal_cur($k) . '>' . esc_html($k->title) . '</a></li>';
                $mobsub[] = '        <a href="' . klal_href($k) . '"' . klal_cur($k) . '>' . esc_html($k->title) . '</a>';
            }
            $li[] = "        <li><button class=\"uitklap\" type=\"button\">$titel</button>\n          <ul>\n" . implode("\n", $sub) . "\n          </ul>\n        </li>";
            $mob[] = "        <b>$titel</b>\n" . implode("\n", $mobsub);
        } elseif (klal_heeft($i, 'taal')) {
            $taalnaam = $titel;
            $li[] = '        <li><a class="taal" href="' . $paar . '" lang="' . $ander . '">' . $titel . '</a></li>';
        } elseif (klal_heeft($i, 'knop')) {
            $vol_knop = klal_heeft($i, 'vol');
            if ($vol_knop) $vol = $i; else $knop = $i;
            $li[] = '        <li><a class="knop' . ($vol_knop ? ' vol' : '') . '" href="' . klal_href($i) . '"' . klal_cur($i) . '>' . $titel . '</a></li>';
        } else {
            $li[] = '        <li><a href="' . klal_href($i) . '"' . klal_cur($i) . '>' . $titel . '</a></li>';
            $mob[] = '        <a href="' . klal_href($i) . '"' . klal_cur($i) . '>' . $titel . '</a>';
        }
    }
    $kort = function ($i) { return esc_html($i->attr_title !== '' ? $i->attr_title : $i->title); };
    $knoppen = '';
    if ($knop) $knoppen .= "\n      <a href=\"" . klal_href($knop) . '"' . klal_cur($knop) . '>' . $kort($knop) . '</a>';
    if ($vol) $knoppen .= "\n      <a class=\"vol tweede\" href=\"" . klal_href($vol) . '"' . klal_cur($vol) . '>' . $kort($vol) . '</a>';
    $steun = $vol ? "\n        <b>" . esc_html(klal_tekst('steunen', $taal)) . "</b>\n        <a href=\"" . klal_href($vol) . '"' . klal_cur($vol) . '>' . esc_html($vol->title) . '</a>' : '';
    $thuis = esc_url(klal_thuis($taal));
    $sub = esc_html(klal_tekst('sub', $taal));
    $label = esc_attr(klal_tekst('hoofdmenu', $taal));
    $open = esc_html(klal_tekst('open', $taal));
    $sluit = esc_html(klal_tekst('sluit', $taal));
    echo "<header>
  <div class=\"wrap\">
    <a class=\"merk\" href=\"$thuis\">
      <span class=\"boom\" aria-hidden=\"true\"></span>
      <span><span class=\"naam\">Klal Yisrael</span><span class=\"sub\">$sub</span></span>
    </a>

    <nav class=\"hoofd\" aria-label=\"$label\">
      <ul>
" . implode("\n", $li) . "
      </ul>
    </nav>

    <div class=\"kopknoppen\">$knoppen
    </div>
    <details class=\"mobiel\">
      <summary><span class=\"open\">$open</span><span class=\"sluit\">$sluit</span></summary>
      <div class=\"paneel\">
        <a class=\"taalwissel\" href=\"$paar\" lang=\"$ander\">$taalnaam</a>
" . implode("\n", $mob) . "$steun
      </div>
    </details>
  </div>
</header>";
}

function klal_voet() {
    $taal = klal_taal();
    $ander = $taal === 'en' ? 'nl' : 'en';
    $kol = [];
    foreach (klal_menu('voet_' . $taal) as $groep) {
        $li = [];
        foreach ($groep->kinderen as $k) {
            $t = esc_html($k->title);
            if (klal_heeft($k, 'tekst')) $li[] = "          <li>$t</li>";
            elseif (klal_heeft($k, 'taal')) $li[] = '          <li><a href="' . esc_url(klal_paar_url()) . '" lang="' . $ander . '">' . $t . '</a></li>';
            else $li[] = '          <li><a href="' . klal_href($k) . '">' . $t . '</a></li>';
        }
        $kol[] = "      <div>\n        <h2>" . esc_html($groep->title) . "</h2>\n        <ul>\n" . implode("\n", $li) . "\n        </ul>\n      </div>";
    }
    $priv = get_page_by_path(klal_tekst('privacy_slug', $taal));
    $privacy = $priv ? ' · <a href="' . esc_url(get_permalink($priv)) . '">' . esc_html(klal_tekst('privacy', $taal)) . '</a>' : '';
    $sub = esc_html(klal_tekst('sub', $taal));
    $jaar = date('Y');
    $bij = esc_html(klal_tekst('aangesloten', $taal));
    echo "<footer>
  <div class=\"wrap\">
    <div class=\"kolommen\">
      <div><div class=\"rond\"><div class=\"boom\" aria-hidden=\"true\"></div></div><div class=\"voetmerk\"><b>Klal Yisrael</b><span>$sub</span></div></div>
" . implode("\n", $kol) . "
    </div>
    <div class=\"onder\">
      <span>© $jaar Klal Yisrael, Delft$privacy</span>
      <span>$bij <a href=\"https://www.reconstructingjudaism.org/\">Reconstructing Judaism</a></span>
    </div>
  </div>
</footer>";
}

/* ---------- pagina-inhoud ---------- */
/* Een HTML-blok met alleen <!--zij--> scheidt de tekstkolom van wat ernaast staat (kaart, overzicht, plattegrond). */
function klal_inhoud_delen() {
    $html = apply_filters('the_content', get_the_content());
    $delen = preg_split('/\s*<!--zij-->\s*/', $html, 2);
    return [trim($delen[0]), isset($delen[1]) ? trim($delen[1]) : ''];
}

function klal_zijfoto($post = null) {
    $post = get_post($post);
    $plaats = get_post_meta($post->ID, '_klal_foto_plaats', true);   // '', 'portret' of 'breed'
    $klasse = 'zijfoto' . ($plaats ? ' ' . $plaats : '');
    if (has_post_thumbnail($post)) {
        $id = get_post_thumbnail_id($post);
        $src = wp_get_attachment_image_url($id, 'full');
        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
        $bij = wp_get_attachment_caption($id);
    } else {
        $src = get_post_meta($post->ID, '_klal_foto', true);
        $alt = get_post_meta($post->ID, '_klal_foto_alt', true);
        $bij = get_post_meta($post->ID, '_klal_foto_bijschrift', true);
    }
    if (!$src) return '';
    $src = str_replace('{{THEMA}}', get_template_directory_uri() . '/', $src);
    $fc = $bij ? '<figcaption>' . esc_html($bij) . '</figcaption>' : '';
    return "\n      <figure class=\"$klasse\"><img src=\"" . esc_url($src) . '" alt="' . esc_attr($alt) . "\">$fc</figure>";
}

/* {{THEMA}} in de inhoud verwijst naar de map van dit thema (QR-code, kaart, maror-logo) */
add_filter('the_content', function ($html) {
    return str_replace('{{THEMA}}', get_template_directory_uri() . '/', $html);
}, 1);

/* ---------- velden per pagina ---------- */
add_action('init', function () {
    foreach (['_klal_taal', '_klal_paar', '_klal_rubriek', '_klal_foto_plaats', '_klal_foto', '_klal_foto_alt', '_klal_foto_bijschrift'] as $m) {
        register_post_meta('page', $m, ['type' => 'string', 'single' => true, 'show_in_rest' => true,
            'auth_callback' => function () { return current_user_can('edit_pages'); }]);
    }
});

add_action('add_meta_boxes_page', function () {
    add_meta_box('klal_velden', 'Klal Yisrael', 'klal_velden_vak', 'page', 'side');
});
function klal_velden_vak($post) {
    wp_nonce_field('klal_velden', 'klal_velden_nonce');
    $v = function ($m) use ($post) { return esc_attr(get_post_meta($post->ID, $m, true)); };
    $taal = $v('_klal_taal');
    $plaats = $v('_klal_foto_plaats');
    echo '<p><label>Taal<br><select name="klal[_klal_taal]"><option value="">Nederlands</option><option value="en"' . selected($taal, 'en', false) . '>Engels</option></select></label></p>';
    echo '<p><label>Tegenhanger in de andere taal (slug)<br><input type="text" name="klal[_klal_paar]" value="' . $v('_klal_paar') . '" style="width:100%"></label></p>';
    echo '<p><label>Rubriek boven de titel (leeg = groep in het menu)<br><input type="text" name="klal[_klal_rubriek]" value="' . $v('_klal_rubriek') . '" style="width:100%"></label></p>';
    echo '<p><label>Uitgelichte afbeelding<br><select name="klal[_klal_foto_plaats]"><option value="">rechts naast de tekst</option><option value="portret"' . selected($plaats, 'portret', false) . '>rechts, portret (niet bijsnijden)</option><option value="breed"' . selected($plaats, 'breed', false) . '>breed boven de tekst</option></select></label></p>';
}
add_action('save_post_page', function ($id) {
    if (!isset($_POST['klal_velden_nonce']) || !wp_verify_nonce($_POST['klal_velden_nonce'], 'klal_velden')) return;
    if (!current_user_can('edit_page', $id)) return;
    foreach ((array) ($_POST['klal'] ?? []) as $m => $waarde) {
        if (in_array($m, ['_klal_taal', '_klal_paar', '_klal_rubriek', '_klal_foto_plaats'], true)) {
            update_post_meta($id, $m, sanitize_text_field(wp_unslash($waarde)));
        }
    }
});
