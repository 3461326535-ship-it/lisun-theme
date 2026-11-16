<?php
$single_news_is_zh = ( 'zh' === lisun_theme_language() );
// 2026-11-16 17:49 CST: Restore the Chinese two-column news detail template that was lost during the server sync; English keeps its existing renderer below.
if ( $single_news_is_zh ) {
	require get_template_directory() . '/includes/single-news-zh-detail.php';
	return;
}
// 2026-11-11 11:58 CST: Route only English news into the new two-column editorial detail renderer.
if ( ! $single_news_is_zh ) {
	$lisun_editorial_detail = array(
		'post_type'     => 'news',
		'wrapper_class' => 'news_info',
		'tabs_class'    => 'news_detail_tabs',
		'image_field'   => 'news-image',
		'content_field' => 'news-text',
		'archive_url'   => home_url( '/news/' ),
		'archive_label' => 'News',
		'legacy_css'    => 'news-s.css',
	);
	require get_template_directory() . '/includes/single-editorial-detail.php';
	return;
}
?>
<!doctype html>


<html lang="<?php echo esc_attr( $single_news_is_zh ? 'zh-CN' : 'en' ); ?>">




<head>


    <meta charset="utf-8">


    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">


    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">


    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">


    <title><?php if(get_field('title'))echo the_field('title');else wp_title('');echo " - ".get_bloginfo('name');?></title>


    <meta name="description" content="<?php echo get_field('description');?>">


    <meta name="keywords" content="<?php echo get_field('keywords');?>">

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
	
	<?php wp_head();?>

</head>





