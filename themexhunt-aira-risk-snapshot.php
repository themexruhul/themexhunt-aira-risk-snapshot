<?php
/**
 * Plugin Name: ThemexHunt AIRA Risk Snapshot
 * Description: Shortcode for Quarterly Risk Snapshot and Regional Risk Assessment forms with a WP REST proxy.
 * Version: 2.0.0
 * Author: ThemexHunt
 */

if (!defined('ABSPATH')) { exit; }

final class ThemexHunt_AIRA_Risk_Snapshot {
  const REST_NAMESPACE = 'themexhunt/v1';
  const REST_ROUTE     = '/aira-risks';
  const ASSET_HANDLE   = 'themexhunt-aira-snapshot';

  public static function init(): void {
    add_shortcode('themexhunt_aira_snapshot', [__CLASS__, 'render_shortcode']);
    add_shortcode('themexhunt_aira_quarterly_snapshot', [__CLASS__, 'render_quarterly_shortcode']);
    add_shortcode('themexhunt_aira_regional_risk', [__CLASS__, 'render_regional_shortcode']);
    add_action('wp_enqueue_scripts', [__CLASS__, 'register_assets']);
    add_action('rest_api_init', [__CLASS__, 'register_rest']);
  }

  public static function register_assets(): void {
    wp_register_style(
      self::ASSET_HANDLE,
      plugins_url('assets/themexhunt-aira.css', __FILE__),
      [],
      '2.0.0'
    );

    wp_register_script(
      self::ASSET_HANDLE,
      plugins_url('assets/themexhunt-aira.js', __FILE__),
      [],
      '2.0.0',
      true
    );
  }

  private static function get_defaults(array $atts = []): array {
    return shortcode_atts([
      'countries_path' => 'assets/data/all_countries.json',
      'sectors_path'   => 'assets/data/industries_sectors.json',
      'demo_url'       => 'https://sysonex.com/appointment-booking/',
      'privacy_url'    => site_url('/privacy-policy'),
      'upstream_api'   => 'https://aira.mangocliff-00d09f6b.centralus.azurecontainerapps.io/get_industry_risks',
      'default_tab'    => 'quarterly',
      'debug'          => '0',
    ], $atts, 'themexhunt_aira_snapshot');
  }

  private static function enqueue_assets(array $atts): void {
    wp_enqueue_style(self::ASSET_HANDLE);
    wp_enqueue_script(self::ASSET_HANDLE);

    wp_localize_script(self::ASSET_HANDLE, 'themexhuntAiraConfig', [
      'restUrl'      => esc_url_raw(rest_url(self::REST_NAMESPACE . self::REST_ROUTE)),
      'restNonce'    => wp_create_nonce('wp_rest'),
      'countriesUrl' => esc_url_raw(plugins_url(ltrim($atts['countries_path'], '/'), __FILE__)),
      'sectorsUrl'   => esc_url_raw(plugins_url(ltrim($atts['sectors_path'], '/'), __FILE__)),
      'demoUrl'      => esc_url_raw($atts['demo_url']),
      'privacyUrl'   => esc_url_raw($atts['privacy_url']),
      'upstreamApi'  => esc_url_raw($atts['upstream_api']),
      'defaultTab'   => sanitize_key($atts['default_tab']),
      'debug'        => ($atts['debug'] === '1'),
      'regions'      => self::get_region_map(),
      'regionalRiskCategories' => [
        'Political & Governance',
        'Economic & Market',
        'Regulatory & Compliance',
        'Cyber & Technology',
        'Supply Chain & Logistics',
        'Environmental & Climate',
        'Security & Geopolitical',
        'Labor & Workforce',
        'Infrastructure & Utilities',
        'Public Health & Social Stability'
      ],
    ]);
  }

  public static function render_shortcode($atts): string {
    $atts = self::get_defaults((array) $atts);
    self::enqueue_assets($atts);
    ob_start();
    self::render_tabs_nav($atts['default_tab']);
    self::render_quarterly_panel($atts, true);
    self::render_regional_panel($atts, false);
    return ob_get_clean();
  }

