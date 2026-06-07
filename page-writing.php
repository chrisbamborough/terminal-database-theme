<?php
/**
 * Template for displaying the Writing page
 * 
 * @package Terminal_Database
 */

// Don't use get_header() to avoid theme elements
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('writing-page'); ?>>
<?php wp_body_open(); ?>

<div class="terminal-container">
    <!-- Logo and Menu Header with breadcrumbs -->
    <div class="page-header">
        <?php include get_stylesheet_directory() . '/studio-header.php'; ?>
    </div>
    
    <!-- Page Content -->
    <div class="page-content" id="writing-content">
        <?php
        // Build the writing category list once so the preview box and the collection stay aligned.
        $writing_cat = get_category_by_slug('writing');
        $writing_cat_ids = array();

        if ($writing_cat) {
            $writing_cat_ids[] = $writing_cat->term_id;

            $child_cats = get_categories(array(
                'child_of' => $writing_cat->term_id,
                'hide_empty' => false
            ));

            foreach ($child_cats as $child_cat) {
                $writing_cat_ids[] = $child_cat->term_id;
            }
        }
        ?>
        <div class="writing-grid">
            <!-- Articles Column -->
            <div class="writing-column">
                <h2 class="column-header"><a href="#writing-collection">latest writing/</a></h2>
                <div class="column-content">
                    <?php
                    $latest_writing = new WP_Query(array(
                        'category__in' => $writing_cat_ids,
                        'posts_per_page' => 1,
                        'post_status' => 'publish',
                        'orderby' => 'date',
                        'order' => 'DESC'
                    ));
                    
                    if ($latest_writing->have_posts()) :
                        while ($latest_writing->have_posts()) : $latest_writing->the_post();
                    ?>
                        <div class="featured-post">
                            <?php if (has_post_thumbnail()) : ?>
                                <div class="post-image">
                                    <a href="<?php the_permalink(); ?>">
                                        <?php the_post_thumbnail('medium'); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="post-content">
                                <h3 class="post-title">
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                </h3>
                                <div class="post-excerpt">
                                    <?php the_excerpt(); ?>
                                </div>
                                <div class="post-date"><?php echo get_the_date('Y-m'); ?></div>
                            </div>
                        </div>
                    <?php
                        endwhile;
                    endif;
                    wp_reset_postdata();
                    ?>
                </div>
                <div class="column-footer">
                    <a href="#writing-collection" class="view-all-link">Visit the writing collection/</a>
                </div>
            </div>

            <!-- Blog Column (Arena Feed) -->
            <div class="writing-column">
                <h2 class="column-header"><a href="<?php echo esc_url(home_url('/arena/')); ?>">visual blog/</a></h2>
                <div class="column-content">
                    <a class="featured-post featured-arena-post" id="featured-arena-feed" data-channel="journal-1ba-xnkifpm" href="<?php echo esc_url(home_url('/arena/')); ?>">
                        <div class="post-content">
                            <h3 class="post-title">Loading latest from Are.na...</h3>
                            <div class="post-excerpt">Opening the visual blog feed.</div>
                            <div class="post-date">—</div>
                        </div>
                    </a>
                </div>
                <div class="column-footer">
                    <a href="<?php echo esc_url(home_url('/arena/')); ?>" class="view-all-link">Explore the blog/</a>
                </div>
            </div>

            <!-- Imgexhaust Column -->
            <div class="writing-column">
                <h2 class="column-header"><a href="<?php echo esc_url(home_url('/arenadata/')); ?>">curated data/</a></h2>
                <div class="column-content">
                    <div class="imgexhaust-posts" id="imgexhaust-feed" data-channel="data-1yesrmpc-ko">
                        <!-- Fallback content -->
                        <div class="imgexhaust-item">
                            <div class="post-title">Loading...</div>
                            <div class="post-meta">
                                <span class="post-type">—</span>
                                <span class="post-date">—</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="column-footer">
                    <a href="<?php echo esc_url(home_url('/arenadata/')); ?>" class="view-all-link">Go to the feed/</a>
                </div>
            </div>
        </div>

        <!-- Writing Collection Section -->
        <div class="all-writing-section" id="writing-collection">
            <h2 class="section-header">Writing Collection</h2>
            <div class="writing-posts-grid">
                <?php
                // Query all posts in writing category and its children
                $writing_posts = new WP_Query(array(
                    'category__in' => $writing_cat_ids,
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                    'orderby' => 'date',
                    'order' => 'DESC'
                ));
                
                if ($writing_posts->have_posts()) :
                    while ($writing_posts->have_posts()) : $writing_posts->the_post();
                        $post_categories = get_the_category();
                        $main_category = !empty($post_categories) ? $post_categories[0] : null;
                        $post_tags = get_the_tags();
                ?>
                    <div class="writing-post-card">
                        <div class="card-header">
                            <span class="category-label"><?php echo $main_category ? esc_html($main_category->name) : 'writing'; ?>/</span>
                        </div>
                        
                        <?php if (has_post_thumbnail()) : ?>
                            <div class="card-image">
                                <a href="<?php the_permalink(); ?>">
                                    <?php the_post_thumbnail('medium'); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-content">
                            <div class="card-author-info">
                                <?php 
                                // Get custom field for author info or use post author
                                $custom_author = get_post_meta(get_the_ID(), 'article_author', true);
                                $author_name = $custom_author ? $custom_author : get_the_author();
                                ?>
                                <span class="author-name"><?php echo esc_html($author_name); ?></span>
                            </div>
                            
                            <h3 class="card-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            
                            <div class="card-date"><?php echo get_the_date('Y-m'); ?></div>
                        </div>
                        
                        <div class="card-excerpt">
                            <?php echo wp_trim_words(get_the_excerpt(), 20, '...'); ?>
                        </div>
                        
                        <?php if ($post_tags) : ?>
                            <div class="card-tags">
                                <?php foreach ($post_tags as $tag) : ?>
                                    <span class="tag"><?php echo esc_html($tag->name); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php
                    endwhile;
                else:
                ?>
                    <div class="no-posts">
                        <p>No writing posts found.</p>
                    </div>
                <?php
                endif;
                wp_reset_postdata();
                ?>
            </div>
        </div>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>