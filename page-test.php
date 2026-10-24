<?php



/**

 * Template Name: 测试服务

 */

?>

<!doctype html>

<html lang="zh-cmn-Hans">



<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title>

        <?php if (get_field('title')) {

            echo the_field('title');

        } else {

            wp_title('');

        }

        echo " - " . get_bloginfo('name'); ?>

    </title>

    <meta name="description" content="<?php echo get_field('description'); ?>">

    <meta name="keywords" content="<?php echo get_field('keywords'); ?>">

    <link rel="stylesheet" href="/wp-content/themes/lisun/css/applications-s.css" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">

        $(function() {

            if (document.body.clientWidth > 1000) {

                $(".product_info .list:nth-child(4n)").after("<div class='newline'></li>");

            } else {

                $(".product_info .list:nth-child(2n)").after("<div class='newline'></li>");

            }

        });

    </script>

</head>



<body>

    <?php require_once("nav.php"); ?>



    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/" target="_blank">首页</a>

            <span><?php the_title(); ?></span>

            <div class="clearfix"></div>

        </div>

    </div>



    <div class="out_wrap left_right_wrap application_info">

        <div class="content_wrap">

            <div class="right_wrap">

                <h1><?php the_title(); ?></h1>

                <div class="rich_text">

                    <h2><?php echo get_field('application-title'); ?></h2>

                    <?php

                    $content = str_replace('src="https://www.youtube.com', 'srcc="https://www.youtube.com', get_field('application-text'));

                    $content = str_replace('src=', 'src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=', $content);

                    $content = str_replace('srcc=', 'src=', $content);

                    echo $content;

                    ?>

                    <?php

                    $posts = get_field('res-products');

                    if ($posts) : ?>

                        <div class="out_wrap product_info">

                            <div class="content_wrap">

                                <?php foreach ($posts as $post) : ?>

                                    <?php setup_postdata($post); ?>

                                    <div class="list">

                                        <a href="<?php the_permalink(); ?>" target="_blank">

                                            <img alt="<?php the_title(); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo get_field('product-image', $post->ID)[0]['product-image-item']['url']; ?>" />

                                        </a>

                                        <h3>

                                            <a href="<?php the_permalink(); ?>" target="_blank">

                                                <?php the_field('product-no'); ?>

                                                <?php the_title(); ?>

                                            </a>

                                        </h3>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                        <?php wp_reset_postdata(); ?>

                    <?php endif; ?>

                </div>

                <?php

                //其他应用内容

                if (have_rows('add-application-content')) : ?>

                    <div class="rich_text">

                        <?php while (have_rows('add-application-content')) : the_row();

                            // vars

                            $title = get_sub_field('application-title2');

                            $posts = get_sub_field('res-products2');

                            $content = str_replace('src="https://www.youtube.com', 'srcc="https://www.youtube.com', get_sub_field('application-text2'));

                            $content = str_replace('src=', 'src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=', $content);

                            $content = str_replace('srcc=', 'src=', $content);

                        ?>

                            <?php if (!empty($title)) : ?>

                                <h2><?php echo $title; ?></h2>

                            <?php endif; ?>

                            <?php if (!empty($content)) : ?>

                                <?php echo $content; ?>

                            <?php endif; ?>

                            <?php

                            if ($posts) : ?>

                                <div class="out_wrap product_info">

                                    <div class="content_wrap">

                                        <?php foreach ($posts as $post) : ?>

                                            <?php setup_postdata($post); ?>

                                            <div class="list">

                                                <a href="<?php the_permalink(); ?>" target="_blank">

                                                    <img alt="<?php the_title(); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo get_field('product-image', $post->ID)[0]['product-image-item']['url']; ?>" />

                                                </a>

                                                <h3>

                                                    <a href="<?php the_permalink(); ?>" target="_blank">

                                                        <?php the_field('product-no'); ?>

                                                        <?php the_title(); ?>

                                                    </a>

                                                </h3>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                                <?php wp_reset_postdata(); ?>

                            <?php endif; ?>

                            <?php ?>

                        <?php endwhile; ?>

                    </div>

                <?php endif; ?>

                <!--<div class="addthis_inline_share_toolbox" style="text-align:right"></div>-->
             <div class="a2a_kit a2a_kit_size_32 a2a_default_style" style="text-align:right;" data-a2a-url="https://www.lisungroup.cn/">
    
