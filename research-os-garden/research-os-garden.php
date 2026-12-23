<?php
/**
 * Standalone Research Garden for Terminal Database.
 *
 * WordPress reads and caches Are.na curation. A separately approved public
 * graph export supplies database-only entities and typed relationships.
 */

if (!defined('ABSPATH')) { exit; }

define('TD_GARDEN_VERSION', '0.2.1');
define('TD_GARDEN_SETTINGS', 'td_garden_settings');
define('TD_GARDEN_ARENA_SNAPSHOT', 'td_garden_arena_snapshot');
define('TD_GARDEN_PUBLIC_GRAPH', 'td_garden_public_graph');
define('TD_GARDEN_SYNC_STATUS', 'td_garden_sync_status');

// Retire callbacks from the historical companion plugin when it is still installed.
if (function_exists('research_os_garden_register_types')) {
    remove_action('init', 'research_os_garden_register_types');
    remove_action('rest_api_init', 'research_os_garden_routes');
    remove_shortcode('research_os_garden');
}

function td_garden_plugin_conflict_notice() {
    if (!function_exists('research_os_garden_register_types')) { return; }
    echo '<div class="notice notice-warning"><p>The historical Research OS Garden plugin is installed. The active theme has disabled its overlapping post types, routes, and shortcode. Deactivate and remove the plugin before production deployment.</p></div>';
}
add_action('admin_notices', 'td_garden_plugin_conflict_notice');

function td_garden_register_types() {
    $common = array(
        'public' => true,
        'show_in_rest' => false,
        'supports' => array('title', 'editor', 'excerpt', 'custom-fields'),
        'map_meta_cap' => true,
    );
    register_post_type('literature_note', array_merge($common, array(
        'label' => 'Research Literature',
        'has_archive' => 'garden/literature',
        'rewrite' => array('slug' => 'garden/literature', 'with_front' => false),
    )));
    register_post_type('research_topic', array_merge($common, array(
        'label' => 'Research Topics',
        'has_archive' => 'garden/topics',
        'rewrite' => array('slug' => 'garden/topics', 'with_front' => false),
    )));
}
add_action('init', 'td_garden_register_types');

function td_garden_ensure_page() {
    $page = get_page_by_path('research-garden', OBJECT, 'page');
    if ($page) { return; }
    $page_id = wp_insert_post(array(
        'post_type' => 'page', 'post_status' => 'publish',
        'post_title' => 'Research Garden', 'post_name' => 'research-garden',
        'post_content' => '[research_os_garden]',
        'meta_input' => array('_wp_page_template' => 'page-research-garden.php'),
    ), true);
    if (!is_wp_error($page_id)) { flush_rewrite_rules(false); }
}
add_action('init', 'td_garden_ensure_page', 20);

function td_garden_maybe_flush_rewrites() {
    if (get_option('td_garden_rewrite_version') === TD_GARDEN_VERSION) { return; }
    flush_rewrite_rules(false);
    update_option('td_garden_rewrite_version', TD_GARDEN_VERSION, false);
}
add_action('init', 'td_garden_maybe_flush_rewrites', 99);

function td_garden_settings() {
    return wp_parse_args(get_option(TD_GARDEN_SETTINGS, array()), array(
        'root_channel' => '',
        'papers_channel' => '',
        'refresh_interval' => 'daily',
    ));
}

function td_garden_sanitize_settings($value) {
    $allowed_intervals = array('hourly', 'twicedaily', 'daily');
    return array(
        'root_channel' => sanitize_text_field($value['root_channel'] ?? ''),
        'papers_channel' => sanitize_text_field($value['papers_channel'] ?? ''),
        'refresh_interval' => in_array($value['refresh_interval'] ?? '', $allowed_intervals, true)
            ? $value['refresh_interval'] : 'daily',
    );
}

function td_garden_is_list($value) {
    if (!is_array($value)) { return false; }
    if ($value === array()) { return true; }
    return array_keys($value) === range(0, count($value) - 1);
}

function td_garden_canonicalize($value) {
    if (!is_array($value)) { return $value; }
    if (!td_garden_is_list($value)) { ksort($value, SORT_STRING); }
    foreach ($value as $key => $item) { $value[$key] = td_garden_canonicalize($item); }
    return $value;
}