<body>


    <?php require_once("nav.php");?>





    <div class="out_wrap breadcrumb_info">


        <div class="content_wrap">


            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>


            <a class="fa" href="/news/"><?php echo esc_html( lisun_theme_text( 'News Updates' ) ); ?></a>


            <span><?php the_title();?></span>


            <div class="clearfix"></div>


        </div>


    </div>





    <?php if(!isset($_COOKIE['views'.$post->ID.COOKIEHASH])||$_COOKIE['views'.$post->ID.COOKIEHASH]!= '1'){setPostViews($post->ID);setcookie('views'.$post->ID.COOKIEHASH,'1',time() + 99999999,COOKIEPATH,COOKIE_DOMAIN);}?>





    <div class="out_wrap left_right_wrap news_info">


        <div class="content_wrap">


            <div class="right_wrap">


                <span class="time fa">
                    <?php if ( $single_news_is_zh ) : ?>
                        <?php echo esc_html( get_the_time( 'Y-m-d' ) ); ?>
                    <?php else : ?>
                        <?php the_time(' d ');?><?php echo date('M, ',get_the_time('U '));?><?php echo get_the_time('Y');?>
                    <?php endif; ?>
                </span>

                <span class="bar_char fa"><?php echo ' '.esc_html( getPostViews(get_the_ID()) );?> <?php echo esc_html( $single_news_is_zh ? '次' : 'Views' ); ?></span>

                <?php if ( ! $single_news_is_zh ) : ?>
                    <span class="fa" style="margin-left:10px;">Author: <?php echo esc_html( get_the_author() );?></span>
                <?php endif; ?>

                <h1><?php the_title();?></h1>


                <div class="rich_text">


                    <?php 


						$content = str_replace('src="https://www.youtube.com','srcc="https://www.youtube.com',get_field('news-text'));


						$content = str_replace('src=','src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=',$content);


						$content = str_replace('srcc=','src=',$content);
                        echo apply_filters('the_content', $content);
					?>
					
					<div class="clearfix"></div>
                 <?php the_tags( $single_news_is_zh ? '标签：' : 'Tags：', ' , ' , '' ); ?>

                </div>


                <div class="sharethis-inline-share-buttons" style="text-align:right;z-index:-1;padding: 10px 0 10px 0px;"></div>


                <?php require_once("message.php");?>


            </div>


            <div class="left_wrap sidebar">


                <?php $tmptags=wp_get_post_tags($post->ID);$tags=array();if($tmptags){foreach($tmptags as $tag){$tags[]=$tag->slug;}}//获取当前页面的tag?>





                <h2><?php echo esc_html( lisun_theme_text( 'Recent News' ) ); ?></h2>


                <?php


                    $categories=get_categories("taxonomy=new&hide_empty=0");$cats=array();


                    foreach($categories as $tmpcat){$cats[$tmpcat->term_id]['name']=$tmpcat->name;$cats[$tmpcat->term_id]['slug']=$tmpcat->slug;$cats[$tmpcat->term_id]['term_id']=$tmpcat->term_id;}


                    ksort($cats);$i = 0;


                    foreach($cats as $key=>$val){


                        $i++;


                        echo '<h3>'.$val['name'].'</h3>';


                        $posts_array = get_posts(array('posts_per_page'=>5,'post_type'=>'news','tax_query'=>array(array('taxonomy'=>'new','field'=>'term_id','terms'=>$val['term_id'],))));


                        if ($posts_array){foreach($posts_array as $post ){echo '<div class="list"><h3><a href="'.get_permalink().'">'.get_the_title().'</a></h3></div>';}}


                    }


                    wp_reset_postdata();


                ?>





                <?php $posts_array=get_posts(array('posts_per_page'=>5,'post_type'=>'news',));//Latest NEWS?>


                <?php if($posts_array):?>


                        <h2><?php echo esc_html( lisun_theme_text( 'Recent News' ) ); ?></h2>


                <?php foreach($posts_array as $post):?>


                <div class="list title">


                    <h3>


                        <a href="<?php the_permalink();?>">


                            <?php the_title();?>


                        </a>


                    </h3>


                </div>


                <?php endforeach;?>


                <?php endif;?>





                <?php $posts = get_field('related-products');//Related Products?>


                <?php if($posts):?>


                    <h2><?php echo esc_html( lisun_theme_text( 'Related Products' ) ); ?></h2>


                <?php foreach($posts as $id):?>


                <div class="list title">


                    <h3>


                        <a href="<?php echo get_the_permalink($id);?>">


                            <?php echo get_the_title($id);?>


                        </a>


                    </h3>


                </div>


                <?php endforeach;?>


                <?php else:?>


                <?php $args = array('posts_per_page'=> 10,'post_type'=>'products','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);?>


                <?php if($posts):?>


                <h2><?php echo esc_html( lisun_theme_text( 'Related Products' ) ); ?></h2>


                <?php foreach($posts as $post):?>


                <div class="list title">


                    <h3>


                        <a href="<?php the_permalink();?>">


                            <?php the_title();?>


                        </a>


                    </h3>


                </div>


                <?php endforeach;wp_reset_postdata();?>


                <?php endif;?>


                <?php endif;?>





                <?php $posts = get_field('related-standards');//Related Standards?>


                <?php if($posts):?>


                    <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>


                <?php foreach($posts as $id):$image = get_field('standards-image',$id);if(empty($image)) $image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>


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


                <?php endforeach;?>


                <?php else:?>


                <?php $args=array('posts_per_page'=> 10,'post_type'=>'standards','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);?>


                <?php if($posts):?>


                <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>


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


                <?php endforeach;wp_reset_postdata();?>


                <?php endif;?>


                <?php endif;?>





                <?php $posts=get_field('related-applications');//Related Applications?>


                <?php if($posts):?>


                    <h2><?php echo esc_html( lisun_theme_text( 'Related Applications' ) ); ?></h2>


                <?php foreach($posts as $id):$image=get_field('application-image',$id);if(empty($image)) $image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>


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


                <?php endforeach;?>


                <?php else:?>


                <?php $args = array('posts_per_page'=> 10,'post_type'=>'applications','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);?>


                <?php if($posts):?>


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


                <?php endforeach;wp_reset_postdata();?>


                <?php endif;?>


                <?php endif;?>


            </div>


            <div class="clearfix"></div>


        </div>


    </div>

    <?php get_footer();?>
