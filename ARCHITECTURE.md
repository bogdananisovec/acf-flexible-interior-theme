# design-interera Architecture

This document describes the custom project code in `themes/design-interera`.
It covers every PHP, JavaScript, CSS, and ACF JSON file inside the theme,
including the embedded `page-automation-plugin`. Third-party plugin code in
`wp-content/plugins` is treated as external dependency code and is intentionally
out of scope.

## Scope Inventory

Files reviewed in scope:

- PHP: 51 files
- JavaScript: 8 files
- CSS: 5 files
- ACF JSON: 11 files

Important external runtime dependencies:

- WordPress core
- ACF Pro, including Flexible Content
- Yoast SEO, when available for SEO meta writes
- Rank Math, when available for automation plugin SEO meta writes
- GLightbox 3.3.1, vendored under `assets/vendor/glightbox`

## High-Level System

The project is a custom WordPress theme for an interior design website. The
public pages are mainly ACF Flexible Content pages. Thin WordPress templates
select a page context and then delegate rendering to shared renderer functions
in `inc/home-sections.php`.

The theme has five main layers:

1. Theme bootstrap and WordPress integration in `functions.php`.
2. Template hierarchy files for front page, pages, archives, posts, objects,
   and 404.
3. Shared helpers and renderers in `inc/`.
4. ACF JSON field definitions in `acf/`.
5. Frontend and admin assets in `assets/`, `js/`, and
   `page-automation-plugin/assets/`.

There is also a plugin-like automation module in `page-automation-plugin`. It
uses its own namespace, database tables, admin screens, queue, AI providers, and
ACF content generator.

## Runtime Flow

### Normal ACF Page Request

1. WordPress resolves a template, for example `page-services.php`.
2. The template calls `get_header()`.
3. `header.php` reads global options through helper functions such as
   `design_interera_get_option()`, `design_interera_get_contacts()`,
   `design_interera_get_phone_contact()`, and
   `design_interera_get_email_contact()`.
4. The page template calls `design_interera_render_flexible_sections()`.
5. `design_interera_render_flexible_sections()` reads the ACF Flexible Content
   field, usually `page_sections`.
6. Each section is passed to `design_interera_render_flexible_section()`.
7. The section layout is normalized through
   `design_interera_get_flexible_layout_base()`.
8. The renderer calls `design_interera_render_home_{base_layout}()`.
9. Generated markup receives BEM-style classes based on the original layout,
   base layout, and page context.
10. `footer.php` renders global footer data, menus, social links, modals, and
    calls `wp_footer()`.

### Front Page Request

The front page uses `front-page.php` and calls
`design_interera_render_home_sections()`, which renders the `home_sections`
Flexible Content field with the page class `page-home`.

### Article Request

`single-post.php` checks the post ACF field `article_sections`.

- If article sections exist, it renders them through the same flexible renderer
  using page class `page-article`.
- If not, it falls back to the default post template part.

### Lead Form Submission

1. `modal.js` intercepts forms with `[data-lead-form]`.
2. The script posts `FormData` to `admin-ajax.php` with action
   `design_interera_submit_lead`.
3. `inc/leads.php` verifies the nonce and honeypot field.
4. Submitted data is sanitized with `design_interera_sanitize_lead_data()`.
5. Contact data is required through `design_interera_lead_has_contact_data()`.
6. A private `design_lead` post is created.
7. The lead is sent to email and optionally Telegram.
8. Delivery status is stored as post meta.
9. The frontend receives JSON and shows an inline/success modal message.

## Theme Bootstrap

### `functions.php`

Responsibilities:

- Defines `_S_VERSION`.
- Registers theme text domain, feed links, title tag, thumbnails, HTML5 support.
- Registers navigation menu locations:
  - `menu-1`
  - `footer-main`
  - `footer-design`
  - `footer-services`
  - `footer-ideas`
  - `footer-legal`
- Enqueues frontend assets:
  - `assets/fonts/stylesheet.css`
  - `style.css`
  - `assets/css/layout.css`
  - `js/navigation.js`
  - `assets/js/modal.js`
  - `assets/js/interactions.js`
- Localizes lead form config into `window.designIntereraLeads`.
- Conditionally loads GLightbox only for `design_object` single pages.
- Conditionally loads hero animation and quiz assets only on the front page.
- Requires all `inc/` modules.

This file is the only normal bootstrap file for the theme. New public assets
should be registered here with `wp_enqueue_script()` and `wp_enqueue_style()`.

## Template Files

### Core templates

