<?php
add_action('wp_ajax_send_chat_message', 'sp_handle_chat_message');
add_action('wp_ajax_nopriv_send_chat_message', 'sp_handle_chat_message');

function sp_handle_chat_message() {
    check_ajax_referer('chat_nonce', 'security');
    
    global $wpdb;
    $table = $wpdb->prefix.'sp_chats';
    
    $data = [
        'project_id' => (int)$_POST['project_id'],
        'sender_id'  => get_current_user_id(),
        'message'    => sanitize_textarea_field($_POST['message']),
        'created_at' => current_time('mysql')
    ];
    
    if ($wpdb->insert($table, $data)) {
        wp_send_json_success([
            'message_id' => $wpdb->insert_id,
            'timestamp'  => $data['created_at']
        ]);
    } else {
        wp_send_json_error('Message sending failed');
    }
}

add_action('wp_ajax_get_chat_messages', 'sp_get_chat_messages');
add_action('wp_ajax_nopriv_get_chat_messages', 'sp_get_chat_messages');

function sp_get_chat_messages() {
    check_ajax_referer('chat_nonce', 'security');
    
    global $wpdb;
    $table = $wpdb->prefix.'sp_chats';
    
    $messages = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table 
        WHERE project_id = %d 
        AND created_at > %s 
        ORDER BY created_at ASC",
        (int)$_POST['project_id'],
        sanitize_text_field($_POST['last_timestamp'])
    ));
    
    wp_send_json_success($messages);
}
