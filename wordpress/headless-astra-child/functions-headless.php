<?php
/**
 * SoftVolt AI — headless back end.
 *
 * Everything below turns this install into the content source for the Next.js
 * front end: the content types, their ACF fields, the settings screen the
 * header and footer are built from, the GraphQL those are exposed through,
 * draft previews, on-publish revalidation, and a front end that sends visitors
 * to the real site.
 *
 * It lives in the child theme because that is where this install keeps its
 * code. Worth knowing: content types defined in a theme disappear if the theme
 * is ever switched — if that day comes, move this block into a plugin as-is,
 * it has no theme dependencies.
 *
 * Generated from wordpress/softvolt-headless/ in the front-end repo. Edit it
 * there, not here, or the next build will overwrite your change.
 *
 * Careful with the live file: it opens with the Astra child theme's own header
 * and its parent-stylesheet enqueue, which this build does not contain. Update
 * the install by applying the difference to what is already in the theme
 * editor, not by pasting this file over it, or the child theme loses its CSS.
 */

if (!defined('SOFTVOLT_HEADLESS_VERSION')) {
    define('SOFTVOLT_HEADLESS_VERSION', '1.4.0');
}

if (!defined('SOFTVOLT_SETTINGS_KEY')) {
    /** One option row holds every setting; the settings screen writes it, GraphQL reads it. */
    define('SOFTVOLT_SETTINGS_KEY', 'softvolt_headless');
}

/** Permalinks have to be rewritten once, after the content types first appear. */
add_action('init', static function (): void {
    if (get_option('softvolt_rewrites_flushed') === SOFTVOLT_HEADLESS_VERSION) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('softvolt_rewrites_flushed', SOFTVOLT_HEADLESS_VERSION, false);
}, 100);

/** Says what is missing rather than failing quietly. */
add_action('admin_notices', static function (): void {
    if (!current_user_can('activate_plugins')) {
        return;
    }
    $missing = [];
    if (!class_exists('WPGraphQL')) {
        $missing[] = 'WPGraphQL';
    }
    if (!function_exists('acf_add_local_field_group')) {
        $missing[] = 'Advanced Custom Fields';
    }
    if (!$missing) {
        return;
    }
    printf(
        '<div class="notice notice-error"><p><strong>SoftVolt headless:</strong> these plugins have to be active for the front end to have anything to read: %s.</p></div>',
        esc_html(implode(', ', $missing))
    );
});

/* ==========================================================================
   Helpers
   ========================================================================== */

/**
 * Small shared pieces. Kept in one file so the content-type and field
 * definitions below read as data rather than as boilerplate.
 */

/** Every setting on the settings screen, with its default. */
function softvolt_settings_schema(): array
{
    return [
        // the front end
        'site_url'          => ['label' => 'Front-end URL', 'type' => 'url', 'default' => '', 'help' => 'Where visitors actually go, e.g. https://softvoltai.com. Used for the front-end redirect, previews and revalidation.'],
        'revalidate_secret' => ['label' => 'Revalidate secret', 'type' => 'password', 'default' => '', 'help' => 'Must match WP_PREVIEW_SECRET in the Next.js environment (Vercel → Settings → Environment Variables). Publishing and previews send it so the front end knows the request is ours.'],

        // identity, shown in the header, the footer and the schema
        'brand_name'        => ['label' => 'Brand name', 'type' => 'text', 'default' => 'SoftVolt AI'],
        'tagline'           => ['label' => 'Tagline', 'type' => 'text', 'default' => 'The white-label production and growth team behind agencies.'],
        'description'       => ['label' => 'Meta description', 'type' => 'textarea', 'default' => '', 'help' => 'Under 160 characters. Used as the site-wide fallback description.'],
        'email'             => ['label' => 'Contact email', 'type' => 'text', 'default' => ''],
        'location'          => ['label' => 'Location', 'type' => 'text', 'default' => 'Dhaka, Bangladesh'],
        'time_zone'         => ['label' => 'IANA time zone', 'type' => 'text', 'default' => 'Asia/Dhaka'],
        'utc_offset'        => ['label' => 'UTC offset label', 'type' => 'text', 'default' => 'UTC+6'],
        'cal_url'           => ['label' => 'Booking link', 'type' => 'url', 'default' => '', 'help' => 'Cal.com or similar. Left empty, the front end asks for a slot in the brief instead.'],

        // the header: the logo, the button on the right, and the two lines inside the Services menu
        'logo'              => ['label' => 'Logo', 'type' => 'media', 'default' => '', 'help' => 'Optional. A PNG or SVG used in the header and the footer instead of the built-in mark. Leave it empty to keep the built-in one.'],
        'logo_dark'         => ['label' => 'Logo for dark backgrounds', 'type' => 'media', 'default' => '', 'help' => 'Optional. Used in the footer and in dark mode, where the logo above would be hard to read. Falls back to the logo above.'],
        'mega_resources_note' => ['label' => 'Services menu — line under "Resources"', 'type' => 'text', 'default' => 'Proof, pricing and where to start.'],
        'mega_footer_note'  => ['label' => 'Services menu — line in the dark bar', 'type' => 'text', 'default' => 'Not sure which service fits? Send the brief — the scope tells you.'],

        // the two calls to action, used in the header, the hero and every band
        'cta_primary_label' => ['label' => 'Primary CTA label', 'type' => 'text', 'default' => 'Send us a brief'],
        'cta_primary_href'  => ['label' => 'Primary CTA link', 'type' => 'text', 'default' => '/contact'],
        'cta_secondary_label' => ['label' => 'Secondary CTA label', 'type' => 'text', 'default' => 'Book a 20-min scoping call'],
        'cta_secondary_href'  => ['label' => 'Secondary CTA link', 'type' => 'text', 'default' => 'https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW'],
        'header_cta_label'  => ['label' => 'Header button label', 'type' => 'text', 'default' => 'Book a call'],
        'header_cta_href'   => ['label' => 'Header button link', 'type' => 'text', 'default' => 'https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW'],

        // the footer
        'footer_blurb'      => ['label' => 'Footer blurb', 'type' => 'textarea', 'default' => ''],
        'footer_note'       => ['label' => 'Footer legal note', 'type' => 'textarea', 'default' => ''],
        'markets'           => ['label' => 'Markets served', 'type' => 'lines', 'default' => "United Kingdom\nUnited States\nCanada\nAustralia\nEuropean Union", 'help' => 'One per line. Drives the globe arcs and the schema areaServed.'],
        'social_links'      => ['label' => 'Social links', 'type' => 'lines', 'default' => '', 'help' => 'One per line, as "Label | https://…".'],

        // the one figure quoted in the comparison table, and where it came from
        'comparison_source_label' => ['label' => 'Comparison source', 'type' => 'text', 'default' => '', 'help' => 'The publication the figure in the table is quoted from. It is printed under the table, so it has to be checkable.'],
        'comparison_source_url'   => ['label' => 'Comparison source link', 'type' => 'url', 'default' => ''],

        // the cookie banner, which lives on the front end, not on this install
        'cookie_script'     => [
            'label' => 'Cookie banner script',
            'type'  => 'url',
            'default' => '',
            'help'  => 'The address of the consent banner script, e.g. https://cdn-cookieyes.com/client_data/<key>/script.js from a connected CookieYes account. The front end loads it on every page. Leave it empty for no banner. The CookieYes plugin on this install only shows its banner on WordPress pages, which visitors never see.',
        ],

        // the forms
        'cf7_brief_id'      => ['label' => 'Contact Form 7 — brief form ID', 'type' => 'text', 'default' => ''],
        'cf7_contact_id'    => ['label' => 'Contact Form 7 — message form ID', 'type' => 'text', 'default' => ''],
    ];
}

/**
 * A media setting as the front end wants it: the file, its alt text and its
 * size. Empty when nothing is chosen, so the built-in artwork stays.
 */
function softvolt_setting_image(string $key): ?array
{
    $id = (int) softvolt_setting($key);
    if (!$id) {
        return null;
    }
    $src = wp_get_attachment_image_url($id, 'full');
    if (!$src) {
        return null;
    }
    $meta = wp_get_attachment_metadata($id);
    return [
        'src'    => $src,
        'alt'    => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
        'width'  => (int) ($meta['width'] ?? 0),
        'height' => (int) ($meta['height'] ?? 0),
    ];
}

/**
 * Contact Form 7's reCAPTCHA site key, or an empty string when reCAPTCHA is not
 * set up. The secret stays here; the site key is meant to be public, and the
 * front end cannot ask Google for a token without it.
 */
function softvolt_recaptcha_site_key(): string
{
    if (!class_exists('WPCF7')) {
        return '';
    }
    $keys = WPCF7::get_option('recaptcha');
    if (!is_array($keys) || !$keys) {
        return '';
    }
    $sitekey = (string) array_key_first($keys);
    return $sitekey;
}

/** One setting, with the default when it has never been saved. */
function softvolt_setting(string $key, mixed $fallback = null): mixed
{
    $all    = get_option(SOFTVOLT_SETTINGS_KEY, []);
    $schema = softvolt_settings_schema();
    if (is_array($all) && array_key_exists($key, $all) && $all[$key] !== '') {
        return $all[$key];
    }
    if ($fallback !== null) {
        return $fallback;
    }
    return $schema[$key]['default'] ?? '';
}

/**
 * The front end's origin, without a trailing slash. A constant in wp-config
 * wins over the settings screen, so staging can point somewhere else without
 * an editor having to change anything.
 */
function softvolt_front_end_url(): string
{
    $url = defined('SOFTVOLT_FRONTEND_URL') ? (string) SOFTVOLT_FRONTEND_URL : (string) softvolt_setting('site_url');
    return untrailingslashit(trim($url));
}

function softvolt_revalidate_secret(): string
{
    return defined('SOFTVOLT_REVALIDATE_SECRET') ? (string) SOFTVOLT_REVALIDATE_SECRET : (string) softvolt_setting('revalidate_secret');
}

/**
 * A textarea holds a list: one item per line. Free ACF has no repeater, and a
 * line per item is what an editor would type anyway.
 */
function softvolt_lines(?string $value): array
{
    if (!$value) {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn ($line) => $line !== ''));
}

/** Field defaults, so each field definition only carries what makes it different. */
function softvolt_field(array $field): array
{
    return array_merge([
        'show_in_graphql' => true,
        'required'        => 0,
        'wrapper'         => ['width' => '', 'class' => '', 'id' => ''],
    ], $field);
}

/** A field group that WPGraphQL for ACF will expose on the given types. */
function softvolt_field_group(string $key, string $title, string $graphql_name, array $graphql_types, array $location, array $fields): array
{
    return [
        'key'                   => $key,
        'title'                 => $title,
        'fields'                => $fields,
        'location'              => $location,
        'menu_order'            => 0,
        'position'              => 'normal',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'active'                => true,
        'show_in_rest'          => 1,
        'show_in_graphql'       => 1,
        'graphql_field_name'    => $graphql_name,
        'map_graphql_types_from_location_rules' => 0,
        'graphql_types'         => $graphql_types,
    ];
}

/* ==========================================================================
   Post types
   ========================================================================== */

/**
 * The content the front end reads. Pages and posts stay as WordPress ships
 * them; everything else on the site is one of these.
 *
 * Every type is registered with `show_in_graphql` (WPGraphQL) and
 * `show_in_rest` (the block editor, previews and the seeding script).
 */