- `front-page.php`: renders `home_sections`.
- `page.php`: default page fallback using `template-parts/content-page.php`.
- `index.php`: generic loop fallback using `template-parts/content-{post_type}`.
- `archive.php`: generic archive fallback.
- `single.php`: generic single fallback.
- `single-post.php`: article-aware post template; uses `article_sections` when
  available.
- `404.php`: custom 404 view with search, primary menu fallback, home link, and
  portfolio link.

### Page templates

These templates are intentionally thin. Each selects the correct page class and
renders `page_sections`:

- `page-design-rooms.php`: `page-design-rooms`
- `page-services.php`: `page-services`
- `page-prices.php`: `page-prices`
- `page-portfolio.php`: `page-portfolio`
- `page-reviews.php`: `page-reviews`
- `page-contacts.php`: `page-contacts`

### Custom post type templates

- `archive-design_object.php`: renders object cards using
  `design_interera_home_the_object_card()`.
- `single-design_object.php`: renders object hero, metrics, content, and
  gallery sections. GLightbox is loaded conditionally for this template.
- `archive-client_review.php`: renders review cards using
  `design_interera_home_the_review_card()`.

### Template parts

- `template-parts/content.php`: default post card/content.
- `template-parts/content-page.php`: default page content.
- `template-parts/content-none.php`: no-results fallback.

These are mostly `_s` style fallbacks. The ACF page system bypasses them for the
main custom pages.

## Shared Theme Modules

### `inc/template-tags.php`

Standard `_s`-style template helpers:

- `design_interera_posted_on()`
- `design_interera_posted_by()`
- `design_interera_entry_footer()`
- `design_interera_post_thumbnail()`
- `wp_body_open()` shim

These are used by fallback post/page template parts, not by most ACF sections.

### `inc/template-functions.php`

Global helper layer. Responsibilities:

- Adds `hfeed` body class for non-singular views.
- Reads ACF option values through `design_interera_get_option()`.
- Normalizes and retrieves contacts from `social_links`.
- Finds phone/email contacts.
- Provides local shortcodes:
  - `[city]`
  - `[city_nominative]`
  - `[city_genitive]`
  - `[city_dative]`
  - `[city_accusative]`
  - `[city_instrumental]`
  - `[city_prepositional]`
  - `[address]`
  - `[phone]`
  - `[phone_url]`
  - `[phone_link]`
- Applies dynamic shortcodes to ACF text.
- Normalizes ACF link fields.
- Gets the current URL.
- Renders attachment images consistently via `design_interera_the_image()`.
- Resolves and renders global buttons.
- Renders contact links.

This file is foundational. Header, footer, modals, renderers, forms, and CTA
sections depend on it.

### `inc/post-types.php`

Registers project-specific content models:

- `design_object`
  - Public.
  - URL slug `portfolio`.
  - Supports title, editor, thumbnail, excerpt, revisions.
  - Has taxonomy `design_object_type`.
- `design_object_type`
  - Public hierarchical taxonomy.
  - URL slug `object-type`.
- `client_review`
  - Public.
  - Archive enabled.
  - URL slug `reviews`.
  - Supports title, editor, thumbnail, excerpt, revisions.
- `design_lead`
  - Private public-facing model.
  - Admin UI enabled.
  - Used for lead storage.
  - Create posts disabled from UI.

### `inc/modals.php`

Renders global modal windows configured in ACF options:

- `design_interera_the_site_modals()`
- `design_interera_the_site_modal()`
- `design_interera_get_modal_messengers()`

Modals are rendered in `footer.php` and submitted through the shared lead AJAX
flow. Modal data comes from `site_modals` in global ACF options.

### `inc/leads.php`

Public lead capture and admin lead management:

- Registers AJAX handlers for authenticated and anonymous users.
- Validates nonce and honeypot field.
- Sanitizes arbitrary form data.
- Requires phone/email-like contact data.
- Creates private `design_lead` posts.
- Stores normalized lead meta:
  - `_lead_status`
  - `_lead_phone`
  - `_lead_email`
  - `_lead_form_context`
  - `_lead_source_url`
  - `_lead_source_title`
  - `_lead_data`
  - `_lead_user_agent`
  - `_lead_ip`
  - `_lead_email_sent`
  - `_lead_telegram_sent`
- Sends email through `wp_mail()`.
- Sends Telegram messages through `wp_remote_post()`.
- Adds admin columns for lead status, phone, email, form, source, delivery.
- Adds a lead status metabox.

Security posture:

- Nonce check is present.
- Honeypot is present.
- Inputs are sanitized.
- Email recipients are validated with `is_email`.
- Telegram token is read from ACF options.
- Remote call uses WordPress HTTP API.

