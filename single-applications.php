<?php $single_application_is_zh = ( 'zh' === lisun_theme_language() ); ?>
<!doctype html>

<html lang="<?php echo esc_attr( $single_application_is_zh ? 'zh-CN' : 'en' ); ?>">



<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">

    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">

    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">

    <title><?php if(get_field('title')){echo the_field('title');}else{wp_title('');}echo " - " . get_bloginfo('name');?></title>

    <meta name="description" content="<?php echo get_field('description');?>">

    <meta name="keywords" content="<?php echo get_field('keywords');?>">

    <link rel="stylesheet" href="<?php echo esc_url( lisun_theme_css_url( 'applications-s.css', '20261023-applications-parity1' ) ); ?>" type="text/css" media="all" />

    <link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/products-detail.css' ) ); ?>?20261023-detail-two-column1" type="text/css" media="all" />

    <link rel="stylesheet" href="<?php echo esc_url( get_theme_file_uri( 'css/detail-editorial-layout.css' ) ); ?>?20261025-editorial-columns1" type="text/css" media="all" />

    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>

	<?php wp_head();?>

    <script type="text/javascript">

        $(function () {

            if (document.body.clientWidth > 1000) {

                $(".product_info .list:nth-child(4n)").after("<div class='newline'></li>");

            } else {

                $(".product_info .list:nth-child(2n)").after("<div class='newline'></li>");

            }

        });

    </script>
</head>



<body>

    <?php require_once("nav.php");?>

    <div class="out_wrap breadcrumb_info">

        <div class="content_wrap">

            <a class="fa" href="/"><?php echo esc_html( lisun_theme_text( 'Home' ) ); ?></a>

            <a class="fa" href="/applications/"><?php echo esc_html( lisun_theme_text( 'Applications' ) ); ?></a>

            <span><?php the_title();?></span>

            <div class="clearfix"></div>

        </div>

    </div>

    <div class="out_wrap left_right_wrap product_info application_info">

        <div class="content_wrap">

            <?php lisun_detail_sidebar(array(
                'wrapper_class' => 'left_col_sticky',
                'image_field' => 'application-image',
                'form_style' => 'product',
                'form_title' => lisun_theme_text( 'Leave a Message' ),
                'form_id' => lisun_theme_form_id( 'message' ),
            )); ?>

            <div class="right_col_scroll">

                <div class="title_info"><h1><?php the_title(); ?></h1></div>

                <div class="rich_text">

                    <h2><?php echo get_field('application-title');?></h2>

                    <?php

                    $content = str_replace('src="https://www.youtube.com','srcc="https://www.youtube.com',get_field('application-text'));

                    $content = str_replace('src=','src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=',$content);

                    $content = str_replace('srcc=','src=',$content);

                    echo $content;

                    ?>

                    <?php

                    $posts=get_field('res-products');

                    if($posts):?>

                        <div class="out_wrap product_info">

                            <div class="content_wrap">

                                <?php foreach($posts as $post):?>

                                    <?php setup_postdata($post);?>

                                    <div class="list">

                                        <a href="<?php the_permalink();?>">

                                            <img alt="<?php the_title();?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo get_field('product-image',$post->ID)[0]['product-image-item']['url'];?>" />

                                        </a>

                                        <h3>

                                            <a href="<?php the_permalink();?>">

                                                <?php the_field('product-no');?>

                                                <?php the_title();?>

                                            </a>

                                        </h3>

                                    </div>

                                <?php endforeach;?>

                            </div>

                        </div>

                        <?php wp_reset_postdata();?>

                    <?php endif;?>

					

                </div>

                <?php

                //其他应用内容

                if(have_rows('add-application-content')):?>

                    <div class="rich_text">

                        <?php while(have_rows('add-application-content')):the_row();

                            // vars

                            $title=get_sub_field('application-title2');

                            $posts=get_sub_field('res-products2');

                            $content=str_replace('src="https://www.youtube.com','srcc="https://www.youtube.com',get_sub_field('application-text2'));

                            $content=str_replace('src=','src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src=',$content);

                            $content=str_replace('srcc=','src=',$content);

                        ?>

                            <?php if(!empty($title)):?>

                                <h2><?php echo $title;?></h2>

                            <?php endif;?>

                            <?php if(!empty($content)):?>

                                <?php echo $content;?>

                            <?php endif;?>

                            <?php

                            if($posts):?>

                                <div class="out_wrap product_info">

                                    <div class="content_wrap">

                                        <?php foreach($posts as $post):?>

                                            <?php setup_postdata($post);?>

                                            <div class="list">

                                                <a href="<?php the_permalink();?>">

                                                    <img alt="<?php the_title();?>" src="data:image/png;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-src="<?php echo get_field('product-image',$post->ID)[0]['product-image-item']['url'];?>" />

                                                </a>

                                                <h3>

                                                    <a href="<?php the_permalink();?>">

                                                        <?php the_field('product-no');?>

                                                        <?php the_title();?>

                                                    </a>

                                                </h3>

                                            </div>

                                        <?php endforeach;?>

                                    </div>

                                </div>

                                <?php wp_reset_postdata();?>

                            <?php endif;?>

                            <?php ?>

                        <?php endwhile;?>

						 

                    </div>

                <?php endif;?>

				<div class="rich_text" style="margin-bottom: 20px;"> <?php the_tags( $single_application_is_zh ? '标签：' : 'Tags：', ' , ' , '' ); ?><br/></div>

            </div>



            <div class="left_wrap sidebar">

                <?php $tmptags=wp_get_post_tags($post->ID);$tags=array();if($tmptags){foreach($tmptags as $tag){$tags[]=$tag->slug;}}//获取当前页面的tag?>



                <?php $posts_array=get_posts(array('posts_per_page'=> 10,'post_type'=>'applications',));//Application?>

                <?php if($posts_array):?>

                    <h2><?php echo esc_html( lisun_theme_text( 'Applications' ) ); ?></h2>

                    <?php foreach($posts_array as $post):$image=get_field('application-image',$post->ID);if(empty($image))$image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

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



                <?php $posts=get_field('related-products');//Related Products?>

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

                    <?php $args=array('posts_per_page'=> 10,'post_type'=>'products','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);?>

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



                <?php $posts=get_field('related-standards');//Related Standards?>

                <?php if($posts):?>

                    <h2><?php echo esc_html( lisun_theme_text( 'Related Standards' ) ); ?></h2>

                    <?php foreach($posts as $id):$image =get_field('standards-image',$id);if(empty($image)) $image['sizes']['thumbnail']='/wp-content/themes/lisun/img/default-100x100.jpg';?>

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



                <?php $posts=get_field('related-news');//Related NEWS?>

                <?php if($posts):?>

                    <h2><?php echo esc_html( lisun_theme_text( 'Related Technical Articles' ) ); ?></h2>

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

                    <?php $args=array('posts_per_page'=> 10,'post_type'=>'news','tax_query'=>array(array('taxonomy'=>'post_tag','field'=>'slug','terms'=>$tags,)));$posts=get_posts($args);?>

                    <?php if($posts): ?>

                        <h2><?php echo esc_html( lisun_theme_text( 'Related Technical Articles' ) ); ?></h2>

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

            </div>

            <div class="clearfix"></div>

        </div>

    </div>

    <?php get_footer();?>
