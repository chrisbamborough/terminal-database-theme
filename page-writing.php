<?php
/**
 * Project-led Studio homepage and legacy Writing page.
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
<body <?php body_class(is_front_page() ? 'writing-page studio-home-page' : 'writing-page'); ?>>
<?php wp_body_open(); ?>

<div class="terminal-container">
    <!-- Logo and Menu Header with breadcrumbs -->
    <div class="page-header">
        <?php include get_stylesheet_directory() . '/studio-header.php'; ?>
    </div>
    
    <!-- Page Content -->
    <div class="page-content" id="writing-content">
        <?php
        ?>
        <div class="writing-grid">
            <!-- Latest project -->
            <div class="writing-column">
                <h2 class="column-header"><a href="#project-collection">latest projects/</a></h2>
                <div class="column-content">
                    <?php
                    $featured_project_id = 0;
                    $latest_projects = new WP_Query(array(
                        'posts_per_page' => 1,
                        'post_status' => 'publish',
                        'orderby' => 'date',
                        'order' => 'DESC'
                    ));
                    
                    if ($latest_projects->have_posts()) :
                        while ($latest_projects->have_posts()) : $latest_projects->the_post();
                            $featured_project_id = get_the_ID();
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
                    <a href="#project-collection" class="view-all-link">View all projects/</a>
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

        <!-- Project archive -->
        <div class="all-writing-section" id="project-collection">
            <h2 class="section-header">Project Archive</h2>
            <div class="writing-posts-grid">
                <?php
                $project_posts = new WP_Query(array(
                    'posts_per_page' => -1,
                    'post__not_in' => $featured_project_id ? array($featured_project_id) : array(),
                    'post_status' => 'publish',
                    'orderby' => 'date',
                    'order' => 'DESC'
                ));
                
                if ($project_posts->have_posts()) :
                    while ($project_posts->have_posts()) : $project_posts->the_post();
                        $post_categories = get_the_category();
                        $main_category = !empty($post_categories) ? $post_categories[0] : null;
                        $post_tags = get_the_tags();
                ?>
                    <div class="writing-post-card">
                        <div class="card-header">
                            <span class="category-label"><?php echo $main_category ? esc_html($main_category->name) : 'project'; ?>/</span>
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
                        <p>No projects found.</p>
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