### `inc/admin.php`

Admin-only helpers:

- Adds an internal admin note metabox to pages.
- Adds an admin note column to the pages list table.
- Adds a "SEO pages" submenu under Pages.
- Lets editors update:
  - first hero H1 from `home_sections` or `page_sections`
  - Yoast title
  - Yoast meta description
- Populates many ACF select fields with active global button choices.
- Forces inner hero variants to the `cover` design.
- Hides selected legacy ACF fields that no longer match the current services
  page design.

Important coupling: this file references many exact ACF field keys. When ACF
JSON changes, these key lists must be reviewed.

### `inc/home-sections.php`

This is the main rendering system for ACF Flexible Content. It contains:

- Flexible section dispatch.
- Layout alias mapping.
- Source inheritance from home sections.
- Text, image, link, list, button, rating, review, object, form helpers.
- Renderers for all public section layouts.
- Shared row filtering helpers.

Key entrypoints:

- `design_interera_render_home_sections()`
- `design_interera_render_flexible_sections()`
- `design_interera_get_flexible_layout_base()`
- `design_interera_render_flexible_section()`

Important renderer/helper groups:

- Section dispatch and wrapper:
  - `design_interera_render_flexible_sections()`
  - `design_interera_render_flexible_section()`
  - `design_interera_maybe_apply_home_section_source()`
  - `design_interera_find_home_section_source()`
- Content formatting:
  - `design_interera_home_has_value()`
  - `design_interera_home_format_text()`
  - `design_interera_home_format_heading()`
  - `design_interera_home_the_text()`
  - `design_interera_home_the_breadcrumbs()`
  - `design_interera_home_compact_lines()`
  - `design_interera_home_the_text_list()`
  - `design_interera_home_the_lines_list()`
  - `design_interera_home_the_link()`
- Shared entities:
  - rating source helpers
  - global reviews helpers
  - object query/card helpers
  - custom form helpers
- Section renderers:
  - `anchor_tabs`
  - `hero`
  - `benefits`
  - `cards_grid`
  - `before_after`
  - `people`
  - `steps`
  - `tariffs`
  - `reviews`
  - `objects`
  - `responsibility`
  - `text_media`
  - `faq`
  - `cta`
  - `content`
  - `table_of_contents`
  - `article_sections`
  - `calculator`
  - `completion_result`
  - `loss_table`
  - `seo_accordion`
  - `contacts`

Layout aliasing is central. Page-specific layouts are intentionally mapped to
shared renderer bases:

- `object_examples`, `portfolio_objects`, `project_budget_examples` -> `objects`
- `suitable_objects`, `designer_value_cards`, `designer_work_scope`,
  `process_after_finish`, `project_includes` -> `cards_grid`
- `cost_factors`, `specialist_directions` -> `benefits`
- `completed_project_view` -> `text_media`
- `completion_result` -> `completion_result`
- `designers_team` -> `people`
- `design_project_steps`, `service_steps` -> `steps`
- `design_tariffs`, `project_cost_packages`, `service_cost_packages`,
  `interior_cost_packages`, `portfolio_cost_packages` -> `tariffs`
- `client_reviews`, `all_reviews` -> `reviews`
- `project_before_after` -> `before_after`
- `possible_losses` -> `loss_table`
- `contact_cta`, `page_cta` -> `cta`
- `note_block`, `search_queries_block`, `related_queries_block` ->
  `seo_accordion`

Safe extension rule: before adding a new renderer, first check whether the
layout can map to an existing base renderer.

## Header and Footer

### `header.php`

Reads global ACF options and renders:

- Logo/company identity.
- Ratings.
- Phone.
- Work hours.
- Designer contact block.
- Messenger links.
- Email and copy-email button.
- Global consultation button.
- Primary navigation menu.

Depends heavily on:

- `design_interera_get_option()`
- `design_interera_get_contacts()`
- `design_interera_get_phone_contact()`
- `design_interera_get_email_contact()`
- `design_interera_the_contact_link()`
- `design_interera_the_global_button()`

### `footer.php`

Reads global ACF options and renders:

- Footer identity.
- Ratings.
- Designer contact block.
- Phone/email/social links.
- Global consultation button.
- Footer menu structure.
- Address/social contact area.
- Legal links.
- Global modals.

It supports two menu modes:

- Structured `footer-main` menu tree.
- Fallback separate footer menu locations.

## ACF JSON Architecture

ACF local JSON is stored in `acf/`. The field groups are page-specific and
content-model-specific.

