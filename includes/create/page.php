<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bumblebee_render_create_page(){
  if(!current_user_can('manage_woocommerce')) return;

  bumblebee_enqueue_create_assets();
  $bb_size_options = [
    'OSFM',
    'Newborn',
    '6M',
    '12M',
    '18M',
    'XXS',
    'XS',
    'S',
    'M',
    'L',
    'XL',
    '2XL',
    '3XL',
    '4XL',
    '5XL',
    '6XL',
    'LT',
    'XLT',
    '2XLT',
    '3XLT',
    '4XLT',
  ];
  $bb_default_sizes = ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'];
  ?>
  <div class="wrap"><h1>Create a Product<br>
    <span class="bb-create-version" style="color:#9aa0a6;font-weight:400;font-size:14px;">Bumblebee <?php echo esc_html(BUMBLEBEE_VERSION); ?></span>
  </h1>
  <div id="bb-ai-fail" class="notice notice-warning" style="display:none;">
    <p>AI generation of the product description, short description and product tags failed because <span id="bb-ai-reason"></span>. Do you want to continue?</p>
    <p class="bb-ai-fail-actions">
      <button type="button" class="button button-primary" id="bb-ai-continue">Yes</button>
      <button type="button" class="button" id="bb-ai-cancel">No</button>
    </p>
  </div>
  <table class="form-table" role="presentation"><tbody>
    <tr>
      <th><label for="bb_mockup_source">Mockup Image Source</label></th>
      <td>
        <?php bumblebee_render_mockup_source_control(); ?>
        <p class="description">Your preference is saved for future products. You can switch sources without changing images already selected.</p>
      </td>
    </tr>
    <tr>
      <th>
        <label for="bb_title">Enter a product title</label>
        <span class="bb-tooltip dashicons dashicons-editor-help" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?> will automatically be appended to the front of the product title you enter." title="<?php echo esc_attr(get_bloginfo('name')); ?> will automatically be appended to the front of the product title you enter."></span>
      </th>
      <td><input type="text" id="bb_title" class="regular-text" required /><div class="bb-inline-error" data-for="bb_title"></div></td>
    </tr>
    <tr>
      <th>Vendor</th>
      <td>
        <div id="bb-vendor-rows"></div>
      </td>
    </tr>
    <tr>
      <th>
        <label for="bb_sizes">Garment Size(s)</label>
        <span class="bb-tooltip dashicons dashicons-editor-help" aria-label="The sizes of the vendor garment. Usually S,M,L,XL,2XL,3XL." title="The sizes of the vendor garment. Usually S,M,L,XL,2XL,3XL."></span>
      </th>
      <td>
        <div id="bb_sizes" class="bb-size-grid" role="group" aria-label="Garment Size(s)">
          <?php foreach ($bb_size_options as $bb_size_option): ?>
            <label class="bb-size-option" for="bb_size_<?php echo esc_attr(sanitize_key($bb_size_option)); ?>">
              <input
                type="checkbox"
                class="bb-size-checkbox"
                id="bb_size_<?php echo esc_attr(sanitize_key($bb_size_option)); ?>"
                value="<?php echo esc_attr($bb_size_option); ?>"
                <?php checked(in_array($bb_size_option, $bb_default_sizes, true)); ?>
              />
              <span><?php echo esc_html($bb_size_option); ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="bb-inline-error" data-for="bb_sizes"></div>
      </td>
    </tr>
    <tr>
      <th>
        <label for="bb_color_count">Garment Color(s)</label>
        <span class="bb-tooltip dashicons dashicons-editor-help" aria-label="The number of colors the product will be available in. You will need a Mockup Image for each Garment Color." title="The number of colors the product will be available in. You will need a Mockup Image for each Garment Color."></span>
      </th>
      <td>
        <select id="bb_color_count" required>
          <option value="">— Select —</option>
<?php for($i=1; $i<=100; $i++): ?>
          <option value="<?php echo esc_attr($i); ?>"><?php echo esc_html($i); ?></option>
<?php endfor; ?>
        </select>
        <div class="bb-inline-error" data-for="bb_color_count"></div>
        <div id="bb-color-rows"></div>
      </td>
    </tr>
    <tr>
      <th><label for="bb_production">Production</label></th>
      <td>
        <?php
          $bb_production_options = function_exists('bumblebee_production_options')
            ? bumblebee_production_options()
            : ['DTG', 'DTF', 'Screen Print', 'Embroidery', 'Cut Vinyl', 'UV', 'Fulfill'];
        ?>
        <details class="bb-production-dropdown" data-bb-production>
          <summary aria-label="Production methods">None selected</summary>
          <input type="hidden" id="bb_production" value="" required data-bb-production-value>
          <div>
            <?php foreach ($bb_production_options as $bb_production_option): ?>
              <label><input type="checkbox" value="<?php echo esc_attr($bb_production_option); ?>" data-bb-production-option> <?php echo esc_html($bb_production_option); ?></label>
            <?php endforeach; ?>
            <?php foreach (['Cut Vinyl', 'UV'] as $bb_production_option): ?>
              <?php if (!in_array($bb_production_option, $bb_production_options, true)): ?>
                <label><input type="checkbox" value="<?php echo esc_attr($bb_production_option); ?>" data-bb-production-option> <?php echo esc_html($bb_production_option); ?></label>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </details>
        <div class="bb-inline-error" data-for="bb_production"></div>
      </td>
    </tr>
    <tr><th><label for="bb_price">Price (USD)</label></th><td><span class="bb-price-cell"><input type="number" min="0" step="0.01" id="bb_price" class="regular-text" required /><button type="button" class="bb-price-helper" aria-label="Generate price" title="Generate price">?</button></span><div class="bb-inline-error" data-for="bb_price"></div></td></tr>
    <tr><th>Taxable</th><td><label><input type="radio" name="bb_taxable" value="taxable" checked> Yes</label> &nbsp;<label><input type="radio" name="bb_taxable" value="none"> No</label></td></tr>
    <tr>
      <th><label for="bb_special_instructions">Special Instructions for production</label></th>
      <td>
        <textarea id="bb_special_instructions" rows="4" class="large-text" placeholder="Notes for production team (optional)"></textarea>
      </td>
    </tr>
  </tbody></table>
  <p><button class="button button-primary" id="bb_create_btn">Create Product</button><span class="spinner" style="float:none;"></span></p></div>
<?php }
