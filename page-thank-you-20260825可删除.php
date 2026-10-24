<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,Chrome=1">
    <link rel="shortcut icon" href="/wp-content/themes/lisun/img/favicon.ico">
    <title>Thank you <?php echo " - " . get_bloginfo('name'); ?> </title>
    <link rel="stylesheet" href="/wp-content/themes/lisun/css/404.css" type="text/css" media="all" />
    <script type="text/javascript" src="/wp-content/themes/lisun/js/jquery-1.9.1.min.js"></script>
    <style>
        .main_info {
            padding: 45px 0 35px;
        }

        /* 添加页脚迟加载逻辑：确保页脚可见 */
        .out_wrap.footer_info {
            visibility: visible !important;
        }
    </style>
</head>

<body>
    <?php require_once("nav.php"); ?>

    <div class="out_wrap main_info">
        <div class="content_wrap">
            <div><img class="thank-you-envelop-icon" src="<?php echo get_template_directory_uri() . '/img/thumb_envelop_new.jpeg'; ?>" alt="email"></div>
            <?php
            if (function_exists('wpforms')) {
                $form_id = 9600; // 确保这是您表单的ID
                // Retrieve the latest entry
                $entries = wpforms()->entry->get_entries(array(
                    'form_id' => $form_id,
                    'orderby' => 'date_created',
                    'order'   => 'DESC',
                    'limit'   => 1, // 只获取最新的条目
                ));

                // Check if entries exist
                if (!empty($entries)) {
                    $entry  = $entries[0]; // 获取最新条目
                    $fields = json_decode($entry->fields, true); // 解码字段数据

                    // 获取邮箱地址
                    $email = isset($fields['5']['value']) ? $fields['5']['value'] : '';
                    // 获取电话（字段 ID 6）
                    $phone = isset($fields['6']['value']) ? $fields['6']['value'] : '';

                    // 输出邮箱地址
                    if (!empty($email)) {
                        echo '<p>Thanks for your inquiry. LISUN will get back to you soon at: ' . esc_html($email);
                        if (!empty($phone)) {
                            echo ' or via Cell/WhatsApp: ' . esc_html($phone);
                        }
                        echo '.</p>';
                    }
                } else {
                    echo '<p>Email not found.</p>'; // 提示邮箱未找到
                }
            } else {
                echo '<p>No inquiries found.</p>'; // 提示没有找到条目
            }
            ?>
            <form method="get" action="/">
                <input type="text" name="s" id="s" maxlength="34" value="" placeholder="Search..." />
                <button type="submit"><span class="fa fa-search"></span></button>
            </form>
            <a href="/">Back to home page</a>
            <div class="clearfix"></div>
        </div>
    </div>

    <?php get_footer(); ?>