### `acf-global-settings.json`

Global options for the site. Main domains:

- Identity:
  - site logo
  - footer logo
  - company name
  - tagline
  - address
  - work hours
- Local SEO shortcode values:
  - city cases
  - local address
  - local phone
  - local phone URL
- Contacts/social links:
  - social/contact IDs
  - labels
  - icons
  - ACF links
  - active flags
- Ratings:
  - rating sources
  - icons
  - labels
  - rating values
  - links
- Global buttons:
  - button ID
  - text
  - type
  - URL/anchor/phone/email/messenger/modal settings
  - CSS class
  - analytics label
- Lead settings:
  - email enabled
  - email recipients
  - email subject
  - Telegram enabled
  - Telegram bot token
  - Telegram chat ID
  - success message
- Modal settings:
  - modal ID
  - title
  - fields
  - messengers
  - privacy text
  - submit text
- Footer legal links:
  - privacy
  - personal-data consent

### `acf-home-page.json`

Location: front page.

Flexible field: `home_sections`.

Layouts:

- `hero`
- `benefits`
- `cards_grid`
- `before_after`
- `people`
- `steps`
- `tariffs`
- `reviews`
- `objects`
- `responsibility`
- `text_media`
- `faq`
- `cta`
- `content`
- `table_of_contents`
- `article_sections`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-design-rooms-page.json`

Location: `page-design-rooms.php`.

Flexible field: `page_sections`.

Layouts:

- `hero`
- `anchor_tabs`
- `object_examples`
- `suitable_objects`
- `project_includes`
- `completed_project_view`
- `design_project_steps`
- `process_after_finish`
- `designers_team`
- `possible_losses`
- `design_tariffs`
- `project_cost_packages`
- `client_reviews`
- `faq`
- `page_cta`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-services-page.json`

Location: `page-services.php`.

Flexible field: `page_sections`.

Layouts:

- `hero`
- `designer_value_cards`
- `specialist_directions`
- `designers_team`
- `designer_work_scope`
- `project_before_after`
- `object_examples`
- `service_steps`
- `design_tariffs`
- `service_cost_packages`
- `client_reviews`
- `faq`
- `page_cta`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-prices-page.json`

Location: `page-prices.php`.

Flexible field: `page_sections`.

Layouts:

- `hero`
- `calculator`
- `cost_factors`
- `completion_result`
- `project_budget_examples`
- `possible_losses`
- `design_tariffs`
- `interior_cost_packages`
- `client_reviews`
- `faq`
- `page_cta`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-portfolio-page.json`

Location: `page-portfolio.php`.

Flexible field: `page_sections`.

Layouts:

- `hero`
- `portfolio_objects`
- `design_tariffs`
- `portfolio_cost_packages`
- `faq`
- `page_cta`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-reviews-page.json`

Location: `page-reviews.php`.

Flexible field: `page_sections`.

Layouts:

- `all_reviews`
- `faq`
- `page_cta`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-contacts-page.json`

Location: `page-contacts.php`.

Flexible field: `page_sections`.

Layouts:

