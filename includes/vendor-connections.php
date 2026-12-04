<?php
if (!defined('ABSPATH')) exit;

const BUMBLEBEE_SS_CONNECTION_OPTION = 'bumblebee_ss_connection';

function bumblebee_vendor_name_key(string $name): string {
  return preg_replace('/[^a-z0-9]/', '', strtolower($name));
}

function bumblebee_vendor_connection_type(string $identity): string {
  $types = [
    'ss' => 'ss-activewear',
    'ssactivewear' => 'ss-activewear',
    'os' => 'one-stop',
    'onestop' => 'one-stop',
    'onestopinc' => 'one-stop',
    'sanmar' => 'manual',
    'royalapparel' => 'manual',
  ];
  return $types[bumblebee_vendor_name_key($identity)] ?? '';
}

function bumblebee_vendor_connection_settings_url(): string {
  return admin_url('admin.php?page=bumblebee-settings#bb-vendor-connections');
}

function bumblebee_ss_connection_settings(): array {
  $settings = get_option(BUMBLEBEE_SS_CONNECTION_OPTION, null);
  if (is_array($settings)) return $settings;

  return [
    'account' => (string) get_option('sunstreaker_ss_account', ''),
    'secret' => (string) get_option('sunstreaker_ss_secret', ''),
  ];
}

add_action('admin_init', function () {
  // Copy the original ciphertext with its existing salt and format. Never overwrite
  // a Bumblebee save, including an intentionally cleared key.
  if (get_option(BUMBLEBEE_SS_CONNECTION_OPTION, null) === null) {
    add_option(BUMBLEBEE_SS_CONNECTION_OPTION, bumblebee_ss_connection_settings(), '', false);
  }
});

function bumblebee_ss_connection_key(array $settings): string {
  if (defined('SUNSTREAKER_SS_API_KEY')) return (string) SUNSTREAKER_SS_API_KEY;
  $sealed = base64_decode($settings['secret'] ?? '', true);
  if (!$sealed || strlen($sealed) < 29 || !function_exists('openssl_decrypt')) return '';
  return (string) openssl_decrypt(substr($sealed, 28), 'aes-256-gcm', hash('sha256', wp_salt('auth'), true),
    OPENSSL_RAW_DATA, substr($sealed, 0, 12), substr($sealed, 12, 16));
}

/** Server-side only. Consumers must keep the returned credentials out of browser responses. */
function bumblebee_get_vendor_connection(string $identity): array {
  $key = bumblebee_vendor_name_key($identity);
  $type = '';
  foreach ((array) get_option(BEE_OPT_APPROVED_VENDORS, []) as $vendor) {
    $name = $vendor['name'] ?? '';
    $code = $vendor['code'] ?? '';
    if ($key === '' || !in_array($key, [bumblebee_vendor_name_key($name), bumblebee_vendor_name_key($code)], true)) continue;
    $type = bumblebee_vendor_connection_type($name) ?: bumblebee_vendor_connection_type($code);
    break;
  }
  // Existing Vendor Code values may predate the current approved list.
  $connection = ['type' => $type ?: bumblebee_vendor_connection_type($identity) ?: 'manual'];
  if ($connection['type'] === 'ss-activewear') {
    $settings = bumblebee_ss_connection_settings();
    $connection['account'] = $settings['account'] ?? '';
    $connection['key'] = bumblebee_ss_connection_key($settings);
  }
  return $connection;
}

