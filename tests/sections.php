<?php
function add_action() {}
function add_filter() {}
function __( $label ) { return $label; }
function get_post_meta( $id, $key ) { return $GLOBALS['meta'][$key] ?? ''; }
require __DIR__ . '/../inc/home-sections.php';
require __DIR__ . '/../inc/leads.php';

$meta = array();
foreach ( array(
    '' => 'нет подтверждения',
    '_lead_crm_topic_error' => 'ошибка',
    '_lead_crm_manager_card_message_id' => 'да',
    '_lead_telegram_sent' => 'да',
) as $key => $expected ) {
    $meta = array( $key => 1 );
    if ( design_interera_telegram_delivery_label( 1 ) !== 'Telegram: ' . $expected ) {
        throw new RuntimeException( $key );
    }
}
$count = 0;
foreach ( glob( __DIR__ . '/../acf/*.json' ) as $path ) {
    $groups = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
    foreach ( $groups as $group ) {
        foreach ( $group['fields'] ?? array() as $field ) {
            if ( ! in_array( $field['name'], array( 'home_sections', 'page_sections', 'article_sections' ), true ) ) continue;
            foreach ( $field['layouts'] as $layout ) {
                $callback = 'design_interera_render_home_' . design_interera_get_flexible_layout_base( $layout['name'] );
                if ( ! is_callable( $callback ) ) throw new RuntimeException( $callback );
                ++$count;
            }
        }
    }
}
if ( $count < 19 ) throw new RuntimeException( 'Missing layout definitions' );
echo "PASS $count ACF layouts and 4 delivery states\n";