- `contacts`
- `contact_cta`
- `faq`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-article-page.json`

Location: post type `post`.

Flexible field: `article_sections`.

Layouts:

- `hero`
- `anchor_tabs`
- `table_of_contents`
- `article_sections`
- `cta`
- `objects`
- `people`
- `faq`
- `content`
- `note_block`
- `search_queries_block`
- `related_queries_block`

### `acf-design-object.json`

Location: post type `design_object`.

Fields:

- Card tab:
  - `object_card_image`
  - `object_card_badge`
  - `object_card_text`
  - `object_area`
  - `object_repair_budget`
  - `object_design_duration`
  - `object_realization_duration`
- Hero tab:
  - `object_hero_image`
  - `object_hero_title`
  - `object_metrics`
- Gallery tab:
  - `object_gallery_sections`

### `acf-client-review.json`

Location: post type `client_review`.

Fields:

- `review_client_name`
- `review_object_meta`
- `review_date`
- `review_text`
- `review_related_object`
- `review_rating`
- `review_featured`
- `review_before_image`
- `review_after_image`
- `review_preview_image`

## Frontend JavaScript

All custom frontend scripts are scoped with IIFEs and avoid global namespace
pollution, except for reading `window.designIntereraLeads`, which is created by
WordPress localization in `functions.php`.

### `js/navigation.js`

Responsibilities:

- Mobile navigation toggle.
- Body class `mobile-menu-open`.
- Submenu toggle buttons for menu items with children.
- Keyboard Escape close behavior.
- Focus handling for dropdown navigation.
- Clipboard copy support for elements with `[data-copy-value]`.

Breakpoint:

- Uses `window.matchMedia('(max-width: 1024px)')`.

### `assets/js/modal.js`

Responsibilities:

- Modal open/close for hash links pointing to `.site-modal`.
- Phone mask for Russian `+7` phone inputs.
- Lead form AJAX submission.
- Submit button loading state.
- Success modal.
- Escape key handling.

Backend coupling:

- Posts to `window.designIntereraLeads.ajaxUrl`.
- Requires `window.designIntereraLeads.nonce`.
- Uses action `design_interera_submit_lead`.

### `assets/js/interactions.js`

Shared interaction bundle for section components:

- FAQ and SEO accordion expansion.
- Steps accordion behavior.
- Before/after range comparison.
- Responsibility/completion-result sliders.
- Reviews slider.
- Generic horizontal slider controls.
- People carousel.
- Service/interior/project cost package sliders.
- Selected visual state for quiz/messenger controls.

This file is large and handles multiple independent widgets. Future work should
keep any additions isolated or consider splitting by component if the file
continues to grow.

### `assets/js/hero-quiz.js`

Front-page quiz behavior:

- Initializes `.hero--quiz`.
- Steps through `.hero__quiz-step`.
- Updates selected classes for option and messenger radio inputs.

Loaded only on the front page.

### `assets/js/hero-designer-animation.js`

Front-page hero animation:

- Uses Web Animations API.
- Respects `prefers-reduced-motion: reduce`.
- Uses `IntersectionObserver`.
- Animates hero title, text, feature list, button, designer visual, reviews,
  and cards.

Loaded only on the front page.

### `assets/js/object-lightbox.js`

Initializes GLightbox for `.object-lightbox` elements.

Loaded only on `design_object` single pages, after the vendored GLightbox script.

### `assets/vendor/glightbox/glightbox.min.js`

Vendored GLightbox library, version 3.3.1. Treated as third-party runtime code.

### `page-automation-plugin/assets/js/admin.js`

Admin-only AAPG behavior:

- Handles tree checkbox state.
- Disables child checkboxes when parent paths are not selected.

## CSS Architecture

### `style.css`

Theme metadata and base CSS:

- Theme header.
- Root CSS variables.
- Base box sizing.
- Body typography.
- Heading typography.
- Basic elements.
- `.container`.
- `.screen-reader-text`.

### `assets/fonts/stylesheet.css`

Font-face declarations for:

- Cormorant Garamond, multiple weights/styles.
- Manrope, multiple weights.

All declarations use `font-display: swap`.

### `assets/css/layout.css`

Main frontend stylesheet. It contains the layout and component styling for:

- Header and footer.
- Lead forms and success modal.
- Navigation and mobile menu.
- Hero variants.
- Benefits.
- Cards grid.
- Objects.
- Before/after.
- People.
- Steps.
- Tariffs and package sections.
- Reviews.
- FAQ.
- CTA.
- Content/WYSIWYG sections.
- Text-media sections.
- Responsibility and completion-result sections.
- Calculator.
- Loss table.
- SEO accordion.
- Contacts.
- Article sections.
- Object single/gallery.
- 404 page.
- Responsive breakpoints.

Main CSS blocks detected include:

- `site`
- `site-header`
- `site-footer`
- `hero`
- `benefits`
- `cards-grid`
- `objects`
- `object-single`
- `object-gallery`
- `before-after`
- `people`
- `steps`
- `tariffs`
- `reviews`
- `faq`
- `cta`
- `content`
- `text-media`
- `responsibility`
- `completion-result`
- `calculator`
- `loss-table`
- `seo-accordion`
- `contacts`
- `table-of-contents`
- `article-sections`
- `anchor-tabs`
- `error-404`
- `section-slider`
- `lead-success-modal`

### `assets/vendor/glightbox/glightbox.min.css`

Vendored GLightbox styles, version 3.3.1.

### `page-automation-plugin/assets/css/admin.css`

Admin styles for AAPG:

- Admin wrapper variables.
- Hero panel.
- Cards.
- Two-column grids.
- Tree display.
- Preview table textarea.
- Progress bars.
- Log level badges.
- Responsive admin grid behavior.

## Page Automation Plugin

The `page-automation-plugin` directory is a plugin-like subsystem embedded in
the theme. It has its own plugin header, autoloader, activation hook, database
tables, admin UI, queue, repositories, AI providers, and generator pipeline.

### Bootstrap

`page-automation-plugin/wp-acf-ai-page-generator.php`:

- Defines `AAPG_VERSION`, `AAPG_FILE`, `AAPG_PATH`, and `AAPG_URL`.
- Registers a PSR-like autoloader for the `AAPG\` namespace.
- Registers activation and deactivation hooks.
- Boots on `plugins_loaded`.

### Core lifecycle

`includes/Plugin.php`:

- Singleton plugin entry.
- Loads textdomain.
- Checks requirements:
  - PHP 8.0+
  - WordPress 6.0+
  - ACF functions available
- Runs activation when DB version changes.
- Registers admin menu and scheduler.
- Clears scheduled hook on deactivation.

### Activation and tables

`includes/Activator.php` creates:

- `{$wpdb->prefix}aapg_clusters`
- `{$wpdb->prefix}aapg_generations`
- `{$wpdb->prefix}aapg_fingerprints`
- `{$wpdb->prefix}aapg_batches`
- `{$wpdb->prefix}aapg_logs`

It also creates default `aapg_settings` and writes `aapg_db_version`.

### Settings

`includes/Settings.php` manages:

- Provider: `openai` or `anthropic`
- OpenAI API key/model
- Anthropic API key/model
- Parallel request limit
- AI timeout
- Uniqueness threshold/retries
- Extra WYSIWYG block settings
- Publish distribution

API keys are encrypted with `openssl_encrypt()` using a key derived from
`AUTH_KEY` or `wp_salt('auth')`. Values are saved with `autoload=false`.

### Admin UI

`includes/Admin/AdminMenu.php` registers:

- Main AAPG dashboard.
- Clusters page.
- History page.
- Logs page.
- Settings page.
- Hidden preview page.

Admin actions:

- Save selected ACF template paths.
- Generate one page.
- Generate preview.
- Confirm preview.
- Reject preview.
- Generate many.
- Add cluster.
- Import clusters from CSV.
- Save settings and schedule settings.

The admin UI uses `manage_options` and nonce guards.

### ACF structure analysis

`includes/ACF/StructureAnalyzer.php` reads ACF field groups and fields for a
template page. It builds a tree of eligible content fields so the admin can
choose which text fields should be generated.

### Generation pipeline

`includes/Generator/PageGenerator.php` is the main automation pipeline:

1. Loads settings.
2. Finds the next unused cluster for a template.
3. Clones the template page.
4. Reads selected ACF paths.
5. Builds prompts with `PromptBuilder`.
6. Calls the selected AI provider.
7. Checks uniqueness with fingerprints.
8. Updates selected ACF fields.
9. Optionally adds extra WYSIWYG blocks.
10. Writes SEO meta through `SeoMetaWriter`.
11. Records generation history.
12. Logs errors/warnings.
13. Marks cluster as used.

Preview mode stores changes in post meta and waits for manual confirmation.

### Prompting

`includes/Generator/PromptBuilder.php` builds prompts for:

- Plain field generation.
- WYSIWYG HTML text-node generation.
- Extra WYSIWYG block generation.

Prompts use cluster data: topic, region, keywords, unique facts.

### AI providers

Provider interface:

- `includes/AI/ProviderInterface.php`

Factory:

- `includes/AI/ProviderFactory.php`

Providers:

- `includes/AI/OpenAIProvider.php`
  - Calls `https://api.openai.com/v1/responses`
  - Sends model and input prompt.
  - Reads `output_text` or response output structure.