function bumblebee_render_vendor_connections(array $vendors): void {
  if (!current_user_can('manage_options')) return;
  $names = [];
  foreach ($vendors as $vendor) {
    $name = $vendor['name'] ?? '';
    if ($name === '') continue;
    $type = bumblebee_vendor_connection_type($name) ?: bumblebee_vendor_connection_type($vendor['code'] ?? '');
    if ($type) $names[$type][] = $name;
  }
  $settings = bumblebee_ss_connection_settings();
  $override = defined('SUNSTREAKER_SS_API_KEY');
  ?>
  <div id="bb-vendor-connections">
    <?php bumblebee_section_start('Vendor Connections'); ?>
    <?php if (isset($_GET['bb_vendor_connections_saved'])): ?>
      <div class="notice notice-success inline"><p>Vendor connection saved.</p></div>
    <?php endif; ?>
    <?php if (!empty($names['one-stop'])): ?>
      <p><strong><?php echo esc_html(implode(', ', $names['one-stop'])); ?></strong> uses public flats where available.</p>
    <?php endif; ?>
    <p>Upload flats for SanMar, Royal Apparel, and other manual vendors in Sunstreaker Color Mockups.</p>
    <h3><?php echo esc_html($names['ss-activewear'][0] ?? 'S&S Activewear'); ?></h3>
    <?php if (empty($names['ss-activewear'])): ?>
      <p>Use the Approved Vendors list above to manage the S&amp;S vendor name and code.</p>
    <?php endif; ?>
    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
      <input type="hidden" name="action" value="bumblebee_save_vendor_connection">
      <?php wp_nonce_field('bumblebee_save_vendor_connection'); ?>
      <p><label>Account number <input name="ss_account" inputmode="numeric" value="<?php echo esc_attr($settings['account'] ?? ''); ?>" autocomplete="off"></label></p>
      <?php if ($override): ?>
        <p>The API key is managed server-side.</p>
      <?php else: ?>
        <p><label>API key <input name="ss_key" type="password" autocomplete="new-password"></label>
          <?php if (bumblebee_ss_connection_key($settings) !== ''): ?>
            <span>Key configured. Leave blank to keep it.</span>
          <?php elseif (!empty($settings['secret'])): ?>
            <span>The saved key could not be decrypted. Enter the API key to replace it.</span>
          <?php endif; ?>
        </p>
        <p><label><input type="checkbox" name="clear_ss_key"> Remove the saved API key</label></p>
      <?php endif; ?>
      <?php submit_button('Save Vendor Connection'); ?>
    </form>
    </div>
  </div>
  <?php
}

add_action('admin_post_bumblebee_save_vendor_connection', function () {
  if (!current_user_can('manage_options') || !current_user_can('manage_woocommerce')) {
    wp_die('Access denied.', '', ['response' => 403]);
  }
  check_admin_referer('bumblebee_save_vendor_connection');
  $account = trim(sanitize_text_field(wp_unslash($_POST['ss_account'] ?? '')));
  if ($account !== '' && !ctype_digit($account)) wp_die('Enter the numeric S&S account number.');

  $settings = bumblebee_ss_connection_settings();
  $settings['account'] = $account;
  if (!defined('SUNSTREAKER_SS_API_KEY')) {
    $secret = isset($_POST['ss_key']) && is_string($_POST['ss_key']) ? trim(wp_unslash($_POST['ss_key'])) : '';
    if (!empty($_POST['clear_ss_key'])) {
      $settings['secret'] = '';
    } elseif ($secret !== '') {
      if (!function_exists('openssl_encrypt')) wp_die('Encrypted storage is unavailable.');
      $iv = random_bytes(12);
      $encrypted = openssl_encrypt($secret, 'aes-256-gcm', hash('sha256', wp_salt('auth'), true), OPENSSL_RAW_DATA, $iv, $tag);
      if ($encrypted === false) wp_die('Could not encrypt the S&S key.');
      $settings['secret'] = base64_encode($iv.$tag.$encrypted);
    }
  }
  update_option(BUMBLEBEE_SS_CONNECTION_OPTION, $settings, false);
  if (get_option(BUMBLEBEE_SS_CONNECTION_OPTION) !== $settings) wp_die('Could not save the vendor connection.');
  wp_safe_redirect(add_query_arg('bb_vendor_connections_saved', '1', bumblebee_vendor_connection_settings_url()));
  exit;
});