/** The types, as data: slug => [singular, plural, graphql single, graphql plural, icon, supports, taxonomies] */
function softvolt_post_type_schema(): array
{
    return [
        'service' => [
            'singular'  => 'Service',
            'plural'    => 'Services',
            'gql'       => ['service', 'services'],
            'icon'      => 'dashicons-screenoptions',
            'supports'  => ['title', 'editor', 'excerpt', 'revisions', 'page-attributes'],
            'taxonomies' => ['pillar'],
        ],
        'agency_type' => [
            'singular'  => 'Agency type',
            'plural'    => 'Agency types',
            'gql'       => ['agencyType', 'agencyTypes'],
            'icon'      => 'dashicons-groups',
            'supports'  => ['title', 'editor', 'excerpt', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'case_study' => [
            'singular'  => 'Case study',
            'plural'    => 'Case studies',
            'gql'       => ['caseStudy', 'caseStudies'],
            'icon'      => 'dashicons-portfolio',
            'supports'  => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes'],
            'taxonomies' => ['work_category', 'region'],
        ],
        'process_step' => [
            'singular'  => 'Process step',
            'plural'    => 'Process steps',
            'gql'       => ['processStep', 'processSteps'],
            'icon'      => 'dashicons-list-view',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'plan' => [
            'singular'  => 'Plan',
            'plural'    => 'Plans',
            'gql'       => ['plan', 'plans'],
            'icon'      => 'dashicons-tickets-alt',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'faq' => [
            'singular'  => 'FAQ',
            'plural'    => 'FAQs',
            'gql'       => ['faq', 'faqs'],
            'icon'      => 'dashicons-editor-help',
            'supports'  => ['title', 'editor', 'revisions', 'page-attributes'],
            'taxonomies' => ['faq_group'],
        ],
        'promise' => [
            'singular'  => 'Commitment',
            'plural'    => 'Commitments',
            'gql'       => ['promise', 'promises'],
            'icon'      => 'dashicons-yes-alt',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'clause' => [
            'singular'  => 'Protection clause',
            'plural'    => 'Protection clauses',
            'gql'       => ['clause', 'clauses'],
            'icon'      => 'dashicons-shield',
            'supports'  => ['title', 'editor', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'team_member' => [
            'singular'  => 'Team member',
            'plural'    => 'Team',
            'gql'       => ['teamMember', 'teamMembers'],
            'icon'      => 'dashicons-businessperson',
            'supports'  => ['title', 'editor', 'thumbnail', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'testimonial' => [
            'singular'  => 'Testimonial',
            'plural'    => 'Testimonials',
            'gql'       => ['testimonial', 'testimonials'],
            'icon'      => 'dashicons-format-quote',
            'supports'  => ['title', 'editor', 'revisions'],
            'taxonomies' => [],
        ],
        'client' => [
            'singular'  => 'Client',
            'plural'    => 'Clients',
            'gql'       => ['client', 'clients'],
            'icon'      => 'dashicons-building',
            'supports'  => ['title', 'thumbnail', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'stack_item' => [
            'singular'  => 'Stack item',
            'plural'    => 'Stack',
            'gql'       => ['stackItem', 'stackItems'],
            'icon'      => 'dashicons-editor-code',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'comparison_row' => [
            'singular'  => 'Comparison row',
            'plural'    => 'Comparison',
            'gql'       => ['comparisonRow', 'comparisonRows'],
            'icon'      => 'dashicons-editor-table',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        'clock' => [
            'singular'  => 'Clock',
            'plural'    => 'Clocks',
            'gql'       => ['clock', 'clocks'],
            'icon'      => 'dashicons-clock',
            'supports'  => ['title', 'revisions', 'page-attributes'],
            'taxonomies' => [],
        ],
        // "sv_" because WooCommerce owns "product": this install should be able to run it one day
        'sv_product' => [
            'singular'  => 'Product',
            'plural'    => 'Products',
            'gql'       => ['svProduct', 'svProducts'],
            'icon'      => 'dashicons-products',
            'supports'  => ['title', 'thumbnail', 'revisions', 'page-attributes'],
            'taxonomies' => ['product_group'],
            // the Featured image is the product's icon, so it is called that
            'labels'    => [
                'featured_image'        => 'Icon',
                'set_featured_image'    => 'Set icon',
                'remove_featured_image' => 'Remove icon',
                'use_featured_image'    => 'Use as icon',
                'attributes'            => 'Order in the menu',
            ],
        ],
    ];
}

function softvolt_taxonomy_schema(): array
{
    return [
        'pillar' => [
            'singular' => 'Pillar',
            'plural'   => 'Pillars',
            'gql'      => ['pillar', 'pillars'],
            'types'    => ['service'],
            'hierarchical' => true,
        ],
        'work_category' => [
            'singular' => 'Build type',
            'plural'   => 'Build types',
            'gql'      => ['workCategory', 'workCategories'],
            'types'    => ['case_study'],
            'hierarchical' => true,
        ],
        'region' => [
            'singular' => 'Market',
            'plural'   => 'Markets',
            'gql'      => ['region', 'regions'],
            'types'    => ['case_study'],
            'hierarchical' => true,
        ],
        'faq_group' => [
            'singular' => 'FAQ group',
            'plural'   => 'FAQ groups',
            'gql'      => ['faqGroup', 'faqGroups'],
            'types'    => ['faq'],
            'hierarchical' => true,
        ],
        // the headings in the Our Products menu: WordPress plugins, WordPress themes…
        'product_group' => [
            'singular' => 'Product group',
            'plural'   => 'Product groups',
            'gql'      => ['productGroup', 'productGroups'],
            'types'    => ['sv_product'],
            'hierarchical' => true,
        ],
    ];
}

function softvolt_register_post_types(): void
{
    foreach (softvolt_post_type_schema() as $slug => $type) {
        register_post_type($slug, [
            'labels' => array_merge([
                'name'          => $type['plural'],
                'singular_name' => $type['singular'],
                'add_new_item'  => sprintf('Add %s', strtolower($type['singular'])),
                'edit_item'     => sprintf('Edit %s', strtolower($type['singular'])),
                'search_items'  => sprintf('Search %s', strtolower($type['plural'])),
                'not_found'     => sprintf('No %s yet', strtolower($type['plural'])),
                'menu_name'     => $type['plural'],
            ], $type['labels'] ?? []),
            'public'              => true,
            // the front end is Next.js: these exist to be queried, not browsed
            'publicly_queryable'  => true,
            'exclude_from_search' => true,
            'has_archive'         => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_rest'        => true,
            'show_in_graphql'     => true,
            'graphql_single_name' => $type['gql'][0],
            'graphql_plural_name' => $type['gql'][1],
            'menu_icon'           => $type['icon'],
            'supports'            => $type['supports'],
            'taxonomies'          => $type['taxonomies'],
            'rewrite'             => ['slug' => str_replace('_', '-', $slug), 'with_front' => false],
            'capability_type'     => 'post',
            'hierarchical'        => false,
        ]);
    }
}
add_action('init', 'softvolt_register_post_types', 5);

function softvolt_register_taxonomies(): void
{
    foreach (softvolt_taxonomy_schema() as $slug => $tax) {
        register_taxonomy($slug, $tax['types'], [
            'labels' => [
                'name'          => $tax['plural'],
                'singular_name' => $tax['singular'],
                'menu_name'     => $tax['plural'],
                'add_new_item'  => sprintf('Add %s', strtolower($tax['singular'])),
                'edit_item'     => sprintf('Edit %s', strtolower($tax['singular'])),
                'update_item'   => sprintf('Update %s', strtolower($tax['singular'])),
                'new_item_name' => sprintf('New %s name', strtolower($tax['singular'])),
                'search_items'  => sprintf('Search %s', strtolower($tax['plural'])),
                'not_found'     => sprintf('No %s yet', strtolower($tax['plural'])),
            ],
            'public'              => true,
            'publicly_queryable'  => false,
            'hierarchical'        => $tax['hierarchical'],
            'show_ui'             => true,
            'show_admin_column'   => true,
            'show_in_rest'        => true,
            'show_in_graphql'     => true,
            'graphql_single_name' => $tax['gql'][0],
            'graphql_plural_name' => $tax['gql'][1],
            'rewrite'             => ['slug' => str_replace('_', '-', $slug), 'with_front' => false],
        ]);
    }
}
add_action('init', 'softvolt_register_taxonomies', 5);

/** The two menus the front end reads, by location. */
add_action('after_setup_theme', static function (): void {
    register_nav_menus([
        'header' => 'Header navigation',
        'footer' => 'Footer navigation',
        'legal'  => 'Legal links (footer, bottom row)',
    ]);
});

/** Editors order these by hand far more often than by date. */
add_filter('pre_get_posts', static function ($query) {
    if (is_admin() && $query->is_main_query()) {
        $type = $query->get('post_type');
        if (is_string($type) && isset(softvolt_post_type_schema()[$type])) {
            $query->set('orderby', 'menu_order title');
            $query->set('order', 'ASC');
        }
    }
    return $query;
});

/* ==========================================================================
   Page copy data
   ========================================================================== */

/**
 * GENERATED by wordpress/build-page-copy.mjs from content/copy/*.ts — do not edit
 * here. Change the page definition in the front-end repo and run the build.
 */

if (!defined('SOFTVOLT_PAGE_COPY')) {
    define('SOFTVOLT_PAGE_COPY', <<<'JSON'
[
{"slug":"home","id":"home","title":"Home","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for the home page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. On the home page it is used exactly as written.","value":"White-label web development & SEO for agencies · SoftVolt AI"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"White-label web development, SEO and AI automation for UK, US, Canadian and Australian agencies: WordPress, Next.js and Laravel, built under your brand.","rows":3}]},{"key":"banner","title":"Banner","help":"The first screen. The two buttons come from Headless settings → Calls to action, and the ticks under them are the Commitments. The websites orbiting the globe are the Clients, and the pins on it are set in the design.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"White-label web development, SEO & AI automation for agencies"},{"key":"headline","kind":"lines","label":"Headline","help":"One line per row. The last row is set in green.","value":["You win the client.","We deliver the work.","Your brand gets the credit."]},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Websites, WooCommerce stores, AI automation and SEO for agencies — built by a senior team that also ships its own WordPress plugins, delivered under your brand in UK and US hours.","rows":3},{"key":"legend_hq","kind":"text","label":"Globe key — the green dot","help":"","value":"Dhaka HQ"},{"key":"legend_markets","kind":"text","label":"Globe key — the filled pins","help":"","value":"Markets we serve"},{"key":"legend_eu","kind":"text","label":"Globe key — the empty rings","help":"","value":"EU member states"},{"key":"legend_drag","kind":"text","label":"Hint under the globe","help":"Shown on wide screens only.","value":"Drag to rotate · any direction"}]},{"key":"proof","title":"Facts row","help":"The row of numbers straight under the banner.","fields":[{"key":"stats","kind":"items","label":"Facts","help":"Up to four, such as 120+ / sites delivered for agencies. Only numbers you can stand behind. A slot left over shows the number of case studies, counted from the site.","value":[{"value":"15","label":"live builds & case studies"},{"value":"2023","label":"founded; founder ex-UK agency"},{"value":"UK/US","label":"overlap working hours"}],"item":"Fact","slots":4,"sub":[{"key":"value","label":"Number","kind":"text"},{"key":"label","label":"What it counts","kind":"text"}]}]},{"key":"core","title":"Core services","help":"The services block near the top: the four most-briefed services as cards. The full list stays on /services.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What agencies brief us for"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"The four services agencies brief us for most."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Pick the one your client needs. Each comes back finished, tested and unbranded, with a fixed price agreed before we start.","rows":3},{"key":"link","kind":"link","label":"Link beside the heading","help":"","value":{"text":"All services","url":"/services"}},{"key":"items","kind":"items","label":"Service cards","help":"Four read best. Leave Price or Time empty and the card leaves it out.","value":[{"name":"WordPress & WooCommerce","url":"/services/white-label-wordpress-development","outcome":"Business sites and online stores your client can edit themselves, built to WordPress coding standards.","includes":"Custom theme, ACF or Gutenberg blocks\nWooCommerce checkout, payments and shipping\nSpeed, SEO basics and accessibility checked","price":"","time":""},{"name":"Headless & Next.js","url":"/services/headless-wordpress-development","outcome":"Keep the WordPress your client knows, put a Next.js front end on it that loads fast and scores well.","includes":"Next.js on headless WordPress, Payload or Sanity\nPreview for editors, publish goes live in seconds\nHosting set up in your agency's name","price":"","time":""},{"name":"AI automation","url":"/services/ai-automation","outcome":"Chat and voice assistants, lead qualifying and workflows that take manual hours off an account.","includes":"AI chat and voice agents on the client's own facts\nCRM, forms and ads joined up with n8n or code\nHand-off to a human, and data kept under UK GDPR","price":"","time":""},{"name":"SEO & marketing","url":"/services/white-label-seo-services","outcome":"Search and ads work for the campaigns you have already sold, reported under your logo.","includes":"Technical, on-page and local SEO\nGoogle Ads and Meta Ads management\nMonthly report with your branding","price":"","time":""}],"item":"Card","slots":6,"sub":[{"key":"name","label":"Name","kind":"text"},{"key":"url","label":"Goes to","kind":"text"},{"key":"outcome","label":"One line: what the client gets","kind":"para"},{"key":"includes","label":"What is included (one per line)","kind":"para"},{"key":"price","label":"Price, e.g. From $1,500","kind":"text"},{"key":"time","label":"Time, e.g. 10–15 working days","kind":"text"}]}]},{"key":"products","title":"Our products","help":"The dark band listing the plugins from Products. New products appear here on their own; ones on WordPress.org are listed first.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Built by us, not just for clients"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"We ship our own WordPress plugins."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label teams only sell hours. We also build and maintain plugins of our own, reviewed and listed on WordPress.org, so the code we put on your clients' sites is code we stand behind every day.","rows":3},{"key":"points","kind":"lines","label":"Points beside the figures","help":"One per row. Leave empty to show only the figures.","value":["Reviewed by the WordPress.org plugin team","Free versions anyone can install today","The same team builds your client work"]},{"key":"button","kind":"link","label":"Button under the products","help":"","value":{"text":"See all products","url":"/products"}}]},{"key":"demo","title":"White-label demo","help":"The interactive demo: a visitor types their agency's name and the finished client site credits them. The dark layer the lens reveals — staging address, code, commits, QA counts — is drawn in the design, not written here.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"White-label, demonstrated"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Your brand on the front. Our work underneath."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Type your agency's name. The finished site credits you; move over it and the lens shows the staging server, the commits and the QA your client never sees.","rows":3},{"key":"sample_name","kind":"text","label":"Agency name the demo starts with","help":"What the name box says before a visitor types their own.","value":"Your Agency"},{"key":"note","kind":"text","label":"Note under the name box","help":"","value":"Nothing you type is stored."},{"key":"field_label","kind":"text","label":"Label above the name box","help":"","value":"Your agency name — try it"},{"key":"colour_label","kind":"text","label":"Label above the colour dots","help":"","value":"Brand colour"},{"key":"client_name","kind":"text","label":"Example site — the client's name","help":"The client whose finished website the demo shows: one of our real builds.","value":"Green Pathway"},{"key":"client_url","kind":"text","label":"Example site — web address","help":"","value":"greenpathway.us"},{"key":"client_menu","kind":"lines","label":"Example site — menu","help":"One item per row.","value":["About","Services","Resources"]},{"key":"client_button","kind":"text","label":"Example site — button in the menu","help":"","value":"Request a consultation"},{"key":"client_heading","kind":"text","label":"Example site — headline","help":"","value":"Build your future. With a clearer path."},{"key":"client_lede","kind":"para","label":"Example site — paragraph","help":"","value":"From education and research to careers, technology and global opportunity. Connected expertise to help you move forward with confidence.","rows":3},{"key":"client_cta","kind":"text","label":"Example site — button under the headline","help":"","value":"Explore our services"},{"key":"client_cards","kind":"lines","label":"Example site — the three cards","help":"One card per row.","value":["Student & education","Technology services","Career & employment"]},{"key":"credit","kind":"text","label":"Credit line on the example site","help":"The visitor's agency name is written after it.","value":"Website by"},{"key":"engine_note","kind":"text","label":"Label on the dark layer under the lens","help":"","value":"client never sees this"},{"key":"vitals_title","kind":"text","label":"Speed card — title","help":"","value":"PageSpeed Insights · mobile"},{"key":"vitals_note","kind":"text","label":"Speed card — line under the title","help":"","value":"Performance 99 on greenpathway.us"},{"key":"vitals","kind":"lines","label":"Speed card — the three figures","help":"One figure per row, as measured on PageSpeed Insights.","value":["LCP 0.9s","TBT 0ms","CLS 0"]},{"key":"commits","kind":"lines","label":"Work log card — one line per entry","help":"Write each line as type: message. The project name above it comes from the client's name.","value":["perf: PageSpeed 99 on mobile","feat: consultation request flow","a11y: accessibility score 96"]},{"key":"producer_message","kind":"para","label":"Producer message card","help":"","value":"The consultation form is on staging and sends to the client's inbox. Can you check the copy on the thank-you step?","rows":2}]},{"key":"services","title":"Services","help":"The four pillar cards come from Services and Pillars in the menu on the left; everything else in this band is here.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Services"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Build, automate, grow, support — one partner, one contract."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label shops sell hours of development. Agencies also need the automation, the SEO implementation, the ad execution and the maintenance that keep a client. We cover all four.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"Explore every service","url":"/services"}},{"key":"includes","kind":"items","label":"What every build ships with","help":"The list under the Build card's illustration.","value":[{"label":"Staging","text":"A password-protected link on your domain, from day one"},{"label":"QA","text":"A checklist signed off before anything reaches your client"},{"label":"Handover","text":"A document your client can read, and the repo if you want it"}],"item":"Line","slots":4,"sub":[{"key":"label","label":"Label","kind":"text"},{"key":"text","label":"Text","kind":"text"}]},{"key":"card_pill","kind":"text","label":"Dark card — small label","help":"","value":"Not sure where it fits?"},{"key":"card_heading","kind":"text","label":"Dark card — heading","help":"","value":"Send the brief. The scope tells you which service — and what it costs."},{"key":"card_steps","kind":"items","label":"Dark card — steps","help":"","value":[{"title":"A named producer replies","when":"Within 1 business day"},{"title":"Scope, line by line, priced","when":"Within 2 business days"},{"title":"Work starts on your approval","when":"Fixed price, your brand"}],"item":"Step","slots":4,"sub":[{"key":"title","label":"What happens","kind":"text"},{"key":"when","label":"When","kind":"text"}]},{"key":"card_button","kind":"link","label":"Dark card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"card_note","kind":"text","label":"Dark card — note","help":"","value":"Client names can wait until the NDA is signed."}]},{"key":"stack","title":"Stack & proof","help":"The tools listed underneath are edited under Stack in the menu on the left. The numbers in the card are measured in the visitor's own browser.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Stack & proof"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"We sell headless WordPress and Next.js. This site is one."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label shops sell headless builds from an Elementor page. This site is a Next.js App Router build with server components, self-hosted fonts and no tracking cookies — measured below in your browser, right now, not in a lab screenshot.","rows":3},{"key":"vitals_heading","kind":"text","label":"Measurement card — heading","help":"","value":"This page, in your browser"},{"key":"vitals_points","kind":"lines","label":"Measurement card — ticks under the numbers","help":"One tick per row.","value":["Rendered on the server, hydrated only where something moves","Dashes mean your browser does not expose that metric — we do not guess"]}]},{"key":"protection","title":"Agency protection","help":"The clauses themselves are edited under Protection clauses in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Agency protection"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Your client stays yours. In writing."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label sites mention an NDA once. These are the terms we work under on every project — the full text goes into your contract.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"Not shown on the Security page, which is where it points.","value":{"text":"How credentials and client data are handled","url":"/security"}},{"key":"artefact","kind":"text","label":"Label on the document card","help":"The card is an illustration of the signed agreement; only this line is written.","value":"Agency protection agreement · schedule A"}]},{"key":"hours","title":"Working hours","help":"The cities in the table are edited under Clocks in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Follow the sun"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Brief us at 5pm London. Review it at 9am."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Dhaka is UTC+6 with no daylight saving, and we cover 09:00–23:00 local. Here is what that overlap looks like against your working day — including where it is thin.","rows":3},{"key":"city_label","kind":"text","label":"Table — first column","help":"","value":"City · local time"},{"key":"overlap_label","kind":"text","label":"Table — last column","help":"","value":"Overlap"},{"key":"footnote","kind":"para","label":"Note under the table","help":"","value":"Volt = your 09:00–18:00 that falls inside our coverage. Computed from your browser's clock, daylight saving included.","rows":2}]},{"key":"comparison","title":"Comparison table","help":"The rows of the table are edited under Comparison in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"The comparison"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"In-house hire vs. freelancer vs."},{"key":"heading_accent","kind":"text","label":"Words after the heading, in green","help":"","value":"a white-label partner."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Every agency hits the same build-or-buy decision once client demand stops arriving on a predictable schedule. Here is how the three options compare on the things that decide your margin.","rows":3},{"key":"col_dimension","kind":"text","label":"Table — first column","help":"","value":"Dimension"},{"key":"col_in_house","kind":"text","label":"Table — second column","help":"","value":"In-house hire"},{"key":"col_freelancer","kind":"text","label":"Table — third column","help":"","value":"Freelancer"},{"key":"footnote","kind":"para","label":"Note under the table","help":"The source's name and link are added after this, from Headless settings → Comparison table.","value":"* Median annual pay for web developers in the US, May 2025, excluding benefits, taxes and equipment. Source:","rows":2},{"key":"closing","kind":"para","label":"Closing card — text","help":"","value":"If hiring is what is capping your agency's growth, this table usually settles it. Start with one brief and judge the delivery, not the pitch.","rows":3},{"key":"closing_button","kind":"link","label":"Closing card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"closing_link","kind":"link","label":"Closing card — second button","help":"","value":{"text":"See how it runs","url":"/how-we-work"}}]},{"key":"process","title":"How it works","help":"The steps themselves are edited under Process steps in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How it works"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Five steps. Each one leaves a document you can forward to your client."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"No black box. Every stage produces something written — a scope, a staging link, a checklist, a handover — so you always know where the work is without asking.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"What happens after the first brief","url":"/partner-programme"}},{"key":"artefacts","kind":"items","label":"Document cards","help":"The card that slides in beside each step, in the same order as the steps. What is written inside each card is part of the illustration.","value":[{"title":"Brief received","meta":"your-agency · 17:04 London"},{"title":"Scope & quote","meta":"v1 · within 2 business days"},{"title":"Production","meta":"staging.your-agency.co.uk"},{"title":"QA checklist","meta":"42 checks · published"},{"title":"Handover","meta":"your-agency · launch day"}],"item":"Card","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"meta","label":"Line on the right","kind":"text"}]}]},{"key":"rates","title":"Plans","help":"The plans themselves — names, prices, what is included — are edited under Plans in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"Not shown on the Rates page, where the banner introduces the plans.","value":"Pricing"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Build it once. Grow it every month."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Websites at a fixed price, then a monthly plan per client site: care, SEO for Google and AI search, and an AI agent that answers leads. All white-label, all priced so you keep the margin.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"See all pricing","url":"/pricing"}},{"key":"button","kind":"link","label":"Button on every plan","help":"","value":{"text":"Start with one site","url":"/contact"}},{"key":"price_note","kind":"text","label":"Under a price","help":"","value":"Per client site · billed monthly"},{"key":"no_price","kind":"text","label":"Instead of a price, when a plan has none","help":"","value":"Let's talk"},{"key":"no_price_note","kind":"text","label":"Under \"Let's talk\"","help":"","value":"Scoped and quoted around your volume"},{"key":"note","kind":"para","label":"Note under the plans","help":"","value":"Websites from $99 one-time, and an AI-ready website bundle at $1,249. See the full price list.","rows":3}]},{"key":"agencies","title":"Who we help","help":"The agency types themselves are edited under Agency types in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Who we help"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Built for agencies that have already sold the work."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"You own the client, the strategy and the invoice. We take the part that is blocking your calendar.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"How we work with each agency type","url":"/for"}}]},{"key":"work","title":"Builds","help":"The builds themselves are edited under Case studies in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Work"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Builds you can open, not logos you have to trust."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Delivered by our founder as developer and team lead at a UK agency. Partner work is only ever shown here with written permission — and with your name on it, not ours.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"Type - (a dash) as the link text to show no link.","value":{"text":"See all case studies","url":"/case-studies"}}]},{"key":"team","title":"The team","help":"The people themselves are edited under Team in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Who does the work"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"A named person, not a pool."},{"key":"link","kind":"link","label":"Text link","help":"Type - (a dash) as the link text to show no link.","value":{"text":"More about the team","url":"/about"}}]},{"key":"faq","title":"Questions","help":"The questions themselves are edited under FAQs in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"FAQ"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"The questions agencies ask before the first brief."},{"key":"card_title","kind":"text","label":"Side card — title","help":"","value":"Still unanswered?"},{"key":"card_text","kind":"para","label":"Side card — text","help":"{email} becomes the contact email from Headless settings.","value":"A 20-minute scoping call costs nothing and usually answers it. Or email [{email}](mailto:{email}).","rows":3},{"key":"card_button","kind":"link","label":"Side card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"card_link","kind":"link","label":"Side card — text link","help":"","value":{"text":"Book a call","url":"https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW"}}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Send the brief."},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"Get a fixed price within two business days."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Tell us what the project needs and when. Client names can wait until the NDA is signed, and a named producer replies within one business day.","rows":3}]},{"key":"brief","title":"Brief form","help":"The last band of the page, beside the four-step brief form.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Send us a brief"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Four short steps. A scope and a fixed price within two business days."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Client names can wait until the NDA is signed. Tell us what exists, what is needed and when — a named producer replies within one business day.","rows":3},{"key":"call_label","kind":"text","label":"\"Prefer to talk\" — label","help":"","value":"Prefer to talk?"},{"key":"call_link","kind":"text","label":"\"Prefer to talk\" — link text","help":"Shown when a booking link is set in Headless settings.","value":"Book a 20-minute scoping call ↗"},{"key":"call_text","kind":"para","label":"\"Prefer to talk\" — text without a booking link","help":"","value":"A 20-minute scoping call — ask for a slot in the brief and we will send times in your time zone.","rows":2},{"key":"email_label","kind":"text","label":"Email — label","help":"","value":"Email"},{"key":"hours_label","kind":"text","label":"Hours — label","help":"","value":"Hours"},{"key":"hours_text","kind":"text","label":"Hours — text","help":"{location} and {offset} come from Headless settings.","value":"{location} · {offset} · UK and US overlap, daily"},{"key":"later_label","kind":"text","label":"Links for later — label","help":"","value":"Not ready to brief?"},{"key":"later_links","kind":"items","label":"Links for later","help":"","value":[{"text":"See what we have built","url":"/case-studies"},{"text":"How pricing works","url":"/pricing"},{"text":"Partner programme","url":"/partner-programme"},{"text":"Just a question? Contact us","url":"/contact"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"brief_form","title":"Brief form — the questions","help":"Every word inside the four-step form. The chips a visitor picks from — the kinds of work, the platforms and the budgets — are fixed, because the form checks the answer against that list before it sends. Where the brief is delivered is set under Headless settings → Forms.","fields":[{"key":"steps","kind":"items","label":"Step titles","help":"The four steps, in order. The form needs all four, so leaving one empty only puts its original title back.","value":[{"title":"What kind of work"},{"title":"What exists already"},{"title":"Timing and budget"},{"title":"Where to send the scope"}],"item":"Step","slots":4,"sub":[{"key":"title","label":"Title","kind":"text"}]},{"key":"step_counter","kind":"text","label":"Counter beside the title","help":"{step} and {total} are filled in as the visitor moves through.","value":"Step {step} of {total}"},{"key":"work_label","kind":"text","label":"Step 1 — kind of work","help":"","value":"Kind of work"},{"key":"platform_label","kind":"text","label":"Step 1 — platforms","help":"The buttons under it are fixed: each one is something we build, and the form checks the answer against that list.","value":"Platform — pick any that apply"},{"key":"figma_label","kind":"text","label":"Step 2 — Figma","help":"","value":"Figma URL (optional)"},{"key":"figma_placeholder","kind":"text","label":"Step 2 — Figma, grey example text","help":"","value":"https://www.figma.com/…"},{"key":"live_label","kind":"text","label":"Step 2 — live site","help":"","value":"Live or staging URL (optional)"},{"key":"live_placeholder","kind":"text","label":"Step 2 — live site, grey example text","help":"","value":"https://"},{"key":"brief_label","kind":"text","label":"Step 2 — the brief","help":"","value":"The brief, in your words"},{"key":"brief_placeholder","kind":"para","label":"Step 2 — the brief, grey example text","help":"","value":"What the client needs, what exists today, what 'done' looks like. Client names can wait until the NDA.","rows":2},{"key":"deadline_label","kind":"text","label":"Step 3 — deadline","help":"","value":"Deadline (a date, or \"flexible\")"},{"key":"deadline_placeholder","kind":"text","label":"Step 3 — deadline, grey example text","help":"","value":"e.g. client launch 24 October, or flexible"},{"key":"budget_label","kind":"text","label":"Step 3 — budget","help":"The amounts under it are fixed: the form checks the answer against that list.","value":"Budget range"},{"key":"name_label","kind":"text","label":"Step 4 — name","help":"","value":"Your name"},{"key":"agency_label","kind":"text","label":"Step 4 — agency","help":"","value":"Agency"},{"key":"email_label","kind":"text","label":"Step 4 — email","help":"","value":"Work email"},{"key":"nda_label","kind":"text","label":"Step 4 — NDA tick box","help":"","value":"Send me your mutual NDA before I share client details"},{"key":"consent_label","kind":"para","label":"Step 4 — permission tick box","help":"","value":"You may use these details to reply about this brief. Nothing else, no newsletter","rows":2},{"key":"privacy_link","kind":"text","label":"Step 4 — the privacy policy link","help":"Written after the line above, and links to the privacy policy page.","value":"privacy policy"},{"key":"back","kind":"text","label":"Button — back","help":"","value":"Back"},{"key":"next","kind":"text","label":"Button — continue","help":"","value":"Continue"},{"key":"submit","kind":"text","label":"Button — send","help":"","value":"Send the brief"},{"key":"sending","kind":"text","label":"Button — while it sends","help":"","value":"Sending…"},{"key":"reply_note","kind":"text","label":"Note beside the buttons","help":"","value":"Reply within 1 business day"},{"key":"sent_eyebrow","kind":"text","label":"Once it has sent — small line","help":"","value":"Brief received"},{"key":"sent_heading","kind":"text","label":"Once it has sent — heading","help":"","value":"Thank you. You will hear from a named producer within one business day."},{"key":"sent_lede","kind":"para","label":"Once it has sent — paragraph","help":"","value":"The scope and fixed price follow within two business days. If you asked for the NDA first, it arrives before any client detail is discussed.","rows":3},{"key":"sent_call","kind":"text","label":"Once it has sent — booking link","help":"","value":"Want to talk it through sooner? Book the 20-minute scoping call ↗"}]}]},
{"slug":"services","id":"services","title":"Services","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Services — build, automate, grow, support"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Every white-label service for agencies: WordPress, WooCommerce, headless Next.js, Shopify, Webflow, AI automation, SEO, ads and maintenance.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Services"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Four pillars. One partner. Your brand on everything."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Every service is delivered under your agency's name with a written scope, a named producer and a fixed price. Pick the one that matches the brief, or send the brief and let the scope tell you.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is the number of services in each pillar.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What we cover"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"{count} services, one white-label contract."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"One partner for the build, the automation, the traffic and the upkeep — under your agency's name, start to finish.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Agencies come to us with one of four problems: a build they cannot staff, a manual process eating the team's week, traffic that has stalled, or a live site nobody is looking after. Each pillar below answers one of those. Inside them sit the specifics — WordPress and WooCommerce, headless front ends on Next.js with Payload or Sanity, Shopify and Webflow, AI automation and internal tools, technical and local SEO, Google and Meta ads, maintenance, migration and rescue."},{"text":"Every service is scoped in writing before anything starts, carries a fixed price and a named producer, and ships under your brand. Your client never sees us, and your team keeps the relationship, the strategy and the invoice."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"Written scope first","text":"Line-by-line, priced, agreed before a single commit."},{"title":"One producer","text":"A named person answers on your hours, not a ticket queue."},{"title":"Your brand throughout","text":"Staging URLs, documents and handover all carry your name."},{"title":"Defects on us","text":"Anything that breaks against the agreed scope is fixed at our cost."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Leave these empty and the page links to each pillar below. {count} in the heading becomes the number of services.","value":[],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]},{"key":"detail_top","title":"Every service page — top of the page","help":"The same words on every service page. The headline, the paragraph under it and the lists come from each service under Services. In these fields {service} is the service's name, {pillar} its pillar, {deliverables} how many deliverables it lists and {tools} its tooling.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"{pillar} · white-label"},{"key":"fact_tools","kind":"text","label":"Fact card — tooling label","help":"","value":"Tooling"},{"key":"fact_best_for","kind":"text","label":"Fact card — best-for label","help":"","value":"Best for"},{"key":"intro_eyebrow","kind":"text","label":"Intro — small line above the heading","help":"","value":"At a glance"},{"key":"intro_heading","kind":"text","label":"Intro — heading","help":"","value":"{service}, run the way agencies need it run."},{"key":"intro_p1","kind":"para","label":"Intro — first paragraph","help":"","value":"Send the brief and a named producer turns it into a written scope: {deliverables} deliverables, each priced, with the assumptions and the tools listed — {tools}. Nothing is built until you have agreed that document, and the price on it is the price you pay.","rows":4},{"key":"intro_p2","kind":"para","label":"Intro — second paragraph","help":"{often_for} becomes \"It is the brief we see most often from …\" when the service has agency types, and nothing when it has none.","value":"{often_for}Everything ships under your agency's name — the staging link, the commits, the checklist and the handover — and your client never learns we were involved.","rows":4},{"key":"point_pillar","kind":"text","label":"Key point — pillar label","help":"","value":"Pillar"},{"key":"point_tools","kind":"text","label":"Key point — tooling label","help":"","value":"Tooling"},{"key":"point_often","kind":"text","label":"Key point — agencies label","help":"","value":"Most often for"},{"key":"jump_ships","kind":"text","label":"\"On this page\" — what ships","help":"","value":"What ships"},{"key":"jump_signals","kind":"text","label":"\"On this page\" — when to send it","help":"","value":"When to send it"},{"key":"jump_who","kind":"text","label":"\"On this page\" — who it is for","help":"","value":"Who it is for"},{"key":"jump_faq","kind":"text","label":"\"On this page\" — questions","help":"","value":"Questions"},{"key":"jump_related","kind":"text","label":"\"On this page\" — related","help":"","value":"Related services"}]},{"key":"detail_sections","title":"Every service page — sections below","help":"The bands under the intro, the same on every service page. {pillar} is the service's pillar and {service} its name. The questions themselves come from each service's editor: under an H2 about questions (\"Questions agencies ask…\" or \"FAQ\"), each H3 is a question and the text under it the answer. The band only shows on a service that has some.","fields":[{"key":"ships_eyebrow","kind":"text","label":"What ships — small line","help":"","value":"What ships"},{"key":"ships_heading","kind":"text","label":"What ships — heading","help":"","value":"What you get, written into the scope."},{"key":"ships_text","kind":"para","label":"What ships — paragraph","help":"","value":"Every item here appears in the scope document with a price against it. Nothing starts until you approve it.","rows":3},{"key":"signals_eyebrow","kind":"text","label":"When to send it — small line","help":"","value":"When to send this brief"},{"key":"signals_heading","kind":"text","label":"When to send it — heading","help":"","value":"You will recognise the moment."},{"key":"runs_eyebrow","kind":"text","label":"How it runs — small line","help":"","value":"How it runs"},{"key":"tools_eyebrow","kind":"text","label":"Tooling — small line","help":"","value":"Tooling"},{"key":"who_eyebrow","kind":"text","label":"Built for — small line","help":"","value":"Built for"},{"key":"who_heading","kind":"text","label":"Built for — heading","help":"","value":"Agencies that send this brief most often."},{"key":"who_link","kind":"text","label":"Built for — link on each card","help":"","value":"How we work with you →"},{"key":"faq_eyebrow","kind":"text","label":"Questions — small line","help":"","value":"Questions"},{"key":"faq_heading","kind":"text","label":"Questions — heading","help":"","value":"Questions agencies ask about {service}."},{"key":"related_eyebrow","kind":"text","label":"Related — small line","help":"","value":"Also in {pillar}"},{"key":"related_heading","kind":"text","label":"Related — heading","help":"","value":"Related services."}]},{"key":"detail_cta","title":"Every service page — closing call to action","help":"The dark band at the bottom of every one of these pages. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Send the brief —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"get a fixed price within two business days."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Tell us what the {service} project needs and when. Client names can wait until the NDA is signed; a named producer replies within one business day.","rows":3}]}]},
{"slug":"for","id":"for","title":"Agency Solutions","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"For agencies — who we work with"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"White-label production for digital marketing, SEO, PPC, branding, web design and full-service agencies: how each engagement runs and what fits.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Who we help"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Built for agencies that have already sold the work."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"You own the client, the strategy and the invoice. We take the part that is blocking your calendar. Pick the kind of agency you are and see how the engagement runs.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is the kinds of agency we serve and our no-contact commitment.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How this works"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Your agency stays the agency."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"We are the production team behind the name on the invoice — never a second supplier your client has to meet.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Most of the agencies we work with are three to thirty people. They have won a website, a migration, a store, an automation or a retainer, and the work is bigger than the calendar. Rather than hiring for a spike, they hand the production to us and keep everything the client sees: the strategy, the presentation, the relationship and the margin."},{"text":"The {count} kinds of agency below each get their own page, because the brief that arrives from an SEO agency is nothing like the one that arrives from a branding studio. Pick the closest one and you will see the services that fit it, how a typical engagement runs, and what we need from you at each step."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"You own the client","text":"We never contact them, and never appear in a meeting unless you ask."},{"title":"Under your brand","text":"Staging links, documents and handover carry your agency's name."},{"title":"Fixed price per brief","text":"Scoped and agreed in writing before the work starts."},{"title":"No retainer to start","text":"The first project is a project. A plan only follows if it suits you."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"Kinds of agency","url":"#agency-types"},{"text":"Send a brief","url":"/contact"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"types","title":"Kinds of agency","help":"The cards themselves are edited under Agency types in the menu on the left. {count} in the intro becomes the number of agency types.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Who we work with"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Pick the kind of agency you are."},{"key":"card_link","kind":"text","label":"Link at the bottom of each card","help":"","value":"How we work with you →"}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]},{"key":"detail_top","title":"Every agency page — top of the page","help":"The same words on every agency page. The paragraph under the headline and the lists come from each agency type under Agency types. In these fields {agency} is the kind of agency (\"SEO agencies\"), {problem} its problem line, and {scope_time} how fast a scope comes back.","fields":[{"key":"seo_title","kind":"text","label":"Page title in Google","help":"\"· SoftVolt AI\" is added after it. The description comes from each agency type's SEO description.","value":"White-label for {agency}"},{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Who we help"},{"key":"heading","kind":"text","label":"Headline","help":"","value":"For {agency}"},{"key":"fact_services","kind":"text","label":"Fact card — services label","help":"","value":"Services that fit"},{"key":"fact_commitment","kind":"text","label":"Fact card — commitment label","help":"","value":"Commitment"},{"key":"intro_eyebrow","kind":"text","label":"Intro — small line above the heading","help":"","value":"At a glance"},{"key":"intro_heading","kind":"text","label":"Intro — heading","help":"","value":"What {agency} hand over."},{"key":"intro_p1","kind":"para","label":"Intro — first paragraph","help":"","value":"{problem} That is the part we take. The brief comes to a named producer, goes back to you as a written scope with a fixed price {scope_time}, and the build runs under your agency's name from the staging link to the handover.","rows":4},{"key":"intro_p2","kind":"para","label":"Intro — second paragraph","help":"{top_services} becomes the first four services linked to the agency type; {commitment} becomes the no-contact commitment in full.","value":"The services that fit this kind of agency most often are {top_services} — but the list below is the full set, and a brief can mix them. {commitment}","rows":4},{"key":"point_problem","kind":"text","label":"Key point — problem label","help":"","value":"The blocker"},{"key":"point_relief","kind":"text","label":"Key point — change label","help":"","value":"What changes"},{"key":"jump_problem","kind":"text","label":"\"On this page\" — the problem","help":"","value":"The problem"},{"key":"jump_workflow","kind":"text","label":"\"On this page\" — how it runs","help":"","value":"How it runs"},{"key":"jump_services","kind":"text","label":"\"On this page\" — services","help":"","value":"Services that fit"},{"key":"jump_promises","kind":"text","label":"\"On this page\" — commitments","help":"","value":"What you get in writing"}]},{"key":"detail_sections","title":"Every agency page — sections below","help":"The bands under the intro, the same on every agency page.","fields":[{"key":"problem_eyebrow","kind":"text","label":"The problem — small line","help":"","value":"The problem"},{"key":"relief_eyebrow","kind":"text","label":"What changes — small line","help":"","value":"What changes"},{"key":"workflow_eyebrow","kind":"text","label":"How it runs — small line","help":"","value":"How the engagement runs"},{"key":"workflow_heading","kind":"text","label":"How it runs — heading","help":"{Count} becomes the number of steps the agency type lists, as a word.","value":"{Count} steps, each one written down."},{"key":"services_eyebrow","kind":"text","label":"Services — small line","help":"","value":"Services that fit"},{"key":"services_heading","kind":"text","label":"Services — heading","help":"","value":"What {agency} usually send us."},{"key":"promises_eyebrow","kind":"text","label":"Commitments — small line","help":"","value":"On every project"},{"key":"promises_heading","kind":"text","label":"Commitments — heading","help":"","value":"The commitments."}]},{"key":"detail_cta","title":"Every agency page — closing call to action","help":"The dark band at the bottom of every one of these pages. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"products","id":"products","title":"Our Products","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"WordPress plugins and themes"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"WordPress plugins and themes built by SoftVolt AI, starting with an AI voice and chat sales agent. Free on WordPress.org, with Pro add-ons coming.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Our products"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"WordPress plugins and themes, built by a team that ships sites every day."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"The tools we build for our own client work, packaged for everyone. The free versions are complete, and Pro add-ons are coming for the businesses that need more.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right, on large screens.","value":[{"label":"First plugin","value":"SoftVoltAI Voice Agent"},{"label":"Price","value":"Free, Pro add-ons coming"},{"label":"Built to","value":"WordPress.org standards"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"list","title":"The products","help":"","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Plugins and themes"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Everything we make for WordPress."}]},{"key":"promises","title":"How we build them","help":"A band under the product list.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How we build them"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Three rules for every product."},{"key":"list","kind":"items","label":"The rules","help":"Short promises about how the products are made. Only what is true of every product.","value":[{"title":"The free version is complete","text":"No locked features and no nagging. Pro is a separate add-on for people who need more, never a paywall inside the free plugin."},{"title":"Built to WordPress.org standards","text":"Escaped output, checked permissions, encrypted keys, translatable text — and it passes Plugin Check before it ships."},{"title":"Supported by the people who wrote it","text":"Questions reach the team that built it, the same team that builds WordPress sites for agencies every day."}],"item":"Rule","slots":5,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Custom work"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Need a plugin built for your business?"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"We do that too."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Custom WordPress and WooCommerce plugins, integrations and AI agents, delivered under your brand. Send the brief and get a written scope.","rows":3}]}]},
{"slug":"case-studies","id":"case_studies","title":"Case Studies","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Case studies — builds you can open"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Eight live builds you can open: headless WordPress on Next.js, WooCommerce stores and technical-SEO sites, read by type, market and stack.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Case studies"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Builds you can open, not logos you have to trust."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"White-label means partner work is never shown without written permission — and when it is, it carries your name. What we can show are builds our founder delivered as developer, project manager and team lead at a UK agency.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is how many builds, where they were delivered and the tools used most.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How to read these"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Eight builds, four ways in."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"Every one is live, public and linked — open them before you read a word we wrote.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Most agency portfolios are a wall of logos. This page is the opposite: {count} finished websites, each with the brief it answered, the stack it was built on and a link to the running site. They were delivered for clients in {regions} — WooCommerce stores, headless WordPress front ends on Next.js, and corporate sites where the forms have to work every day."},{"text":"Read them the way that matches your brief. Start with the spotlight, browse by the kind of work, check the market and the stack, or filter the full set at the bottom. Whichever way you come in, the facts are the same ones — nothing on this page is an outcome we cannot show you."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"Delivered, not pitched","text":"Each build shipped and is still live. The links go to the real site, not a screenshot."},{"title":"Named honestly","text":"These are our founder's builds at a UK agency, said plainly on every card."},{"title":"Your name on the next one","text":"Partner work only appears with written permission — and under your agency's brand."},{"title":"Same team, same hours","text":"The people who built these are the ones who take your brief, on UK and US hours."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"Spotlight","url":"#spotlight"},{"text":"By what we built","url":"#by-type"},{"text":"By market and stack","url":"#by-market"},{"text":"Every build","url":"#work"},{"text":"How we publish","url":"#format"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"spotlight","title":"Spotlight","help":"The first case study in the Case studies list is the one shown here.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Spotlight"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Start with the one that shows the most."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"One build in full: what the brief needed, what was actually made, and the link to open it yourself.","rows":3},{"key":"link","kind":"text","label":"Link to the full case study","help":"","value":"Read the case study"}]},{"key":"by_type","title":"By what we built","help":"Which builds fall into which group is decided by each build’s category, under Case studies in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"By what we built"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Four kinds of brief, eight finished builds."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"The same four kinds of work an agency sends us today. Each group lists the builds it covers, so you can go straight to the one closest to your client's brief.","rows":3},{"key":"notes","kind":"items","label":"What each kind of build means","help":"The name has to match a Build type used on the case studies, or the note has nowhere to go.","value":[{"name":"Headless & Next.js","note":"WordPress stays the editor the client already knows; the front end is a Next.js app on its own deploy."},{"name":"E-commerce","note":"WooCommerce stores — catalogue, checkout, payment, and the maintenance that follows the launch."},{"name":"Corporate","note":"Sites where the pages have to be exact, the forms have to work and nothing may break on a Friday."},{"name":"Agency & SEO","note":"Builds where the technical SEO shaped the structure instead of being a plugin added at the end."}],"item":"Kind","slots":6,"sub":[{"key":"name","label":"Name, exactly as it appears on the cards","kind":"text"},{"key":"note","label":"What it means","kind":"para"}]}]},{"key":"by_market","title":"By market and stack","help":"The markets and the tools are read from the builds themselves, under Case studies in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"By market and by stack"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Where each build was for, and what it was made with."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Two more ways to read the same eight builds: the market the client sells in, and the tools the work actually used.","rows":3},{"key":"markets_heading","kind":"text","label":"Left column — heading","help":"","value":"The markets"},{"key":"markets","kind":"items","label":"What each market means","help":"The name has to match a Market used on the case studies.","value":[{"name":"United Kingdom","note":"Dhaka is UTC+6. A brief sent at 5pm London is picked up the next morning, with the reply waiting when you open."},{"name":"United States","note":"The Dhaka day ends as the US east coast starts, so overnight progress is the normal rhythm rather than the exception."},{"name":"Bangladesh","note":"Where the team sits. These are builds we can walk through end to end, from the first wireframe to the live site."}],"item":"Market","slots":5,"sub":[{"key":"name","label":"Name, exactly as it appears on the cards","kind":"text"},{"key":"note","label":"What it means","kind":"para"}]},{"key":"stack_heading","kind":"text","label":"Right column — heading","help":"","value":"The stack, counted"},{"key":"stack_lede","kind":"para","label":"Right column — paragraph","help":"","value":"Every tool named in a case study, with the number of builds it appears in. The ones we offer as a service link through to it.","rows":3},{"key":"stack_note","kind":"para","label":"Right column — note under the tools","help":"","value":"Nothing here is a logo wall: every count comes from a build listed on this page, and every tool is one the team uses in production.","rows":3}]},{"key":"work","title":"Builds","help":"The builds themselves are edited under Case studies in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Every build"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"All eight, filtered the way you work."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"The full set, in one grid. Filter by the kind of build, open the live site from the card, or read the case study behind it.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"Type - (a dash) as the link text to show no link.","value":{"text":"-","url":"/case-studies"}}]},{"key":"format","title":"How we publish","help":"A written band: nothing in it is read from a list.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"The format"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Anonymised at the partner's request. Verified outcomes only."},{"key":"paragraph","kind":"para","label":"Paragraph","help":"","value":"As partner projects launch, their case studies appear here in a fixed shape: the kind of agency and where it is, the brief as it arrived, the stack, what shipped, and the outcome we can prove — a Lighthouse score before and after, a checkout error rate, a migration with no lost URLs.","rows":4},{"key":"closing","kind":"para","label":"Closing line","help":"Set in darker type under the paragraph.","value":"Never a business metric we cannot see, never a client name without the agency's written permission, and never a logo we have not earned.","rows":3}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]},{"key":"detail_top","title":"Every case study page — top of the page","help":"The same words on every case study page. The title, the summary and the lists come from each case study under Case studies. In these fields {title}, {category}, {client}, {region}, {role} and {stack} come from the case study.","fields":[{"key":"seo_title","kind":"text","label":"Page title in Google","help":"\"· SoftVolt AI\" is added after it.","value":"{title} — case study"},{"key":"fact_client","kind":"text","label":"Fact card — client label","help":"","value":"Client"},{"key":"fact_region","kind":"text","label":"Fact card — region label","help":"","value":"Region"},{"key":"fact_stack","kind":"text","label":"Fact card — stack label","help":"","value":"Stack"},{"key":"live_button","kind":"text","label":"Button to the live site","help":"Shown only when the case study has a live URL.","value":"Open the live site ↗"},{"key":"private_note","kind":"para","label":"Note when the client is not named","help":"Shown in the banner of a case study with no live URL.","value":"The client asked not to be named, so this case study has no screenshot, no address and no link to the site.","rows":3}]},{"key":"detail_sections","title":"Every case study page — sections below","help":"The bands under the banner, the same on every case study page. The overview, the challenges, the completion and the client's review themselves are written on each case study, in its Story box.","fields":[{"key":"overview_eyebrow","kind":"text","label":"Overview — small line","help":"","value":"Project overview"},{"key":"overview_heading","kind":"text","label":"Overview — heading","help":"","value":"How the project was done."},{"key":"label_client","kind":"text","label":"Overview — client label","help":"","value":"Client"},{"key":"label_market","kind":"text","label":"Overview — market label","help":"","value":"Market"},{"key":"label_role","kind":"text","label":"Overview — role label","help":"","value":"Our role"},{"key":"label_stack","kind":"text","label":"Overview — stack label","help":"","value":"Built with"},{"key":"challenges_eyebrow","kind":"text","label":"Challenges — small line","help":"","value":"Challenges and solutions"},{"key":"challenges_heading","kind":"text","label":"Challenges — heading","help":"","value":"What made it complex, and how we solved it."},{"key":"label_problem","kind":"text","label":"Challenges — label over each challenge","help":"","value":"The challenge"},{"key":"label_solution","kind":"text","label":"Challenges — label over each solution","help":"","value":"How we solved it"},{"key":"outcome_eyebrow","kind":"text","label":"Completion — small line","help":"","value":"Completion"},{"key":"outcome_heading","kind":"text","label":"Completion — heading","help":"","value":"How the project was completed."},{"key":"shipped_label","kind":"text","label":"Completion — small heading over the list of what shipped","help":"","value":"What shipped"},{"key":"delivered_note","kind":"para","label":"Completion — note under the list","help":"","value":"No traffic, revenue or ranking figures are published here. We only publish numbers we can show you — a Lighthouse run, a Search Console export, an error rate — and for this project we do not hold them.","rows":3},{"key":"review_eyebrow","kind":"text","label":"Client review — small line","help":"","value":"Client review"},{"key":"review_heading","kind":"text","label":"Client review — heading","help":"","value":"In the client's own words."},{"key":"related_eyebrow","kind":"text","label":"Related — small line","help":"","value":"More work"},{"key":"related_heading","kind":"text","label":"Related — heading","help":"","value":"Related builds."}]},{"key":"detail_cta","title":"Every case study page — closing call to action","help":"The dark band at the bottom of every one of these pages. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Send the brief —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"get a fixed price within two business days."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"rates","id":"rates","title":"Pricing","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"White label web development, SEO and AI pricing"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"White-label pricing for agencies in USD: fixed-price websites and WooCommerce stores, monthly care and SEO plans, AI chat and voice agents, and an AI-ready website bundle.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Pricing"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"White label web development, SEO and AI pricing."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Fixed prices for the build, monthly plans for what comes after it, and AI agents your clients are already asking about. These are your costs: add your margin and quote your client the same day.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is how many monthly plans there are and how fast a scope comes back.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How pricing works"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Build once, then grow every month."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"Clients no longer buy a website on its own. They want it found in Google and AI search, and they want it to answer leads at night.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"So the pricing follows the client's journey. A website or store is a one-off fixed price. After launch, a monthly plan keeps it updated, ranks it in Google and in AI answers (AEO and GEO), and adds an AI chat and voice agent that books calls and captures leads. Every price here is what you pay us; what you charge your client is yours to set."},{"text":"Anything that does not fit a package (a large migration, a custom app, a rescue) gets its own written scope with a fixed price, sent {scope_time} of the brief. No plan is needed to send that first brief."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"Fixed prices, in USD","text":"Builds are priced per scope before work starts."},{"title":"No lock-in","text":"Monthly plans run month to month, per client site."},{"title":"Your margin is yours","text":"White-label: your brand, your invoice, your price."},{"title":"Nothing hidden","text":"Hosting, licences and AI usage passed through at cost."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page). {scope_time} in a paragraph becomes the scope turnaround from Process steps.","value":[{"text":"AI-ready bundle","url":"#bundle"},{"text":"Websites","url":"#builds"},{"text":"Monthly plans","url":"#monthly"},{"text":"AI automation","url":"#ai"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"bundle","title":"AI-ready website bundle","help":"The featured package at the top of the Pricing page.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the name","help":"","value":"Best value for new clients"},{"key":"name","kind":"text","label":"Bundle name","help":"","value":"AI-ready website bundle"},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Everything a small business client needs in one price you can resell: a designed and built website, three months of SEO and AI search work, and an AI agent that answers and books leads from day one.","rows":3},{"key":"price","kind":"text","label":"Price","help":"","value":"$1,249"},{"key":"compare","kind":"text","label":"Small text beside the price","help":"","value":"one-time · about $1,390 bought separately"},{"key":"includes","kind":"para","label":"What is included, one per line","help":"","value":"Business website, designed and built (up to 8 templates)\n3 months of the Grow plan: care, SEO and AEO/GEO\nAI chat and voice agent set up, trained on the client's business\nLead alerts to email, WhatsApp or the client's CRM\nMonthly reports with your agency's logo","rows":3},{"key":"button","kind":"link","label":"Button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"button_2","kind":"link","label":"Second button","help":"","value":{"text":"Book a 20-min scoping call","url":"https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW"}}]},{"key":"builds","title":"Websites and stores","help":"Prices shown to agencies. Change a figure here and the Pricing page (and the home page plans) follow.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Websites and stores"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Fixed-price builds."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"One-off prices for a build from an approved design or a full design and build. Every build includes responsive layouts, Core Web Vitals, SEO basics, a QA checklist and a clean handover.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"","url":""}},{"key":"button","kind":"link","label":"Button on every card","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"price_note","kind":"text","label":"Under every price","help":"","value":"One-time · fixed price per scope"},{"key":"no_price","kind":"text","label":"Instead of a price, when a card has none","help":"","value":"Let's talk"},{"key":"no_price_note","kind":"text","label":"Under \"Let's talk\"","help":"","value":"Scoped and quoted in writing"},{"key":"note","kind":"para","label":"Note under the cards","help":"","value":"Extra unique template: $49. Content entry, animation and extra integrations are priced on their own line in the scope.","rows":2},{"key":"packages","kind":"items","label":"Packages","help":"One card per package. Leave the name empty to hide a card.","value":[{"name":"Landing page","best_for":"One campaign page from your design, built to convert and load fast.","price":"$99","includes":"One template, responsive\nForm and tracking set up\nSpeed and SEO basics","period":"","badge":""},{"name":"Website build","best_for":"A WordPress site built from your approved Figma or XD design.","price":"$199","includes":"Up to 5 unique templates\nGutenberg, ACF or Elementor\nEditable by your client","period":"","badge":""},{"name":"Business website","best_for":"Design and build together, when your client has no design yet.","price":"$299","badge":"Popular","includes":"Design and build, up to 8 templates\nCopy placement and SEO setup\nForms, analytics and consent","period":""},{"name":"Redesign and migration","best_for":"A new site that keeps the old one's rankings.","price":"$249","includes":"Every old URL mapped and redirected\nTitles, meta and schema carried over\nLaunch checks in Search Console","period":"","badge":""},{"name":"WooCommerce store","best_for":"A store built from your approved design.","price":"$399","includes":"Products, payments and shipping\nOrder emails in the client's brand\nCheckout tested end to end","period":"","badge":""},{"name":"Headless WordPress + Next.js","best_for":"WordPress editing with a Next.js front end that loads fast and scores well.","price":"$499+","includes":"Next.js front end on Vercel or Cloudflare\nPreview and publish from WordPress\nOur own NexWordX builder available","period":"","badge":""}],"item":"Package","slots":8,"sub":[{"key":"name","label":"Name","kind":"text"},{"key":"best_for","label":"Who it is for","kind":"text"},{"key":"price","label":"Price (with the $ sign; leave empty for \"Let's talk\")","kind":"text"},{"key":"period","label":"After the price, e.g. /month or one-time","kind":"text"},{"key":"badge","label":"Badge (optional, e.g. Recommended)","kind":"text"},{"key":"includes","label":"What is included, one per line","kind":"para"}]}]},{"key":"monthly","title":"Monthly plans","help":"Prices shown to agencies. Change a figure here and the Pricing page (and the home page plans) follow.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"After launch"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Monthly plans per client site."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Turn every launch into monthly income. Care keeps the site safe, Grow gets it found in Google and in AI answers, and Grow + AI adds an agent that answers leads around the clock.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"","url":""}},{"key":"button","kind":"link","label":"Button on every card","help":"","value":{"text":"Start with one site","url":"/contact"}},{"key":"price_note","kind":"text","label":"Under every price","help":"","value":"Per client site · billed monthly · cancel any time"},{"key":"no_price","kind":"text","label":"Instead of a price, when a card has none","help":"","value":"Let's talk"},{"key":"no_price_note","kind":"text","label":"Under \"Let's talk\"","help":"","value":"Scoped and quoted in writing"},{"key":"note","kind":"para","label":"Note under the cards","help":"","value":"Prices are per site. Ten sites or more on the same plan get 10% off.","rows":2},{"key":"packages","kind":"items","label":"Packages","help":"One card per package. Leave the name empty to hide a card.","value":[{"name":"Care","best_for":"Keep a finished site updated, backed up and secure.","price":"$139","period":"/month","includes":"Updates tested on staging first\nDaily off-site backups\nSecurity and uptime monitoring\nSmall edits each month\nBranded monthly report","badge":""},{"name":"Grow","best_for":"Care plus SEO that gets the site found in Google and in AI search.","price":"$199","period":"/month","badge":"Recommended","includes":"Everything in Care\nTechnical and on-page SEO\nAEO and GEO: content shaped for AI answers\nGoogle Business Profile and local SEO\nRankings and AI visibility report"},{"name":"Grow + AI","best_for":"Grow plus an AI agent that answers, qualifies and books leads.","price":"$299","period":"/month","includes":"Everything in Grow\nAI chat and voice agent on the site\nBookings into Google Calendar or Calendly\n2 n8n lead automations included\nAgent tuned every month from real chats","badge":""}],"item":"Package","slots":6,"sub":[{"key":"name","label":"Name","kind":"text"},{"key":"best_for","label":"Who it is for","kind":"text"},{"key":"price","label":"Price (with the $ sign; leave empty for \"Let's talk\")","kind":"text"},{"key":"period","label":"After the price, e.g. /month or one-time","kind":"text"},{"key":"badge","label":"Badge (optional, e.g. Recommended)","kind":"text"},{"key":"includes","label":"What is included, one per line","kind":"para"}]}]},{"key":"ai","title":"AI automation","help":"Prices shown to agencies. Change a figure here and the Pricing page (and the home page plans) follow.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"AI automation"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"AI agents and automation, on their own."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"For clients who already have a site. We set up our own SoftVoltAI Voice Agent under your brand, train it on the client's business, and connect the leads to the tools they already use.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"","url":""}},{"key":"button","kind":"link","label":"Button on every card","help":"","value":{"text":"Ask about AI","url":"/contact"}},{"key":"price_note","kind":"text","label":"Under every price","help":"","value":"Plus AI usage at cost"},{"key":"no_price","kind":"text","label":"Instead of a price, when a card has none","help":"","value":"Let's talk"},{"key":"no_price_note","kind":"text","label":"Under \"Let's talk\"","help":"","value":"Scoped and quoted in writing"},{"key":"note","kind":"para","label":"Note under the cards","help":"","value":"Prefer to run it yourself? The SoftVoltAI Voice Agent plugin is free on WordPress.org, and Pro licences start at $10 a month.","rows":2},{"key":"packages","kind":"items","label":"Packages","help":"One card per package. Leave the name empty to hide a card.","value":[{"name":"AI chat and voice agent","best_for":"An agent that talks to visitors by voice or text, answers from the client's facts and books calls.","price":"$149","period":"/month + $490 setup","badge":"New","includes":"Trained on the client's services and prices\nVoice and text, in the client's brand\nBookings, hand-off to a person, lead inbox\nWhatsApp, Messenger and Telegram\nMonthly tuning from real conversations"},{"name":"Workflow automation (n8n)","best_for":"Connect forms, CRM, email and ads so leads are followed up without anyone copying data.","price":"$299","period":"per workflow","includes":"Mapped and agreed before it is built\nLead routing, follow-ups, reports\nError alerts and retries\nHanded over with documentation","badge":""}],"item":"Package","slots":6,"sub":[{"key":"name","label":"Name","kind":"text"},{"key":"best_for","label":"Who it is for","kind":"text"},{"key":"price","label":"Price (with the $ sign; leave empty for \"Let's talk\")","kind":"text"},{"key":"period","label":"After the price, e.g. /month or one-time","kind":"text"},{"key":"badge","label":"Badge (optional, e.g. Recommended)","kind":"text"},{"key":"includes","label":"What is included, one per line","kind":"para"}]}]},{"key":"plans","title":"Dedicated team","help":"Monthly capacity plans for agencies with a steady stream of work. The plans themselves (names, prices, what is included) are edited under Plans in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Dedicated team"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Steady work? Reserve a team by the month."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"For agencies sending several projects every month. Instead of pricing each build, reserve capacity: a named producer, a shared channel and a set number of projects running at once.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"","url":""}},{"key":"button","kind":"link","label":"Button on every plan","help":"","value":{"text":"Book a 20-min scoping call","url":"https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW"}},{"key":"price_note","kind":"text","label":"Under a price","help":"","value":"Billed monthly · no long-term contract"},{"key":"no_price","kind":"text","label":"Instead of a price, when a plan has none","help":"","value":"Let's talk"},{"key":"no_price_note","kind":"text","label":"Under \"Let's talk\"","help":"","value":"Scoped and quoted around your volume"},{"key":"note","kind":"para","label":"Note under the plans","help":"","value":"Move up or down a plan as your workload changes. Builds inside a plan are not charged again.","rows":3}]},{"key":"guide","title":"What sets the price","help":"Long-form answers, one heading per question. Search engines and AI answers quote these blocks directly.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What sets the price"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"What changes the cost of a white-label build."},{"key":"lede","kind":"para","label":"Line under the heading","help":"","value":"The same questions decide the price of every project. Knowing them helps you quote your client before you send us the brief.","rows":2},{"key":"blocks","kind":"items","label":"Blocks","help":"Each block is a heading and its paragraphs. Leave a blank line between paragraphs. Write [link text](/page) for a link.","value":[{"title":"Templates matter more than pages","text":"A site with 40 pages built from six templates costs far less than a site with 12 pages that are all different. We price the number of unique layouts, the blocks inside them and how much of the content we enter for you.\n\nIf you are scoping a project yourself, count the templates first: home, a service page, a listing page, a single post, a contact page. Most brochure sites land between five and eight."},{"title":"Integrations and custom functionality","text":"Forms, a CRM, booking, membership, payments, multilingual content and anything that talks to another system add the most uncertainty. Each one is listed in the scope with what it will do, so there is no argument later about what was included.\n\nA plugin that already does the job is usually cheaper than custom code. Where it is not, we say why and price the custom work on its own line."},{"title":"WooCommerce and stores","text":"A store is priced on product types, variations, payment and shipping rules, and any subscriptions or bookings. A catalogue of 20 simple products and a catalogue of 2,000 products with variations and imports are different projects, and the scope says which one you are buying."},{"title":"Content, migration and SEO carry-over","text":"Moving an existing site means redirects, metadata, images and the content itself. We map every old URL to a new one so the client keeps their rankings, and we price the migration from the number of URLs and how clean the source is."},{"title":"Speed, accessibility and QA are included","text":"Core Web Vitals, basic accessibility, responsive checks and a written QA list are part of every build, not an add-on. A project is not finished until it passes them on a phone."},{"title":"What is never in our price","text":"Hosting, premium plugin licences, fonts, stock images and paid APIs are your client's costs. We list each one by name in the scope and pass them through at cost, or your client buys them directly. You never find a mark-up hidden inside a line item."},{"title":"How to set your own margin","text":"Because the price is fixed before work starts, you can quote your client with the margin you want and keep it. Most agencies quote their own day rate or package price and treat our scope as their cost of delivery. What you charge your client stays between you and them."},{"title":"How to get a price for your project","text":"Send the brief with whatever you have: a sitemap, a Figma file, a competitor link or a few lines of text. You get a written scope and a fixed price back {scope_time}. If you want to talk it through first, [book a 20-minute scoping call](https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW)."}],"item":"Block","slots":10,"sub":[{"key":"title","label":"Heading","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"faq","title":"Questions","help":"The questions themselves are edited under FAQs in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Pricing FAQ"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Questions agencies ask about white-label pricing."},{"key":"card_title","kind":"text","label":"Side card — title","help":"","value":"Still unanswered?"},{"key":"card_text","kind":"para","label":"Side card — text","help":"{email} becomes the contact email from Headless settings.","value":"A 20-minute scoping call costs nothing and usually answers it. Or email [{email}](mailto:{email}).","rows":3},{"key":"card_button","kind":"link","label":"Side card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"card_link","kind":"link","label":"Side card — text link","help":"","value":{"text":"Book a call","url":"https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW"}}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"how-we-work","id":"how_we_work","title":"How we work","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"How white label web development works: our process"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"How a white-label project runs from brief to handover: a written scope and fixed price, staging under your brand, QA, daily updates and a clean handover.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"How we work"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"How white-label web development works, step by step."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Five stages, and each one leaves a document you can forward to your client. You always know where the work is without chasing anyone.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right, on large screens.","value":[{"label":"Scope and price","value":"In writing, before work"},{"label":"Updates","value":"Daily, in your hours"},{"label":"At handover","value":"Our access removed"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"The short version"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"You sell and manage the client. We build behind your brand."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"Brief, scope, build, QA, handover: the same five stages on every project, from a landing page to a WooCommerce store.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Outsourcing goes wrong in the gaps: a vague brief, a price that grows, a build nobody checked, a handover with missing logins. Our process closes each gap with something written down, so problems show up in a document before they show up in front of your client."},{"text":"You stay the only name your client knows. Staging sites run on your domain or a neutral one, emails go to you, and nothing in the code or the admin mentions SoftVolt AI."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"Written scope","text":"Templates, integrations, timeline and price agreed before work starts."},{"title":"One producer","text":"A named person runs your project from brief to handover."},{"title":"Checked before you see it","text":"Every build passes a published QA list first."},{"title":"Clean handover","text":"Logins, files and a handover note; our access removed."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"The five steps","url":"#how-it-works"},{"text":"Working day by day","url":"#detail"},{"text":"Time zones","url":"#hours"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"process","title":"How it works","help":"The steps themselves are edited under Process steps in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How it works"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Five steps. Each one leaves a document you can forward to your client."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"No black box. Every stage produces something written — a scope, a staging link, a checklist, a handover — so you always know where the work is without asking.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"What happens after the first brief","url":"/partner-programme"}},{"key":"artefacts","kind":"items","label":"Document cards","help":"The card that slides in beside each step, in the same order as the steps. What is written inside each card is part of the illustration.","value":[{"title":"Brief received","meta":"your-agency · 17:04 London"},{"title":"Scope & quote","meta":"v1 · within 2 business days"},{"title":"Production","meta":"staging.your-agency.co.uk"},{"title":"QA checklist","meta":"42 checks · published"},{"title":"Handover","meta":"your-agency · launch day"}],"item":"Card","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"meta","label":"Line on the right","kind":"text"}]}]},{"key":"detail","title":"Working day by day","help":"Long-form answers, one heading per question. Search engines and AI answers quote these blocks directly.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"In detail"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"What each stage looks like from your side."},{"key":"lede","kind":"para","label":"Line under the heading","help":"","value":"What you send, what you get back, and when.","rows":2},{"key":"blocks","kind":"items","label":"Blocks","help":"Each block is a heading and its paragraphs. Leave a blank line between paragraphs. Write [link text](/page) for a link.","value":[{"title":"1. The brief: send what you have","text":"A brief can be a Figma file, a sitemap, a competitor link or a few lines in an email. We sign a mutual NDA first if you want one, so you can share the client's name and details without worrying about it.\n\nIf something important is missing, the producer asks before quoting rather than guessing and adding it to the bill later."},{"title":"2. The scope: a fixed price in writing","text":"You get a written scope with every template, integration and content task listed, the timeline with QA and handover dates, the revision rounds and the fixed price. Anything not in the scope is not in the price, and anything we would need to add is quoted before it is built.\n\nYou use the scope to quote your client with whatever margin you choose. See [how pricing works](/pricing)."},{"title":"3. Production: staging under your brand","text":"The build happens on a private staging site that is password-protected and hidden from search engines. You get the link as soon as there is something to look at, and a short written update every working day: what was done, what is next, and anything we need from you.\n\nYou review in your own time. Feedback goes in one place, and every change is tracked against the scope."},{"title":"4. QA: checked before you see it","text":"Before a build reaches you for final review it passes our QA checklist: responsive layouts on real phone sizes, forms and emails, speed and Core Web Vitals, basic accessibility, broken links, redirects and SEO metadata. You get the checklist with the results, so you can show your client the work was tested."},{"title":"5. Handover: your client owns everything","text":"Launch day comes with a handover note: admin logins, hosting and DNS details, plugin licences, where the files are and how to edit the site. Our access is then removed and the removal confirmed in writing. Staging stays up for 14 days and is then deleted unless you ask otherwise."},{"title":"After launch: support and changes","text":"Defects in our work found after launch are fixed at our cost. For updates, backups, security and small changes every month, a [maintenance plan](/services/website-maintenance) keeps the site looked after under your brand."},{"title":"How we communicate","text":"Through the channel your team already uses: email, Slack or a shared project board. One named producer answers, in UK and US hours, so you never explain a project twice. Calls are available whenever written updates are not enough."}],"item":"Block","slots":9,"sub":[{"key":"title","label":"Heading","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"hours","title":"Working hours","help":"The cities in the table are edited under Clocks in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Follow the sun"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Brief us at 5pm London. Review it at 9am."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Dhaka is UTC+6 with no daylight saving, and we cover 09:00–23:00 local. Here is what that overlap looks like against your working day — including where it is thin.","rows":3},{"key":"city_label","kind":"text","label":"Table — first column","help":"","value":"City · local time"},{"key":"overlap_label","kind":"text","label":"Table — last column","help":"","value":"Overlap"},{"key":"footnote","kind":"para","label":"Note under the table","help":"","value":"Volt = your 09:00–18:00 that falls inside our coverage. Computed from your browser's clock, daylight saving included.","rows":2}]},{"key":"protection","title":"Agency protection","help":"The clauses themselves are edited under Protection clauses in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Agency protection"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Your client stays yours. In writing."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label sites mention an NDA once. These are the terms we work under on every project — the full text goes into your contract.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"Not shown on the Security page, which is where it points.","value":{"text":"How credentials and client data are handled","url":"/security"}},{"key":"artefact","kind":"text","label":"Label on the document card","help":"The card is an illustration of the signed agreement; only this line is written.","value":"Agency protection agreement · schedule A"}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"See the process on a real project."},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"Send the first brief."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"You get a written scope and a fixed price back within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"why-softvoltai","id":"why_softvoltai","title":"Why SoftVolt AI","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"White label vs freelancer vs in-house developer"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Hire a developer, use freelancers or partner with a white-label team? An honest comparison of cost, risk and capacity for agencies, and when each fits.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Why SoftVolt AI"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"White label vs freelancer vs in-house developer."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Every agency reaches the same decision once client work stops arriving on a steady schedule. Here is how the three options compare, including when we are not the right answer.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right, on large screens.","value":[{"label":"Hiring and onboarding","value":"None"},{"label":"Price","value":"Fixed, per scope"},{"label":"Capacity","value":"Up and down monthly"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"The decision"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Build the team, rent the hours, or partner?"},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"The right answer depends on how steady your pipeline is and how much delivery risk you can carry.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"An in-house developer gives you control but costs the same in a quiet month as in a busy one. A freelancer is flexible but often a single point of failure. A white-label partner gives you a team behind your brand without the salary, at the price of trusting someone else's process."},{"text":"This page lays out the trade-offs honestly so you can make the call for your agency, and shows where SoftVolt AI fits."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[],"item":"Point","slots":3,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"The comparison","url":"#comparison"},{"text":"When each one makes sense","url":"#guide"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"comparison","title":"Comparison table","help":"The rows of the table are edited under Comparison in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"The comparison"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"In-house hire vs. freelancer vs."},{"key":"heading_accent","kind":"text","label":"Words after the heading, in green","help":"","value":"a white-label partner."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"The things that decide your margin and your client's experience, side by side.","rows":3},{"key":"col_dimension","kind":"text","label":"Table — first column","help":"","value":"Dimension"},{"key":"col_in_house","kind":"text","label":"Table — second column","help":"","value":"In-house hire"},{"key":"col_freelancer","kind":"text","label":"Table — third column","help":"","value":"Freelancer"},{"key":"footnote","kind":"para","label":"Note under the table","help":"The source's name and link are added after this, from Headless settings → Comparison table.","value":"* Median annual pay for web developers in the US, May 2025, excluding benefits, taxes and equipment. Source:","rows":2},{"key":"closing","kind":"para","label":"Closing card — text","help":"","value":"Start with one brief and judge the delivery, not the pitch.","rows":3},{"key":"closing_button","kind":"link","label":"Closing card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"closing_link","kind":"link","label":"Closing card — second button","help":"","value":{"text":"See how it runs","url":"/how-we-work"}}]},{"key":"guide","title":"When each one makes sense","help":"Long-form answers, one heading per question. Search engines and AI answers quote these blocks directly.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"When each one makes sense"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"An honest guide to the three options."},{"key":"lede","kind":"para","label":"Line under the heading","help":"","value":"","rows":2},{"key":"blocks","kind":"items","label":"Blocks","help":"Each block is a heading and its paragraphs. Leave a blank line between paragraphs. Write [link text](/page) for a link.","value":[{"title":"When to hire an in-house developer","text":"Hire when you have enough steady development work to keep one person busy every week of the year, and someone senior enough to review their work. A good in-house developer knows your clients and your standards better than anyone outside the agency.\n\nThe cost is not only the salary. Recruitment, onboarding, equipment, software, holidays, sick days and management time all come on top, and the cost stays the same in a quiet month. One developer also covers one skill set: the WordPress specialist is rarely the person you want on a Next.js build or a technical SEO audit."},{"title":"When a freelancer is the right choice","text":"A trusted freelancer is ideal for small, well-defined jobs and for overflow when you already know their work. They are flexible and usually affordable.\n\nThe risks show up as you grow. A freelancer is one person: when they are ill, on holiday or busy with another client, your deadline moves. There is rarely a second pair of eyes on the code, a written QA process, or anyone to take over if they disappear mid-project."},{"title":"When a white-label partner fits best","text":"A white-label partner suits agencies whose development work comes in waves, who sell more than one kind of build, or who want to add web development or SEO to their services without hiring. You get a team with a process, cover for holidays and illness, and a fixed price you can mark up.\n\nThe trade-off is trust: you are putting your reputation in someone else's hands. That is why the NDA, the written scope, the QA checklist and the handover rules matter more than the hourly rate. Ask any partner to show you theirs before the first project."},{"title":"What white-label really costs","text":"Compare the full cost of delivery, not the day rate. With a hire you pay for every hour, busy or not. With freelancers you often pay in management time and rework. With a fixed-price white-label scope you pay for the outcome, and the price does not move unless the scope does.\n\nOur plans and how a project is priced are on the [pricing page](/pricing)."},{"title":"Is white-label safe for your client relationship?","text":"It should be invisible. Your brand on staging, documents and reports; no contact with your client; no credit in the code or the footer; and your client's data handled under an NDA and a data processing agreement. Read exactly how we do it on the [security page](/security) and see the clauses in our agency protection terms."},{"title":"When SoftVolt AI is not the right fit","text":"If you need someone in your office every day, or your work is one long product that needs a permanent team member, hire. If you only need a few hours of small fixes a year, a freelancer you trust is simpler. We fit best when you have regular client builds, SEO or automation work and want them delivered to a written standard under your brand."},{"title":"Why agencies choose SoftVolt AI","text":"A senior team that builds WordPress, WooCommerce, headless Next.js and Laravel sites, runs technical SEO and builds AI automation. We also ship our own WordPress plugins, reviewed and listed on WordPress.org, so the code we put on your clients' sites is code we maintain in public. Every project gets a named producer, a fixed price and UK and US hours. See the [case studies](/case-studies) or [how we work](/how-we-work)."}],"item":"Block","slots":9,"sub":[{"key":"title","label":"Heading","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"faq","id":"faq","title":"FAQ","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"White label web development FAQ for agencies"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Answers to the questions agencies ask before they outsource: confidentiality, pricing, process, hours, ownership, WordPress, SEO and what happens after launch.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"FAQ"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"White label web development FAQ for agencies."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"The questions agencies ask before they send the first brief, answered in plain words. If yours is not here, ask it in the brief or on a call.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right, on large screens.","value":[{"label":"Before the brief","value":"Mutual NDA"},{"label":"Price","value":"Fixed, in writing"},{"label":"Your client sees","value":"Only your brand"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"On this page"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Everything agencies check before they outsource."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"Confidentiality, money, process and ownership: the four things that decide whether a white-label partner is safe to use.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Handing client work to another team is a trust decision first and a production decision second. These answers cover what happens to your client's details, how the price is set, how the work moves from brief to launch, and who owns the result."},{"text":"For the full detail, see [how we work](/how-we-work), [pricing](/pricing) and [security and confidentiality](/security)."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[],"item":"Point","slots":3,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"faq","title":"Questions","help":"The questions themselves are edited under FAQs in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Questions"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Questions agencies ask before the first project."},{"key":"card_title","kind":"text","label":"Side card — title","help":"","value":"Still unanswered?"},{"key":"card_text","kind":"para","label":"Side card — text","help":"{email} becomes the contact email from Headless settings.","value":"A 20-minute scoping call costs nothing and usually answers it. Or email [{email}](mailto:{email}).","rows":3},{"key":"card_button","kind":"link","label":"Side card — button","help":"","value":{"text":"Send us a brief","url":"/contact"}},{"key":"card_link","kind":"link","label":"Side card — text link","help":"","value":{"text":"Book a call","url":"https://calendar.google.com/calendar/appointments/schedules/AcZssZ2r-PIY1f41ZMjP61D5r0kPa-HXzW4GvSDbYoYfCbqIVa1MmOg2gp4_-L4M9P9SVG2VY0rlcITW"}}]},{"key":"more","title":"More questions","help":"Extra questions for this page only. The general and pricing questions are edited under FAQs.","fields":[{"key":"list","kind":"items","label":"Questions only this page shows","help":"Shown after the questions from FAQs, and included in the FAQ data search engines read.","value":[{"q":"What is white-label web development?","a":"It is web design and development that another company builds for you, delivered under your agency's name. You sell the project, own the client relationship and invoice the client. We build, test and hand over, and our name never appears on the site, in the code or in any email your client sees."},{"q":"Who owns the code and the website after launch?","a":"Your client, through you. Once the project is paid, all code, design files and content are handed over with full admin access, and our access is removed and confirmed in writing."},{"q":"How long does a typical WordPress website take?","a":"A brochure site of five to eight templates usually takes two to four weeks from an approved scope. Stores, migrations and custom functionality take longer. The scope gives you the timeline in writing, with QA and handover dates."},{"q":"How many revisions are included?","a":"Each scope states the revision rounds per template, written in before work starts. Changes outside the scope are quoted before they are built, so nothing is added to the bill without your approval."},{"q":"Can you work from our Figma or Adobe XD designs?","a":"Yes. Most builds start from the agency's own design files. We match spacing, type and breakpoints, and flag anything in the design that will hurt speed or accessibility before we build it."},{"q":"Do you build with Elementor, Gutenberg or custom themes?","a":"All three. We recommend the one that suits the client: Gutenberg or ACF for clients who edit often and care about speed, Elementor when the agency's team already works in it, and headless WordPress with Next.js when performance matters most."},{"q":"Do you offer white-label SEO as well as development?","a":"Yes: technical SEO, on-page work, local SEO and monthly reports with your branding. See [white-label SEO services](/services/white-label-seo-services)."},{"q":"Is our client's data safe with an offshore team?","a":"We sign a mutual NDA before any client details are shared, keep credentials in a shared vault you can revoke, use the lowest access the work needs, and work under Standard Contractual Clauses and a data processing agreement for UK and EU data. The details are on the [security page](/security)."},{"q":"What happens if something breaks after launch?","a":"Defects in our work found after launch are fixed at our cost. For ongoing updates, backups and monitoring, a [maintenance plan](/services/website-maintenance) keeps the site looked after every month."}],"item":"Question","slots":20,"sub":[{"key":"q","label":"Question","kind":"text"},{"key":"a","label":"Answer","kind":"para"}]}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"security","id":"security","title":"Security & confidentiality","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Security & client confidentiality"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"How agency and client data is handled: mutual NDA, shared-vault credentials, least-privilege access, and access revoked and confirmed at handover.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Security & confidentiality"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Your client's data, treated like it is yours. Because it is."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Agencies hand us logins, client names and campaign data. This page says exactly what happens to them — and what goes into the contract so you do not have to take our word for it.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right, on large screens.","value":[{"label":"Before the brief","value":"Mutual NDA"},{"label":"Credentials","value":"In a shared vault only"},{"label":"At handover","value":"Access revoked and confirmed"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What this page is"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"The rules we work to, written down."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"Everything below is either already in the contract or can be, before a single credential changes hands.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Handing production to another company means handing over logins, client names, analytics and sometimes payment data. That is a real risk, and “trust us” is not an answer to it. So this page lists what actually happens: where credentials live, who can see them, what we keep after a project ends, and what we sign before it begins."},{"text":"None of it is aspirational. If a practice is on this page, it is how the work runs today — and the clauses that back it are in the agency protection terms you sign once, not buried in a policy nobody reads."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"Mutual NDA first","text":"Signed before client names or systems are discussed."},{"title":"Vault, never email","text":"Credentials live in a shared vault with access we can revoke."},{"title":"Least access","text":"The role we need, on the systems we need, for as long as the work runs."},{"title":"Clean exit","text":"Access revoked and confirmed in writing at handover."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"Our practices","url":"#practices"},{"text":"Contract terms","url":"#protection"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"practices","title":"Practices","help":"A written band: the practices are the rows below, not a list from the menu.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Practices"},{"key":"heading","kind":"text","label":"Heading","help":"{Count} becomes the number of practices below, as a word.","value":"{Count} things that are true on every project."},{"key":"list","kind":"items","label":"The practices","help":"Each one is a public commitment about client data — only what is true on every project.","value":[{"title":"Mutual NDA before the brief","text":"Our template or yours, signed before a client's name is shared. Available on request from the contact form."},{"title":"Credentials in a shared vault only","text":"1Password or Bitwarden shared vaults. Never in email, chat or documents. You can rotate or revoke at any time."},{"title":"Least-privilege access","text":"A scoped WordPress role, Shopify staff permissions or GA4 property access rather than owner logins. Admin only when the work needs it, and only for as long as it needs it."},{"title":"Revoked and confirmed at handover","text":"Our access is removed when the work is delivered, and we confirm the removal in writing with the handover document."},{"title":"Encrypted devices, 2FA everywhere","text":"Every workstation is disk-encrypted; every account we hold has two-factor authentication turned on."},{"title":"Lawful transfers for EU and UK data","text":"Bangladesh is not on the EU adequacy list. We work under Standard Contractual Clauses, the UK IDTA or Addendum, and an Article 28 data processing agreement."},{"title":"Named sub-processors","text":"Hosting, email and tooling providers that could touch client data are listed in the DPA. No surprises."},{"title":"Staging that stays private","text":"Staging sites are password-protected, set to noindex, and removed within 14 days of launch unless you ask otherwise."}],"item":"Practice","slots":10,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"protection","title":"Agency protection","help":"The clauses themselves are edited under Protection clauses in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Agency protection"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Your client stays yours. In writing."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Most white-label sites mention an NDA once. These are the terms we work under on every project — the full text goes into your contract.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"Not shown on the Security page, which is where it points.","value":{"text":"How credentials and client data are handled","url":"/security"}},{"key":"artefact","kind":"text","label":"Label on the document card","help":"The card is an illustration of the signed agreement; only this line is written.","value":"Agency protection agreement · schedule A"}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Want the NDA before you say anything else? Ask for it in the brief."},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":""},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"It arrives before any client detail is discussed.","rows":3}]}]},
{"slug":"partner-programme","id":"partner_programme","title":"Partner programme","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Partner programme — become an agency partner"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Partner with SoftVolt AI: one fixed-price project first, then a retainer if the briefs keep coming. NDA and protection terms signed once.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Become a partner"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Partnership starts with one project, not a pitch deck."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"We do not ask agencies to commit before they have seen the work. The first brief is a fixed-price project; everything after it gets easier.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the cards show the first three steps from \"How it starts\".","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]},{"key":"button","kind":"link","label":"Button","help":"","value":{"text":"Send the first brief","url":"/contact"}},{"key":"button_secondary","kind":"link","label":"Second button","help":"","value":{"text":"See how pricing works","url":"/pricing"}}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What a partnership is"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"A supplier you can put in front of nobody."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"No exclusivity, no minimum spend, no logo on your work — the partnership is simply that the next brief is easier than the last.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Most white-label arrangements start with a contract nobody has earned yet. Ours starts with a project. You send one brief, we scope it in writing, build it under your brand and hand it over with the documents your client can read. If that goes well, the second brief skips the introductions — we already know your stack, your conventions and how you like a handover written."},{"text":"Partners get the same production team, the same fixed prices and the same hours as anyone else. What changes is the paperwork: one NDA and one master agreement cover everything that follows, so each new project is a scope and a start date rather than a negotiation."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"One agreement","text":"Signed once, covering every project that follows it."},{"title":"Your brand only","text":"We are never named to your client, in writing or in a call."},{"title":"No exclusivity","text":"Keep your other suppliers. We are not asking for the lot."},{"title":"Leave any time","text":"Plans are monthly; projects end when the handover is signed."}],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"How it starts","url":"#steps"},{"text":"Ways to work","url":"#models"},{"text":"The terms","url":"#terms"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"steps","title":"How it starts","help":"A written band: the steps are the rows below, not a list from the menu.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How it starts"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"From first brief to standing retainer."},{"key":"list","kind":"items","label":"The steps","help":"","value":[{"title":"Start with one brief","text":"No onboarding fee, no minimum. Send a real project and judge the scope, the communication and the delivery on that."},{"title":"Sign the paperwork once","text":"Mutual NDA, agency protection terms and, for EU/UK data, the DPA — signed once, covering every project after."},{"title":"Move to a retainer if it is recurring","text":"When the briefs keep coming, a monthly block of hours with a named producer costs less and schedules faster than project by project."},{"title":"Resell what we maintain","text":"Care plans, hosting management and reporting are built to be resold under your brand at your margin."}],"item":"Step","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"models","title":"Ways to work","help":"The plans themselves are edited under Plans in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Ways to work"},{"key":"heading","kind":"text","label":"Heading","help":"{Count} becomes the number of plans, as a word.","value":"{Count} engagement models."}]},{"key":"terms","title":"The terms","help":"The terms themselves are edited under Commitments in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Signed once"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"What every partner gets in writing."}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Send the first brief. Judge us on that."},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":""},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Scope and fixed price within two business days. The NDA, if you want it first, arrives before anything else.","rows":3}]}]},
{"slug":"about","id":"about","title":"About","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"About — the team behind the agencies"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"The Dhaka team behind agencies in the UK and US: senior WordPress, Next.js and SEO production, founded by a nine-year agency developer.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"About SoftVolt AI"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"The digital team behind agencies."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"SoftVolt AI exists so agencies can sell websites, apps, automation, SEO and paid media without building a bigger team. We are based in Dhaka, work UK and US hours, and never appear in front of your client.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is where we are based, our hours and who founded the company.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Our story"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Built from nine years inside agencies."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"The people who take your brief are the ones who build it — senior WordPress, Next.js and SEO hands, on your working day.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"SoftVolt AI grew out of nine years of doing this work from the inside — building WordPress and WooCommerce sites for clients in the UK and Bangladesh, and most recently leading the WordPress team at a UK agency."},{"text":"The pattern never changed. The agency won the client, then the build waited on developers who were already fully booked. Deadlines slipped, margins shrank, and the client relationship took the hit."},{"text":"SoftVolt AI is the team that fixes that: senior production capacity that works under your brand, overlaps with your working day, and writes every step down."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[],"item":"Point","slots":3,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"The team","url":"#founder"},{"text":"Our rules","url":"#why"},{"text":"How we work","url":"#how-it-works"},{"text":"Our hours","url":"#hours"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"team","title":"The team","help":"The people themselves are edited under Team in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Who does the work"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"A named person, not a pool."},{"key":"link","kind":"link","label":"Text link","help":"Type - (a dash) as the link text to show no link.","value":{"text":"More about the team","url":"/about"}}]},{"key":"values","title":"Our rules","help":"A written band: the rules are the rows below, not a list from the menu.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Why SoftVolt AI"},{"key":"heading","kind":"text","label":"Heading","help":"{Count} becomes the number of rules below, as a word.","value":"{Count} rules we keep on every project."},{"key":"list","kind":"items","label":"The rules","help":"","value":[{"title":"Invisible by design","text":"Your brand on the staging URL, the commits, the reports and the handover. Ours nowhere. That is the product."},{"title":"Written, not remembered","text":"Scope, price, checklist, handover — if it matters, it is a document you can forward to the client."},{"title":"Senior hands","text":"The people who scope the work are the people who build it. No hand-off to a junior pool after the sales call."},{"title":"Honest numbers","text":"We publish measurements we can prove and nothing we cannot. No invented client counts, no guaranteed rankings."}],"item":"Rule","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"process","title":"How it works","help":"The steps themselves are edited under Process steps in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"How it works"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Five steps. Each one leaves a document you can forward to your client."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"No black box. Every stage produces something written — a scope, a staging link, a checklist, a handover — so you always know where the work is without asking.","rows":3},{"key":"link","kind":"link","label":"Text link","help":"","value":{"text":"What happens after the first brief","url":"/partner-programme"}},{"key":"artefacts","kind":"items","label":"Document cards","help":"The card that slides in beside each step, in the same order as the steps. What is written inside each card is part of the illustration.","value":[{"title":"Brief received","meta":"your-agency · 17:04 London"},{"title":"Scope & quote","meta":"v1 · within 2 business days"},{"title":"Production","meta":"staging.your-agency.co.uk"},{"title":"QA checklist","meta":"42 checks · published"},{"title":"Handover","meta":"your-agency · launch day"}],"item":"Card","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"meta","label":"Line on the right","kind":"text"}]}]},{"key":"hours","title":"Working hours","help":"The cities in the table are edited under Clocks in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Follow the sun"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Brief us at 5pm London. Review it at 9am."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Dhaka is UTC+6 with no daylight saving, and we cover 09:00–23:00 local. Here is what that overlap looks like against your working day — including where it is thin.","rows":3},{"key":"city_label","kind":"text","label":"Table — first column","help":"","value":"City · local time"},{"key":"overlap_label","kind":"text","label":"Table — last column","help":"","value":"Overlap"},{"key":"footnote","kind":"para","label":"Note under the table","help":"","value":"Volt = your 09:00–18:00 that falls inside our coverage. Computed from your browser's clock, daylight saving included.","rows":2}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Let's build your next client project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand."},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Send the brief and get a written scope with a fixed price within two business days. Client names can wait until the NDA is signed.","rows":3}]}]},
{"slug":"contact","id":"contact","title":"Contact","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Contact — ask us anything"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Ask SoftVolt AI a question, flag an issue on live work or introduce your agency. A named producer replies within one business day.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Contact"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"Ask us anything. A person answers, not a queue."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"A question about how we work, an issue on something live, an introduction, or a project that is still an idea — it all comes to the same inbox, and a named producer replies within one business day.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Leave these empty and the page shows its own live figures, counted from the content. Today that is how fast we reply, how fast a scope comes back, and the NDA.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Before you write"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"No form maze, no sales sequence."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"One short form, read by the person who would do the work — and if it turns into a project, the scope and the price follow in writing.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"Use this page for anything that is not a project brief yet: how we price, whether we cover a platform, what happens to credentials, a problem on work already running, or simply an introduction so the name is familiar when you do have something to send."},{"text":"If what you have is a project, the four-step brief form on the [homepage](/#brief) asks the questions we would otherwise have to ask you: the platform, the deadline and the budget. {brief_step}: {brief_time}. The scope follows {scope_time} — line by line, priced, and nothing starts until you approve it."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[{"title":"NDA first","text":"Mutual, signed before client details change hands."},{"title":"Already working with us?","text":"Say so in the message — it goes straight to your producer."},{"title":"One reply, not a thread","text":"Every open question comes back in a single message."},{"title":"Fixed price","text":"The scope carries the number. Changes are priced, not assumed."},{"title":"Prefer to talk?","text":"A 20-minute scoping call is free and booked in your time zone."}],"item":"Point","slots":7,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page). In the paragraphs, {brief_step}, {brief_time} and {scope_time} become the first two Process steps.","value":[{"text":"Send a message","url":"#message"},{"text":"Book a call","url":"#call"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"message","title":"Message form","help":"The band beside the contact form.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Write to us"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"One form. One person. One reply."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"","value":"A question, an issue on live work, an introduction or an idea — the same producer answers all four.","rows":2},{"key":"call_label","kind":"text","label":"\"Prefer to talk\" — label","help":"","value":"Prefer to talk?"},{"key":"call_link","kind":"text","label":"\"Prefer to talk\" — link text","help":"Shown when a booking link is set in Headless settings.","value":"Book a 20-minute scoping call ↗"},{"key":"call_text","kind":"para","label":"\"Prefer to talk\" — text without a booking link","help":"","value":"A 20-minute scoping call is free — ask for a slot in your message and we will send times in your time zone.","rows":2},{"key":"email_label","kind":"text","label":"Email — label","help":"","value":"Email"},{"key":"hours_label","kind":"text","label":"Hours — label","help":"","value":"Hours"},{"key":"hours_text","kind":"text","label":"Hours — text","help":"{location} and {offset} come from Headless settings.","value":"{location} · {offset} · UK and US overlap, daily"},{"key":"nda_label","kind":"text","label":"NDA — label","help":"","value":"NDA first?"},{"key":"nda_text","kind":"para","label":"NDA — text","help":"","value":"Tick the box in the form. The mutual NDA arrives before any client detail is discussed.","rows":2},{"key":"brief_label","kind":"text","label":"Project brief — label","help":"","value":"Ready to brief a project?"},{"key":"brief_link","kind":"link","label":"Project brief — link","help":"","value":{"text":"The four-step brief form","url":"/#brief"}},{"key":"brief_text","kind":"text","label":"Project brief — text after the link","help":"","value":"asks for the platform, the deadline and the budget in one pass."},{"key":"next_label","kind":"text","label":"What happens next — label","help":"","value":"What happens next"},{"key":"next_text","kind":"para","label":"What happens next — text","help":"","value":"Reply within 1 business day → scope and fixed price within 2 → work starts on your written approval.","rows":2}]},{"key":"form","title":"Message form — the questions","help":"Every word inside the form. The choices in the two drop-downs are fixed, because the form checks the answer against that list before it sends. Where a message is delivered is set under Headless settings → Forms.","fields":[{"key":"title","kind":"text","label":"Form title","help":"","value":"Send a message"},{"key":"reply_note","kind":"text","label":"Note beside the title","help":"","value":"Reply within 1 business day"},{"key":"name_label","kind":"text","label":"Name — label","help":"","value":"Your name"},{"key":"name_placeholder","kind":"text","label":"Name — grey example text","help":"","value":"Alex Roe"},{"key":"email_label","kind":"text","label":"Email — label","help":"","value":"Email"},{"key":"email_placeholder","kind":"text","label":"Email — grey example text","help":"","value":"alex@agency.com"},{"key":"company_label","kind":"text","label":"Agency — label","help":"","value":"Agency or company"},{"key":"company_placeholder","kind":"text","label":"Agency — grey example text","help":"","value":"Northwind Digital"},{"key":"phone_label","kind":"text","label":"Phone — label","help":"","value":"Phone (optional)"},{"key":"phone_placeholder","kind":"text","label":"Phone — grey example text","help":"","value":"+44 7700 900123"},{"key":"topic_label","kind":"text","label":"Topic — label","help":"","value":"What is it about?"},{"key":"topic_placeholder","kind":"text","label":"Topic — first line of the list","help":"The choices under it are fixed: the form checks the answer against that list.","value":"Pick one"},{"key":"budget_label","kind":"text","label":"Budget — label","help":"","value":"Budget (optional)"},{"key":"budget_empty","kind":"text","label":"Budget — first line of the list","help":"","value":"Prefer not to say"},{"key":"message_label","kind":"text","label":"Message — label","help":"","value":"Message"},{"key":"message_placeholder","kind":"para","label":"Message — grey example text","help":"","value":"What exists today, what the client needs, and when it has to be live. Client names can wait until the NDA is signed.","rows":2},{"key":"nda_label","kind":"text","label":"NDA tick box","help":"","value":"Send me the mutual NDA first — before any client detail is discussed."},{"key":"submit","kind":"text","label":"Button","help":"","value":"Send message"},{"key":"sending","kind":"text","label":"Button — while it sends","help":"","value":"Sending…"},{"key":"consent","kind":"para","label":"Line under the button","help":"","value":"We reply from a person, never a sales sequence. Your details are used to answer you and nothing else","rows":2},{"key":"privacy_link","kind":"text","label":"The privacy policy link","help":"Written after the line above, and links to the privacy policy page.","value":"privacy policy"},{"key":"required_note","kind":"text","label":"Mark on a question that must be answered","help":"Shown in green beside the label. Type a dash to hide it.","value":"*"}]}]},
{"slug":"blog","id":"blog","title":"Blog","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Blog"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Notes on white-label delivery: how agency work is scoped, built, automated and reported on. Written by the people who do the work, published from our own CMS.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page — the first thing a visitor reads.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Blog"},{"key":"heading","kind":"text","label":"Headline","help":"The page's one big heading.","value":"What we learn on agency work, written down."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"Scoping, build notes, automation patterns and the reporting agencies actually forward to their clients. Every post is written by whoever did the work.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the headline","help":"Up to three short facts shown as cards on the right. {count} becomes the number of published posts.","value":[{"label":"Written by","value":"The delivery team"},{"label":"Published from","value":"Our own CMS"},{"label":"Posts","value":"{count}"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"intro","title":"Intro","help":"The band straight under the banner: what this page covers, in a few sentences.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"What you will find here"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Method, not marketing."},{"key":"subheading","kind":"para","label":"Line under the heading","help":"One sentence, set larger than the paragraphs.","value":"The same notes we send partners when they ask how something was done.","rows":2},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"Write [link text](/page) to turn words into a link.","value":[{"text":"This is the working half of the site. The service pages say what we deliver; these posts say how a particular job went — the constraint that shaped it, the approach we took, and what we would do differently next time."},{"text":"Everything here is published from the same WordPress install that runs the rest of the site, so an editor can post without a developer and the page you are reading updates within seconds."}],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"Short definitions under the paragraphs. Up to four read best.","value":[],"item":"Point","slots":3,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]},{"key":"links","kind":"items","label":"\"On this page\" links","help":"Buttons that jump to a section below (#section) or to another page (/page).","value":[{"text":"All services","url":"/services"},{"text":"Case studies","url":"/case-studies"},{"text":"Talk to us","url":"/contact"}],"item":"Link","slots":6,"sub":[{"key":"text","label":"Link text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"posts","title":"The posts","help":"The newest post is shown on its own at the top; the rest follow as cards, with a button per topic above them. The posts themselves are written under Posts in the menu on the left.","fields":[{"key":"featured_eyebrow","kind":"text","label":"Small line above the newest post","help":"","value":"Latest post"},{"key":"heading","kind":"text","label":"Heading above the other posts","help":"Shown once there is a second post.","value":"More from the blog"},{"key":"filter_all","kind":"text","label":"First filter button","help":"The rest of the buttons are the categories the posts are filed under.","value":"All topics"},{"key":"read_more","kind":"text","label":"Link on each post card","help":"","value":"Read the post"},{"key":"empty_heading","kind":"text","label":"Heading when nothing is published","help":"","value":"Nothing published yet"},{"key":"empty_text","kind":"para","label":"Text when nothing is published","help":"","value":"The first posts are being written. In the meantime the case studies carry the same detail — what was built, on what stack, and what it changed.","rows":3},{"key":"empty_button","kind":"link","label":"Button when nothing is published","help":"","value":{"text":"Read the case studies","url":"/case-studies"}},{"key":"empty_button_secondary","kind":"link","label":"Second button when nothing is published","help":"","value":{"text":"Ask us something","url":"/contact"}}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":"Next step"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Want this written about your project —"},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"Type - (a dash) to show none.","value":"under your brand?"},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"Everything here was built for an agency first. Send the brief and get a written scope with a fixed price within two business days.","rows":3}]},{"key":"topic","title":"Every topic page — banner","help":"The page a reader lands on after clicking a category or a tag. The posts on it are whatever is filed under that name.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Filed under"},{"key":"heading","kind":"text","label":"Heading","help":"{topic} becomes the category or tag a reader clicked.","value":"{topic}"},{"key":"lede","kind":"para","label":"Paragraph under the heading","help":"","value":"Every post filed under {topic}, newest first.","rows":3},{"key":"heading_list","kind":"text","label":"Heading above the posts","help":"","value":"Posts on this topic"},{"key":"back","kind":"link","label":"Link back to the blog","help":"","value":{"text":"All posts","url":"/blog"}},{"key":"facts","kind":"items","label":"Fact cards beside the heading","help":"Up to three short facts shown as cards on the right, on large screens. Left empty, the page counts its own posts and shows the newest.","value":[],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"post_banner","title":"Every post page — banner","help":"The same banner at the top of every post. The post's own title, picture and words are under it, written under Posts in the menu on the left.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"From the blog"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Notes from the people doing the work."},{"key":"lede","kind":"para","label":"Paragraph under the heading","help":"","value":"Scoping decisions, build notes and the reporting agencies forward to their clients — written up as the job finishes.","rows":3},{"key":"facts","kind":"items","label":"Fact cards beside the heading","help":"Up to three short facts shown as cards on the right, on large screens — the same as every other page's banner. They are the same on every post.","value":[{"label":"Written by","value":"The delivery team"},{"label":"Published from","value":"Our own CMS"},{"label":"Read next","value":"Case studies"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"post","title":"Every post page — around the post","help":"Everything on a post page except the post and the comments: the strip above the words, the cards down the right (search, categories, tags, recent posts) and the two links to the posts either side. The categories and tags are whatever the posts are filed under.","fields":[{"key":"published_label","kind":"text","label":"\"Published\" label","help":"","value":"Published"},{"key":"author_label","kind":"text","label":"\"Written by\" label","help":"","value":"Written by"},{"key":"filed_label","kind":"text","label":"\"Filed under\" label","help":"","value":"Filed under"},{"key":"reading_label","kind":"text","label":"\"Reading time\" label","help":"","value":"Reading time"},{"key":"reading_time","kind":"text","label":"Reading time","help":"{minutes} is counted from the post itself.","value":"{minutes} min read"},{"key":"updated_label","kind":"text","label":"\"Updated\" label","help":"Shown only when a post was changed after it was published.","value":"Updated"},{"key":"card_title","kind":"text","label":"Strip above the post — title","help":"Read by screen readers; the labels below are what a visitor sees.","value":"This post"},{"key":"search_heading","kind":"text","label":"Sidebar — heading above the search box","help":"","value":"Search"},{"key":"search_placeholder","kind":"text","label":"Sidebar — grey text inside the search box","help":"","value":"Search the site"},{"key":"categories_heading","kind":"text","label":"Sidebar — heading above the categories","help":"","value":"Categories"},{"key":"tags_heading","kind":"text","label":"Sidebar — heading above the tags","help":"","value":"Tags"},{"key":"recent_heading","kind":"text","label":"Sidebar — heading above the other posts","help":"","value":"Recent posts"},{"key":"cta_heading","kind":"text","label":"Sidebar — heading on the last card","help":"","value":"Send us a brief"},{"key":"cta_text","kind":"para","label":"Sidebar — text on the last card","help":"","value":"Got a job like the one in this post? Tell us what you are building and we will scope it.","rows":3},{"key":"prev_label","kind":"text","label":"Link to the post before","help":"","value":"Previous post"},{"key":"next_label","kind":"text","label":"Link to the post after","help":"","value":"Next post"},{"key":"all_posts","kind":"text","label":"Link shown when a post has no neighbours","help":"","value":"All posts"}]},{"key":"post_comments","title":"Every post page — comments","help":"The comments under a post. They are moderated under Comments in the menu on the left — nothing appears on the site until it is approved there.","fields":[{"key":"heading","kind":"text","label":"Heading above the comments","help":"","value":"Comments"},{"key":"count_one","kind":"text","label":"Count — one comment","help":"{count} becomes the number.","value":"{count} comment"},{"key":"count_many","kind":"text","label":"Count — more than one","help":"","value":"{count} comments"},{"key":"empty","kind":"para","label":"Text when nobody has commented yet","help":"","value":"No comments yet. Yours would be the first.","rows":3},{"key":"form_heading","kind":"text","label":"Heading above the form","help":"","value":"Leave a comment"},{"key":"form_lede","kind":"para","label":"Line under that heading","help":"","value":"Your email is not published. Comments are read before they appear, so give it a few hours.","rows":2},{"key":"name_label","kind":"text","label":"Name — label","help":"","value":"Your name"},{"key":"email_label","kind":"text","label":"Email — label","help":"","value":"Email"},{"key":"email_note","kind":"text","label":"Email — note under the field","help":"","value":"Not published."},{"key":"comment_label","kind":"text","label":"Comment — label","help":"","value":"Comment"},{"key":"comment_placeholder","kind":"para","label":"Comment — grey example text","help":"","value":"Something you would want to read yourself.","rows":2},{"key":"submit","kind":"text","label":"Button","help":"","value":"Post comment"},{"key":"sending","kind":"text","label":"Button — while it sends","help":"","value":"Posting…"},{"key":"held","kind":"para","label":"Once it has sent, and is waiting for approval","help":"","value":"Thank you — your comment is with us and will appear once it has been read.","rows":3},{"key":"published","kind":"para","label":"Once it has sent, and is already published","help":"","value":"Thank you — your comment is up.","rows":3},{"key":"error","kind":"text","label":"When it could not be sent","help":"","value":"We could not save that just now. Please try again in a moment."},{"key":"closed","kind":"text","label":"When comments are closed on a post","help":"","value":"Comments are closed on this post."},{"key":"reply","kind":"text","label":"Link under each comment","help":"","value":"Reply"},{"key":"replying_to","kind":"text","label":"Note above the form while replying","help":"{name} is whoever wrote the comment.","value":"Replying to {name}"},{"key":"cancel_reply","kind":"text","label":"Link that cancels a reply","help":"","value":"Cancel"}]}]},
{"slug":"thank-you","id":"thank_you","title":"Thank you","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Thank you"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"Your message reached a person at SoftVolt AI. A named producer replies within one business day.","rows":3}]},{"key":"banner","title":"Banner — the cards on the right","help":"The same three cards on both thank-you pages. The headline beside them is written in the two tabs below.","fields":[{"key":"facts","kind":"items","label":"Fact cards beside the heading","help":"Up to three short facts shown as cards on the right of the banner, on large screens.","value":[{"label":"First reply","value":"Within 1 business day"},{"label":"Written scope","value":"Within 2 business days"},{"label":"NDA","value":"Before any client detail"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"message","title":"After the message form","help":"Shown at /thank-you, after someone sends the short message form on the contact page.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Message sent"},{"key":"heading","kind":"text","label":"Headline","help":"","value":"Thank you — it is with a person, not a queue."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"A named producer replies within one business day. If it is urgent, email us and say so in the subject line.","rows":3},{"key":"steps","kind":"items","label":"What happens next","help":"","value":[{"title":"Read by a person","text":"Your message goes to the producer who covers your hours, not to a shared queue or a sales sequence."},{"title":"A reply within one business day","text":"With an answer, or with the one question we need answered before we can give you one."},{"title":"The NDA first, if you asked","text":"If you ticked the NDA box, it arrives before any client detail is discussed."}],"item":"Step","slots":5,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"brief","title":"After the brief form","help":"Shown at /thank-you/brief, after someone sends the four-step brief.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"Brief received"},{"key":"heading","kind":"text","label":"Headline","help":"","value":"Thank you. A named producer replies within one business day."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"The written scope and fixed price follow within two business days. If you asked for the NDA first, it arrives before any client detail is discussed.","rows":3},{"key":"steps","kind":"items","label":"What happens next","help":"","value":[{"title":"Within one business day","text":"A named producer confirms the brief and asks anything the scope depends on."},{"title":"Within two business days","text":"A written scope with a fixed price, the timeline and what we need from you."},{"title":"When you approve it","text":"Work starts once the scope is agreed in writing — under your agency's name from the first staging link."}],"item":"Step","slots":5,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"next","title":"While you wait","help":"The same on both thank-you pages.","fields":[{"key":"steps_eyebrow","kind":"text","label":"Steps — small line above them","help":"","value":"What happens next"},{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"While you wait"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"See the work in the meantime."},{"key":"links","kind":"items","label":"Links","help":"","value":[{"title":"Case studies","text":"Live builds you can open, each with the brief it answered.","url":"/case-studies"},{"title":"How we work","text":"Five steps from brief to handover, each one written down.","url":"/how-we-work"},{"title":"Security & confidentiality","text":"How your clients' access, code and data are protected.","url":"/security"}],"item":"Link","slots":5,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Line under it","kind":"para"},{"key":"url","label":"Goes to (a path such as /services)","kind":"text"}]},{"key":"call","kind":"text","label":"Booking link text","help":"Shown only while a booking link is set on the site.","value":"Want to talk it through sooner? Book the 20-minute scoping call ↗"},{"key":"button","kind":"link","label":"Button","help":"","value":{"text":"Back to the homepage","url":"/"}}]}]},
{"slug":"not-found","id":"not_found","title":"Page not found","sections":[{"key":"seo","title":"Google & sharing","help":"What search results and link previews show for this page. Nothing here appears on the page itself.","fields":[{"key":"title","kind":"text","label":"Page title in Google","help":"The blue link in search results and the browser tab. \"· SoftVolt AI\" is added after it.","value":"Page not found"},{"key":"description","kind":"para","label":"Description in Google","help":"The two lines under the title in search results and link previews. Keep it under 160 characters.","value":"The page you were looking for is not here. Start from the services, the case studies or the contact page.","rows":3}]},{"key":"banner","title":"Banner","help":"The top of the page every broken or old link lands on.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the headline","help":"","value":"404 — page not found"},{"key":"heading","kind":"text","label":"Headline","help":"","value":"This page is not here."},{"key":"lede","kind":"para","label":"Paragraph under the headline","help":"","value":"The link may be old, or the page has not shipped yet. Everything we do is one click away from here — or ask us, and a person answers within one business day.","rows":3},{"key":"button","kind":"link","label":"Main button","help":"","value":{"text":"Back to the homepage","url":"/"}},{"key":"button_secondary","kind":"link","label":"Second button","help":"","value":{"text":"Send us a message","url":"/contact"}},{"key":"facts","kind":"items","label":"Fact cards beside the heading","help":"Up to three short facts shown as cards on the right, on large screens — the same as every other page's banner.","value":[{"label":"Search the site","value":"Press Ctrl K"},{"label":"Ask a person","value":"Reply within 1 business day"},{"label":"Everything we do","value":"Services and case studies"}],"item":"Fact","slots":3,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"links","title":"Where to go next","help":"Cards under the banner. Leave a row's title empty to drop that card.","fields":[{"key":"eyebrow","kind":"text","label":"Small line above the heading","help":"","value":"Popular pages"},{"key":"heading","kind":"text","label":"Heading","help":"","value":"Most people are looking for one of these."},{"key":"items","kind":"items","label":"Links","help":"","value":[{"title":"Services","text":"Build, automate, grow and support — every white-label service in one place.","url":"/services"},{"title":"Case studies","text":"Live builds you can open, not logos you have to trust.","url":"/case-studies"},{"title":"Pricing","text":"Monthly plans and a fixed price for every brief.","url":"/pricing"},{"title":"Contact","text":"Send a brief or a question and a named producer replies.","url":"/contact"}],"item":"Link","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Line under it","kind":"para"},{"key":"url","label":"Goes to (a path such as /services)","kind":"text"}]}]}]}
]
JSON);
}

