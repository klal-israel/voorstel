<?php
get_header();
while (have_posts()) : the_post();
    echo '<div class="tekst"><div class="wrap zonder"><div class="kolom">';
    the_content();
    echo '</div></div></div>';
endwhile;
get_footer();