function td_garden_hash($value) {
    return hash('sha256', wp_json_encode(td_garden_canonicalize($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function td_garden_arena_token() {
    if (defined('TD_GARDEN_ARENA_TOKEN') && is_string(TD_GARDEN_ARENA_TOKEN)) {
        return trim(TD_GARDEN_ARENA_TOKEN);
    }
    $token = getenv('TD_GARDEN_ARENA_TOKEN');
    return is_string($token) ? trim($token) : '';
}

function td_garden_arena_request($path, $query = array()) {
    $url = add_query_arg($query, 'https://api.are.na/v3/' . ltrim($path, '/'));
    $headers = array('Accept' => 'application/json', 'User-Agent' => 'TerminalDatabaseResearchGarden/' . TD_GARDEN_VERSION);
    $token = td_garden_arena_token();
    if ($token !== '') { $headers['Authorization'] = 'Bearer ' . $token; }
    $response = wp_remote_get($url, array('headers' => $headers, 'timeout' => 20, 'redirection' => 2));
    if (is_wp_error($response)) { return $response; }
    $status = wp_remote_retrieve_response_code($response);
    if ($status !== 200) {
        $code = $status === 429 ? 'arena_rate_limited' : 'arena_http_error';
        return new WP_Error($code, 'Are.na returned HTTP ' . $status . '.', array('status' => $status));
    }
    $payload = json_decode(wp_remote_retrieve_body($response), true);
    return is_array($payload) ? $payload : new WP_Error('arena_invalid_json', 'Are.na returned invalid JSON.');
}

function td_garden_arena_contents($channel) {
    $items = array();
    for ($page = 1; $page <= 50; $page++) {
        $payload = td_garden_arena_request('channels/' . rawurlencode($channel) . '/contents', array(
            'page' => $page, 'per' => 100, 'sort' => 'position_desc',
        ));
        if (is_wp_error($payload)) { return $payload; }
        foreach (($payload['data'] ?? array()) as $item) {
            if (is_array($item)) { $items[] = $item; }
        }
        if (empty($payload['meta']['has_more_pages'])) { break; }
        if ($page === 50) { return new WP_Error('arena_page_limit', 'Are.na channel exceeds the safe refresh page limit.'); }
    }
    return $items;
}

function td_garden_arena_kind($item) {
    return strtolower((string) ($item['type'] ?? $item['class'] ?? $item['base_class'] ?? ''));
}

function td_garden_arena_channel($item) {
    return is_array($item) && str_contains(td_garden_arena_kind($item), 'channel');
}

function td_garden_arena_block($item) {
    if (!is_array($item) || empty($item['id']) || td_garden_arena_channel($item)) { return null; }
    $raw_content = $item['content'] ?? $item['description'] ?? '';
    if (is_array($raw_content)) {
        $raw_content = $raw_content['plain'] ?? $raw_content['markdown'] ?? '';
    }
    $content = trim((string) $raw_content);
    $title = trim((string) ($item['title'] ?? ''));
    if ($title === '' && $content !== '') {
        $title = trim((string) strtok(preg_replace('/\s+/', ' ', wp_strip_all_tags($content)), "\n"));
    }
    if ($title === '') { $title = 'Untitled research note'; }
    $source_url = '';
    if (isset($item['source']['url'])) { $source_url = esc_url_raw($item['source']['url']); }
    elseif (isset($item['url'])) { $source_url = esc_url_raw($item['url']); }
    return array(
        'id' => (string) $item['id'],
        'title' => sanitize_text_field($title),
        'content' => sanitize_textarea_field($content),
        'source_url' => $source_url,
        'updated_at' => sanitize_text_field($item['updated_at'] ?? ''),
    );
}

function td_garden_build_arena_snapshot() {
    $settings = td_garden_settings();
    if ($settings['root_channel'] === '') {
        return new WP_Error('garden_not_configured', 'Configure an Are.na root channel first.');
    }
    $root_items = td_garden_arena_contents($settings['root_channel']);
    if (is_wp_error($root_items)) { return $root_items; }
    $channels = array();
    foreach ($root_items as $item) {
        if (!td_garden_arena_channel($item) || empty($item['id'])) { continue; }
        $channels[(string) $item['id']] = array(
            'id' => (string) $item['id'],
            'slug' => sanitize_text_field($item['slug'] ?? ''),
            'title' => sanitize_text_field($item['title'] ?? 'Untitled topic'),
        );
    }
    $papers_channel = null;
    foreach ($channels as $channel) {
        $configured = $settings['papers_channel'];
        if (($configured !== '' && ($channel['id'] === $configured || $channel['slug'] === $configured))
            || ($configured === '' && strcasecmp($channel['title'], 'Papers') === 0)) {
            $papers_channel = $channel;
            break;
        }
    }
    if (!$papers_channel) { return new WP_Error('papers_channel_missing', 'The configured root does not contain the Papers channel.'); }
    $paper_items = td_garden_arena_contents($papers_channel['id']);
    if (is_wp_error($paper_items)) { return $paper_items; }
    $papers = array();
    foreach ($paper_items as $item) {
        $paper = td_garden_arena_block($item);
        if ($paper) { $paper['topics'] = array(); $papers[$paper['id']] = $paper; }
    }
    $topics = array();
    $edges = array();
    foreach ($channels as $channel) {
        if ($channel['id'] === $papers_channel['id']) { continue; }
        $topic_items = td_garden_arena_contents($channel['id']);
        if (is_wp_error($topic_items)) { return $topic_items; }
        $topic = $channel + array('papers' => array());
        foreach ($topic_items as $position => $item) {
            $paper = td_garden_arena_block($item);
            if (!$paper || !isset($papers[$paper['id']])) { continue; }
            $topic['papers'][] = $paper['id'];
            $papers[$paper['id']]['topics'][] = $channel['id'];
            $edges[] = array(
                'id' => 'membership:' . $channel['id'] . ':' . $paper['id'],
                'source' => 'topic:' . $channel['id'],
                'target' => 'paper:' . $paper['id'],
                'type' => 'membership', 'predicate' => 'curates',
                'position' => (int) $position,
                'description' => 'Are.na topic membership used for curation; it does not assert a factual research relationship.',
            );
        }
        $topics[$channel['id']] = $topic;
    }
    $core = array('papers' => array_values($papers), 'topics' => array_values($topics), 'edges' => $edges);
    return array(
        'schema_version' => 1,
        'source' => 'arena-v3',
        'root_channel' => $settings['root_channel'],
        'refreshed_at' => gmdate('c'),
        'payload_hash' => td_garden_hash($core),
    ) + $core;
}

function td_garden_existing_post($type, $source_key) {
    $posts = get_posts(array(
        'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1,
        'meta_key' => '_td_garden_source_key', 'meta_value' => $source_key,
    ));
    return $posts ? (int) $posts[0]->ID : 0;
}

function td_garden_upsert_post($type, $source_key, $title, $content, $meta) {
    $post_id = td_garden_existing_post($type, $source_key);
    $post = array(
        'post_type' => $type, 'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => wpautop(esc_html($content)),
        'post_excerpt' => wp_trim_words(wp_strip_all_tags($content), 35),
    );
    if ($post_id) { $post['ID'] = $post_id; }
    else { $post['post_name'] = sanitize_title($title) . '-' . substr(hash('sha256', $source_key), 0, 8); }
    $result = wp_insert_post(wp_slash($post), true);
    if (is_wp_error($result)) { return $result; }
    update_post_meta($result, '_td_garden_source_key', $source_key);
    foreach ($meta as $key => $value) { update_post_meta($result, $key, $value); }
    return (int) $result;
}

function td_garden_retire_missing_posts($type, $active_source_keys) {
    $posts = get_posts(array(
        'post_type' => $type, 'post_status' => array('publish', 'draft'),
        'numberposts' => -1, 'meta_key' => '_td_garden_source_key',
    ));
    foreach ($posts as $post) {
        $source_key = (string) get_post_meta($post->ID, '_td_garden_source_key', true);
        if ($source_key !== '' && !in_array($source_key, $active_source_keys, true) && $post->post_status === 'publish') {
            wp_update_post(array('ID' => $post->ID, 'post_status' => 'draft'));
        }
    }
}

function td_garden_apply_arena_snapshot($snapshot) {
    global $wpdb;
    $wpdb->query('START TRANSACTION');
    $paper_posts = array();
    foreach ($snapshot['papers'] as $paper) {
        $result = td_garden_upsert_post('literature_note', 'arena:block:' . $paper['id'], $paper['title'], $paper['content'], array(
            '_td_garden_arena_id' => $paper['id'],
            '_td_garden_source_url' => $paper['source_url'],
            '_td_garden_topics' => $paper['topics'],
            '_td_garden_payload_hash' => td_garden_hash($paper),
        ));
        if (is_wp_error($result)) { $wpdb->query('ROLLBACK'); return $result; }
        $paper_posts[$paper['id']] = $result;
    }
    $topic_posts = array();
    foreach ($snapshot['topics'] as $topic) {
        $result = td_garden_upsert_post('research_topic', 'arena:channel:' . $topic['id'], $topic['title'], '', array(
            '_td_garden_arena_id' => $topic['id'],
            '_td_garden_papers' => $topic['papers'],
            '_td_garden_payload_hash' => td_garden_hash($topic),
        ));
        if (is_wp_error($result)) { $wpdb->query('ROLLBACK'); return $result; }
        $topic_posts[$topic['id']] = $result;
    }
    td_garden_retire_missing_posts('literature_note', array_map(function ($id) { return 'arena:block:' . $id; }, array_keys($paper_posts)));
    td_garden_retire_missing_posts('research_topic', array_map(function ($id) { return 'arena:channel:' . $id; }, array_keys($topic_posts)));
    $snapshot['paper_posts'] = $paper_posts;
    $snapshot['topic_posts'] = $topic_posts;
    update_option(TD_GARDEN_ARENA_SNAPSHOT, $snapshot, false);
    update_option(TD_GARDEN_SYNC_STATUS, array(
        'status' => 'ready', 'last_success_at' => gmdate('c'), 'last_error_code' => '',
        'payload_hash' => $snapshot['payload_hash'],
        'paper_count' => count($paper_posts), 'topic_count' => count($topic_posts),
    ), false);
    $wpdb->query('COMMIT');
    return $snapshot;
}

function td_garden_refresh() {
    $snapshot = td_garden_build_arena_snapshot();
    if (is_wp_error($snapshot)) {
        $prior = get_option(TD_GARDEN_SYNC_STATUS, array());
        update_option(TD_GARDEN_SYNC_STATUS, array_merge($prior, array(
            'status' => 'error', 'last_attempt_at' => gmdate('c'),
            'last_error_code' => $snapshot->get_error_code(),
        )), false);
        return $snapshot;
    }
    $existing = get_option(TD_GARDEN_ARENA_SNAPSHOT, array());
    if (($existing['payload_hash'] ?? '') === $snapshot['payload_hash']) {
        $existing['refreshed_at'] = gmdate('c');
        update_option(TD_GARDEN_ARENA_SNAPSHOT, $existing, false);
        update_option(TD_GARDEN_SYNC_STATUS, array(
            'status' => 'ready', 'last_success_at' => gmdate('c'), 'last_error_code' => '',
            'payload_hash' => $existing['payload_hash'],
            'paper_count' => count($existing['papers'] ?? array()), 'topic_count' => count($existing['topics'] ?? array()),
        ), false);
        return $existing;
    }
    return td_garden_apply_arena_snapshot($snapshot);
}

function td_garden_graph_import_permission() { return current_user_can('manage_options'); }

function td_garden_validate_public_graph($value) {
    if (!is_array($value) || (int) ($value['schema_version'] ?? 0) !== 1
        || ($value['approval_state'] ?? '') !== 'approved'
        || !is_array($value['nodes'] ?? null) || !is_array($value['edges'] ?? null)
        || empty($value['source_export_id']) || empty($value['payload_hash'])) {
        return new WP_Error('invalid_public_graph', 'The approved public graph envelope is incomplete.', array('status' => 400));
    }
    $core = $value;
    unset($core['payload_hash']);
    if (!hash_equals(strtolower((string) $value['payload_hash']), td_garden_hash($core))) {
        return new WP_Error('public_graph_hash_mismatch', 'The public graph payload hash does not match.', array('status' => 400));
    }
    $node_ids = array();
    foreach ($value['nodes'] as $node) {
        if (!is_array($node) || empty($node['id']) || empty($node['title'])) {
            return new WP_Error('invalid_public_graph_node', 'Every public graph node needs an ID and title.', array('status' => 400));
        }
        $node_ids[(string) $node['id']] = true;
    }
    foreach ($value['edges'] as $edge) {
        if (!is_array($edge) || empty($edge['id']) || empty($edge['source']) || empty($edge['target'])
            || !isset($node_ids[(string) $edge['source']]) || !isset($node_ids[(string) $edge['target']])) {
            return new WP_Error('invalid_public_graph_edge', 'Every public graph edge must reference included nodes.', array('status' => 400));
        }
    }
    return true;
}

function td_garden_import_public_graph(WP_REST_Request $request) {
    $graph = $request->get_json_params();
    $status = td_garden_store_public_graph($graph);
    if (is_wp_error($status)) { return $status; }
    return rest_ensure_response(array(
        'status' => $status, 'payload_hash' => $graph['payload_hash'],
        'nodes' => count($graph['nodes']), 'edges' => count($graph['edges']),
    ));
}

function td_garden_store_public_graph($graph) {
    $valid = td_garden_validate_public_graph($graph);
    if (is_wp_error($valid)) { return $valid; }
    $existing = get_option(TD_GARDEN_PUBLIC_GRAPH, array());
    if (($existing['payload_hash'] ?? '') === $graph['payload_hash']) { return 'unchanged'; }
    update_option(TD_GARDEN_PUBLIC_GRAPH, $graph, false);
    return 'imported';
}

function td_garden_status() {
    $sync = get_option(TD_GARDEN_SYNC_STATUS, array('status' => 'not_configured'));
    $graph = get_option(TD_GARDEN_PUBLIC_GRAPH, array());
    return rest_ensure_response(array(
        'version' => TD_GARDEN_VERSION,
        'sync' => $sync,
        'public_graph_hash' => $graph['payload_hash'] ?? '',
    ));
}

function td_garden_routes() {
    register_rest_route('terminal-database/v1', '/research-garden/status', array(
        'methods' => 'GET', 'callback' => 'td_garden_status', 'permission_callback' => '__return_true',
    ));
    register_rest_route('terminal-database/v1', '/research-garden/graph', array(
        'methods' => 'PUT', 'callback' => 'td_garden_import_public_graph',
        'permission_callback' => 'td_garden_graph_import_permission',
    ));
}
add_action('rest_api_init', 'td_garden_routes');

function td_garden_public_graph() {
    $arena = get_option(TD_GARDEN_ARENA_SNAPSHOT, array());
    $nodes = array();
    foreach (($arena['papers'] ?? array()) as $paper) {
        $post_id = $arena['paper_posts'][$paper['id']] ?? 0;
        $nodes['paper:' . $paper['id']] = array(
            'id' => 'paper:' . $paper['id'], 'arena_block_id' => $paper['id'],
            'type' => 'paper', 'title' => $paper['title'], 'description' => $paper['content'],
            'href' => $post_id ? get_permalink($post_id) : '',
        );
    }
    foreach (($arena['topics'] ?? array()) as $topic) {
        $post_id = $arena['topic_posts'][$topic['id']] ?? 0;
        $nodes['topic:' . $topic['id']] = array(
            'id' => 'topic:' . $topic['id'], 'arena_channel_id' => $topic['id'],
            'type' => 'topic', 'title' => $topic['title'],
            'description' => count($topic['papers']) . ' curated literature notes.',
            'href' => $post_id ? get_permalink($post_id) : '',
        );
    }
    $edges = array();
    foreach (($arena['edges'] ?? array()) as $edge) { $edges[$edge['id']] = $edge; }
    $approved = get_option(TD_GARDEN_PUBLIC_GRAPH, array());
    $approved_id_map = array();
    foreach (($approved['nodes'] ?? array()) as $node) {
        $arena_id = isset($node['arena_block_id']) ? 'paper:' . $node['arena_block_id'] : '';
        $key = $arena_id !== '' && isset($nodes[$arena_id]) ? $arena_id : (string) $node['id'];
        $approved_id_map[(string) $node['id']] = $key;
        $nodes[$key] = array_merge($nodes[$key] ?? array(), array(
            'id' => $key,
            'type' => sanitize_key($node['type'] ?? 'entity'),
            'title' => sanitize_text_field($node['title']),
            'description' => sanitize_textarea_field($node['description'] ?? ''),
        ));
    }
    foreach (($approved['edges'] ?? array()) as $edge) {
        $source = $approved_id_map[(string) $edge['source']] ?? (string) $edge['source'];
        $target = $approved_id_map[(string) $edge['target']] ?? (string) $edge['target'];
        if (!isset($nodes[$source]) || !isset($nodes[$target])) { continue; }
        $edges[(string) $edge['id']] = array(
            'id' => (string) $edge['id'], 'source' => $source,
            'target' => $target, 'type' => 'relationship',
            'predicate' => sanitize_text_field($edge['predicate'] ?? 'related to'),
            'description' => sanitize_textarea_field($edge['description'] ?? 'Approved typed research relationship.'),
        );
    }
    return array('nodes' => array_values($nodes), 'edges' => array_values($edges));
}

function td_garden_linked_posts($post_id) {
    $snapshot = get_option(TD_GARDEN_ARENA_SNAPSHOT, array());
    $result = array();
    if (get_post_type($post_id) === 'literature_note') {
        foreach ((array) get_post_meta($post_id, '_td_garden_topics', true) as $source_id) {
            $linked_id = $snapshot['topic_posts'][(string) $source_id] ?? 0;
            if ($linked_id) { $result[] = array('title' => get_the_title($linked_id), 'url' => get_permalink($linked_id)); }
        }
    } elseif (get_post_type($post_id) === 'research_topic') {
        foreach ((array) get_post_meta($post_id, '_td_garden_papers', true) as $source_id) {
            $linked_id = $snapshot['paper_posts'][(string) $source_id] ?? 0;
            if ($linked_id) { $result[] = array('title' => get_the_title($linked_id), 'url' => get_permalink($linked_id)); }
        }
    }
    return $result;
}

function td_garden_render_linked_posts($post_id) {
    $links = td_garden_linked_posts($post_id);
    $heading = get_post_type($post_id) === 'literature_note' ? 'Topics' : 'Literature';
    echo '<section class="td-garden__related"><h2>' . esc_html($heading) . '</h2>';
    if (!$links) { echo '<p>No curated connections are currently available.</p></section>'; return; }
    echo '<ul class="td-garden-list">';
    foreach ($links as $link) { echo '<li><a href="' . esc_url($link['url']) . '">' . esc_html($link['title']) . '</a></li>'; }
    echo '</ul></section>';
}

function td_garden_assets() {
    if (!is_page_template('page-research-garden.php')
        && !is_post_type_archive(array('literature_note', 'research_topic'))
        && !is_singular(array('literature_note', 'research_topic'))) { return; }
    $base = get_stylesheet_directory_uri() . '/research-os-garden/assets/';
    wp_enqueue_style('td-garden', $base . 'garden.css', array('terminal-style'), TD_GARDEN_VERSION);
    wp_enqueue_script('td-garden', $base . 'garden.js', array(), TD_GARDEN_VERSION, true);
    wp_script_add_data('td-garden', 'type', 'module');
}
add_action('wp_enqueue_scripts', 'td_garden_assets');

function td_garden_shortcode() {
    $graph = td_garden_public_graph();
    $sync = get_option(TD_GARDEN_SYNC_STATUS, array());
    ob_start(); ?>
    <section class="td-garden" aria-labelledby="td-garden-title">
      <div id="research-os-network" class="research-os-network" aria-label="Interactive research network">
        <div class="td-garden__overlay"><header class="td-garden__intro"><p class="td-garden__eyebrow">RESEARCH / DIGITAL GARDEN</p><h1 id="td-garden-title">A garden of research</h1></header>
          <nav class="td-garden__nav" aria-label="Garden indexes"><a href="<?php echo esc_url(get_post_type_archive_link('literature_note')); ?>">Literature index</a><a href="<?php echo esc_url(get_post_type_archive_link('research_topic')); ?>">Topic index</a></nav>
          <div class="td-garden__legend"><span><i class="td-garden__dot td-garden__dot--literature"></i>Literature</span><span><i class="td-garden__dot td-garden__dot--topic"></i>Topic</span><span>Dashed: Are.na curation</span><span>Solid: approved relationship</span></div>
        </div>
        <p class="research-os-network__fallback" hidden>The graph snapshot is empty or unavailable. Use the literature and topic indexes above.</p>
        <div class="research-os-network__status"><strong><?php echo esc_html(count($graph['nodes'])); ?> NODES · <?php echo esc_html(count($graph['edges'])); ?> CONNECTIONS</strong><small>DRAG A NODE TO ARRANGE · DRAG SPACE TO ORBIT · SCROLL TO ZOOM</small></div>
        <div id="research-os-dialog" class="research-os-dialog" hidden><button class="research-os-dialog__backdrop" data-close aria-label="Close information dialog"></button><article role="dialog" aria-modal="true" aria-labelledby="td-garden-dialog-title"><button data-close aria-label="Close dialog">×</button><p data-type></p><h2 id="td-garden-dialog-title" data-title></h2><p data-description></p><p data-connection></p><p><a data-href hidden>Open full page</a></p></article></div>
      </div>
      <script type="application/json" id="td-garden-graph"><?php echo wp_json_encode($graph, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
      <?php if (($sync['status'] ?? '') === 'error') : ?><p class="td-garden__cache-note">Showing the last cached garden snapshot.</p><?php endif; ?>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('research_os_garden', 'td_garden_shortcode');

function td_garden_admin_menu() {
    add_theme_page('Research Garden', 'Research Garden', 'manage_options', 'td-research-garden', 'td_garden_admin_page');
}
add_action('admin_menu', 'td_garden_admin_menu');

function td_garden_admin_init() {
    register_setting('td_garden', TD_GARDEN_SETTINGS, array('sanitize_callback' => 'td_garden_sanitize_settings'));
}
add_action('admin_init', 'td_garden_admin_init');

function td_garden_admin_page() {
    $settings = td_garden_settings();
    $status = get_option(TD_GARDEN_SYNC_STATUS, array()); ?>
    <div class="wrap"><h1>Research Garden</h1><p>WordPress reads Are.na on refresh and serves the public garden from its own cache. Define <code>TD_GARDEN_ARENA_TOKEN</code> privately in <code>wp-config.php</code> only when the configured channels require authentication.</p>
      <?php if (isset($_GET['garden-refreshed'])) : ?><div class="notice notice-<?php echo $_GET['garden-refreshed'] === 'yes' ? 'success' : 'error'; ?>"><p><?php echo $_GET['garden-refreshed'] === 'yes' ? 'The Are.na cache was refreshed.' : 'The refresh failed; the previous cache remains active.'; ?></p></div><?php endif; ?>
      <form method="post" action="options.php"><?php settings_fields('td_garden'); ?>
        <table class="form-table"><tr><th><label for="td-root-channel">Root channel ID or slug</label></th><td><input class="regular-text" id="td-root-channel" name="<?php echo esc_attr(TD_GARDEN_SETTINGS); ?>[root_channel]" value="<?php echo esc_attr($settings['root_channel']); ?>"></td></tr>
        <tr><th><label for="td-papers-channel">Papers channel ID or slug</label></th><td><input class="regular-text" id="td-papers-channel" name="<?php echo esc_attr(TD_GARDEN_SETTINGS); ?>[papers_channel]" value="<?php echo esc_attr($settings['papers_channel']); ?>"><p class="description">Leave blank to use the child channel titled Papers.</p></td></tr>
        <tr><th><label for="td-refresh">Refresh interval</label></th><td><select id="td-refresh" name="<?php echo esc_attr(TD_GARDEN_SETTINGS); ?>[refresh_interval]"><?php foreach (array('hourly', 'twicedaily', 'daily') as $interval) : ?><option value="<?php echo esc_attr($interval); ?>" <?php selected($settings['refresh_interval'], $interval); ?>><?php echo esc_html($interval); ?></option><?php endforeach; ?></select></td></tr></table><?php submit_button('Save settings'); ?></form>
      <h2>Cache status</h2><p>Status: <strong><?php echo esc_html($status['status'] ?? 'not configured'); ?></strong><br>Last success: <?php echo esc_html($status['last_success_at'] ?? 'never'); ?><br>Papers: <?php echo esc_html($status['paper_count'] ?? 0); ?> · Topics: <?php echo esc_html($status['topic_count'] ?? 0); ?><?php if (!empty($status['last_error_code'])) : ?><br>Last error: <code><?php echo esc_html($status['last_error_code']); ?></code><?php endif; ?></p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="td_garden_refresh"><?php wp_nonce_field('td_garden_refresh'); ?><?php submit_button('Refresh from Are.na', 'secondary'); ?></form>
      <h2>Approved graph import</h2><p>Send an approved public graph envelope with an authenticated <code>PUT</code> request to <code><?php echo esc_html(rest_url('terminal-database/v1/research-garden/graph')); ?></code>. This supplies entities and typed relationships that do not exist in Are.na.</p>
      <?php if (isset($_GET['graph-imported'])) : ?><div class="notice notice-<?php echo $_GET['graph-imported'] === 'yes' ? 'success' : 'error'; ?>"><p><?php echo $_GET['graph-imported'] === 'yes' ? 'The approved public graph was imported.' : 'The graph import was rejected; the previous graph remains active.'; ?></p></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="td_garden_import_graph"><?php wp_nonce_field('td_garden_import_graph'); ?><input type="file" name="garden_graph" accept="application/json,.json" required><?php submit_button('Import approved graph JSON', 'secondary'); ?></form>
    </div>
<?php }

function td_garden_admin_refresh() {
    if (!current_user_can('manage_options')) { wp_die('Not allowed.'); }
    check_admin_referer('td_garden_refresh');
    $result = td_garden_refresh();
    wp_safe_redirect(add_query_arg('garden-refreshed', is_wp_error($result) ? 'no' : 'yes', admin_url('themes.php?page=td-research-garden')));
    exit;
}
add_action('admin_post_td_garden_refresh', 'td_garden_admin_refresh');

function td_garden_admin_import_graph() {
    if (!current_user_can('manage_options')) { wp_die('Not allowed.'); }
    check_admin_referer('td_garden_import_graph');
    $success = false;
    if (!empty($_FILES['garden_graph']['tmp_name']) && is_uploaded_file($_FILES['garden_graph']['tmp_name'])) {
        $raw = file_get_contents($_FILES['garden_graph']['tmp_name']);
        $graph = json_decode($raw, true);
        $result = td_garden_store_public_graph($graph);
        $success = !is_wp_error($result);
    }
    wp_safe_redirect(add_query_arg('graph-imported', $success ? 'yes' : 'no', admin_url('themes.php?page=td-research-garden')));
    exit;
}
add_action('admin_post_td_garden_import_graph', 'td_garden_admin_import_graph');

function td_garden_cron_refresh() { td_garden_refresh(); }
add_action('td_garden_scheduled_refresh', 'td_garden_cron_refresh');

function td_garden_schedule_refresh() {
    if (!wp_next_scheduled('td_garden_scheduled_refresh')) {
        $settings = td_garden_settings();
        wp_schedule_event(time() + HOUR_IN_SECONDS, $settings['refresh_interval'], 'td_garden_scheduled_refresh');
    }
}
add_action('after_switch_theme', 'td_garden_schedule_refresh');
add_action('init', 'td_garden_schedule_refresh');

function td_garden_reschedule_refresh() {
    wp_clear_scheduled_hook('td_garden_scheduled_refresh');
    td_garden_schedule_refresh();
}
add_action('update_option_' . TD_GARDEN_SETTINGS, 'td_garden_reschedule_refresh');

function td_garden_unschedule_refresh() {
    wp_clear_scheduled_hook('td_garden_scheduled_refresh');
}
add_action('switch_theme', 'td_garden_unschedule_refresh');