/* ==========================================================================
   Page copy
   ========================================================================== */

/**
 * Every word on the designed pages, editable page by page.
 *
 * Each designed page (Home, Services, About…) gets one field group, laid out
 * the way the page reads: a tab per section down the left, and in each tab
 * one field per piece of text, already filled with what the site says today.
 * An editor changes the words and saves; the front end picks them up.
 *
 * The field list is not written here by hand. It is generated from the page
 * definitions in the front-end repo (content/copy/*.ts) into page-copy-data.php,
 * so the fields WordPress shows and the fields the site reads can never drift.
 *
 * ACF without its paid add-on has no repeating rows, so a list — steps, cards,
 * facts — is a fixed set of numbered rows. An empty row is not shown.
 */

/** The page definitions, decoded once per request. */
function softvolt_page_copy(): array
{
    static $pages = null;
    if ($pages === null) {
        $decoded = defined('SOFTVOLT_PAGE_COPY') ? json_decode((string) SOFTVOLT_PAGE_COPY, true) : null;
        $pages   = is_array($decoded) ? $decoded : [];
    }
    return $pages;
}

/** Slug => post ID for every designed page that exists. */
function softvolt_page_copy_ids(): array
{
    static $ids = null;
    if ($ids === null) {
        $ids = [];
        foreach (softvolt_page_copy() as $page) {
            $post = get_page_by_path((string) $page['slug']);
            if ($post) {
                $ids[(string) $page['slug']] = (int) $post->ID;
            }
        }
    }
    return $ids;
}

