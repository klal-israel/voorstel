<?php
get_header();
while (have_posts()) : the_post();
    [$kolom, $zij] = klal_inhoud_delen();
    $foto = klal_zijfoto();
    $rubriek = klal_rubriek();
?>

  <div class="paginakop">
    <div class="wrap">
      <div>
<?php if ($rubriek !== '') : ?>        <p class="rubriek"><?php echo esc_html($rubriek); ?></p>
<?php endif; ?>        <h1><?php the_title(); ?></h1>
      </div>
      <div class="boom" aria-hidden="true"></div>
    </div>
  </div>

  <div class="tekst">
    <div class="wrap<?php echo ($foto || $zij) ? '' : ' zonder'; ?>"><?php echo $foto; ?>
      <div class="kolom">
<?php echo $kolom; ?>
      </div><?php echo $zij ? "\n" . $zij : ''; ?>
    </div>
  </div>

<?php
endwhile;
get_footer();
