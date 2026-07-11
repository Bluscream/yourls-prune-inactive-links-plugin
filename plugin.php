<?php
/*
Plugin Name: Prune Inactive Links
Description: Automatically deletes links created > X days ago that have not received active clicks in the last Y days.
Version: 1.1
Author: Bluscream, Antigravity.AI
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) die();

// Hook into page loads to check if background prune is needed
yourls_add_action( 'plugins_loaded', 'pil_check_prune' );

function pil_check_prune() {
    $settings = yourls_get_option('pil_settings', array(
        'link_age' => 7,
        'click_window' => 7,
        'max_clicks' => 0,
        'run_interval' => 86400,
        'dry_run' => false,
    ));

    $interval = (int)$settings['run_interval'];
    $last_run = yourls_get_option( 'pil_last_prune_time', 0 );
    
    if ( ( time() - $last_run ) < $interval ) {
        return;
    }

    pil_do_prune();
    yourls_update_option( 'pil_last_prune_time', time() );
}

// Allow manual trigger via API: ?action=prune_inactive
yourls_add_filter( 'api_action_prune_inactive', 'pil_api_prune' );
function pil_api_prune() {
    $count = pil_do_prune();
    return array(
        'statusCode' => 200,
        'simple'     => "Pruned $count inactive links successfully.",
        'message'    => "success: pruned $count links",
        'count'      => $count
    );
}

// Register settings page in admin panel
yourls_add_action('plugins_loaded', 'pil_init');
function pil_init() {
    yourls_register_plugin_page('prune_inactive_links', 'Prune Inactive Links Settings', 'pil_display_settings_page');
}

// Display the settings page
function pil_display_settings_page() {
    $settings = yourls_get_option('pil_settings', array(
        'link_age' => 7,
        'click_window' => 7,
        'max_clicks' => 0,
        'run_interval' => 86400,
        'dry_run' => false,
    ));

    $nonce = yourls_create_nonce('pil_settings_nonce');

    // Handle form submissions
    if (isset($_POST['action']) && $_POST['action'] == 'update_settings') {
        yourls_verify_nonce('pil_settings_nonce');

        // Check if manual prune trigger
        if (isset($_POST['run_prune'])) {
            $count = pil_do_prune();
            $mode_text = $settings['dry_run'] ? "would have been pruned (Dry Run)" : "pruned successfully";
            echo '<div class="alert alert-success" style="padding: 10px; margin: 15px 0; background: #e2f0d9; color: #385723; border: 1px solid #c5e0b4; border-radius: 4px;">Manual prune triggered: <strong>' . $count . '</strong> links ' . $mode_text . '.</div>';
        } elseif (isset($_POST['prune_all_links'])) {
            $db = yourls_get_db();
            $table_url = YOURLS_DB_TABLE_URL;
            $results = $db->fetchObjects("SELECT keyword FROM `$table_url`");
            $deleted_count = 0;
            if ($results) {
                foreach ($results as $row) {
                    if (yourls_delete_link_by_keyword($row->keyword)) {
                        $deleted_count++;
                    }
                }
            }
            echo '<div class="alert alert-danger" style="padding: 10px; margin: 15px 0; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px;"><strong>CRITICAL: Permanently deleted ALL ' . $deleted_count . ' links from the database!</strong></div>';
        } else {
            // Save settings
            $settings['link_age'] = max(1, (int)$_POST['link_age']);
            $settings['click_window'] = max(1, (int)$_POST['click_window']);
            $settings['max_clicks'] = max(0, (int)$_POST['max_clicks']);
            $settings['run_interval'] = (int)$_POST['run_interval'];
            $settings['dry_run'] = isset($_POST['dry_run']);

            yourls_update_option('pil_settings', $settings);
            echo '<div class="alert alert-success" style="padding: 10px; margin: 15px 0; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;">Settings saved successfully!</div>';
        }
    }

    $dry_checked = $settings['dry_run'] ? 'checked' : '';
    $last_run_time = yourls_get_option('pil_last_prune_time', 0);
    $last_run_text = $last_run_time ? date('Y-m-d H:i:s', $last_run_time) : 'Never';

    echo <<<HTML
    <div style="margin: 20px; max-width: 700px; font-family: sans-serif;">
        <h2>Prune Inactive Links Settings</h2>
        <p>Configure the thresholds for automatically purging unused or low-traffic redirects from the database.</p>

        <form method="post">
            <input type="hidden" name="action" value="update_settings" />
            <input type="hidden" name="nonce" value="{$nonce}" />

            <table class="tblTheme" cellpadding="10" cellspacing="0" style="width: 100%; border: 1px solid #ddd; margin-bottom: 25px; border-collapse: collapse;">
                <tbody>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="width: 250px; font-weight: bold; padding: 12px;">Link Age Threshold (Days)</td>
                        <td style="padding: 12px;">
                            <input type="number" name="link_age" value="{$settings['link_age']}" min="1" style="padding: 6px; width: 80px;" />
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">Only check links created more than X days ago.</p>
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="font-weight: bold; padding: 12px;">Click Inspection Window (Days)</td>
                        <td style="padding: 12px;">
                            <input type="number" name="click_window" value="{$settings['click_window']}" min="1" style="padding: 6px; width: 80px;" />
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">Check click activity within the last Y days.</p>
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="font-weight: bold; padding: 12px;">Max Clicks Threshold</td>
                        <td style="padding: 12px;">
                            <input type="number" name="max_clicks" value="{$settings['max_clicks']}" min="0" style="padding: 6px; width: 80px;" />
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">Prune links receiving less than or equal to this many clicks in the inspection window (default 0).</p>
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="font-weight: bold; padding: 12px;">Pruning Check Interval</td>
                        <td style="padding: 12px;">
                            <select name="run_interval" style="padding: 6px; width: 180px;">
HTML;
    $intervals = array(
        3600 => 'Hourly',
        43200 => 'Every 12 Hours',
        86400 => 'Daily',
        604800 => 'Weekly'
    );
    foreach ($intervals as $secs => $label) {
        $selected = ($settings['run_interval'] == $secs) ? 'selected' : '';
        echo '<option value="' . $secs . '" ' . $selected . '>' . $label . '</option>';
    }
    echo <<<HTML
                            </select>
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">How frequently to check for inactive links in the background.</p>
                        </td>
                    </tr>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="font-weight: bold; padding: 12px;">Dry Run Mode</td>
                        <td style="padding: 12px;">
                            <label><input type="checkbox" name="dry_run" value="1" {$dry_checked} /> Enable Dry Run</label>
                            <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">If checked, it will count inactive links but will NOT delete them.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold; padding: 12px;">Last Run Time</td>
                        <td style="padding: 12px; font-family: monospace; color: #495057;">
                            {$last_run_text}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="display: flex; gap: 15px; align-items: center;">
                <button type="submit" class="button" style="padding: 8px 20px; font-weight: bold; cursor: pointer;">Save Settings</button>
                <button type="submit" name="run_prune" value="1" style="padding: 8px 20px; font-weight: bold; background: #dc3545; color: white; border: 1px solid #dc3545; border-radius: 4px; cursor: pointer;">Prune Now (Manual)</button>
                <button type="submit" name="prune_all_links" value="1" style="padding: 8px 20px; font-weight: bold; background: #721c24; color: white; border: 1px solid #721c24; border-radius: 4px; cursor: pointer; margin-left: auto;" onclick="return confirm('CRITICAL WARNING: This will permanently delete ALL links from the database! This action CANNOT be undone. Are you absolutely sure you want to proceed?');">Prune ALL Links</button>
            </div>
        </form>
    </div>
HTML;
}

function pil_do_prune() {
    $settings = yourls_get_option('pil_settings', array(
        'link_age' => 7,
        'click_window' => 7,
        'max_clicks' => 0,
        'run_interval' => 86400,
        'dry_run' => false,
    ));

    $link_age = (int)$settings['link_age'];
    $click_window = (int)$settings['click_window'];
    $max_clicks = (int)$settings['max_clicks'];
    $dry_run = (bool)$settings['dry_run'];

    $db = yourls_get_db();
    $table_url = YOURLS_DB_TABLE_URL;
    $table_log = YOURLS_DB_TABLE_LOG;

    // Safe SQL injections casting
    $link_age_safe = (int)$link_age;
    $click_window_safe = (int)$click_window;
    $max_clicks_safe = (int)$max_clicks;

    // Find all keywords matching criteria
    $sql = "
        SELECT u.keyword, 
               (SELECT COUNT(*) FROM `$table_log` l WHERE l.shorturl = u.keyword AND l.click_time >= (NOW() - INTERVAL $click_window_safe DAY)) as recent_clicks
        FROM `$table_url` u 
        WHERE u.timestamp < (NOW() - INTERVAL $link_age_safe DAY)
        HAVING recent_clicks <= $max_clicks_safe
    ";
    
    $results = $db->fetchObjects($sql);
    
    $keywords = array();
    if ($results) {
        foreach ($results as $row) {
            $keywords[] = $row->keyword;
        }
    }

    if (empty($keywords)) {
        return 0;
    }

    if ($dry_run) {
        return count($keywords);
    }

    $deleted_count = 0;
    foreach ($keywords as $keyword) {
        if ( yourls_delete_link_by_keyword( $keyword ) ) {
            $deleted_count++;
        }
    }
    
    return $deleted_count;
}