/** One field of a section, as ACF wants it. */
function softvolt_page_copy_field(string $prefix, array $field): array
{
    $key  = $prefix . '_' . $field['key'];
    $base = [
        'key'                => $key,
        'label'              => (string) $field['label'],
        'name'               => (string) $field['key'],
        'instructions'       => (string) ($field['help'] ?? ''),
    ];

    switch ($field['kind']) {
        case 'text':
            return $base + ['type' => 'text', 'default_value' => (string) $field['value'], 'placeholder' => (string) $field['value']];

        case 'para':
            return $base + [
                'type'          => 'textarea',
                'rows'          => (int) ($field['rows'] ?? 3),
                'new_lines'     => '',
                'default_value' => (string) $field['value'],
                'placeholder'   => (string) $field['value'],
            ];

        case 'lines':
            $value = implode("\n", (array) $field['value']);
            return array_merge($base, [
                'type'          => 'textarea',
                'rows'          => max(3, count((array) $field['value'])),
                'new_lines'     => '',
                'instructions'  => trim('One per line. ' . (string) ($field['help'] ?? '')),
                'default_value' => $value,
                'placeholder'   => $value,
            ]);

        case 'link':
            return $base + [
                'type'       => 'group',
                'layout'     => 'table',
                'sub_fields' => [
                    [
                        'key' => $key . '__text', 'label' => 'Text', 'name' => 'text', 'type' => 'text',
                        'default_value' => (string) $field['value']['text'], 'placeholder' => (string) $field['value']['text'],
                    ],
                    [
                        'key' => $key . '__url', 'label' => 'Goes to', 'name' => 'url', 'type' => 'text',
                        'instructions' => 'A page on this site (/contact), a section (#faq) or a full address.',
                        'default_value' => (string) $field['value']['url'], 'placeholder' => (string) $field['value']['url'],
                    ],
                ],
            ];
    }

    return $base + ['type' => 'text'];
}