- `includes/AI/AnthropicProvider.php`
  - Calls `https://api.anthropic.com/v1/messages`
  - Sends `anthropic-version: 2023-06-01`.
  - Reads text content blocks.

Both use WordPress HTTP API and throw runtime exceptions on failed responses.

### Content helpers

- `Content/HtmlTextTree.php`
  - Parses WYSIWYG HTML.
  - Extracts supported text nodes.
  - Replaces text nodes by path.
- `Content/StyleContextExtractor.php`
  - Reads selected theme CSS files.
  - Extracts CSS variables and representative rules.
- `Content/UniquenessChecker.php`
  - Builds word-shingle fingerprints.
  - Calculates similarity percentage.

### Repositories

The repository layer wraps direct `$wpdb` access:

- `Repository/ClusterRepository.php`
  - Create clusters.
  - List clusters.
  - Fetch next unused cluster.
  - Mark cluster used.
- `Repository/HistoryRepository.php`
  - Create generation history entries.
  - List latest generations.
- `Repository/FingerprintRepository.php`
  - Save fingerprints.
  - List fingerprints for a template field.
- `Repository/BatchRepository.php`
  - Create batches.
  - Mark completed/failed.
  - Update batch status.
  - List latest batches.
- `Repository/LogRepository.php`
  - Add logs.
  - List latest logs.

