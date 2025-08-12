<?php
/*
Plugin Name: Slack Notification Plugin
Description: Sends WordPress site activity updates (new posts, comments, etc.) to a Slack channel via webhook.
Version: 1.0
Author: Cryptoball cryptoball7@gmail.com
*/

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class SlackNotificationPlugin {

    private $webhook_url_option = 'slack_notification_webhook_url';

    public function __construct() {
        // Admin menu for settings
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);

        // Hooks for site activity
        add_action('publish_post', [$this, 'notify_new_post'], 10, 2);
        add_action('wp_insert_comment', [$this, 'notify_new_comment'], 10, 2);
    }

    /**
     * Add settings page to configure Slack Webhook URL
     */
    public function add_settings_page() {
        add_options_page(
            'Slack Notifications',
            'Slack Notifications',
            'manage_options',
            'slack-notification-settings',
            [$this, 'settings_page_html']
        );
    }

    public function register_settings() {
        register_setting('slack-notification-settings-group', $this->webhook_url_option);
    }

    public function settings_page_html() {
        ?>
        <div class="wrap">
            <h1>Slack Notification Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('slack-notification-settings-group'); ?>
                <?php do_settings_sections('slack-notification-settings-group'); ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Slack Webhook URL</th>
                        <td>
                            <input type="text" name="<?php echo esc_attr($this->webhook_url_option); ?>" value="<?php echo esc_attr(get_option($this->webhook_url_option)); ?>" size="50" />
                            <p class="description">Get this from your Slack App settings under "Incoming Webhooks".</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Notify Slack about a new post
     */
    public function notify_new_post($ID, $post) {
        $title = get_the_title($ID);
        $url = get_permalink($ID);
        $message = "*New Post Published:*\n<$url|$title>";

        $this->send_to_slack($message);
    }

    /**
     * Notify Slack about a new comment
     */
    public function notify_new_comment($comment_id, $comment_object) {
        $post = get_post($comment_object->comment_post_ID);
        $post_title = get_the_title($post);
        $url = get_comment_link($comment_id);
        $message = "*New Comment on:* <$url|$post_title>\n_By:_ {$comment_object->comment_author}";

        $this->send_to_slack($message);
    }

    /**
     * Send a message to Slack
     */
    private function send_to_slack($message) {
        $webhook_url = get_option($this->webhook_url_option);
        if (empty($webhook_url)) {
            return;
        }

        wp_remote_post($webhook_url, [
            'body' => json_encode(['text' => $message]),
            'headers' => [
                'Content-Type' => 'application/json'
            ],
        ]);
    }
}

new SlackNotificationPlugin();