/**
 * A list, as numbered rows: "Step 1", "Step 2"… The first row carries the
 * list's name and its instructions, so the editor knows which list the rows
 * belong to without a separate heading field (a message field inside a group
 * breaks ACF's REST validation for the whole group).
 */
function softvolt_page_copy_items(string $prefix, array $field): array
{
    $out    = [];
    $values = array_values((array) $field['value']);
    $help   = trim((string) ($field['help'] ?? '') . ' Leave a row empty to hide it; empty every row to go back to the original list.');

    for ($i = 1; $i <= (int) $field['slots']; $i++) {
        $row  = $values[$i - 1] ?? [];
        $name = $field['key'] . '_' . $i;
        $sub  = [];
        foreach ($field['sub'] as $part) {
            // generated keys use a double underscore, which no field name can contain
            $sub_key = $prefix . '__' . $name . '__' . $part['key'];
            if ($part['kind'] === 'image') {
                // a picture from the media library; the page reads its address
                $sub[] = [
                    'key'           => $sub_key,
                    'label'         => (string) $part['label'],
                    'name'          => (string) $part['key'],
                    'type'          => 'image',
                    'return_format' => 'url',
                    'preview_size'  => 'medium',
                    'library'       => 'all',
                    'mime_types'    => 'png, jpg, jpeg, webp, gif',
                ];
                continue;
            }
            $value = (string) ($row[$part['key']] ?? '');
            $sub[] = [
                'key'                => $sub_key,
                'label'              => (string) $part['label'],
                'name'               => (string) $part['key'],
                'type'               => $part['kind'] === 'para' ? 'textarea' : 'text',
                'rows'               => 2,
                'new_lines'          => '',
                'default_value'      => $value,
                'placeholder'        => $value,
            ];
        }
        $out[] = [
            'key'                => $prefix . '__' . $name,
            'label'              => $i === 1 ? $field['label'] . ' — ' . $field['item'] . ' 1' : $field['item'] . ' ' . $i,
            'name'               => $name,
            'type'               => 'group',
            'instructions'       => $i === 1 ? $help : '',
            'layout'             => 'table',
            'sub_fields'         => $sub,
        ];
    }
    return $out;
}

add_action('acf/init', static function (): void {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    $ids = softvolt_page_copy_ids();
    foreach (softvolt_page_copy() as $page) {
        $slug = (string) $page['slug'];
        if (!isset($ids[$slug])) {
            continue; // the page does not exist yet: nothing to attach the fields to
        }

        $fields = [];
        $number = 0;
        foreach ($page['sections'] as $section) {
            $number++;
            $prefix = 'field_svc_' . $page['id'] . '_' . $section['key'];

            $fields[] = [
                'key'       => $prefix . '__tab',
                'label'     => $number . ' · ' . $section['title'],
                'name'      => '',
                'type'      => 'tab',
                'placement' => 'left',
                'endpoint'  => 0,
            ];

            $sub = [];
            foreach ($section['fields'] as $field) {
                if ($field['kind'] === 'items') {
                    array_push($sub, ...softvolt_page_copy_items($prefix, $field));
                } else {
                    $sub[] = softvolt_page_copy_field($prefix, $field);
                }
            }

            $fields[] = [
                'key'                => $prefix,
                'label'              => (string) $section['title'],
                // ACF finds a top-level field by name alone in some lookups, so
                // "services" here could be taken for the Agency type relationship of
                // the same name; the prefix keeps every name on the site unique
                'name'               => 'sv_' . $section['key'],
                'type'               => 'group',
                'instructions'       => (string) ($section['help'] ?? ''),
                'layout'             => 'block',
                'sub_fields'         => $sub,
            ];
        }

        acf_add_local_field_group([
            'key'                   => 'group_svc_' . $page['id'],
            'title'                 => $page['title'] . ' — words on this page',
            'fields'                => $fields,
            'location'              => [[['param' => 'page', 'operator' => '==', 'value' => (string) $ids[$slug]]]],
            'menu_order'            => 0,
            'position'              => 'acf_after_title',
            'style'                 => 'default',
            'label_placement'       => 'top',
            'instruction_placement' => 'label',
            // the page is built from these fields, so the empty content editor only confuses
            'hide_on_screen'        => ['the_content', 'excerpt', 'discussion', 'comments', 'format', 'featured_image', 'categories', 'tags', 'send-trackbacks'],
            'active'                => true,
            // Seven hundred fields as GraphQL types (and as REST schema) made every
            // request build a far bigger schema. The front end reads them all at
            // once through pageCopy below, so the groups stay out of both.
            'show_in_rest'          => 0,
            'show_in_graphql'       => 0,
        ]);
    }
});

/**
 * Everything an editor wrote on one designed page, as JSON keyed exactly like
 * the page definition: section => field => value, a link as {text, url}, and
 * list rows as "steps_1", "steps_2"… A field never saved comes back as its
 * starting value, and the front end fills anything empty from its own copy.
 */
function softvolt_page_copy_values(int $post_id): ?array
{
    $slug = array_search($post_id, softvolt_page_copy_ids(), true);
    if ($slug === false || !function_exists('get_field')) {
        return null;
    }
    foreach (softvolt_page_copy() as $page) {
        if ((string) $page['slug'] !== $slug) {
            continue;
        }
        $out = [];
        foreach ($page['sections'] as $section) {
            $value                           = get_field('sv_' . $section['key'], $post_id);
            $out[(string) $section['key']] = is_array($value) ? $value : new stdClass();
        }
        return $out;
    }
    return null;
}

add_action('graphql_register_types', static function (): void {
    register_graphql_field('Page', 'pageCopy', [
        'type'        => 'String',
        'description' => __('The words on a designed page, as JSON: section => field => value. Null on any other page.', 'softvolt-headless'),
        'resolve'     => static function ($page): ?string {
            $values = softvolt_page_copy_values((int) $page->databaseId);
            return $values === null ? null : (string) wp_json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        },
    ]);
});

/**
 * The designed pages are edited through their fields alone, so they open in
 * the classic screen — title on top, the section tabs straight under it —
 * rather than an empty block canvas with the fields pushed to the bottom.
 */
add_filter('use_block_editor_for_post', static function ($use, $post) {
    if ($post instanceof WP_Post && $post->post_type === 'page' && in_array((int) $post->ID, softvolt_page_copy_ids(), true)) {
        return false;
    }
    return $use;
}, 10, 2);

/** A short note at the top of those pages, so nobody goes looking for the missing editor. */
add_action('edit_form_after_title', static function (WP_Post $post): void {
    if ($post->post_type !== 'page' || !in_array((int) $post->ID, softvolt_page_copy_ids(), true)) {
        return;
    }
    echo '<div class="notice notice-info inline" style="margin:12px 0 0"><p>'
        . esc_html__('This page is designed in code; its words are below, one tab per section, in the order they appear on the page. Change a field and press Update — the site follows within seconds. An empty field shows the original text; type a single dash (-) where a field says it can be hidden.', 'softvolt-headless')
        . '</p></div>';
});

/* ==========================================================================
   Product copy data
   ========================================================================== */

/**
 * GENERATED by wordpress/build-page-copy.mjs from content/copy/product.ts,
 * content/products.ts and content/product-details.ts — do not edit here.
 */

if (!defined('SOFTVOLT_PRODUCT_COPY')) {
    define('SOFTVOLT_PRODUCT_COPY', <<<'JSON'
{"slug":"product","id":"product","title":"Product","sections":[{"key":"card","title":"Menu and product list","help":"The name is the title above. The icon is the Featured image (square, 256 px or larger); without one the product's drawn icon or its initials are shown. Plugin or theme is the Product groups box.","fields":[{"key":"kind","kind":"text","label":"What it is","help":"Two or three words, above the headline and on share cards: WordPress plugin.","value":""},{"key":"badge","kind":"text","label":"Flag beside the name","help":"A word in the menu and on the product list: New, Popular. Leave empty for none.","value":""},{"key":"tagline","kind":"para","label":"One line for the menu","help":"Under the name in the Our Products menu.","value":"","rows":2},{"key":"summary","kind":"para","label":"Paragraph on the Our Products page","help":"","value":"","rows":5},{"key":"price","kind":"text","label":"Price in a few words","help":"On the product list and above the headline: Free · Pro coming soon.","value":""},{"key":"availability","kind":"text","label":"Where to get it","help":"Under the buttons: WordPress.org listing coming soon.","value":""},{"key":"keywords","kind":"lines","label":"Words people search for","help":"Words the name does not contain, for the site search.","value":[]}]},{"key":"banner","title":"Top of the page","help":"The banner: the headline, the paragraph and the buttons under it.","fields":[{"key":"title","kind":"text","label":"Page heading (H1)","help":"The product and the platform: SoftVolt AI Voice Agent for WordPress.","value":""},{"key":"intro","kind":"para","label":"Paragraph under the heading","help":"","value":"","rows":3},{"key":"seo","kind":"para","label":"Description in Google","help":"Under 160 characters: the two lines under the title in search results and link previews.","value":"","rows":3},{"key":"buttons","kind":"items","label":"Buttons","help":"The first is the solid button. A button that goes to #demo opens the voice agent in the corner of the page instead.","value":[],"item":"Button","slots":5,"sub":[{"key":"text","label":"Text","kind":"text"},{"key":"url","label":"Goes to","kind":"text"}]}]},{"key":"plans","title":"Price card","help":"The card beside the headline. The Compare tab's two columns are these two tiers.","fields":[{"key":"main_name","kind":"text","label":"First tier — name","help":"Free plugin","value":""},{"key":"main_price","kind":"text","label":"First tier — price","help":"$0, or Coming soon.","value":""},{"key":"main_period","kind":"text","label":"First tier — beside the price","help":"forever, / year. Leave empty for none.","value":""},{"key":"main_note","kind":"para","label":"First tier — one line","help":"","value":"","rows":2},{"key":"main_points","kind":"lines","label":"First tier — what it includes","help":"","value":[]},{"key":"main_button","kind":"link","label":"First tier — button","help":"","value":{"text":"","url":""}},{"key":"next_name","kind":"text","label":"Second tier — name","help":"Pro add-on. Leave empty for a card with one tier.","value":""},{"key":"next_price","kind":"text","label":"Second tier — price","help":"","value":""},{"key":"next_note","kind":"para","label":"Second tier — one line","help":"","value":"","rows":2},{"key":"next_points","kind":"lines","label":"Second tier — what it includes","help":"","value":[]},{"key":"next_button","kind":"link","label":"Second tier — link","help":"","value":{"text":"","url":""}}]},{"key":"why","title":"Why choose it","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"paragraphs","kind":"items","label":"Paragraphs","help":"","value":[],"item":"Paragraph","slots":4,"sub":[{"key":"text","label":"Paragraph","kind":"para"}]},{"key":"points","kind":"items","label":"Key points","help":"","value":[],"item":"Point","slots":6,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"steps","title":"How it works","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"list","kind":"items","label":"Steps","help":"","value":[],"item":"Step","slots":8,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"guide","title":"Setup guide","help":"Step by step with screenshots: installing it, connecting the AI, teaching it the business, placing it, and what visitors and you see afterwards.","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"intro","kind":"para","label":"Paragraph under the heading","help":"","value":"","rows":3},{"key":"steps","kind":"items","label":"Steps","help":"A screenshot for each step. Wide pictures read best: 1600 × 1000.","value":[],"item":"Step","slots":16,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"What to do, and what you see","kind":"para"},{"key":"image","label":"Screenshot","kind":"image"}]}]},{"key":"help","title":"How we help you","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"list","kind":"items","label":"Cards","help":"The link is optional.","value":[],"item":"Card","slots":4,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"},{"key":"link_text","label":"Link text","kind":"text"},{"key":"link_url","label":"Link goes to","kind":"text"}]}]},{"key":"features","title":"Features tab","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"list","kind":"items","label":"Features","help":"","value":[],"item":"Feature","slots":30,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"compare","title":"Compare tab","help":"Free against Pro. The columns are the price card's two tiers.","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"text","kind":"para","label":"Paragraph beside the heading","help":"","value":"","rows":3},{"key":"rows","kind":"items","label":"Table rows","help":"","value":[],"item":"Row","slots":24,"sub":[{"key":"label","label":"Feature","kind":"text"},{"key":"free","label":"First tier (yes or no)","kind":"text"},{"key":"pro","label":"Second tier (yes or no)","kind":"text"}]},{"key":"pro_heading","kind":"text","label":"Heading over the planned features","help":"","value":""},{"key":"pro_list","kind":"items","label":"Planned features","help":"","value":[],"item":"Feature","slots":12,"sub":[{"key":"title","label":"Title","kind":"text"},{"key":"text","label":"Text","kind":"para"}]}]},{"key":"info","title":"Info tab","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"rows","kind":"items","label":"Facts","help":"Version, requirements, licence and the like.","value":[],"item":"Fact","slots":20,"sub":[{"key":"label","label":"Small label","kind":"text"},{"key":"value","label":"Fact","kind":"text"}]}]},{"key":"faq","title":"FAQ tab","help":"","fields":[{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"list","kind":"items","label":"Questions","help":"","value":[],"item":"Question","slots":20,"sub":[{"key":"q","label":"Question","kind":"text"},{"key":"a","label":"Answer","kind":"para"}]}]},{"key":"cta","title":"Closing call to action","help":"The dark band above the footer. Its two buttons come from Headless settings → Calls to action.","fields":[{"key":"pill","kind":"text","label":"Small label","help":"","value":""},{"key":"heading","kind":"text","label":"Heading","help":"","value":""},{"key":"accent","kind":"text","label":"Words after the heading, in green","help":"","value":""},{"key":"lede","kind":"para","label":"Paragraph","help":"","value":"","rows":3}]}]}
JSON);
}

