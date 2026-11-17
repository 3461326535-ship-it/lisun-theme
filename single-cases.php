<?php
$single_case_is_zh = ( 'zh' === lisun_theme_language() );
// 2026-11-17 11:21 CST: Route Chinese cases into their own two-column detail renderer; the English renderer remains unchanged below.
if ( $single_case_is_zh ) {
	require get_template_directory() . '/includes/single-case-zh-detail.php';
	return;
}
// 2026-11-11 11:58 CST: Route only English cases into the new two-column editorial detail renderer.
if ( ! $single_case_is_zh ) {
	$lisun_editorial_detail = array(
		'post_type'     => 'cases',
		'wrapper_class' => 'case_info',
		'tabs_class'    => 'case_detail_tabs',
		'image_field'   => 'cases-image',
		'content_field' => 'cases-text',
		'archive_url'   => home_url( '/cases/' ),
		'archive_label' => 'Successful Case',
		'legacy_css'    => 'cases-s.css',
	);
	require get_template_directory() . '/includes/single-editorial-detail.php';
	return;
}
?>
<!doctype html>

<html lang="<?php echo esc_attr( $single_case_is_zh ? 'zh-CN' : 'en' ); ?>">



<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php if(get_field('title')){echo the_field('title');}else{wp_title('');}echo " - ".get_bloginfo('name');?></title>

    <meta name="description" content="<?php echo get_field('description');?>">

    <meta name="keywords" content="<?php echo get_field('keywords');?>">

    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'cases-s.css', '20261013-2' ) ); ?>" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<?php wp_head();?>
</head>