  public static function render_quarterly_shortcode($atts): string {
    $atts = self::get_defaults((array) $atts);
    self::enqueue_assets($atts);
    ob_start();
    self::render_quarterly_panel($atts, true, true);
    return ob_get_clean();
  }

  public static function render_regional_shortcode($atts): string {
    $atts = self::get_defaults((array) $atts);
    self::enqueue_assets($atts);
    ob_start();
    self::render_regional_panel($atts, true, true);
    return ob_get_clean();
  }

  private static function render_tabs_nav(string $default_tab): void {
    $is_quarterly = ($default_tab !== 'regional');
    ?>
    <div class="themexhunt-aira-tabs" role="tablist" aria-label="Risk form tabs">
      <button type="button" class="themexhunt-aira-tab <?php echo $is_quarterly ? 'is-active' : ''; ?>" data-aira-tab="quarterly" role="tab" aria-selected="<?php echo $is_quarterly ? 'true' : 'false'; ?>">Quarterly Risk Snapshot</button>
      <button type="button" class="themexhunt-aira-tab <?php echo !$is_quarterly ? 'is-active' : ''; ?>" data-aira-tab="regional" role="tab" aria-selected="<?php echo !$is_quarterly ? 'true' : 'false'; ?>">Regional Risk</button>
    </div>
    <?php
  }

  private static function render_quarterly_panel(array $atts, bool $active = false, bool $standalone = false): void {
    ?>
    <div class="themexhunt-aira-panel <?php echo $active ? 'is-active' : ''; ?> <?php echo $standalone ? 'is-standalone' : ''; ?>" data-aira-panel="quarterly" <?php echo $active ? '' : 'hidden'; ?>>
      <div class="themexhunt-aira-wrap">
        <div class="themexhunt-aira-card">
          <h2 class="themexhunt-aira-title">AIRA Risk Snapshot</h2>
          <p class="themexhunt-aira-subtitle">See what AIRA can do in under 30 seconds. Select your industry and location, then generate a quarterly snapshot.</p>

          <form class="themexhunt-aira-form" id="themexhuntAiraQuarterlyForm" data-aira-form="quarterly" novalidate>
            <div class="themexhunt-aira-grid themexhunt-aira-grid-2">
              <div>
                <label for="themexhuntAiraQuarterlyName">Name *</label>
                <input id="themexhuntAiraQuarterlyName" type="text" placeholder="Your name" autocomplete="name" required />
              </div>
              <div>
                <label for="themexhuntAiraQuarterlyOrg">Organization *</label>
                <input id="themexhuntAiraQuarterlyOrg" type="text" placeholder="Company / Organization" autocomplete="organization" required />
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-2">
              <div>
                <label for="themexhuntAiraQuarterlySector">Industry sector *</label>
                <select id="themexhuntAiraQuarterlySector" required>
                  <option value="">Loading sectors...</option>
                </select>
              </div>
              <div>
                <label for="themexhuntAiraQuarterlyDivision">Industry division *</label>
                <select id="themexhuntAiraQuarterlyDivision" required disabled>
                  <option value="">Select a sector first</option>
                </select>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-2">
              <div>
                <label for="themexhuntAiraQuarterlyCountry">Location (Country) *</label>
                <select id="themexhuntAiraQuarterlyCountry" required>
                  <option value="">Loading countries...</option>
                </select>
              </div>
              <div>
                <label for="themexhuntAiraQuarterlyEmail">Work email address *</label>
                <input id="themexhuntAiraQuarterlyEmail" type="email" placeholder="name@company.com" autocomplete="email" required />
                <div class="themexhunt-aira-help">Must use a business/work email.</div>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-2">
              <div>
                <label for="themexhuntAiraQuarterlyQuarter">Quarter (optional)</label>
                <select id="themexhuntAiraQuarterlyQuarter" disabled>
                  <option value="">Current Quarter</option>
                  <option value="Q1">Q1</option>
                  <option value="Q2">Q2</option>
                  <option value="Q3">Q3</option>
                  <option value="Q4">Q4</option>
                </select>
              </div>
              <div>
                <label for="themexhuntAiraQuarterlyYear">Year (optional)</label>
                <input id="themexhuntAiraQuarterlyYear" type="number" min="2000" max="2100" placeholder="Current year" disabled/>
              </div>
            </div>

            <?php self::render_consents('Quarterly', $atts['privacy_url']); ?>

            <div class="themexhunt-aira-actions">
              <button type="submit" class="themexhunt-aira-btn themexhunt-aira-btn-primary" id="themexhuntAiraQuarterlySubmit">Generate My Risk Snapshot</button>
              <button type="button" class="themexhunt-aira-btn" data-aira-reset="quarterly">Reset</button>
              <span class="themexhunt-aira-status" id="themexhuntAiraQuarterlyStatus"></span>
            </div>
          </form>

          <?php self::render_result_markup('quarterly', 'AIRA Quarterly Risk Snapshot', $atts['demo_url'], 'Book a 30-minute SysRisk demo'); ?>
        </div>
      </div>
    </div>
    <?php
  }