if (!defined('SOFTVOLT_PRODUCT_SEED')) {
    define('SOFTVOLT_PRODUCT_SEED', <<<'JSON'
{"groups":[{"slug":"plugins","name":"WordPress plugins","description":"Our first plugins are on the way."},{"slug":"themes","name":"WordPress themes","description":"Our first WordPress themes are in the works."}],"products":[{"slug":"softvolt-ai-voice-agent","title":"SoftVolt AI Voice Agent","group":"plugins","order":0,"values":{"card":{"kind":"WordPress plugin","badge":"New","tagline":"An AI sales agent that talks to visitors by voice or text, books your services and sends you the lead.","summary":"Put an AI sales agent on any WordPress site. Visitors talk or type; it answers from the facts you give it, recommends the right service or product, books it, and hands a hot lead to a person when they ask. Every lead is saved in WordPress and sent to you by email, Telegram or n8n. It works with free AI models or your own key, and the voice costs nothing — speech happens in the visitor's browser.","price":"Free · Pro coming soon","availability":"WordPress.org listing coming soon","keywords":"voice agent\nAI chatbot\nchatbot\nvoice assistant\nsales agent\nlead generation\nWooCommerce\nn8n\nplugin"},"banner":{"title":"SoftVolt AI Voice Agent for WordPress","intro":"Put an AI sales agent on your WordPress site. Visitors talk or type; it answers from your own facts, recommends the right service or product, books it, and sends you the lead by email, Telegram or n8n.","seo":"A free WordPress plugin that puts an AI voice and chat sales agent on your site: answers from your facts, books services, WooCommerce cards, lead alerts.","buttons_1":{"text":"Get early access","url":"/contact"},"buttons_2":{"text":"Try the live demo","url":"#demo"},"buttons_3":{"text":"How it works","url":"#how-it-works"},"buttons_4":{"text":"Free and Pro","url":"#compare"}},"plans":{"main_name":"Free plugin","main_price":"$0","main_period":"forever","main_note":"The whole plugin, with no locked features.","main_points":"Voice and text chat on your site\nBookings, hand-offs and a Leads inbox\nEmail, Telegram and n8n alerts\nWooCommerce product cards\nFree or paid AI models","main_button":{"text":"Get early access","url":"/contact"},"next_name":"Pro add-on","next_price":"Coming soon","next_note":"A separate add-on for more channels, natural voices and payments.","next_points":"Natural voices\nWhatsApp, Messenger and Instagram\nCalendar booking and payments\nWhite label and agency mode","next_button":{"text":"Tell me when it is ready","url":"/contact"}},"why":{"heading":"Why choose SoftVolt AI Voice Agent?","paragraphs_1":{"text":"Most chat plugins answer questions. This one sells. It asks one question at a time, recommends the services or products that fit, collects the details you choose in the order you choose, confirms them and books the job — then hands you a lead you can act on."},"paragraphs_2":{"text":"It only uses what you give it: your services, prices, questions and pages. So it never makes up a price or a promise. When a visitor would rather speak to a person, it hands them over as a hot lead, with a note of what they wanted and what it already explained."},"paragraphs_3":{"text":"Visitors can simply talk to it. Speech runs in the visitor's own browser, so voice costs you nothing extra. Start on a free AI model, and move to a paid one when the leads justify it."},"points_1":{"title":"It sells, not just answers","text":"One question at a time, a recommendation that fits, then the booking."},"points_2":{"title":"It never invents","text":"Only your services, prices, questions and pages."},"points_3":{"title":"It knows when to hand over","text":"A person gets the visitor, with a note of what they wanted."},"points_4":{"title":"Voice at no extra cost","text":"Speech runs in the visitor's browser, not on a paid service."}},"steps":{"heading":"From install to your first lead, in five steps.","list_1":{"title":"Install and open Voice Agent","text":"Activate the plugin. The dashboard shows the setup steps, what is left to do, and a health check."},"list_2":{"title":"Connect an AI model","text":"Choose a free model (OpenRouter, Groq or Gemini) or paste a key for DeepSeek, OpenAI or Claude, then press Test connection. On WordPress 7, you can use the AI you already connected under Settings → Connectors."},"list_3":{"title":"Teach it your business","text":"Pick your kind of site and press Learn from my site. Check the services, prices and questions it found, add anything missing, and save."},"list_4":{"title":"Place the button","text":"The floating button is on by default — drag it into place in the live preview. Or use the header menu, the block, the widget or the shortcode."},"list_5":{"title":"Get the leads","text":"Visitors talk or type. Bookings and hand-offs are saved under Voice Agent → Leads and sent to you by email, Telegram or n8n."}},"guide":{"heading":"Set it up in ten minutes, step by step.","intro":"Every screen below is the real plugin, set up for an example plumbing business. Follow the steps in order and the agent is live on your site by the end.","steps_1":{"title":"Install and activate the plugin","text":"In WordPress go to Plugins → Add New, upload the plugin (or install it from WordPress.org once it is listed) and press Activate. A Voice Agent item appears in the admin menu.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/01-install.webp"},"steps_2":{"title":"Open the Voice Agent dashboard","text":"The dashboard shows whether the agent is live, what is left to set up, new leads, messages per day and a health check. Talk to your agent tries it right there, the way a visitor would.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/02-dashboard.webp"},"steps_3":{"title":"Connect an AI model","text":"On the AI model tab, pick a free provider (OpenRouter, Groq or Gemini) or a paid one (DeepSeek, OpenAI, Claude). Each has step-by-step instructions for getting a key. Paste the key and press Test connection. On WordPress 7 you can choose WordPress AI connection instead.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/03-ai-model.webp"},"steps_4":{"title":"Teach it your business","text":"On the Knowledge tab, choose your kind of site and press Learn from my site: it reads your pages, shop and booking plugin and fills in your services, prices and common questions. Check them, drag them into order, and save.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/04-knowledge.webp"},"steps_5":{"title":"Choose how it talks and listens","text":"On Chat & voice, set the greeting, the quick replies, the details it collects before booking, and the language it listens and speaks in.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/05-chat.webp"},"steps_6":{"title":"Decide where leads go","text":"On Alerts, turn on email (replies go straight to the visitor), Telegram through your own bot, or a webhook for n8n, Make or Zapier. Send a test to check each one.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/06-alerts.webp"},"steps_7":{"title":"Place the button","text":"On Look & placement, drag the floating button into place in the live preview and pick its colours. You can also put it in your header menu, drop the Voice Agent Button block anywhere, or use the shortcode [softvolt_voice_agent].","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/07-placement.webp"},"steps_8":{"title":"Visitors talk or type","text":"On your site, visitors tap the button and ask by voice or text. The agent answers from your facts, recommends what fits, collects the details and books the job — or hands them to a person.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/08-on-site.webp"},"steps_9":{"title":"In a shop, it shows products","text":"With WooCommerce, the agent searches your live products and shows them as cards with the price, stock and an Add to cart button. Customers pay at your normal checkout.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/09-shop.webp"},"steps_10":{"title":"Every lead lands in WordPress","text":"Voice Agent → Leads lists every booking and hand-off with its status. Filter by status, and export them to CSV when you need them elsewhere.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/10-leads.webp"},"steps_11":{"title":"Open a lead and follow it up","text":"Each lead keeps the visitor's details, what they wanted and the whole conversation. Set its status and add notes as you follow it up.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/11-lead.webp"},"steps_12":{"title":"Optional: send leads on with n8n","text":"The n8n tab has a ready-made workflow to import and a guide to hosting n8n for free, so leads can go on to Google Sheets, a CRM or WhatsApp.","image":"https://www.softvoltai.com/guides/softvolt-ai-voice-agent/12-n8n.webp"}},"help":{"heading":"You are not on your own with it.","list_1":{"title":"Step-by-step guides in the plugin","text":"Every AI provider comes with instructions for getting a key and a Test connection button, and the dashboard's health check points to anything that needs fixing.","link_text":"","link_url":""},"list_2":{"title":"A ready-made n8n workflow","text":"Import it to send leads on to Google Sheets, a CRM or WhatsApp. A guide to hosting n8n for free (Northflank with Supabase) comes with it.","link_text":"","link_url":""},"list_3":{"title":"Help from the team that built it","text":"Stuck, or want it set up for you? We build WordPress sites for agencies every day, and we answer our own messages.","link_text":"Ask us","link_url":"/contact"}},"features":{"heading":"Everything in the free plugin.","list_1":{"title":"Voice and text chat","text":"Visitors talk or type. The agent listens, answers and reads its reply aloud, using the speech features built into the visitor's browser."},"list_2":{"title":"Answers from your facts","text":"It uses only the services, prices, questions and pages you add, so it never makes up a price or a promise."},"list_3":{"title":"Books services and appointments","text":"It collects the details you choose, in your order, confirms them and saves the booking. For a local service, a phone number is enough."},"list_4":{"title":"Hands off to a person","text":"When a visitor asks for a person, stays unsure or asks something it cannot answer, it saves a hot lead with a summary for you."},"list_5":{"title":"WooCommerce product cards","text":"In a shop it searches your live products and shows them as cards with the price, stock and an Add to cart button."},"list_6":{"title":"Learn from my site","text":"It reads your About, Services, FAQ and Contact pages, your shop and your booking plugin, and fills in the agent's knowledge for you to check."},"list_7":{"title":"Searches your pages","text":"During a chat it can look through your published pages, so answers about opening hours or delivery match what your site says."},"list_8":{"title":"Fits any kind of site","text":"Presets for services and agencies, local appointments, online shops and information sites change its questions, labels and greeting to suit."},"list_9":{"title":"Free and paid AI models","text":"OpenRouter, Groq and Gemini free tiers; DeepSeek, OpenAI and Claude; or any OpenAI-compatible service, including a model you run yourself."},"list_10":{"title":"WordPress AI connection","text":"On WordPress 7.0 or later it can use the AI provider you connected under Settings → Connectors, with no second key to paste."},"list_11":{"title":"31 languages","text":"Choose the language it listens and speaks in, from English and Bengali to Arabic, Spanish, Hindi and Japanese."},"list_12":{"title":"A Leads inbox","text":"Every booking and hand-off is saved in WordPress with its conversation. Set a status, add notes, export to CSV."},"list_13":{"title":"Email, Telegram and n8n alerts","text":"Get each lead by email (replies go to the visitor), by Telegram through your own bot, or as JSON to n8n, Make or Zapier."},"list_14":{"title":"Place it anywhere","text":"A floating button you drag into place, a header menu button, a block, a widget, a menu item, a shortcode or any link to #svava-open."},"list_15":{"title":"A dashboard that shows what matters","text":"Whether the agent is live, new leads, messages per day, the latest leads, and a Talk to your agent button to try it yourself."},"list_16":{"title":"Private by design","text":"API keys are stored encrypted and never reach the browser. Only administrators can see, edit or export leads."},"list_17":{"title":"Protects your AI credit","text":"A limit per visitor and a daily message cap, both yours to set, keep your AI bill predictable."},"list_18":{"title":"Works with your setup","text":"Caching plugins, page builders, block and classic themes. If a security plugin blocks the REST API, it switches to admin-ajax on its own."}},"compare":{"heading":"Free and Pro, side by side.","text":"Pro is a separate add-on we are building now. Everything in the free plugin stays free and keeps working without it.","rows_1":{"label":"Chat and voice agent on your site","free":"yes","pro":"yes"},"rows_2":{"label":"Free and paid AI models, or your WordPress AI connection","free":"yes","pro":"yes"},"rows_3":{"label":"Bookings, hand-offs and the Leads inbox","free":"yes","pro":"yes"},"rows_4":{"label":"Email, Telegram and n8n alerts","free":"yes","pro":"yes"},"rows_5":{"label":"WooCommerce product search with cards","free":"yes","pro":"yes"},"rows_6":{"label":"Learn from your pages, drag-and-drop settings","free":"yes","pro":"yes"},"rows_7":{"label":"Natural voices","free":"no","pro":"yes"},"rows_8":{"label":"WhatsApp, Messenger and Instagram","free":"no","pro":"yes"},"rows_9":{"label":"Calendar booking and reminders","free":"no","pro":"yes"},"rows_10":{"label":"Payments in the chat","free":"no","pro":"yes"},"rows_11":{"label":"Live inbox and analytics","free":"no","pro":"yes"},"rows_12":{"label":"White label and agency mode","free":"no","pro":"yes"},"rows_13":{"label":"AI included, no key needed","free":"no","pro":"yes"},"pro_heading":"What Pro will add","pro_list_1":{"title":"Natural voices","text":"Human-sounding voices and sharper speech recognition, Bengali included, in every browser."},"pro_list_2":{"title":"WhatsApp, Messenger and Instagram","text":"The same agent answers customers in the apps they already use, with the same knowledge and bookings."},"pro_list_3":{"title":"Real calendar booking","text":"Books real free slots from Google Calendar and sends reminders by SMS or WhatsApp."},"pro_list_4":{"title":"Payments in the chat","text":"Deposits and payment links with bKash, SSLCommerz, Stripe or PayPal, and order status for WooCommerce."},"pro_list_5":{"title":"Live inbox","text":"Watch conversations as they happen and take over from the agent whenever you want."},"pro_list_6":{"title":"Analytics","text":"Chats, bookings and sales over time, and the questions your agent could not answer yet."},"pro_list_7":{"title":"Learns from documents","text":"PDFs, price lists and your whole site, read again every day so answers stay current."},"pro_list_8":{"title":"CRM connections","text":"Leads go straight to HubSpot, Zoho or Google Sheets, without setting up n8n."},"pro_list_9":{"title":"White label and agency mode","text":"Your own brand on the agent, and many client sites managed from one place."},"pro_list_10":{"title":"AI included","text":"A monthly plan with the AI built in, so there is no API key to set up."}},"info":{"heading":"The technical facts.","rows_1":{"label":"Version","value":"1.0.0"},"rows_2":{"label":"Price","value":"Free. A Pro add-on is coming."},"rows_3":{"label":"Where to get it","value":"WordPress.org listing coming soon. Until then, ask us for early access."},"rows_4":{"label":"Requires WordPress","value":"6.3 or later"},"rows_5":{"label":"Tested up to","value":"WordPress 7.1"},"rows_6":{"label":"Requires PHP","value":"7.4 or later"},"rows_7":{"label":"Licence","value":"GPLv2 or later"},"rows_8":{"label":"Voice","value":"Chrome, Edge and Safari on computers and phones, over HTTPS. Every other browser gets the text chat."},"rows_9":{"label":"Voice languages","value":"31 languages, 39 regional options. Which ones work depends on the visitor's browser."},"rows_10":{"label":"AI providers","value":"OpenRouter, Groq, Google Gemini, DeepSeek, OpenAI, Anthropic Claude, any OpenAI-compatible service, or the WordPress AI Client"},"rows_11":{"label":"Alerts","value":"Email, Telegram, and a webhook for n8n, Make or Zapier"},"rows_12":{"label":"Placement","value":"Floating button, header menu, block, widget, menu item, shortcode [softvolt_voice_agent]"},"rows_13":{"label":"Works with","value":"WooCommerce, block and classic themes, Elementor and other page builders, caching plugins"},"rows_14":{"label":"Your data","value":"Leads stay in your own WordPress database. API keys are stored encrypted."}},"faq":{"heading":"Questions people ask first.","list_1":{"q":"Is the plugin free?","a":"Yes. The plugin is free and complete. You pay nothing unless you choose a paid AI provider, and then you pay that provider directly for what you use."},"list_2":{"q":"When can I download it?","a":"We are preparing it for the WordPress.org plugin directory. Until it is listed there, ask for early access and we will send it to you."},"list_3":{"q":"How does it know what my site sells?","a":"Choose your kind of site (a shop, a local service, an agency, a blog) and press Learn from my site. It reads your pages and your shop and proposes what the agent should know; you check it, change anything, and save. With WooCommerce it searches your live products during the chat, so new products and prices are used straight away."},"list_4":{"q":"Does it take payments?","a":"Not in the free plugin. In a shop it adds products to the cart and customers pay at your own checkout; for a service it saves a booking request and alerts you. Payments in the chat are planned for Pro."},"list_5":{"q":"Which AI model should I choose?","a":"To try it, start with a free one: Groq is very fast, which suits voice. For a business site, a low-cost paid model such as DeepSeek gives the most reliable bookings. You can switch at any time."},"list_6":{"q":"Can it use the AI I connected in WordPress?","a":"Yes, on WordPress 7.0 or later. Connect a provider under Settings → Connectors, then choose WordPress AI connection in the plugin. WordPress keeps the key; the plugin never sees it."},"list_7":{"q":"Does voice cost anything?","a":"No. Speech is handled by the visitor's browser, not by a paid speech service. Only the text of the conversation goes to your AI provider."},"list_8":{"q":"Which browsers support voice?","a":"Chrome, Edge and Safari, on computers and phones. Your site must use HTTPS for the microphone. In other browsers the text chat works as normal."},"list_9":{"q":"Where are leads stored?","a":"In your own WordPress database, under Voice Agent → Leads, with the conversation that led to them. You can set a status, add notes and export them as CSV."},"list_10":{"q":"Does it work with Elementor and other page builders?","a":"Yes. Add the shortcode [softvolt_voice_agent] with the builder's shortcode element, or give any button the CSS class svava-open."},"list_11":{"q":"Does it work with caching plugins?","a":"Yes. The chat needs no nonce, so cached pages keep working. And if a security plugin turns off the REST API for visitors, the agent switches to admin-ajax on its own."},"list_12":{"q":"Is there a Pro version?","a":"Pro is being built as a separate add-on: WhatsApp and Messenger, natural voices, calendar booking, payments in the chat and tools for agencies. Everything in the free plugin stays free and keeps working without it."}},"cta":{"pill":"Custom AI agents","heading":"Need an agent built around your business?","accent":"We build those too.","lede":"Custom AI agents, integrations and automation, delivered under your brand. Send the brief and get a written scope."}}}]}
JSON);
}

/* ==========================================================================
   Products
   ========================================================================== */

/**
 * Our Products: the plugins and themes in the site's "Our Products" menu, on
 * /products and on each product's own page.
 *
 * A product is its title (the name), its Featured image (the icon), a Product
 * group (WordPress plugins, WordPress themes…) and one field group laid out
 * the way its page reads — a tab per section, generated like the page copy
 * from the front-end repo (content/copy/product.ts → product-copy-data.php),
 * so the fields here and the fields the site reads can never drift.
 *
 * The first time an editor opens wp-admin after this ships, the Voice Agent
 * is added as the first product, with every field filled in, together with
 * the two product groups and the page that holds the /products words.
 */

/** The product fields, decoded once per request. */
function softvolt_product_copy(): array
{
    static $template = null;
    if ($template === null) {
        $decoded  = defined('SOFTVOLT_PRODUCT_COPY') ? json_decode((string) SOFTVOLT_PRODUCT_COPY, true) : null;
        $template = is_array($decoded) ? $decoded : [];
    }
    return $template;
}

add_action('acf/init', static function (): void {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }
    $template = softvolt_product_copy();
    if (!$template) {
        return;
    }

    $fields = [];
    $number = 0;
    foreach ($template['sections'] as $section) {
        $number++;
        $prefix = 'field_svp_' . $section['key'];

        $fields[] = [
            'key'       => $prefix . '__tab',
            'label'     => $number . ' · ' . $section['title'],
            'name'      => '',
            'type'      => 'tab',
            'placement' => 'left',
            'endpoint'  => 0,
        ];

        $sub = [];
        foreach ($section['fields'] as $field) {
            if ($field['kind'] === 'items') {
                array_push($sub, ...softvolt_page_copy_items($prefix, $field));
            } else {
                $sub[] = softvolt_page_copy_field($prefix, $field);
            }
        }

        $fields[] = [
            'key'          => $prefix,
            'label'        => (string) $section['title'],
            // prefixed like the page groups: ACF finds a top-level field by name alone in some lookups
            'name'         => 'svp_' . $section['key'],
            'type'         => 'group',
            'instructions' => (string) ($section['help'] ?? ''),
            'layout'       => 'block',
            'sub_fields'   => $sub,
        ];
    }

    acf_add_local_field_group([
        'key'                   => 'group_svp_product',
        'title'                 => 'Product — everything on its page',
        'fields'                => $fields,
        'location'              => [[['param' => 'post_type', 'operator' => '==', 'value' => 'sv_product']]],
        'menu_order'            => 0,
        'position'              => 'acf_after_title',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen'        => ['the_content', 'excerpt', 'discussion', 'comments', 'format', 'categories', 'tags', 'send-trackbacks'],
        'active'                => true,
        // read all at once through productCopy below, like the page groups
        'show_in_rest'          => 0,
        'show_in_graphql'       => 0,
    ]);
});

/** Everything written on one product, as JSON: section => field => value, list rows as "list_1"… */
function softvolt_product_copy_values(int $post_id): array
{
    $out = [];
    if (!function_exists('get_field')) {
        return $out;
    }
    foreach (softvolt_product_copy()['sections'] ?? [] as $section) {
        $value                         = get_field('svp_' . $section['key'], $post_id);
        $out[(string) $section['key']] = is_array($value) ? $value : new stdClass();
    }
    return $out;
}