<a class="a2a_button_facebook"></ a>
<a class="a2a_button_twitter"></ a>
<a class="a2a_button_printfriendly"></ a>
<a class="a2a_button_email"></ a>
<a class="a2a_button_pinterest"></ a>
<a class="a2a_button_google_gmail"></ a>
<a class="a2a_button_linkedin"></ a>
<a class="a2a_dd" href="https://www.addtoany.com/share"></a>
</div>
<script>
var a2a_config = a2a_config || {};
a2a_config.locale = "zh-CN";
</script>


                <?php require_once("message.php"); ?>

            </div>



            <div class="left_wrap sidebar">

                <?php $tmptags = wp_get_post_tags($post->ID);

                $tags = array();

                if ($tmptags) {

                    foreach ($tmptags as $tag) {

                        $tags[] = $tag->slug;

                    }

                } //获取当前页面的tag

                ?>



                <?php $posts_array = get_posts(array('posts_per_page' => 4, 'post_type' => 'applications',)); //Application

                ?>

                <?php if ($posts_array) : ?>

                    <h2>相关应用</h2>

                    <?php foreach ($posts_array as $post) : $image = get_field('application-image', $post->ID);

                        if (empty($image)) $image['sizes']['thumbnail'] = '/wp-content/themes/lisun/img/default-100x100.jpg'; ?>

                        <div class="list">

                            <a href="<?php the_permalink(); ?>" target="_blank">

                                <img alt="<?php the_title(); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo $image['sizes']['thumbnail']; ?>" />

                            </a>

                            <h3>

                                <a href="<?php the_permalink(); ?>" target="_blank">

                                    <?php the_title(); ?>

                                </a>

                            </h3>

                        </div>

                    <?php endforeach;

                    wp_reset_postdata(); ?>

                <?php endif; ?>



                <?php $posts = get_field('related-products'); //Related Products

                ?>

                <?php if ($posts) : ?>

                    <h2>相关产品</h2>

                    <?php foreach ($posts as $id) : ?>

                        <div class="list title">

                            <h3>

                                <a href="<?php echo get_the_permalink($id); ?>" target="_blank">

                                    <?php echo get_the_title($id); ?>

                                </a>

                            </h3>

                        </div>

                    <?php endforeach; ?>

                <?php else : ?>

                    <?php $args = array('posts_per_page' => 25, 'post_type' => 'products', 'tax_query' => array(array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => $tags,)));

                    $posts = get_posts($args); ?>

                    <?php if ($posts) : ?>

                        <h2>相关产品</h2>

                        <?php foreach ($posts as $post) : ?>

                            <div class="list title">

                                <h3>

                                    <a href="<?php the_permalink(); ?>" target="_blank">

                                        <?php the_title(); ?>

                                    </a>

                                </h3>

                            </div>

                        <?php endforeach;

                        wp_reset_postdata(); ?>

                    <?php endif; ?>

                <?php endif; ?>



                <?php $posts = get_field('related-standards'); //Related Standards

                ?>

                <?php if ($posts) : ?>

                    <h2>相关标准</h2>

                    <?php foreach ($posts as $id) : $image = get_field('standards-image', $id);

                        if (empty($image)) $image['sizes']['thumbnail'] = '/wp-content/themes/lisun/img/default-100x100.jpg'; ?>

                        <div class="list">

                            <a href="<?php echo get_the_permalink($id); ?>" target="_blank">

                                <img alt="<?php echo get_the_title($id); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo $image['sizes']['thumbnail']; ?>" />

                            </a>

                            <h3>

                                <a href="<?php echo get_the_permalink($id); ?>" target="_blank">

                                    <?php echo get_the_title($id); ?>

                                </a>

                            </h3>

                        </div>

                    <?php endforeach; ?>

                <?php else : ?>

                    <?php $args = array('posts_per_page' => 10, 'post_type' => 'standards', 'tax_query' => array(array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => $tags,)));

                    $posts = get_posts($args); ?>

                    <?php if ($posts) : ?>

                        <h2>相关标准</h2>

                        <?php foreach ($posts as $post) : $image = get_field('standards-image', $post->ID);

                            if (empty($image)) $image['sizes']['thumbnail'] = '/wp-content/themes/lisun/img/default-100x100.jpg'; ?>

                            <div class="list">

                                <a href="<?php the_permalink(); ?>" target="_blank">

                                    <img alt="<?php the_title(); ?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo $image['sizes']['thumbnail']; ?>" />

                                </a>

                                <h3>

                                    <a href="<?php the_permalink(); ?>" target="_blank">

                                        <?php the_title(); ?>

                                    </a>

                                </h3>

                            </div>

                        <?php endforeach;

                        wp_reset_postdata(); ?>

                    <?php endif; ?>

                <?php endif; ?>



                <?php $posts = get_field('related-news'); //Related NEWS

                ?>

                <?php if ($posts) : ?>

                    <h2>相关技术文章</h2>

                    <?php foreach ($posts as $id) : ?>

                        <div class="list title">

                            <h3>

                                <a href="<?php echo get_the_permalink($id); ?>" target="_blank">

                                    <?php echo get_the_title($id); ?>

                                </a>

                            </h3>

                        </div>

                    <?php endforeach; ?>

                <?php else : ?>

                    <?php $args = array('posts_per_page' => 30, 'post_type' => 'news', 'tax_query' => array(array('taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => $tags,)));

                    $posts = get_posts($args); ?>

                    <?php if ($posts) : ?>

                        <h2>相关技术文章</h2>

                        <?php foreach ($posts as $post) : ?>

                            <div class="list title">

                                <h3>

                                    <a href="<?php the_permalink(); ?>" target="_blank">

                                        <?php the_title(); ?>

                                    </a>

                                </h3>

                            </div>

                        <?php endforeach;

                        wp_reset_postdata(); ?>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

            <div class="clearfix"></div>

        </div>

    </div>



    <?php get_footer(); ?>