  private static function render_regional_panel(array $atts, bool $active = false, bool $standalone = false): void {
    ?>
    <div class="themexhunt-aira-panel <?php echo $active ? 'is-active' : ''; ?> <?php echo $standalone ? 'is-standalone' : ''; ?>" data-aira-panel="regional" <?php echo $active ? '' : 'hidden'; ?>>
      <div class="themexhunt-aira-wrap">
        <div class="themexhunt-aira-card">
          <h2 class="themexhunt-aira-title">Regional Risk Assessment</h2>
          <p class="themexhunt-aira-subtitle">Generate a comprehensive regional risk snapshot. Select your region, country and risk category to analyze location-specific risks.</p>

          <form class="themexhunt-aira-form" id="themexhuntAiraRegionalForm" data-aira-form="regional" novalidate>
            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalName">Name *</label>
                <input id="themexhuntAiraRegionalName" type="text" placeholder="Your name" autocomplete="name" required />
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalOrg">Organization *</label>
                <input id="themexhuntAiraRegionalOrg" type="text" placeholder="Company / Organization" autocomplete="organization" required />
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalRegion">Region *</label>
                <select id="themexhuntAiraRegionalRegion" required>
                  <option value="">Select a region</option>
                </select>
                <div class="themexhunt-aira-help">Select the geographic region for risk assessment.</div>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalCountry">Country *</label>
                <select id="themexhuntAiraRegionalCountry" required disabled>
                  <option value="">Select a region first</option>
                </select>
                <div class="themexhunt-aira-help">Countries are filtered based on selected region.</div>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalCategory">Risk category *</label>
                <select id="themexhuntAiraRegionalCategory" required>
                  <option value="">Select a risk category</option>
                </select>
                <div class="themexhunt-aira-help">Primary risk category for regional assessment.</div>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalEmail">Work email address *</label>
                <input id="themexhuntAiraRegionalEmail" type="email" placeholder="name@company.com" autocomplete="email" required />
                <div class="themexhunt-aira-help">Tip: use a work email for best deliverability.</div>
              </div>
            </div>

            <div class="themexhunt-aira-grid themexhunt-aira-grid-1">
              <div>
                <label for="themexhuntAiraRegionalYear">Year (optional)</label>
                <select id="themexhuntAiraRegionalYear" disabled>
                  <option value="">Current</option>
                </select>
              </div>
            </div>

            <?php self::render_consents('Regional', $atts['privacy_url']); ?>

            <div class="themexhunt-aira-actions">
              <button type="submit" class="themexhunt-aira-btn themexhunt-aira-btn-primary" id="themexhuntAiraRegionalSubmit">Generate Regional Risk Report</button>
              <button type="button" class="themexhunt-aira-btn" data-aira-reset="regional">Reset</button>
              <span class="themexhunt-aira-status" id="themexhuntAiraRegionalStatus"></span>
            </div>
          </form>

          <?php self::render_result_markup('regional', 'Regional Risk Assessment', $atts['demo_url'], 'Book a regional risk review'); ?>
        </div>
      </div>
    </div>
    <?php
  }