### Scheduler

`includes/Queue/Scheduler.php`:

- Registers custom cron intervals.
- Handles scheduled generation.
- Handles batch generation.
- Enqueues batches.
- Ensures the scheduled event exists.
- Computes distributed publish times.

## Data Storage

### WordPress options

Theme:

- ACF options page data for global settings.

Automation plugin:

- `aapg_settings`
- `aapg_db_version`
- schedule-related `aapg_*` options
- selected template paths and current template state

### Posts

Theme post types:

- `page`
- `post`
- `design_object`
- `client_review`
- `design_lead`

Generated/automation pages are normal WordPress pages cloned from templates.

### Post meta

Theme:

- Lead meta on `design_lead`.
- Object/review ACF fields.
- Page section ACF fields.
- Yoast SEO meta.

Automation plugin:

- Preview changes and warnings.
- Generated page metadata.

### Custom database tables

Automation plugin:

- `aapg_clusters`
- `aapg_generations`
- `aapg_fingerprints`
- `aapg_batches`
- `aapg_logs`

## Security and Escaping Patterns

Good patterns already present:

- Theme output uses `esc_html()`, `esc_attr()`, `esc_url()`,
  `wp_kses_post()`, `tag_escape()`, and WordPress image APIs.
- AJAX lead submission uses `check_ajax_referer()`.
- Lead data is sanitized before storage and notifications.
- Admin saves use nonces and capability checks.
- Automation admin actions use nonce guards and `manage_options`.
- Remote calls use WordPress HTTP API.
- API keys in AAPG settings are encrypted before saving.

Areas to treat carefully:

- `inc/admin.php` depends on hard-coded ACF field keys.
- `inc/home-sections.php` intentionally outputs formatted HTML from controlled
  ACF text fields through `wp_kses_post()`.
- Telegram token is read from ACF option values and passed into an API URL.
- Automation plugin stores decrypted API keys in memory during requests.
- Generated AI content should remain draft/preview until reviewed.

## Performance Notes

Current performance posture:

- Main CSS is loaded globally.
- Main interaction bundle is loaded globally.
- GLightbox is loaded only on `design_object` single pages.
- Hero quiz and hero animation are loaded only on the front page.
- Images are rendered through WordPress attachment APIs where possible.
- Section renderers skip empty sections and empty rows.
- Most frontend JS initializes only when matching DOM nodes exist.

Potential future improvements:

- Split `assets/js/interactions.js` by section if it continues to grow.
- Conditionally enqueue interaction chunks based on page template or detected
  flexible layouts.
- Consider splitting `assets/css/layout.css` if critical CSS/page-specific CSS
  becomes necessary.
- Keep GLightbox vendored but isolated to object galleries.

## Extension Rules

### Adding a new page section

1. Search existing layouts in `acf/*.json`.
2. Search aliases in `design_interera_get_flexible_layout_base()`.
3. Reuse an existing renderer if the markup model is compatible.
4. Add or extend ACF JSON with unique field keys.
5. Add a renderer only when the HTML structure is genuinely new.
6. Add CSS under the relevant BEM block in `layout.css`.
7. Add JS only if static markup is not enough.
8. Validate JSON, duplicate ACF keys, PHP syntax, and JS syntax.

### Adding a field to an existing section

1. Add the ACF field in the relevant JSON group.
2. Check whether the base renderer already reads an equivalent field.
3. If needed, extend the renderer with existence/value checks.
4. Escape output according to field type.
5. Avoid changing global field names unless required.

### Adding a button

Prefer global buttons:

1. Add the button in global ACF options.
2. Use a `button_id` select field.
3. Render with `design_interera_home_the_button()` or
   `design_interera_the_global_button()`.

### Adding lead forms

Prefer the existing lead flow:

1. Render a form with `data-lead-form`.
2. Include source fields when useful.
3. Include phone/email-like fields so backend validation passes.
4. Let `modal.js` and `inc/leads.php` handle submission.

### Adding AI automation features

Keep automation changes inside `page-automation-plugin`:

1. Add database shape changes in `Activator`.
2. Add data access through a repository.
3. Add admin controls in `AdminMenu`.
4. Add scheduled behavior through `Scheduler`.
5. Keep provider-specific API logic inside provider classes.

## File Inventory

### Theme root PHP