add_action('graphql_register_types', static function (): void {
    register_graphql_field('SvProduct', 'productCopy', [
        'type'        => 'String',
        'description' => __('Everything on a product\'s page, as JSON: section => field => value.', 'softvolt-headless'),
        'resolve'     => static fn ($post): string => (string) wp_json_encode(softvolt_product_copy_values((int) $post->databaseId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
});

/** A note at the top of the edit screen, so nobody goes looking for a content editor. */
add_action('edit_form_after_title', static function (WP_Post $post): void {
    if ($post->post_type !== 'sv_product') {
        return;
    }
    echo '<div class="notice notice-info inline" style="margin:12px 0 0"><p>'
        . esc_html__('The title is the product\'s name. Its icon is the Icon box (a square picture, 256 px or larger), and Product groups puts it under WordPress plugins or WordPress themes. Everything on its page is in the tabs below, in the order the page reads; an empty field hides that part of the page. Publish, and the product appears in the Our Products menu, on /products and at /products/its-slug. The order in the menu is the Order box (lowest first).', 'softvolt-headless')
        . '</p></div>';
});

/** Renaming or adding a group changes the menu on every page. */
foreach (['created_product_group', 'edited_product_group', 'delete_product_group'] as $softvolt_product_group_hook) {
    add_action($softvolt_product_group_hook, static function (): void {
        softvolt_revalidate(['/', '/products'], ['wp:all', 'wp:sv_product']);
    });
}

/**
 * Seeds the Voice Agent, the two groups and the /products page, once. The
 * option is set even when products already exist, so a product deleted on
 * purpose never comes back.
 */
add_action('admin_init', static function (): void {
    if (get_option('softvolt_products_seeded') || !current_user_can('edit_others_posts') || !function_exists('update_field') || !defined('SOFTVOLT_PRODUCT_SEED')) {
        return;
    }
    update_option('softvolt_products_seeded', SOFTVOLT_HEADLESS_VERSION, false);

    $seed = json_decode((string) SOFTVOLT_PRODUCT_SEED, true);
    if (!is_array($seed)) {
        return;
    }

    $term_ids = [];
    foreach ((array) ($seed['groups'] ?? []) as $group) {
        $found = term_exists((string) $group['slug'], 'product_group');
        if (!$found) {
            $found = wp_insert_term((string) $group['name'], 'product_group', ['slug' => (string) $group['slug'], 'description' => (string) $group['description']]);
        }
        if (!is_wp_error($found)) {
            $term_ids[(string) $group['slug']] = (int) (is_array($found) ? $found['term_id'] : $found);
        }
    }

    // the page that holds the /products words (its field group attaches by slug)
    if (!get_page_by_path('products')) {
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Our Products', 'post_name' => 'products']);
    }

    $existing = get_posts(['post_type' => 'sv_product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids']);
    if ($existing) {
        return;
    }
    foreach ((array) ($seed['products'] ?? []) as $product) {
        $post_id = wp_insert_post([
            'post_type'   => 'sv_product',
            'post_status' => 'publish',
            'post_title'  => (string) $product['title'],
            'post_name'   => (string) $product['slug'],
            'menu_order'  => (int) ($product['order'] ?? 0),
        ]);
        if (!$post_id || is_wp_error($post_id)) {
            continue;
        }
        $group = (string) ($product['group'] ?? '');
        if (isset($term_ids[$group])) {
            wp_set_object_terms((int) $post_id, [$term_ids[$group]], 'product_group');
        }
        foreach ((array) $product['values'] as $section => $values) {
            if ($section === 'guide') {
                continue; // its screenshots are copied in by the guide seeder below
            }
            update_field('field_svp_' . $section, $values, (int) $post_id);
        }
    }
});

/** A picture copied in from an address earlier, found by that address — so a retry never duplicates it. */
function softvolt_sideloaded_image(string $url, int $post_id, string $title): int
{
    $existing = get_posts([
        'post_type'   => 'attachment',
        'post_status' => 'inherit',
        'meta_key'    => '_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery -- once, on seeding
        'meta_value'  => $url,          // phpcs:ignore WordPress.DB.SlowDBQuery
        'fields'      => 'ids',
        'numberposts' => 1,
    ]);
    if ($existing) {
        return (int) $existing[0];
    }
    $id = media_sideload_image($url, $post_id, $title, 'id');
    return is_wp_error($id) ? 0 : (int) $id;
}

/**
 * Fills a seeded product's empty setup guide once its screenshots are on the
 * live site: each picture is copied into the media library, then the rows are
 * saved. Until every picture has arrived it tries again on a later admin
 * visit, at most every ten minutes; after that, never again. A guide an
 * editor has already written is left alone.
 */
add_action('admin_init', static function (): void {
    if (get_option('softvolt_products_guides_seeded') || get_transient('softvolt_products_guides_wait') || !current_user_can('upload_files') || !function_exists('update_field') || !defined('SOFTVOLT_PRODUCT_SEED')) {
        return;
    }
    set_transient('softvolt_products_guides_wait', 1, 10 * MINUTE_IN_SECONDS);
    $seed = json_decode((string) SOFTVOLT_PRODUCT_SEED, true);
    if (!is_array($seed)) {
        return;
    }
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $done = true;
    foreach ((array) ($seed['products'] ?? []) as $product) {
        $guide = $product['values']['guide'] ?? null;
        $post  = get_page_by_path((string) $product['slug'], OBJECT, 'sv_product');
        if (!is_array($guide) || !$post) {
            continue;
        }
        $current = get_field('svp_guide', $post->ID);
        if (is_array($current) && !empty($current['steps_1']['title'])) {
            continue;
        }
        foreach ($guide as $key => $row) {
            if (!is_array($row) || empty($row['image'])) {
                continue;
            }
            $id = softvolt_sideloaded_image((string) $row['image'], (int) $post->ID, (string) ($row['title'] ?? ''));
            if (!$id) {
                $done = false;
                continue 2; // this product waits for the next try
            }
            $guide[$key]['image'] = $id;
        }
        update_field('field_svp_guide', $guide, (int) $post->ID);
        softvolt_revalidate(softvolt_paths_for_post((int) $post->ID), softvolt_tags_for_post((int) $post->ID));
    }
    if ($done) {
        update_option('softvolt_products_guides_seeded', SOFTVOLT_HEADLESS_VERSION, false);
    }
});

/* ==========================================================================
   Fields
   ========================================================================== */

/**
 * ACF field groups, registered in PHP rather than saved in the database.
 *
 * Two reasons: the field definitions belong in version control next to the
 * front-end types that consume them, and a new environment then has the right
 * fields the moment the plugin is activated — nothing to export or import.
 *
 * Lists are textareas, one item per line: the free ACF has no repeater, and
 * a line per item is what an editor would type anyway. `softvolt_lines()`
 * turns them back into arrays for the front end.
 */

add_action('acf/init', static function (): void {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    $where = static fn (string $type): array => [[['param' => 'post_type', 'operator' => '==', 'value' => $type]]];

    // ---------------------------------------------------------------- service
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_service',
        'Service',
        'serviceFields',
        ['Service'],
        $where('service'),
        [
            softvolt_field(['key' => 'field_sv_service_h1', 'label' => 'Page heading (H1)', 'name' => 'heading', 'type' => 'text', 'instructions' => 'The commercial phrase, e.g. "White-label WordPress development". The post title stays the short name used in lists.', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_service_summary', 'label' => 'Summary', 'name' => 'summary', 'type' => 'textarea', 'rows' => 2, 'instructions' => 'One line, shown on service cards.', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_service_intro', 'label' => 'Intro', 'name' => 'intro', 'type' => 'textarea', 'rows' => 4, 'instructions' => 'Two or three sentences: what it is, who sends this brief, what they get.', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_service_deliverables', 'label' => 'Deliverables', 'name' => 'deliverables', 'type' => 'textarea', 'rows' => 8, 'instructions' => 'One per line. Concrete and checkable — each one appears in the scope with a price against it.']),
            softvolt_field(['key' => 'field_sv_service_signals', 'label' => 'When to send this brief', 'name' => 'signals', 'type' => 'textarea', 'rows' => 6, 'instructions' => 'One per line.']),
            softvolt_field(['key' => 'field_sv_service_stack', 'label' => 'Tooling', 'name' => 'stack', 'type' => 'textarea', 'rows' => 5, 'instructions' => 'One per line.']),
            softvolt_field(['key' => 'field_sv_service_seo', 'label' => 'SEO description', 'name' => 'seo_description', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 160, 'instructions' => 'Under 160 characters, or search results will cut it off.']),
            softvolt_field(['key' => 'field_sv_service_agencies', 'label' => 'Agency types', 'name' => 'agency_types', 'type' => 'relationship', 'post_type' => ['agency_type'], 'filters' => ['search'], 'return_format' => 'id', 'instructions' => 'The agencies that send this brief most often, most relevant first.']),
        ]
    ));

    // ------------------------------------------------------------ agency type
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_agency_type',
        'Agency type',
        'agencyTypeFields',
        ['AgencyType'],
        $where('agency_type'),
        [
            softvolt_field(['key' => 'field_sv_agency_problem', 'label' => 'The problem', 'name' => 'problem', 'type' => 'textarea', 'rows' => 2, 'required' => 1, 'instructions' => 'What is blocking this kind of agency, in one line.']),
            softvolt_field(['key' => 'field_sv_agency_relief', 'label' => 'What changes', 'name' => 'relief', 'type' => 'textarea', 'rows' => 2, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_agency_intro', 'label' => 'Intro', 'name' => 'intro', 'type' => 'textarea', 'rows' => 4, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_agency_workflow', 'label' => 'How the engagement runs', 'name' => 'workflow', 'type' => 'textarea', 'rows' => 6, 'instructions' => 'One step per line.']),
            softvolt_field(['key' => 'field_sv_agency_services', 'label' => 'Services that fit', 'name' => 'services', 'type' => 'relationship', 'post_type' => ['service'], 'filters' => ['search'], 'return_format' => 'id', 'instructions' => 'In order of relevance.']),
            softvolt_field(['key' => 'field_sv_agency_seo', 'label' => 'SEO description', 'name' => 'seo_description', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 160]),
        ]
    ));

    // ------------------------------------------------------------- case study
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_case_study',
        'Case study',
        'caseStudyFields',
        ['CaseStudy'],
        $where('case_study'),
        [
            softvolt_field(['key' => 'field_sv_case_client', 'label' => 'Client', 'name' => 'client', 'type' => 'text', 'required' => 1, 'instructions' => 'What the client is, not who: "UK aggregates supplier".']),
            softvolt_field(['key' => 'field_sv_case_role', 'label' => 'Our role', 'name' => 'role', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_case_summary', 'label' => 'Summary', 'name' => 'summary', 'type' => 'textarea', 'rows' => 4, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_case_delivered', 'label' => 'What shipped', 'name' => 'delivered', 'type' => 'textarea', 'rows' => 8, 'instructions' => 'One per line. Facts only — no metric we cannot show.']),
            softvolt_field(['key' => 'field_sv_case_stack', 'label' => 'Stack', 'name' => 'stack', 'type' => 'textarea', 'rows' => 5, 'instructions' => 'One per line.']),
            softvolt_field(['key' => 'field_sv_case_url', 'label' => 'Live URL', 'name' => 'live_url', 'type' => 'url', 'instructions' => 'Leave empty when the client asked not to be named — and remove the featured image too, since a screenshot carries their brand.']),
        ]
    ));

    // ------------------------------------------------------ case study story
    /*
     * A box of its own, so the front end can ask for it separately: an install
     * without it still serves the case studies, just without the story.
     */
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_case_story',
        'Story',
        'caseStudyStory',
        ['CaseStudy'],
        $where('case_study'),
        [
            softvolt_field(['key' => 'field_sv_story_overview', 'label' => 'Overview — how the project was done', 'name' => 'overview', 'type' => 'textarea', 'rows' => 6, 'new_lines' => '', 'instructions' => 'One paragraph per line. Leave empty to keep the draft written in the front-end repo.']),
            softvolt_field(['key' => 'field_sv_story_challenges', 'label' => 'What made it complex', 'name' => 'challenges', 'type' => 'textarea', 'rows' => 6, 'new_lines' => '', 'instructions' => 'One challenge per line.']),
            softvolt_field(['key' => 'field_sv_story_solutions', 'label' => 'How we solved it', 'name' => 'solutions', 'type' => 'textarea', 'rows' => 6, 'new_lines' => '', 'instructions' => 'One per line, in the same order: line 1 answers challenge 1, line 2 answers challenge 2.']),
            softvolt_field(['key' => 'field_sv_story_outcome', 'label' => 'How it was completed', 'name' => 'outcome', 'type' => 'textarea', 'rows' => 4, 'new_lines' => '', 'instructions' => 'One paragraph per line.']),
            softvolt_field(['key' => 'field_sv_story_review_quote', 'label' => 'Client review', 'name' => 'review_quote', 'type' => 'textarea', 'rows' => 4, 'new_lines' => '', 'instructions' => 'Exactly as the client wrote it. Shown last on the page, and only when the name and the permission below are filled in.']),
            softvolt_field(['key' => 'field_sv_story_review_name', 'label' => 'Reviewer — name', 'name' => 'review_name', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_story_review_role', 'label' => 'Reviewer — role', 'name' => 'review_role', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_story_review_company', 'label' => 'Reviewer — company', 'name' => 'review_company', 'type' => 'text', 'instructions' => 'Leave empty for a client who asked not to be named.']),
            softvolt_field(['key' => 'field_sv_story_review_consent', 'label' => 'Permission on record', 'name' => 'review_consent', 'type' => 'text', 'instructions' => 'When and how they agreed to the review appearing, e.g. "Email, 2026-11-18". No permission, no publication.']),
        ]
    ));

    // ----------------------------------------------------------- process step
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_process_step',
        'Process step',
        'processStepFields',
        ['ProcessStep'],
        $where('process_step'),
        [
            softvolt_field(['key' => 'field_sv_step_id', 'label' => 'Key', 'name' => 'step_key', 'type' => 'text', 'required' => 1, 'instructions' => 'Stable id the front end matches on: brief, scope, production, qa, delivery.']),
            softvolt_field(['key' => 'field_sv_step_turnaround', 'label' => 'Turnaround', 'name' => 'turnaround', 'type' => 'text', 'required' => 1, 'instructions' => 'A published commitment. Only what we will honour.']),
            softvolt_field(['key' => 'field_sv_step_summary', 'label' => 'Summary', 'name' => 'summary', 'type' => 'textarea', 'rows' => 3, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_step_artefact', 'label' => 'Artefact', 'name' => 'artefact', 'type' => 'text', 'instructions' => 'Which document this step leaves behind: brief, scope, staging, qa, handover.']),
        ]
    ));

    // ------------------------------------------------------------------- plan
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_plan',
        'Plan',
        'planFields',
        ['Plan'],
        $where('plan'),
        [
            softvolt_field(['key' => 'field_sv_plan_id', 'label' => 'Key', 'name' => 'plan_key', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_plan_best_for', 'label' => 'Best for', 'name' => 'best_for', 'type' => 'textarea', 'rows' => 2, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_plan_includes', 'label' => 'Includes', 'name' => 'includes', 'type' => 'textarea', 'rows' => 6, 'instructions' => 'One per line.']),
            softvolt_field(['key' => 'field_sv_plan_price', 'label' => 'Price from', 'name' => 'price_from', 'type' => 'text', 'instructions' => 'Leave empty for a quote-only tier — the front end then shows "Let us talk".']),
            softvolt_field(['key' => 'field_sv_plan_period', 'label' => 'Period', 'name' => 'period', 'type' => 'text', 'instructions' => 'e.g. /month']),
            softvolt_field(['key' => 'field_sv_plan_badge', 'label' => 'Badge', 'name' => 'badge', 'type' => 'text', 'instructions' => 'Optional, and only something we can stand behind.']),
        ]
    ));

    // -------------------------------------------------------------------- faq
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_faq',
        'Answer',
        'faqFields',
        ['Faq'],
        $where('faq'),
        [
            softvolt_field(['key' => 'field_sv_faq_answer', 'label' => 'Answer', 'name' => 'answer', 'type' => 'textarea', 'rows' => 6, 'required' => 1, 'instructions' => 'The question is the post title.']),
        ]
    ));

    // --------------------------------------------------------------- promises
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_promise',
        'Commitment',
        'promiseFields',
        ['Promise'],
        $where('promise'),
        [
            softvolt_field(['key' => 'field_sv_promise_id', 'label' => 'Key', 'name' => 'promise_key', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_promise_detail', 'label' => 'Detail', 'name' => 'detail', 'type' => 'textarea', 'rows' => 3, 'required' => 1, 'instructions' => 'The label is the post title.']),
        ]
    ));

    // ---------------------------------------------------------------- clauses
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_clause',
        'Protection clause',
        'clauseFields',
        ['Clause'],
        $where('clause'),
        [
            softvolt_field(['key' => 'field_sv_clause_body', 'label' => 'Clause', 'name' => 'body', 'type' => 'textarea', 'rows' => 4, 'required' => 1, 'instructions' => 'The heading is the post title. This is contract language — keep it exact.']),
        ]
    ));

    // ------------------------------------------------------------------- team
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_team',
        'Team member',
        'teamFields',
        ['TeamMember'],
        $where('team_member'),
        [
            softvolt_field(['key' => 'field_sv_team_role', 'label' => 'Role', 'name' => 'role', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_team_headline', 'label' => 'Headline', 'name' => 'headline', 'type' => 'text', 'instructions' => 'One bold line: what this person owns.']),
            softvolt_field(['key' => 'field_sv_team_bio', 'label' => 'Bio', 'name' => 'bio', 'type' => 'textarea', 'rows' => 5]),
            softvolt_field(['key' => 'field_sv_team_quote', 'label' => 'Quote', 'name' => 'quote', 'type' => 'textarea', 'rows' => 3, 'instructions' => 'Their own words. Never write this for them.']),
            softvolt_field(['key' => 'field_sv_team_facts', 'label' => 'Facts', 'name' => 'facts', 'type' => 'textarea', 'rows' => 4, 'instructions' => 'One per line, shown as tags under the bio.']),
            softvolt_field(['key' => 'field_sv_team_linkedin', 'label' => 'LinkedIn', 'name' => 'linkedin', 'type' => 'url']),
        ]
    ));

    // ------------------------------------------------------------ testimonial
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_testimonial',
        'Testimonial',
        'testimonialFields',
        ['Testimonial'],
        $where('testimonial'),
        [
            softvolt_field(['key' => 'field_sv_quote_text', 'label' => 'Quote', 'name' => 'quote', 'type' => 'textarea', 'rows' => 4, 'required' => 1, 'instructions' => 'Exactly as the partner wrote it. Never edited for us.']),
            softvolt_field(['key' => 'field_sv_quote_name', 'label' => 'Name', 'name' => 'person_name', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_quote_role', 'label' => 'Role', 'name' => 'person_role', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_quote_agency', 'label' => 'Agency', 'name' => 'agency', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_quote_country', 'label' => 'Country', 'name' => 'country', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_quote_work', 'label' => 'What we delivered', 'name' => 'work', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_quote_consent', 'label' => 'Permission on record', 'name' => 'consent', 'type' => 'text', 'instructions' => 'When and how they agreed to appear, e.g. "Email, 2026-09-20". No permission, no publication.']),
        ]
    ));

    // ----------------------------------------------------------------- client
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_client',
        'Client',
        'clientFields',
        ['Client'],
        $where('client'),
        [
            softvolt_field(['key' => 'field_sv_client_country', 'label' => 'Country code', 'name' => 'country', 'type' => 'text', 'required' => 1, 'instructions' => 'Short: UK, US, BD.']),
            softvolt_field(['key' => 'field_sv_client_work', 'label' => 'What was delivered', 'name' => 'work', 'type' => 'text', 'required' => 1]),
            softvolt_field(['key' => 'field_sv_client_url', 'label' => 'Website', 'name' => 'url', 'type' => 'url']),
            softvolt_field(['key' => 'field_sv_client_featured', 'label' => 'Show on the globe', 'name' => 'featured', 'type' => 'true_false', 'ui' => 1, 'instructions' => 'Featured clients orbit the hero globe as round badges.']),
            softvolt_field(['key' => 'field_sv_client_logo_fill', 'label' => 'Logo fills the badge', 'name' => 'logo_fill', 'type' => 'true_false', 'ui' => 1, 'instructions' => 'On for a full-bleed coloured tile; off for a mark on white.']),
        ]
    ));

    // ------------------------------------- pages an editor adds in WordPress
    /*
     * The designed pages (Home, Services, About…) have a field group each, in
     * page-copy.php. Every other page — a policy, a landing page — is written
     * in the editor and gets just a banner and an optional intro band.
     */
    $editor_pages = [['param' => 'post_type', 'operator' => '==', 'value' => 'page']];
    foreach (softvolt_page_copy_ids() as $designed) {
        $editor_pages[] = ['param' => 'page', 'operator' => '!=', 'value' => (string) $designed];
    }
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_page',
        'Banner and intro',
        'pageFields',
        ['Page'],
        [$editor_pages],
        [
            softvolt_field(['key' => 'field_sv_page_eyebrow', 'label' => 'Small line above the headline', 'name' => 'eyebrow', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_heading', 'label' => 'Headline', 'name' => 'heading', 'type' => 'text', 'instructions' => 'Leave empty to use the page title.']),
            softvolt_field(['key' => 'field_sv_page_lede', 'label' => 'Paragraph under the headline', 'name' => 'lede', 'type' => 'textarea', 'rows' => 3, 'new_lines' => '']),
            softvolt_field(['key' => 'field_sv_page_intro_eyebrow', 'label' => 'Intro — small line above the heading', 'name' => 'intro_eyebrow', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_intro_title', 'label' => 'Intro — heading', 'name' => 'intro_title', 'type' => 'text', 'instructions' => 'The band under the banner. Leave it empty and the page has no intro band.']),
            softvolt_field(['key' => 'field_sv_page_intro_sub', 'label' => 'Intro — line under the heading', 'name' => 'intro_subtitle', 'type' => 'textarea', 'rows' => 2, 'new_lines' => '']),
            softvolt_field(['key' => 'field_sv_page_intro_body', 'label' => 'Intro — paragraphs', 'name' => 'intro_body', 'type' => 'textarea', 'rows' => 6, 'new_lines' => '', 'instructions' => 'One paragraph per line.']),
            softvolt_field(['key' => 'field_sv_page_fact_1_label', 'label' => 'Banner card 1 — small label', 'name' => 'fact_1_label', 'type' => 'text', 'instructions' => 'Up to three short facts shown as cards on the right of the banner, on large screens. Leave them empty and the banner shows when the page was last updated.']),
            softvolt_field(['key' => 'field_sv_page_fact_1_value', 'label' => 'Banner card 1 — fact', 'name' => 'fact_1_value', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_fact_2_label', 'label' => 'Banner card 2 — small label', 'name' => 'fact_2_label', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_fact_2_value', 'label' => 'Banner card 2 — fact', 'name' => 'fact_2_value', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_fact_3_label', 'label' => 'Banner card 3 — small label', 'name' => 'fact_3_label', 'type' => 'text']),
            softvolt_field(['key' => 'field_sv_page_fact_3_value', 'label' => 'Banner card 3 — fact', 'name' => 'fact_3_value', 'type' => 'text']),
        ]
    ));

    // ------------------------------------------------------------------ stack
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_stack',
        'Stack item',
        'stackFields',
        ['StackItem'],
        $where('stack_item'),
        [
            softvolt_field(['key' => 'field_sv_stack_group', 'label' => 'Group', 'name' => 'group', 'type' => 'text', 'required' => 1, 'instructions' => 'The column it sits under, e.g. "Front end". Items with the same group are shown together, in this order.']),
        ]
    ));

    // ------------------------------------------------------------- comparison
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_comparison',
        'Comparison row',
        'comparisonFields',
        ['ComparisonRow'],
        $where('comparison_row'),
        [
            softvolt_field(['key' => 'field_sv_cmp_inhouse', 'label' => 'In-house hire', 'name' => 'in_house', 'type' => 'textarea', 'rows' => 3, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_cmp_freelancer', 'label' => 'Freelancer', 'name' => 'freelancer', 'type' => 'textarea', 'rows' => 3, 'required' => 1]),
            softvolt_field(['key' => 'field_sv_cmp_us', 'label' => 'Us', 'name' => 'us', 'type' => 'textarea', 'rows' => 3, 'required' => 1, 'instructions' => 'Every line in this column is a public commitment. Only write what we will honour.']),
        ]
    ));

    // ----------------------------------------------------------------- clocks
    acf_add_local_field_group(softvolt_field_group(
        'group_softvolt_clock',
        'Clock',
        'clockFields',
        ['Clock'],
        $where('clock'),
        [
            softvolt_field(['key' => 'field_sv_clock_tz', 'label' => 'IANA time zone', 'name' => 'time_zone', 'type' => 'text', 'required' => 1, 'instructions' => 'e.g. Europe/London. The front end reads the live time from this.']),
            softvolt_field(['key' => 'field_sv_clock_short', 'label' => 'Short code', 'name' => 'short', 'type' => 'text', 'required' => 1, 'instructions' => 'Three letters, e.g. LON. The city name is the post title.']),
        ]
    ));
});

/* ==========================================================================
   Settings
   ========================================================================== */

/**
 * The site-wide settings the header, the footer and the schema are built from,
 * on a screen registered with the core Settings API.
 *
 * Deliberately not an ACF options page: options pages are an ACF Pro feature,
 * and the Settings API is what WordPress already ships. One option row holds
 * the lot, which keeps the GraphQL side to a single read.
 */

add_action('admin_menu', static function (): void {
    add_menu_page(
        'Headless settings',
        'Headless',
        'manage_options',
        'softvolt-headless',
        'softvolt_render_settings_page',
        'dashicons-rest-api',
        58
    );
});

/** The media library picker, for the two logo fields on this screen. */
add_action('admin_enqueue_scripts', static function (string $hook): void {
    if ($hook !== 'toplevel_page_softvolt-headless') {
        return;
    }
    wp_enqueue_media();
    wp_add_inline_script(
        'jquery-core',
        <<<'JS'
jQuery(function ($) {
    $('.softvolt-media').each(function () {
        var box = $(this);
        var input = box.find('input[type=hidden]');
        var preview = box.find('.softvolt-media-preview');
        var clear = box.find('.softvolt-media-clear');
        var frame;
        box.on('click', '.softvolt-media-pick', function (e) {
            e.preventDefault();
            frame = frame || wp.media({ title: 'Choose image', button: { text: 'Use this image' }, multiple: false });
            frame.off('select').on('select', function () {
                var item = frame.state().get('selection').first().toJSON();
                var url = (item.sizes && item.sizes.medium ? item.sizes.medium.url : item.url);
                input.val(item.id);
                preview.html('<img src="' + url + '" alt="" style="max-width:220px;height:auto;background:#1b211d;padding:8px;border-radius:6px" />');
                clear.prop('hidden', false);
            });
            frame.open();
        });
        box.on('click', '.softvolt-media-clear', function (e) {
            e.preventDefault();
            input.val('');
            preview.empty();
            clear.prop('hidden', true);
        });
    });
});
JS
    );
});

add_action('admin_init', static function (): void {
    register_setting('softvolt_headless_group', SOFTVOLT_SETTINGS_KEY, [
        'type'              => 'array',
        'sanitize_callback' => 'softvolt_sanitize_settings',
        'default'           => [],
        // the front end reads this through GraphQL, not through the REST options route
        'show_in_rest'      => false,
    ]);

    $sections = [
        'front_end' => ['Front end', 'Where the site actually lives, and the secret the two sides share.', ['site_url', 'revalidate_secret']],
        'identity'  => ['Brand identity', 'The name and the details the whole site is built from: the header, the footer, Google and the schema all read these.', ['brand_name', 'tagline', 'description', 'email', 'location', 'time_zone', 'utc_offset', 'markets']],
        'header'    => [
            'Header — the bar at the top of every page',
            'The menu itself (Services, Agency Solutions, Case Studies, About) is built at Appearance → Menus, in the "Header navigation" location. The logo, the button on the right and the two lines inside the Services menu are here.',
            ['logo', 'logo_dark', 'header_cta_label', 'header_cta_href', 'mega_resources_note', 'mega_footer_note'],
        ],
        'cta'       => ['Buttons that repeat across the site', 'The two buttons the banner, every closing band and the footer all use.', ['cta_primary_label', 'cta_primary_href', 'cta_secondary_label', 'cta_secondary_href', 'cal_url']],
        'footer'    => [
            'Footer — the dark band at the bottom of every page',
            'Its link columns are built at Appearance → Menus, in the "Footer navigation" location: a top-level item is a column and the items under it are its links. The small row beside the copyright is the "Legal links" menu. The logo is the one set under Header above.',
            ['footer_blurb', 'footer_note', 'social_links'],
        ],
        'forms'     => ['Forms', 'Contact Form 7 ids, so the front end can post to the right form.', ['cf7_brief_id', 'cf7_contact_id']],
        'consent'   => [
            'Cookie banner',
            'The banner visitors see on softvoltai.com. A plugin on this install cannot show it there — WordPress has no front end here — so the front end loads a script instead. Connect the CookieYes plugin to a free CookieYes account, register the site as www.softvoltai.com, and paste the script address it gives you.',
            ['cookie_script'],
        ],
        'comparison' => ['Comparison table', 'The one outside figure the home page quotes, and where a reader can check it.', ['comparison_source_label', 'comparison_source_url']],
    ];

    $schema = softvolt_settings_schema();
    foreach ($sections as $id => [$title, $blurb, $keys]) {
        add_settings_section(
            "softvolt_section_$id",
            $title,
            static fn () => printf('<p class="description">%s</p>', esc_html($blurb)),
            'softvolt-headless'
        );
        foreach ($keys as $key) {
            $field = $schema[$key] ?? null;
            if (!$field) {
                continue;
            }
            add_settings_field(
                "softvolt_field_$key",
                esc_html($field['label']),
                'softvolt_render_settings_field',
                'softvolt-headless',
                "softvolt_section_$id",
                ['key' => $key, 'field' => $field, 'label_for' => "softvolt_field_$key"]
            );
        }
    }
});

function softvolt_render_settings_field(array $args): void
{
    $key     = $args['key'];
    $field   = $args['field'];
    $value   = (string) softvolt_setting($key);
    $name    = SOFTVOLT_SETTINGS_KEY . "[$key]";
    $id      = "softvolt_field_$key";
    $locked  = ($key === 'site_url' && defined('SOFTVOLT_FRONTEND_URL')) || ($key === 'revalidate_secret' && defined('SOFTVOLT_REVALIDATE_SECRET'));

    switch ($field['type']) {
        case 'textarea':
        case 'lines':
            printf(
                '<textarea id="%s" name="%s" rows="%d" class="large-text code">%s</textarea>',
                esc_attr($id),
                esc_attr($name),
                $field['type'] === 'lines' ? 5 : 3,
                esc_textarea($value)
            );
            break;
        case 'password':
            printf('<input type="password" id="%s" name="%s" value="%s" class="regular-text" autocomplete="new-password" %s />', esc_attr($id), esc_attr($name), esc_attr($value), $locked ? 'disabled' : '');
            break;
        case 'media':
            $src = $value ? wp_get_attachment_image_url((int) $value, 'medium') : '';
            printf(
                '<div class="softvolt-media" data-field="%1$s">'
                    . '<input type="hidden" id="%1$s" name="%2$s" value="%3$s" />'
                    . '<p class="softvolt-media-preview">%4$s</p>'
                    . '<button type="button" class="button softvolt-media-pick">%5$s</button> '
                    . '<button type="button" class="button-link softvolt-media-clear"%6$s>%7$s</button>'
                . '</div>',
                esc_attr($id),
                esc_attr($name),
                esc_attr($value),
                $src ? sprintf('<img src="%s" alt="" style="max-width:220px;height:auto;background:#1b211d;padding:8px;border-radius:6px" />', esc_url($src)) : '',
                esc_html__('Choose image', 'softvolt-headless'),
                $value ? '' : ' hidden',
                esc_html__('Remove', 'softvolt-headless')
            );
            break;
        default:
            printf('<input type="text" id="%s" name="%s" value="%s" class="regular-text" %s />', esc_attr($id), esc_attr($name), esc_attr($value), $locked ? 'disabled' : '');
    }

    if ($locked) {
        printf('<p class="description">%s</p>', esc_html__('Set in wp-config.php, so this screen cannot change it.', 'softvolt-headless'));
    } elseif (!empty($field['help'])) {
        printf('<p class="description">%s</p>', esc_html($field['help']));
    }
}

function softvolt_sanitize_settings($input): array
{
    $schema = softvolt_settings_schema();
    $clean  = [];
    foreach ($schema as $key => $field) {
        $value = is_array($input) && isset($input[$key]) ? (string) $input[$key] : '';
        $clean[$key] = match ($field['type']) {
            'url'      => esc_url_raw(trim($value)),
            'media'    => $value === '' ? '' : (string) absint($value),
            'textarea',
            'lines'    => sanitize_textarea_field($value),
            default    => sanitize_text_field($value),
        };
    }
    return $clean;
}