  private static function render_consents(string $prefix, string $privacy_url): void {
    $key = strtolower($prefix);
    ?>
    <div class="themexhunt-aira-consents">
      <label class="themexhunt-aira-chk">
        <input id="themexhuntAira<?php echo esc_attr($prefix); ?>C1" type="checkbox" required />
        <span>I understand this snapshot is AI-generated and may be inaccurate.</span>
      </label>
      <label class="themexhunt-aira-chk">
        <input id="themexhuntAira<?php echo esc_attr($prefix); ?>C2" type="checkbox" required />
        <span>I consent to receive the report by email and agree to marketing follow-up.</span>
      </label>
      <label class="themexhunt-aira-chk">
        <input id="themexhuntAira<?php echo esc_attr($prefix); ?>C3" type="checkbox" required />
        <span>I agree not to resell or redistribute this output.</span>
      </label>
      <div class="themexhunt-aira-help">By continuing, you agree to our <a href="<?php echo esc_url($privacy_url); ?>" target="_blank" rel="noopener">Privacy Policy</a>.</div>
    </div>
    <?php
  }

  private static function render_result_markup(string $type, string $title, string $demo_url, string $cta_label): void {
    $uc = ucfirst($type);
    ?>
    <div class="themexhunt-aira-result" id="themexhuntAira<?php echo esc_attr($uc); ?>Result" hidden>
      <h3 class="themexhunt-aira-result-title"><?php echo esc_html($title); ?></h3>
      <div class="themexhunt-aira-help" id="themexhuntAira<?php echo esc_attr($uc); ?>MetaLine"></div>
      <div class="themexhunt-aira-empty" id="themexhuntAira<?php echo esc_attr($uc); ?>Empty" hidden></div>
      <div class="themexhunt-aira-tablewrap" id="themexhuntAira<?php echo esc_attr($uc); ?>TableWrap">
        <table class="themexhunt-aira-table" aria-label="Risk table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Risk</th>
              <th>Description</th>
              <th>Likelihood</th>
              <th>Impact</th>
            </tr>
          </thead>
          <tbody id="themexhuntAira<?php echo esc_attr($uc); ?>Tbody"></tbody>
        </table>
      </div>
      <div class="themexhunt-aira-disclaimer">AI-generated output: for directional insight only. It is not legal, financial, or compliance advice.</div>
      <div class="themexhunt-aira-cta">
        <a class="themexhunt-aira-demo" href="<?php echo esc_url($demo_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($cta_label); ?></a>
      </div>
    </div>
    <?php
  }

  public static function register_rest(): void {
    register_rest_route(self::REST_NAMESPACE, self::REST_ROUTE, [
      'methods'  => 'POST',
      'callback' => [__CLASS__, 'rest_proxy'],
      'permission_callback' => '__return_true',
    ]);
  }

