<?php
/**
 * Plugin Name: GTranslate URL Manager Pro
 * Plugin URI: https://github.com/developersakibur/gtranslate-url-manager-pro
 * Description: Manages GTranslate language URLs for ALL languages with custom translation override support
 * Version: 2.3.0
 * Author: devsr
 * Author URI: https://github.com/developersakibur/gtranslate-url-manager-pro
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gtranslate-url-manager-pro
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GTranslate_URL_Manager_Pro {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Add .htaccess rules on activation
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Remove .htaccess rules on deactivation
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Enqueue JavaScript
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Add admin menu and settings
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Add admin notice
        add_action('admin_notices', array($this, 'admin_notice'));
    }
    
    /**
     * Activate plugin - Add .htaccess rules
     */
    public function activate() {
        $this->add_htaccess_rules();
        flush_rewrite_rules();
    }
    
    /**
     * Deactivate plugin - Remove .htaccess rules
     */
    public function deactivate() {
        $this->remove_htaccess_rules();
        flush_rewrite_rules();
    }
    
    /**
     * Add rewrite rules to .htaccess
     */
    private function add_htaccess_rules() {
        $htaccess_file = ABSPATH . '.htaccess';
        
        if (!file_exists($htaccess_file)) {
            return false;
        }
        
        $htaccess_content = file_get_contents($htaccess_file);
        
        // Check if rules already exist
        if (strpos($htaccess_content, '# BEGIN GTranslate URL Manager Pro') !== false) {
            return true;
        }
        
        $rules = <<<EOT
# BEGIN GTranslate URL Manager Pro
<IfModule mod_rewrite.c>
RewriteEngine On
# Strip language codes only if they are 2-letter or 5-letter codes at the START of the path
# We check that it's followed by a slash or is the end of the string to avoid matching words like /academics/
RewriteRule ^([a-z]{2}(-[A-Z]{2})?)(/.*|$) /\$3 [L,QSA]
</IfModule>
# END GTranslate URL Manager Pro

EOT;
        
        // Add rules at the beginning of .htaccess
        $new_content = $rules . $htaccess_content;
        
        return file_put_contents($htaccess_file, $new_content);
    }
    
    /**
     * Remove rewrite rules from .htaccess
     */
    private function remove_htaccess_rules() {
        $htaccess_file = ABSPATH . '.htaccess';
        
        if (!file_exists($htaccess_file)) {
            return false;
        }
        
        $htaccess_content = file_get_contents($htaccess_file);
        
        // Remove our rules
        $pattern = '/# BEGIN GTranslate URL Manager Pro.*?# END GTranslate URL Manager Pro\n*/s';
        $new_content = preg_replace($pattern, '', $htaccess_content);
        
        return file_put_contents($htaccess_file, $new_content);
    }

    /**
     * Register Admin Menu
     */
    public function add_admin_menu() {
        add_options_page(
            'GTranslate URL Manager Pro',
            'GTranslate URL Manager',
            'manage_options',
            'gt-url-manager-pro',
            array($this, 'settings_page')
        );
    }

    /**
     * Register Settings
     */
    public function register_settings() {
        register_setting('gt_url_manager_settings', 'gt_url_manager_enable_url', array('default' => '1'));
        register_setting('gt_url_manager_settings', 'gt_url_manager_enable_custom', array('default' => '1'));
        register_setting('gt_url_manager_settings', 'gt_url_manager_delay', array('default' => '500'));
        register_setting('gt_url_manager_settings', 'gt_url_manager_default_lang', array('default' => 'en'));
        register_setting('gt_url_manager_settings', 'gt_url_manager_languages', array('default' => 'en,fr,de,ru'));
    }

    /**
     * Settings Page HTML
     */
    public function settings_page() {
        // Handle Sync request
        if (isset($_POST['gt_sync_languages'])) {
            $gt_settings = get_option('GTranslate');
            
            // 'fincl_langs' contains the FINAL selection of languages made by the user
            // 'incl_langs' often contains a larger default set or temporary selections
            $target_key = '';
            if ($gt_settings && isset($gt_settings['fincl_langs']) && !empty($gt_settings['fincl_langs'])) {
                $target_key = 'fincl_langs';
            } elseif ($gt_settings && isset($gt_settings['incl_langs'])) {
                $target_key = 'incl_langs';
            }

            if ($target_key !== '') {
                $langs = $gt_settings[$target_key];
                
                // Add default language if not in list
                if (isset($gt_settings['default_language']) && !in_array($gt_settings['default_language'], $langs)) {
                    array_unshift($langs, $gt_settings['default_language']);
                }
                
                update_option('gt_url_manager_languages', implode(',', $langs));
                
                // Also update the Default Language Code
                if (isset($gt_settings['default_language'])) {
                    update_option('gt_url_manager_default_lang', $gt_settings['default_language']);
                }
                
                echo '<div class="notice notice-success"><p>Languages synced from GTranslate! (Using ' . $target_key . ': ' . count($langs) . ' languages found)</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Could not find specific GTranslate language settings.</p></div>';
            }
        }

        ?>
        <div class="wrap">
            <h1>GTranslate URL Manager Pro Settings</h1>
            
            <form method="post" action="options.php" style="display: inline-block; margin-right: 20px;">
                <?php
                settings_fields('gt_url_manager_settings');
                do_settings_sections('gt_url_manager_settings');
                
                $enable_url = get_option('gt_url_manager_enable_url', '1');
                $enable_custom = get_option('gt_url_manager_enable_custom', '1');
                $delay = get_option('gt_url_manager_delay', '500');
                $default_lang = get_option('gt_url_manager_default_lang', 'en');
                $languages_str = get_option('gt_url_manager_languages', 'en,fr,de,ru');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Enable URL Management</th>
                        <td>
                            <input type="checkbox" name="gt_url_manager_enable_url" value="1" <?php checked('1', $enable_url); ?> />
                            <p class="description">Enable automatic /lang/ prefixing in the browser URL.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Enable Custom Translations</th>
                        <td>
                            <input type="checkbox" name="gt_url_manager_enable_custom" value="1" <?php checked('1', $enable_custom); ?> />
                            <p class="description">Enable manual overrides via <code>.custom-translate</code> class.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">GTranslate Detection Delay (ms)</th>
                        <td>
                            <input type="number" name="gt_url_manager_delay" value="<?php echo esc_attr($delay); ?>" class="small-text" />
                            <p class="description">Wait time for GTranslate widget to initialize on page load.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Default Language Code</th>
                        <td>
                            <input type="text" name="gt_url_manager_default_lang" value="<?php echo esc_attr($default_lang); ?>" class="regular-text" style="width: 100px;" />
                            <p class="description">Default fallback language (e.g., "en").</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Your Site Languages</th>
                        <td>
                            <input type="text" name="gt_url_manager_languages" value="<?php echo esc_attr($languages_str); ?>" class="regular-text" placeholder="en,fr,de,ru" />
                            <p class="description">Comma-separated list of language codes used for the snippet generator below.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>

            <form method="post" action="" style="display: inline-block; vertical-align: top; margin-top: 25px;">
                <input type="hidden" name="gt_sync_languages" value="1">
                <button type="submit" class="button button-secondary">Sync from GTranslate Plugin</button>
            </form>

            <hr>

            <h2>Snippet Generator (Copy & Paste)</h2>
            <p>Enter your translations below to generate a custom translation snippet. This prevents GTranslate from automatically translating these elements and uses your specific text instead.</p>
            
            <div style="background: #fff; padding: 20px; border: 1px solid #c3c4c7; border-radius: 4px; margin-bottom: 20px;">
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="gt-orig-text">Original/Default Text</label></th>
                        <td>
                            <input type="text" id="gt-orig-text" class="regular-text" placeholder="e.g., Hello World" oninput="updateSnippetPreview()">
                        </td>
                    </tr>
                </table>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin-top: 10px;">
                    <?php
                    $langs = array_map('trim', explode(',', $languages_str));
                    foreach ($langs as $l): ?>
                        <div>
                            <label style="display: block; font-weight: 600; margin-bottom: 5px;" for="gt-lang-<?php echo esc_attr($l); ?>">
                                Language: <?php echo esc_html(strtoupper($l)); ?>
                            </label>
                            <textarea id="gt-lang-<?php echo esc_attr($l); ?>" class="large-text" rows="2" placeholder="Translation for <?php echo esc_attr($l); ?>..." oninput="updateSnippetPreview()"></textarea>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="background: #f0f0f1; padding: 20px; border: 1px solid #c3c4c7; border-radius: 4px;">
                <label style="display: block; font-weight: 600; margin-bottom: 10px;">Live Preview:</label>
                <code id="gt-snippet" style="display: block; white-space: pre-wrap; word-break: break-all; margin-bottom: 15px;">&lt;span class="custom-translate"&gt;Your Text&lt;/span&gt;</code>
                <p><button type="button" class="button button-primary" onclick="copySnippet()">Copy Snippet</button></p>
            </div>

            <script>
            function updateSnippetPreview() {
                const originalText = document.getElementById('gt-orig-text').value || 'Your Text';
                const langs = <?php echo json_encode($langs); ?>;
                let dataAttrs = '';
                
                langs.forEach(lang => {
                    const el = document.getElementById('gt-lang-' + lang);
                    if (el && el.value.trim() !== '') {
                        // Escape double quotes for the data attribute
                        const safeVal = el.value.replace(/"/g, '&quot;');
                        dataAttrs += ' data-' + lang + '="' + safeVal + '"';
                    }
                });
                
                const snippet = '<span class="custom-translate"' + dataAttrs + '>' + originalText + '</span>';
                document.getElementById('gt-snippet').textContent = snippet;
            }

            function copySnippet() {
                const snippetElement = document.getElementById('gt-snippet');
                const text = snippetElement.innerText || snippetElement.textContent;
                
                // Try modern clipboard API first
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(() => {
                        alert('Snippet copied to clipboard!');
                    }).catch(err => {
                        console.error('Modern copy failed:', err);
                        fallbackCopy(text);
                    });
                } else {
                    fallbackCopy(text);
                }
            }

            function fallbackCopy(text) {
                try {
                    const textArea = document.createElement("textarea");
                    textArea.value = text;
                    
                    // Style to keep it hidden but part of DOM
                    textArea.style.position = "fixed";
                    textArea.style.left = "-9999px";
                    textArea.style.top = "0";
                    document.body.appendChild(textArea);
                    
                    textArea.focus();
                    textArea.select();
                    
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textArea);
                    
                    if (successful) {
                        alert('Snippet copied to clipboard!');
                    } else {
                        throw new Error('execCommand failed');
                    }
                } catch (err) {
                    console.error('Fallback copy failed:', err);
                    alert('Failed to copy. Please select the text manually.');
                }
            }
            
            // Initialize preview
            document.addEventListener('DOMContentLoaded', updateSnippetPreview);
            </script>
        </div>
        <?php
    }
    
    /**
     * Enqueue JavaScript
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            'gtranslate-url-manager-pro',
            plugin_dir_url(__FILE__) . 'gtranslate-url-manager-pro.js',
            array(),
            '2.3.0',
            true
        );

        // Pass settings to JavaScript
        wp_localize_script('gtranslate-url-manager-pro', 'gt_settings', array(
            'enable_url' => get_option('gt_url_manager_enable_url', '1') === '1',
            'enable_custom' => get_option('gt_url_manager_enable_custom', '1') === '1',
            'delay' => (int) get_option('gt_url_manager_delay', '500'),
            'default_lang' => get_option('gt_url_manager_default_lang', 'en')
        ));
    }
    
    /**
     * Admin notice after activation
     */
    public function admin_notice() {
        $screen = get_current_screen();
        
        if ($screen->id === 'plugins' && get_transient('gtranslate_url_manager_pro_activated')) {
            delete_transient('gtranslate_url_manager_pro_activated');
            ?>
            <div class="notice notice-success is-dismissible">
                <p><strong>GTranslate URL Manager Pro activated!</strong></p>
                <p>Configuration: <a href="<?php echo admin_url('options-general.php?page=gt-url-manager-pro'); ?>">Go to Settings</a></p>
            </div>
            <?php
        }
    }
}

// Set activation transient
register_activation_hook(__FILE__, function() {
    set_transient('gtranslate_url_manager_pro_activated', true, 30);
});

// Initialize plugin
new GTranslate_URL_Manager_Pro();