- `404.php`: custom not-found page.
- `archive-client_review.php`: client review archive.
- `archive-design_object.php`: design object archive.
- `archive.php`: generic archive fallback.
- `footer.php`: footer, footer menus, global modals.
- `front-page.php`: home sections entry.
- `functions.php`: theme bootstrap and asset loading.
- `header.php`: header, primary menu, global contacts.
- `index.php`: generic loop fallback.
- `page-contacts.php`: contacts page sections.
- `page-design-rooms.php`: design rooms page sections.
- `page-portfolio.php`: portfolio page sections.
- `page-prices.php`: prices page sections.
- `page-reviews.php`: reviews page sections.
- `page-services.php`: services page sections.
- `page.php`: default page fallback.
- `single-design_object.php`: object single page.
- `single-post.php`: article sections or post fallback.
- `single.php`: generic single fallback.

### Theme `inc/` PHP

- `inc/admin.php`: admin page helpers, SEO overview, ACF filters.
- `inc/home-sections.php`: flexible content renderer system.
- `inc/leads.php`: lead capture, notifications, admin lead UI.
- `inc/modals.php`: global modal rendering.
- `inc/post-types.php`: CPT and taxonomy registration.
- `inc/template-functions.php`: global helpers, options, contacts, buttons.
- `inc/template-tags.php`: fallback template tags.

### Template parts

- `template-parts/content.php`
- `template-parts/content-page.php`
- `template-parts/content-none.php`

### ACF JSON

- `acf/acf-article-page.json`
- `acf/acf-client-review.json`
- `acf/acf-contacts-page.json`
- `acf/acf-design-object.json`
- `acf/acf-design-rooms-page.json`
- `acf/acf-global-settings.json`
- `acf/acf-home-page.json`
- `acf/acf-portfolio-page.json`
- `acf/acf-prices-page.json`
- `acf/acf-reviews-page.json`
- `acf/acf-services-page.json`

### Frontend assets

- `style.css`
- `assets/css/layout.css`
- `assets/fonts/stylesheet.css`
- `assets/vendor/glightbox/glightbox.min.css`
- `assets/vendor/glightbox/glightbox.min.js`
- `assets/js/hero-designer-animation.js`
- `assets/js/hero-quiz.js`
- `assets/js/interactions.js`
- `assets/js/modal.js`
- `assets/js/object-lightbox.js`
- `js/navigation.js`

### Automation plugin PHP

- `page-automation-plugin/wp-acf-ai-page-generator.php`
- `page-automation-plugin/includes/Activator.php`
- `page-automation-plugin/includes/Plugin.php`
- `page-automation-plugin/includes/Settings.php`
- `page-automation-plugin/includes/ACF/StructureAnalyzer.php`
- `page-automation-plugin/includes/Admin/AdminMenu.php`
- `page-automation-plugin/includes/AI/AnthropicProvider.php`
- `page-automation-plugin/includes/AI/OpenAIProvider.php`
- `page-automation-plugin/includes/AI/ProviderFactory.php`
- `page-automation-plugin/includes/AI/ProviderInterface.php`
- `page-automation-plugin/includes/Content/HtmlTextTree.php`
- `page-automation-plugin/includes/Content/StyleContextExtractor.php`
- `page-automation-plugin/includes/Content/UniquenessChecker.php`
- `page-automation-plugin/includes/Generator/PageGenerator.php`
- `page-automation-plugin/includes/Generator/PromptBuilder.php`
- `page-automation-plugin/includes/Queue/Scheduler.php`
- `page-automation-plugin/includes/Repository/BatchRepository.php`
- `page-automation-plugin/includes/Repository/ClusterRepository.php`
- `page-automation-plugin/includes/Repository/FingerprintRepository.php`
- `page-automation-plugin/includes/Repository/HistoryRepository.php`
- `page-automation-plugin/includes/Repository/LogRepository.php`
- `page-automation-plugin/includes/SEO/SeoMetaWriter.php`

### Automation plugin assets

- `page-automation-plugin/assets/css/admin.css`
- `page-automation-plugin/assets/js/admin.js`

## Validation Checklist

After architecture-affecting changes, run:

```powershell
Get-ChildItem themes\design-interera -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
Get-ChildItem themes\design-interera\assets\js,themes\design-interera\js,themes\design-interera\page-automation-plugin\assets\js -Filter *.js | ForEach-Object { node --check $_.FullName }
Get-ChildItem themes\design-interera\acf -Filter *.json | ForEach-Object { Get-Content $_.FullName -Raw | ConvertFrom-Json | Out-Null }
```

Also scan ACF JSON for duplicate `"key"` values after cloning fields or layouts.