<body>

    <?php require_once("nav.php");?>



    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>

            <a class="fa" href="/cases/"><?php echo esc_html( lisun_theme_text( 'Successful Case' ) ); ?></a>

            <span><?php the_title();?></span>

            <div class="clearfix"></div>

        </div>

    </div>



    <?php if(!isset($_COOKIE['views'.$post->ID.COOKIEHASH])||$_COOKIE['views'.$post->ID.COOKIEHASH]!= '1'){setPostViews($post->ID);setcookie('views'.$post->ID.COOKIEHASH,'1',time() + 99999999,COOKIEPATH,COOKIE_DOMAIN);}?>



    <div class="out_wrap left_right_wrap case_info">

        <div class="content_wrap">

            <div class="right_wrap">

                <span class="fa time">

                    <?php if ( $single_case_is_zh ) : ?><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?><?php else : ?><?php the_time(' d ');?><?php echo date('M, ',get_the_time('U '));?><?php echo get_the_time('Y');?><?php endif; ?>

                </span>

                <span class="bar_char fa"><?php echo ' '.getPostViews(get_the_ID());?> <?php echo $single_case_is_zh ? '次' : 'Views'; ?></span>
                <?php if ( ! $single_case_is_zh ) : ?><span class="fa" style="margin-left:10px;">Author: <?php the_author();?></span><?php endif; ?>
                
                <h1><?php the_title();?></h1>

                <div class="rich_text" style="margin-bottom: 40px;">

                    <?php 

						$content = str_replace('src="https://www.youtube.com','srcc="https://www.youtube.com',get_field('cases-text'));

						$content = str_replace('src=','src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=',$content);

						$content = str_replace('srcc=','src=',$content);

						echo $content;

					?>

					 <?php the_tags( $single_case_is_zh ? '标签：' : 'Tags：', ' , ' , '' ); ?>

                </div>

                <div class="sharethis-inline-share-buttons" style="text-align:right;z-index:-1;padding: 10px 0 10px 0px;"></div>

                <?php require_once("message.php");?>

            </div>



            <div class="left_wrap sidebar">

                <?php $tmptags=wp_get_post_tags($post->ID);$tags=array();if($tmptags){foreach($tmptags as $tag){$tags[]=$tag->slug;}}//获取当前页面的tag?>



                <?php $posts_array=get_posts(array('posts_per_page'=>10,'post_type'=>'cases',));if($posts_array)://cases?>

                <h2><?php echo esc_html( lisun_theme_text( 'Successful Case' ) ); ?></h2>

                <?php foreach($posts_array as $post):?>

                <div class="list title">

                    <h3>

                        <a href="<?php the_permalink();?>">

                            <?php the_title();?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;wp_reset_postdata();endif;?>



                <?php wp_reset_postdata();$posts_1=get_field('related-products');if($posts_1)://Related Products?>

                    <h2><?php echo esc_html( lisun_theme_text( 'Related Products' ) ); ?></h2>

                <?php foreach($posts_1 as $post):setup_postdata($post);?>

                <div class="list title">

                    <h3>

                        <a href="<?php echo get_the_permalink($post);?>">

                            <?php echo get_the_title($post);?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;wp_reset_postdata();endif;?>

                <?php $args=array('posts_per_page'=> 10,'post_type'=>'products','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));?>

                <?php $posts=get_posts($args);if($posts):if(empty($posts_1)):?>

                <h2><?php echo esc_html( lisun_theme_text( 'Related Products' ) ); ?></h2>

                <?php endif;?>

                <?php foreach($posts as $post):?>

                <div class="list title">

                    <h3>

                        <a href="<?php the_permalink();?>">

                            <?php the_title();?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;wp_reset_postdata();endif;?>



                <?php wp_reset_postdata();$posts_2=get_field('related-standards');if($posts_2):?>

                    <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>

                <?php foreach($posts_2 as $id):$image=get_field('standards-image',$id);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

                <div class="list">

                    <a href="<?php echo get_the_permalink($id);?>">

                        <img alt="<?php echo get_the_title($id);?>"

                            src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                            data-src="<?php echo $image['sizes']['thumbnail'];?>" />

                    </a>

                    <h3>

                        <a href="<?php echo get_the_permalink($id);?>">

                            <?php echo get_the_title($id);?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;endif;?>

                <?php $args=array('posts_per_page'=> 10,'post_type'=>'standards','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);if($posts):if(empty($posts_2)):?>

                <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>

                <?php endif;?>

                <?php foreach($posts as $post):$image=get_field('standards-image',$post->ID);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

                <div class="list">

                    <a href="<?php the_permalink();?>">

                        <img alt="<?php the_title();?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                            data-src="<?php echo $image['sizes']['thumbnail'];?>" />

                    </a>

                    <h3>

                        <a href="<?php the_permalink();?>">

                            <?php the_title();?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;wp_reset_postdata();endif;?>



                <?php $posts = get_field('related-applications');if($posts)://Related Applications?>

                <h2><?php echo esc_html( lisun_theme_text( 'Related Applications' ) ); ?></h2>

                <?php foreach($posts as $id):$image=get_field('application-image',$id);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

                <div class="list">

                    <a href="<?php echo get_the_permalink($id);?>">

                        <img alt="<?php echo get_the_title($id);?>"

                            src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                            data-src="<?php echo $image['sizes']['thumbnail'];?>" />

                    </a>

                    <h3>

                        <a href="<?php echo get_the_permalink($id);?>">

                            <?php echo get_the_title($id);?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;else:$args=array('posts_per_page'=> 10,'post_type'=>'applications','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts = get_posts( $args );if($posts):?>

                <h2><?php echo esc_html( lisun_theme_text( 'Related Applications' ) ); ?></h2>

                <?php foreach($posts as $post):$image=get_field('application-image',$post->ID);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

                <div class="list">

                    <a href="<?php the_permalink();?>">

                        <img alt="<?php the_title();?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="

                            data-src="<?php echo $image['sizes']['thumbnail'];?>" />

                    </a>

                    <h3>

                        <a href="<?php the_permalink();?>">

                            <?php the_title();?>

                        </a>

                    </h3>

                </div>

                <?php endforeach;wp_reset_postdata();endif;endif;?>

            </div>

            <div class="clearfix"></div>

        </div>

    </div>

    <?php get_footer();?>