function softvolt_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $front = softvolt_front_end_url();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Headless settings', 'softvolt-headless'); ?></h1>
        <p class="description">
            <?php esc_html_e('This install has no front end of its own. Everything below is read by the Next.js site through GraphQL.', 'softvolt-headless'); ?>
            <?php if ($front) : ?>
                <br /><strong><?php esc_html_e('Front end:', 'softvolt-headless'); ?></strong>
                <a href="<?php echo esc_url($front); ?>" target="_blank" rel="noopener"><?php echo esc_html($front); ?></a>
                &nbsp;·&nbsp;
                <a href="<?php echo esc_url(home_url('/graphql')); ?>" target="_blank" rel="noopener"><?php esc_html_e('GraphQL endpoint', 'softvolt-headless'); ?></a>
            <?php endif; ?>
        </p>
        <div class="card" style="max-width:820px;padding:4px 20px 16px">
            <h2><?php esc_html_e('Where everything on the site is edited', 'softvolt-headless'); ?></h2>
            <table class="widefat striped" style="margin-bottom:8px">
                <tbody>
                <?php
                $map = [
                    ['The words on a page', 'Pages → open the page. Each band of the page is a tab down the left, in the order a visitor reads them.', admin_url('edit.php?post_type=page')],
                    ['The header menu', 'Appearance → Menus → the menu in the "Header navigation" location.', admin_url('nav-menus.php')],
                    ['The footer columns', 'Appearance → Menus → "Footer navigation". A top-level item is a column; the items under it are its links.', admin_url('nav-menus.php')],
                    ['The small legal row', 'Appearance → Menus → "Legal links".', admin_url('nav-menus.php')],
                    ['The logo, the header button, the footer blurb', 'This screen, under Header and Footer below.', ''],
                    ['Services, agency types, case studies, plans, FAQs, commitments, protection clauses, process steps, the stack, the comparison table, the clocks, the team, the clients', 'Each has its own menu on the left. A card on a page is one of those items.', ''],
                    ['Every picture', 'Whichever item owns it: the featured image on a case study, on a client or on a post, and the photo on a team member — all chosen from the Media library.', admin_url('upload.php')],
                    ['The blog', 'Posts, as usual.', admin_url('edit.php')],
                ];
                foreach ($map as [$what, $where, $link]) :
                    ?>
                    <tr>
                        <td style="width:26%"><strong><?php echo esc_html($what); ?></strong></td>
                        <td>
                            <?php echo esc_html($where); ?>
                            <?php if ($link) : ?>
                                <a href="<?php echo esc_url($link); ?>">&nbsp;<?php esc_html_e('Open', 'softvolt-headless'); ?> &rarr;</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="description">
                <?php esc_html_e('A change is live within about a minute of pressing Update — the front end is told which page to rebuild.', 'softvolt-headless'); ?>
            </p>
        </div>

        <form action="options.php" method="post">
            <?php
            settings_fields('softvolt_headless_group');
            do_settings_sections('softvolt-headless');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

/* ==========================================================================
   Graphql
   ========================================================================== */

/**
 * The GraphQL surface the front end reads.
 *
 * WPGraphQL already exposes posts, pages, the content types in post-types.php,
 * their ACF fields and the nav menus. What it does not know about is the
 * settings screen — so `siteSettings` is registered here, shaped the way the
 * front end's own types are shaped rather than as a bag of strings.
 */

add_action('graphql_register_types', static function (): void {
    register_graphql_object_type('SoftVoltLink', [
        'description' => __('A label and where it points.', 'softvolt-headless'),
        'fields'      => [
            'label' => ['type' => 'String'],
            'href'  => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('SoftVoltImage', [
        'description' => __('A picture chosen in the media library.', 'softvolt-headless'),
        'fields'      => [
            'src'    => ['type' => 'String'],
            'alt'    => ['type' => 'String'],
            'width'  => ['type' => 'Int'],
            'height' => ['type' => 'Int'],
        ],
    ]);

    register_graphql_object_type('SoftVoltSettings', [
        'description' => __('Site-wide settings from the Headless screen: the header, the footer and the identity.', 'softvolt-headless'),
        'fields'      => [
            'brandName'    => ['type' => 'String'],
            'tagline'      => ['type' => 'String'],
            'description'  => ['type' => 'String'],
            'email'        => ['type' => 'String'],
            'location'     => ['type' => 'String'],
            'timeZone'     => ['type' => 'String'],
            'utcOffset'    => ['type' => 'String'],
            'calUrl'       => ['type' => 'String'],
            'siteUrl'      => ['type' => 'String'],
            'markets'      => ['type' => ['list_of' => 'String']],
            'footerBlurb'  => ['type' => 'String'],
            'footerNote'   => ['type' => 'String'],
            'socialLinks'  => ['type' => ['list_of' => 'SoftVoltLink']],
            'ctaPrimary'   => ['type' => 'SoftVoltLink'],
            'ctaSecondary' => ['type' => 'SoftVoltLink'],
            'headerCta'    => ['type' => 'SoftVoltLink'],
            'logo'         => ['type' => 'SoftVoltImage'],
            'logoDark'     => ['type' => 'SoftVoltImage'],
            'megaResourcesNote' => ['type' => 'String'],
            'megaFooterNote'    => ['type' => 'String'],
            'cf7BriefId'   => ['type' => 'String'],
            'recaptchaSiteKey' => ['type' => 'String'],
            'cookieScript' => ['type' => 'String'],
            'cf7ContactId' => ['type' => 'String'],
            'comparisonSource' => ['type' => 'SoftVoltLink'],
        ],
    ]);

    register_graphql_field('RootQuery', 'siteSettings', [
        'type'        => 'SoftVoltSettings',
        'description' => __('Everything on the Headless settings screen.', 'softvolt-headless'),
        'resolve'     => static function (): array {
            $social = [];
            foreach (softvolt_lines((string) softvolt_setting('social_links')) as $line) {
                $parts = array_map('trim', explode('|', $line, 2));
                if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                    $social[] = ['label' => $parts[0], 'href' => $parts[1]];
                }
            }

            return [
                'brandName'    => (string) softvolt_setting('brand_name'),
                'tagline'      => (string) softvolt_setting('tagline'),
                'description'  => (string) softvolt_setting('description'),
                'email'        => (string) softvolt_setting('email'),
                'location'     => (string) softvolt_setting('location'),
                'timeZone'     => (string) softvolt_setting('time_zone'),
                'utcOffset'    => (string) softvolt_setting('utc_offset'),
                'calUrl'       => (string) softvolt_setting('cal_url'),
                'siteUrl'      => softvolt_front_end_url(),
                'markets'      => softvolt_lines((string) softvolt_setting('markets')),
                'footerBlurb'  => (string) softvolt_setting('footer_blurb'),
                'footerNote'   => (string) softvolt_setting('footer_note'),
                'socialLinks'  => $social,
                'ctaPrimary'   => ['label' => (string) softvolt_setting('cta_primary_label'), 'href' => (string) softvolt_setting('cta_primary_href')],
                'ctaSecondary' => ['label' => (string) softvolt_setting('cta_secondary_label'), 'href' => (string) softvolt_setting('cta_secondary_href')],
                'headerCta'    => ['label' => (string) softvolt_setting('header_cta_label'), 'href' => (string) softvolt_setting('header_cta_href')],
                'logo'         => softvolt_setting_image('logo'),
                'logoDark'     => softvolt_setting_image('logo_dark'),
                'megaResourcesNote' => (string) softvolt_setting('mega_resources_note'),
                'megaFooterNote'    => (string) softvolt_setting('mega_footer_note'),
                'cf7BriefId'   => (string) softvolt_setting('cf7_brief_id'),
                // Contact Form 7 keeps the pair; only the site key is public, and the
                // front end needs it to ask Google for a token before it posts a form
                'recaptchaSiteKey' => softvolt_recaptcha_site_key(),
                'cookieScript' => (string) softvolt_setting('cookie_script'),
                'cf7ContactId' => (string) softvolt_setting('cf7_contact_id'),
                'comparisonSource' => ['label' => (string) softvolt_setting('comparison_source_label'), 'href' => (string) softvolt_setting('comparison_source_url')],
            ];
        },
    ]);

    /**
     * `menuOrder` is how an editor sequences these lists, and the front end
     * needs it to render them in that order. WPGraphQL exposes it on pages but
     * not on every content type, so it is added to each of ours.
     */
    foreach (softvolt_post_type_schema() as $type) {
        $graphql_type = ucfirst($type['gql'][0]);
        register_graphql_field($graphql_type, 'orderIndex', [
            'type'        => 'Int',
            'description' => __('The editor-defined order (menu_order). Lower comes first.', 'softvolt-headless'),
            'resolve'     => static fn ($post) => (int) get_post_field('menu_order', $post->databaseId ?? $post->ID ?? 0),
        ]);
    }
});

/* ==========================================================================
   Preview
   ========================================================================== */

/**
 * Draft previews, without handing anyone a session.
 *
 * The obvious way to preview a draft in a headless setup is to let the front
 * end authenticate as an editor and query GraphQL. That means a shared secret
 * that can *write*, which is a poor trade for a preview button. This is a
 * read-only REST route instead: give it the secret and a post id, and it
 * returns that post — draft, pending or published — and nothing else.
 */

add_action('rest_api_init', static function (): void {
    register_rest_route('softvolt/v1', '/preview', [
        'methods'             => 'GET',
        'permission_callback' => static function (WP_REST_Request $request) {
            $secret = softvolt_revalidate_secret();
            if (!$secret) {
                return new WP_Error('softvolt_no_secret', 'Previews are not configured on this install.', ['status' => 503]);
            }
            $sent = (string) ($request->get_header('x-softvolt-secret') ?? '');
            return hash_equals($secret, $sent) ? true : new WP_Error('softvolt_forbidden', 'Bad secret.', ['status' => 403]);
        },
        'args' => [
            'id' => ['type' => 'integer', 'required' => true],
        ],
        'callback' => static function (WP_REST_Request $request) {
            $post = get_post((int) $request->get_param('id'));
            if (!$post) {
                return new WP_Error('softvolt_not_found', 'No such post.', ['status' => 404]);
            }

            // the newest autosave is what the editor is actually looking at
            $preview = wp_get_post_autosave($post->ID);
            $source  = $preview instanceof WP_Post ? $preview : $post;

            $fields = function_exists('get_fields') ? (get_fields($post->ID) ?: []) : [];
            // lists are stored a line at a time; hand the front end the array
            foreach ($fields as $key => $value) {
                if (is_string($value) && str_contains($value, "\n")) {
                    $fields[$key . 'Lines'] = softvolt_lines($value);
                }
            }

            return [
                'id'       => $post->ID,
                'type'     => $post->post_type,
                'status'   => $post->post_status,
                'slug'     => $post->post_name,
                'title'    => $source->post_title,
                'content'  => apply_filters('the_content', $source->post_content),
                'excerpt'  => $source->post_excerpt,
                'modified' => $source->post_modified_gmt,
                'featuredImage' => get_the_post_thumbnail_url($post->ID, 'full') ?: null,
                'fields'   => $fields,
                'terms'    => array_values(array_map(
                    static fn ($term) => ['taxonomy' => $term->taxonomy, 'slug' => $term->slug, 'name' => $term->name],
                    wp_get_post_terms($post->ID, get_object_taxonomies($post->post_type)) ?: []
                )),
            ];
        },
    ]);
});

/* ==========================================================================
   Media
   ========================================================================== */

/**
 * Pulling an image into the media library by URL.
 *
 * The migration has to move the screenshots and logos that were shipping with
 * the front end into WordPress. A browser cannot upload them — it would have
 * to fetch them cross-origin first — so WordPress fetches them itself, which
 * is one request instead of two and no CORS to arrange.
 *
 * Editors never see this: it is a one-off for the migration, and it only
 * answers to someone who can already upload files.
 */

add_action('rest_api_init', static function (): void {
    register_rest_route('softvolt/v1', '/sideload', [
        'methods'             => 'POST',
        'permission_callback' => static fn () => current_user_can('upload_files'),
        'args'                => [
            'url'   => ['type' => 'string', 'required' => true],
            'title' => ['type' => 'string', 'required' => false],
        ],
        'callback' => static function (WP_REST_Request $request) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $url = esc_url_raw((string) $request->get_param('url'));
            if (!$url || !wp_http_validate_url($url)) {
                return new WP_Error('softvolt_bad_url', 'That is not a URL this install will fetch.', ['status' => 400]);
            }

            // the same file twice is the same attachment: re-running the seed is safe
            $name     = sanitize_file_name(basename(wp_parse_url($url, PHP_URL_PATH) ?: 'image'));
            $existing = get_posts([
                'post_type'      => 'attachment',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => [['key' => '_softvolt_source_url', 'value' => $url]],
            ]);
            if ($existing) {
                return ['id' => (int) $existing[0], 'reused' => true, 'url' => wp_get_attachment_url((int) $existing[0])];
            }

            $tmp = download_url($url, 30);
            if (is_wp_error($tmp)) {
                return new WP_Error('softvolt_download_failed', $tmp->get_error_message(), ['status' => 502]);
            }

            $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], 0, (string) ($request->get_param('title') ?: ''));
            if (is_wp_error($id)) {
                @unlink($tmp);
                return new WP_Error('softvolt_sideload_failed', $id->get_error_message(), ['status' => 500]);
            }

            update_post_meta((int) $id, '_softvolt_source_url', $url);
            return ['id' => (int) $id, 'reused' => false, 'url' => wp_get_attachment_url((int) $id)];
        },
    ]);
});

/* ==========================================================================
   Revalidate
   ========================================================================== */

/**
 * Publishing here has to change the site there.
 *
 * The front end serves static HTML from a CDN, so nothing it has already built
 * changes on its own. On every save, delete or menu change this posts the
 * affected paths to the front end's /api/revalidate, which rebuilds exactly
 * those pages — seconds, not a deploy.
 *
 * The request carries the shared secret; without it the front end ignores us.
 */

/** Which front-end paths one post affects. Listing them beats rebuilding the site. */
function softvolt_paths_for_post(int $post_id): array
{
    $post = get_post($post_id);
    if (!$post) {
        return [];
    }
    $slug  = $post->post_name;
    $paths = ['/'];

    switch ($post->post_type) {
        case 'page':
            $paths[] = $slug === 'home' ? '/' : "/$slug";
            break;
        case 'post':
            $paths[] = '/blog';
            $paths[] = "/blog/$slug";
            break;
        case 'service':
            $paths[] = '/services';
            $paths[] = "/services/$slug";
            break;
        case 'agency_type':
            $paths[] = '/for';
            $paths[] = "/for/$slug";
            break;
        case 'case_study':
            $paths[] = '/case-studies';
            $paths[] = "/case-studies/$slug";
            break;
        case 'plan':
            $paths[] = '/rates';
            break;
        case 'faq':
            $paths[] = '/rates';
            break;
        case 'clause':
            $paths[] = '/security';
            break;
        case 'team_member':
            $paths[] = '/about';
            break;
        case 'process_step':
        case 'promise':
            $paths[] = '/about';
            $paths[] = '/partner-programme';
            break;
        case 'client':
        case 'testimonial':
            $paths[] = '/case-studies';
            break;
        case 'sv_product':
            // the Our Products menu is in every page's header; the wp:all tag refreshes that
            $paths[] = '/products';
            $paths[] = "/products/$slug";
            break;
        case 'stack_item':
        case 'comparison_row':
        case 'clock':
            break; // the home page only, which is already in the list
    }

    return array_values(array_unique($paths));
}

/** Tags let the front end drop a whole collection in one go. */
function softvolt_tags_for_post(int $post_id): array
{
    $post = get_post($post_id);
    if (!$post) {
        return ['wp:all'];
    }
    return ['wp:all', 'wp:' . $post->post_type, 'wp:' . $post->post_type . ':' . $post->post_name];
}

function softvolt_revalidate(array $paths, array $tags): void
{
    $front  = softvolt_front_end_url();
    $secret = softvolt_revalidate_secret();
    if (!$front || !$secret) {
        return; // not wired up yet: publishing still works, the front end just waits for its next build
    }

    $response = wp_remote_post($front . '/api/revalidate', [
        'timeout'  => 8,
        // the editor should not wait for the CDN; failures are logged, not shown
        'blocking' => false,
        'headers'  => [
            'Content-Type'      => 'application/json',
            'X-Softvolt-Secret' => $secret,
        ],
        'body'     => wp_json_encode(['paths' => array_values($paths), 'tags' => array_values($tags)]),
    ]);

    if (is_wp_error($response)) {
        error_log('[softvolt] revalidate failed: ' . $response->get_error_message());
    }
}

/** Saves, including the transition out of draft and back into it. */
add_action('transition_post_status', static function (string $new, string $old, WP_Post $post): void {
    if (wp_is_post_revision($post->ID) || wp_is_post_autosave($post->ID)) {
        return;
    }
    if ($new === 'auto-draft' || ($new === 'draft' && $old === 'auto-draft')) {
        return;
    }
    softvolt_revalidate(softvolt_paths_for_post($post->ID), softvolt_tags_for_post($post->ID));
}, 10, 3);

/** Deletions and trashing, where the page has to stop existing. */
add_action('before_delete_post', static function (int $post_id): void {
    softvolt_revalidate(softvolt_paths_for_post($post_id), softvolt_tags_for_post($post_id));
});

/** The settings screen feeds the header, the footer and every page's schema. */
add_action('update_option_' . SOFTVOLT_SETTINGS_KEY, static function (): void {
    softvolt_revalidate(['/'], ['wp:all', 'wp:settings']);
});

/** Menus are the header and the footer: a change touches every page. */
add_action('wp_update_nav_menu', static function (): void {
    softvolt_revalidate(['/'], ['wp:all', 'wp:menus']);
});

/**
 * A button for the times a page looks stale and nobody can say why — it asks
 * the front end to rebuild everything rather than one path.
 */
add_action('admin_bar_menu', static function (WP_Admin_Bar $bar): void {
    if (!current_user_can('edit_posts') || !softvolt_front_end_url()) {
        return;
    }
    $bar->add_node([
        'id'    => 'softvolt-revalidate',
        'title' => 'Rebuild front end',
        'href'  => wp_nonce_url(admin_url('admin-post.php?action=softvolt_revalidate_all'), 'softvolt_revalidate_all'),
        'meta'  => ['title' => 'Ask the Next.js site to rebuild every page from this content'],
    ]);
}, 90);

add_action('admin_post_softvolt_revalidate_all', static function (): void {
    if (!current_user_can('edit_posts') || !check_admin_referer('softvolt_revalidate_all')) {
        wp_die('Not allowed', 403);
    }
    softvolt_revalidate(['/'], ['wp:all']);
    wp_safe_redirect(wp_get_referer() ?: admin_url());
    exit;
});

/* ==========================================================================
   Comments
   ========================================================================== */

/**
 * Comments, written on the front end and moderated here.
 *
 * WordPress will not let a stranger post to its own /wp/v2/comments route, and
 * opening that route would hand every bot on the internet a clean API. So the
 * front end posts to one route of our own instead: it checks the obvious
 * things, then hands the comment to wp_handle_comment_submission(), which is
 * the same function the classic comment form uses — so the Discussion settings,
 * the moderation queue, the duplicate check and the flood check all still
 * apply, and a comment appears on the site only once it is approved.
 *
 * The front end reads approved comments through WPGraphQL, so a comment that
 * is approved (or deleted) has to tell the front end to rebuild that post.
 */

add_action('rest_api_init', static function (): void {
    register_rest_route('softvolt/v1', '/comment', [
        'methods'             => 'POST',
        // anyone reading the blog can write one; what it does with it is checked below
        'permission_callback' => '__return_true',
        'callback'            => 'softvolt_submit_comment',
        'args'                => [
            'post'    => ['type' => 'integer', 'required' => true],
            'name'    => ['type' => 'string', 'required' => true],
            'email'   => ['type' => 'string', 'required' => true],
            'content' => ['type' => 'string', 'required' => true],
            'parent'  => ['type' => 'integer', 'required' => false],
            'website' => ['type' => 'string', 'required' => false],
        ],
    ]);
});

/**
 * @return WP_REST_Response|WP_Error
 */
function softvolt_submit_comment(WP_REST_Request $request)
{
    // the honeypot: a field no person sees. Filled in means a bot, so the answer
    // is a polite yes and nothing is saved — it learns nothing either way.
    if (trim((string) $request->get_param('website')) !== '') {
        return rest_ensure_response(['ok' => true, 'approved' => false]);
    }

    $post_id = (int) $request->get_param('post');
    $post    = get_post($post_id);
    if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish') {
        return new WP_Error('softvolt_no_post', __('That post does not exist.', 'softvolt-headless'), ['status' => 404]);
    }
    if (!comments_open($post_id)) {
        return new WP_Error('softvolt_closed', __('Comments are closed on this post.', 'softvolt-headless'), ['status' => 403]);
    }

    $name    = sanitize_text_field((string) $request->get_param('name'));
    $email   = sanitize_email((string) $request->get_param('email'));
    $content = trim((string) $request->get_param('content'));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        return new WP_Error('softvolt_name', __('Please give a name we can put on the comment.', 'softvolt-headless'), ['status' => 422]);
    }
    if (!is_email($email)) {
        return new WP_Error('softvolt_email', __('Please give an email address that works.', 'softvolt-headless'), ['status' => 422]);
    }
    if (mb_strlen($content) < 2 || mb_strlen($content) > 4000) {
        return new WP_Error('softvolt_content', __('A comment has to be between 2 and 4000 characters.', 'softvolt-headless'), ['status' => 422]);
    }

    $comment = wp_handle_comment_submission([
        'comment_post_ID' => $post_id,
        'author'          => $name,
        'email'           => $email,
        'comment'         => $content,
        'comment_parent'  => (int) $request->get_param('parent'),
    ]);

    if (is_wp_error($comment)) {
        $status = (int) ($comment->get_error_data() ?: 400);
        return new WP_Error('softvolt_rejected', $comment->get_error_message(), ['status' => $status >= 400 && $status < 600 ? $status : 400]);
    }

    return rest_ensure_response([
        'ok'       => true,
        'approved' => (string) $comment->comment_approved === '1',
    ]);
}

/** Which front-end paths one comment affects: the post it was written on. */
function softvolt_revalidate_comment(int $comment_id): void
{
    $comment = get_comment($comment_id);
    if (!$comment) {
        return;
    }
    $post = get_post((int) $comment->comment_post_ID);
    if (!$post || $post->post_type !== 'post') {
        return;
    }
    softvolt_revalidate(["/blog/{$post->post_name}"], ['wp:post', "wp:post:{$post->post_name}"]);
}

/** A comment that arrives already approved shows straight away. */
add_action('comment_post', static function (int $comment_id, $approved): void {
    if ($approved === 1 || $approved === '1') {
        softvolt_revalidate_comment($comment_id);
    }
}, 10, 2);

/** Approving, unapproving, spamming or trashing one in the moderation queue. */
add_action('transition_comment_status', static function ($new, $old, $comment): void {
    if ($new !== $old) {
        softvolt_revalidate_comment((int) $comment->comment_ID);
    }
}, 10, 3);

add_action('deleted_comment', static function (int $comment_id, $comment): void {
    $post = $comment ? get_post((int) $comment->comment_post_ID) : null;
    if ($post && $post->post_type === 'post') {
        softvolt_revalidate(["/blog/{$post->post_name}"], ['wp:post', "wp:post:{$post->post_name}"]);
    }
}, 10, 2);

/* ==========================================================================
   Headless
   ========================================================================== */

/**
 * This install has no front end.
 *
 * Two things follow from that. A visitor who lands on the CMS domain should be
 * taken to the real site rather than shown a half-styled theme, and a crawler
 * should never index this domain at all — the same content on two hosts is the
 * duplicate-content problem headless setups walk into most often.
 *
 * Editing, the REST API, GraphQL, previews, cron and the admin all keep
 * working; only the public-facing theme is closed.
 */

/** Requests that must never be redirected, whatever the URL looks like. */
function softvolt_is_system_request(): bool
{
    if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return true;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return true;
    }
    if (defined('GRAPHQL_HTTP_REQUEST') && GRAPHQL_HTTP_REQUEST) {
        return true;
    }
    // Editors are sent on too: Preview already opens the front end's preview
    // route and every View link points at the real site, so all this domain
    // could show them is the bare parent theme. WordPress's own ?preview=true
    // and the Customizer still render here.
    if (is_user_logged_in() && (is_preview() || is_customize_preview())) {
        return true;
    }
    // WordPress checks a theme or plugin edit by loading the site with these two
    // keys and reading what comes back. A redirect looks like a fatal error to
    // it, and the edit is thrown away — so the scrape request sees the theme.
    if (isset($_GET["wp_scrape_key"]) || isset($_GET["wp_scrape_nonce"])) {
        return true;
    }

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    foreach (['/wp-admin', '/wp-login.php', '/wp-json', '/graphql', '/wp-cron.php', '/wp-content/', '/wp-includes/', '/xmlrpc.php', '/robots.txt', '/favicon.ico', '/.well-known/'] as $path) {
        if (str_starts_with($uri, $path)) {
            return true;
        }
    }
    return false;
}

/** Anyone else goes to the site this content is actually published on. */
add_action('template_redirect', static function (): void {
    if (softvolt_is_system_request()) {
        return;
    }
    $front = softvolt_front_end_url();
    if (!$front) {
        return; // not configured yet — better a plain theme than a redirect to nowhere
    }

    $target = $front;
    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            $map = [
                'post'        => '/blog/',
                'page'        => '/',
                'service'     => '/services/',
                'agency_type' => '/for/',
                'case_study'  => '/case-studies/',
                'sv_product'  => '/products/',
            ];
            if (isset($map[$post->post_type])) {
                $target = $front . $map[$post->post_type] . $post->post_name;
            }
        }
    }

    wp_redirect($target, 301);
    exit;
}, 1);

/** Belt as well as braces: the header a crawler reads before any HTML. */
add_action('send_headers', static function (): void {
    if (is_admin()) {
        return;
    }
    header('X-Robots-Tag: noindex, nofollow', true);
});

add_filter('robots_txt', static function (string $output): string {
    return "User-agent: *\nDisallow: /\n";
}, 99);

/** No feeds, no oEmbed, no emoji script: none of it has a reader here. */
add_action('init', static function (): void {
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
});

/** XML-RPC is a login surface with nothing behind it on a headless install. */
add_filter('xmlrpc_enabled', '__return_false');

/**
 * The editor's "View"/"Preview" buttons should open the front end's preview
 * route, not this domain. The route swaps in draft mode and renders the draft
 * through GraphQL.
 */
function softvolt_preview_url(WP_Post $post): string
{
    $front = softvolt_front_end_url();
    if (!$front) {
        return get_permalink($post);
    }
    return add_query_arg(
        [
            'secret' => softvolt_revalidate_secret(),
            'type'   => $post->post_type,
            'id'     => $post->ID,
            'slug'   => $post->post_name,
        ],
        $front . '/api/preview'
    );
}

add_filter('preview_post_link', static function ($link, $post) {
    return $post instanceof WP_Post ? softvolt_preview_url($post) : $link;
}, 10, 2);

add_filter('post_link', 'softvolt_public_permalink', 10, 2);
add_filter('page_link', 'softvolt_public_permalink', 10, 2);
add_filter('post_type_link', 'softvolt_public_permalink', 10, 2);

/** Permalinks shown in the admin point at the real site, so a copied link works. */
function softvolt_public_permalink($link, $post)
{
    $front = softvolt_front_end_url();
    // page_link hands over an id where the other two hand over the post
    $post = is_numeric($post) ? get_post((int) $post) : $post;
    if (!$front || !($post instanceof WP_Post) || $post->post_status !== 'publish') {
        return $link;
    }
    $map = [
        'post'        => '/blog/',
        'page'        => '/',
        'service'     => '/services/',
        'agency_type' => '/for/',
        'case_study'  => '/case-studies/',
        'sv_product'  => '/products/',
    ];
    if (!isset($map[$post->post_type])) {
        return $link;
    }
    return $front . $map[$post->post_type] . $post->post_name;
}

/** A reminder on every admin screen of what this install is and is not. */
add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'dashboard') {
        return;
    }
    $front = softvolt_front_end_url();
    printf(
        '<div class="notice notice-info"><p><strong>%s</strong> %s %s</p></div>',
        esc_html__('Headless install.', 'softvolt-headless'),
        esc_html__('This WordPress has no public pages of its own — it feeds the Next.js site. Search engines are blocked here on purpose; the Yoast warning about it can be ignored.', 'softvolt-headless'),
        $front
            ? sprintf('<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url($front), esc_html__('Open the site', 'softvolt-headless'))
            : sprintf('<a href="%s">%s</a>', esc_url(admin_url('admin.php?page=softvolt-headless')), esc_html__('Set the front-end URL', 'softvolt-headless'))
    );
});