  public static function rest_proxy(\WP_REST_Request $request) {
    $nonce = $request->get_header('X-WP-Nonce');
    if ($nonce && !wp_verify_nonce($nonce, 'wp_rest')) {
      return new \WP_REST_Response(['error' => 'Invalid nonce'], 403);
    }

    $form_type = sanitize_key((string) $request->get_param('form_type'));
    if (!in_array($form_type, ['quarterly', 'regional'], true)) {
      return new \WP_REST_Response(['error' => 'Invalid form type'], 400);
    }

    $email_raw = (string) $request->get_param('email');
    $email = sanitize_email($email_raw);
    if (!$email || !is_email($email)) {
      return new \WP_REST_Response(['error' => 'A valid email is required'], 400);
    }

    $now_ts     = (int) current_time('timestamp');
    $today      = date('Y-m-d', $now_ts);
    $email_hash = hash('sha256', strtolower(trim($email)));
    $lock_key   = 'aira_' . $form_type . '_' . $today . '_' . $email_hash;

    if (get_transient($lock_key)) {
      return new \WP_REST_Response(['error' => 'This email has already been used today. Please try again tomorrow.'], 429);
    }

    set_transient($lock_key, 'pending', 5 * MINUTE_IN_SECONDS);

    if ($form_type === 'regional') {
      $region = sanitize_text_field((string) $request->get_param('region'));
      $location = sanitize_text_field((string) $request->get_param('location'));
      $risk_category = sanitize_text_field((string) $request->get_param('risk_category'));
      $year = absint($request->get_param('year')) ?: (int) gmdate('Y');

      if (!$region || !$location || !$risk_category) {
        delete_transient($lock_key);
        return new \WP_REST_Response(['error' => 'Region, country and risk category are required.'], 400);
      }

      $result = [
        'form_type' => 'regional',
        'risks' => self::build_regional_risks($region, $location, $risk_category, $year),
      ];

      $end_of_day_ts = (int) strtotime('tomorrow', $now_ts);
      set_transient($lock_key, 1, max(60, $end_of_day_ts - $now_ts));
      return new \WP_REST_Response($result, 200);
    }

    $sector   = sanitize_text_field((string) $request->get_param('industry_sector'));
    $division = sanitize_text_field((string) $request->get_param('division'));
    $location = sanitize_text_field((string) $request->get_param('location'));

    if (!$sector || !$division || !$location) {
      delete_transient($lock_key);
      return new \WP_REST_Response(['error' => 'Industry sector, division and location are required.'], 400);
    }

    $upstream = (string) $request->get_param('upstream_api');
    $api_url  = $upstream ? esc_url_raw($upstream) : 'https://aira.mangocliff-00d09f6b.centralus.azurecontainerapps.io/get_industry_risks';

    $response = wp_remote_post($api_url, [
      'timeout' => 25,
      'headers' => [
        'Accept'       => 'application/json',
        'Content-Type' => 'application/json',
      ],
      'body' => wp_json_encode([
        'industry_sector' => $sector,
        'division'        => $division,
        'location'        => $location,
      ]),
    ]);

    if (is_wp_error($response)) {
      delete_transient($lock_key);
      return new \WP_REST_Response(['error' => $response->get_error_message()], 500);
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = (string) wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if ($decoded === null) {
      delete_transient($lock_key);
      return new \WP_REST_Response(['error' => 'Invalid JSON from upstream API', 'raw' => $body], 502);
    }

    if ($code < 200 || $code >= 300) {
      delete_transient($lock_key);
      return new \WP_REST_Response($decoded, $code);
    }

    $end_of_day_ts = (int) strtotime('tomorrow', $now_ts);
    set_transient($lock_key, 1, max(60, $end_of_day_ts - $now_ts));
    return new \WP_REST_Response($decoded, 200);
  }

  private static function build_regional_risks(string $region, string $country, string $risk_category, int $year): array {
    $seed = abs(crc32(strtolower($region . '|' . $country . '|' . $risk_category . '|' . $year)));
    mt_srand($seed);

    $templates = [
      ['title' => 'Policy shifts', 'description' => 'Government policy or enforcement changes may affect operating conditions and investment planning.'],
      ['title' => 'Cross-border disruption', 'description' => 'Border controls, customs delays or trade friction may interrupt movement of goods and services.'],
      ['title' => 'Talent availability', 'description' => 'Local labor shortages or capability gaps may slow execution and increase operating costs.'],
      ['title' => 'Infrastructure reliability', 'description' => 'Power, transport or telecom disruptions may affect continuity and service levels.'],
      ['title' => 'Currency and inflation pressure', 'description' => 'Exchange-rate volatility and inflation may affect margins, pricing and budget certainty.'],
      ['title' => 'Cyber exposure', 'description' => 'Regional threat activity and uneven controls may increase the likelihood of cyber incidents.'],
      ['title' => 'Regulatory complexity', 'description' => 'Licensing, reporting and compliance obligations may become more difficult to manage consistently.'],
      ['title' => 'Environmental disruption', 'description' => 'Weather events or environmental stressors may disrupt facilities, sourcing and logistics.'],
      ['title' => 'Supply chain bottlenecks', 'description' => 'Port congestion, transport gaps or supplier concentration may increase delays and shortages.'],
      ['title' => 'Social instability', 'description' => 'Protests, unrest or public-health pressure may reduce predictability and operating resilience.'],
    ];

    $likelihoods = ['Low', 'Medium', 'High'];
    $impacts = ['Low', 'Medium', 'High'];
    $out = [];

    shuffle($templates);
    for ($i = 0; $i < 7; $i++) {
      $tpl = $templates[$i % count($templates)];
      $out[] = [
        'category' => $risk_category,
        'title' => $tpl['title'],
        'description' => $country . ': ' . $tpl['description'],
        'likelihood' => $likelihoods[mt_rand(0, 2)],
        'impact' => $impacts[mt_rand(0, 2)],
      ];
    }

    mt_srand();
    return $out;
  }

  private static function get_region_map(): array {
    return [
      'Africa' => ['Algeria','Angola','Benin','Botswana','Burkina Faso','Burundi','Cabo Verde','Cameroon','Central African Republic','Chad','Comoros','Cote d\'Ivoire','Democratic Republic of the Congo','Djibouti','Egypt','Equatorial Guinea','Eritrea','Eswatini','Ethiopia','Gabon','Gambia','Ghana','Guinea','Guinea-Bissau','Kenya','Lesotho','Liberia','Libya','Madagascar','Malawi','Mali','Mauritania','Mauritius','Morocco','Mozambique','Namibia','Niger','Nigeria','Republic of Congo','Rwanda','Sao Tome and Principe','Senegal','Seychelles','Sierra Leone','Somalia','South Africa','South Sudan','Sudan','Tanzania','Togo','Tunisia','Uganda','Zambia','Zimbabwe'],
      'Asia' => ['Afghanistan','Armenia','Azerbaijan','Bahrain','Bangladesh','Bhutan','Brunei','Cambodia','China','Georgia','Hong Kong','India','Indonesia','Iran','Iraq','Israel','Japan','Jordan','Kazakhstan','Kuwait','Kyrgyzstan','Laos','Lebanon','Macau','Malaysia','Maldives','Mongolia','Myanmar','Nepal','North Korea','Oman','Pakistan','Palestine','Philippines','Qatar','Saudi Arabia','Singapore','South Korea','Sri Lanka','Syria','Taiwan','Tajikistan','Thailand','Timor-Leste','Turkey','Turkmenistan','United Arab Emirates','Uzbekistan','Vietnam','Yemen'],
      'Europe' => ['Albania','Andorra','Austria','Belarus','Belgium','Bosnia and Herzegovina','Bulgaria','Croatia','Cyprus','Czechia','Denmark','Estonia','Finland','France','Germany','Greece','Hungary','Iceland','Ireland','Italy','Kosovo','Latvia','Liechtenstein','Lithuania','Luxembourg','Malta','Moldova','Monaco','Montenegro','Netherlands','North Macedonia','Norway','Poland','Portugal','Romania','Russia','San Marino','Serbia','Slovakia','Slovenia','Spain','Sweden','Switzerland','Ukraine','United Kingdom','Vatican City'],
      'Latin America & Caribbean' => ['Antigua and Barbuda','Argentina','Aruba','Bahamas','Barbados','Belize','Bolivia','Brazil','Cayman Islands','Chile','Colombia','Costa Rica','Cuba','Dominica','Dominican Republic','Ecuador','El Salvador','Grenada','Guatemala','Guyana','Haiti','Honduras','Jamaica','Mexico','Nicaragua','Panama','Paraguay','Peru','Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Suriname','Trinidad and Tobago','Uruguay','Venezuela'],
      'Middle East' => ['Bahrain','Egypt','Iran','Iraq','Israel','Jordan','Kuwait','Lebanon','Oman','Palestine','Qatar','Saudi Arabia','Syria','Turkey','United Arab Emirates','Yemen'],
      'North America' => ['Bermuda','Canada','Greenland','Mexico','United States'],
      'Oceania' => ['Australia','Federated States of Micronesia','Fiji','Kiribati','Marshall Islands','Nauru','New Zealand','Palau','Papua New Guinea','Samoa','Solomon Islands','Tonga','Tuvalu','Vanuatu'],
    ];
  }
}

ThemexHunt_AIRA_Risk_Snapshot::init();
