<?php
/*
Template Name: Welkom
Template Post Type: page
*/
get_header();
while (have_posts()) : the_post();
    echo apply_filters('the_content', get_the_content());
endwhile;
get_footer();
