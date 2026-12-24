<?php
/**
 * Metabox — SEO Preview Panel
 *
 * Renders a tabbed live preview panel in the WordPress admin sidebar.
 * Tabs: Google Preview, Facebook Preview, Twitter Preview, SEO Health.
 * Updates in real time as the editor types — no save required.
 *
 * The Facebook and Twitter tabs mirror header.php's OG resolution
 * chain (roci_og_title/roci_og_description falling back to the meta
 * title/description); the Google tab reads the meta fields directly.
 *
 * v1.3.0 (El Rocinante 8.40.0): markup only. The script is dist/js/seo-panel.js,
 * shared with the SEO Health tab, so the counters under the Google preview and the
 * checklist answer with one rule. $default_og_image is no longer read here.
 *
 * File:    inc/metabox/metabox-seo-preview.php
 * Version: 1.3.0
 * Updated: 2026-12-24
 *
 * @package ElRocinante
 */

defined( 'ABSPATH' ) || exit;

// ============================================================
// SEO PREVIEW PANEL — Google, Facebook, Twitter tabs
// ============================================================

function roci_seo_preview_html( $default_og_image ) {
    return array(
        'type' => 'custom_html',
        'std'  => '
        <style>
            .roci-preview-wrap { margin-top: 10px; }
            .roci-preview-tabs {
                display: flex;
                gap: 0;
                margin-bottom: 0;
                border-bottom: 2px solid #e0e0e0;
            }
            .roci-preview-tab {
                padding: 8px 20px;
                cursor: pointer;
                font-size: 13px;
                font-weight: 600;
                color: #666;
                border: none;
                background: none;
                border-bottom: 2px solid transparent;
                margin-bottom: -2px;
            }
            .roci-preview-tab.active {
                color: #2271b1;
                border-bottom: 2px solid #2271b1;
            }
            .roci-preview-panel {
                display: none;
                padding: 20px;
                background: #f9f9f9;
                border: 1px solid #e0e0e0;
                border-top: none;
            }
            .roci-preview-panel.active { display: block; }
            .roci-image-source {
                font-size: 11px;
                color: #888;
                margin-top: 6px;
                font-style: italic;
            }

            /* Google */
            .roci-google-preview { font-family: arial, sans-serif; max-width: 600px; }
            .roci-google-row { display: flex; align-items: flex-start; gap: 16px; }
            .roci-google-image {
                width: 92px; height: 92px; border-radius: 8px;
                flex-shrink: 0; background: #e4e6eb;
                display: flex; align-items: center; justify-content: center;
                font-size: 11px; color: #999; text-align: center; overflow: hidden;
            }
            .roci-google-image img { width: 100%; height: 100%; object-fit: cover; }
            .roci-google-text { flex: 1; }
            .roci-google-url { font-size: 14px; color: #202124; margin-bottom: 2px; }
            .roci-google-title {
                font-size: 20px; color: #1a0dab; margin-bottom: 4px;
                line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }
            .roci-google-desc {
                font-size: 14px; color: #4d5156; line-height: 1.5;
                display: -webkit-box; -webkit-line-clamp: 2;
                -webkit-box-orient: vertical; overflow: hidden;
            }
            .roci-char-count { font-size: 11px; margin-top: 4px; }
            .roci-char-count.over { color: #d63638; }
            .roci-char-count.good { color: #00a32a; }
            .roci-char-count.low  { color: #dba617; }

            /* Social */
            .roci-social-preview { max-width: 500px; border: 1px solid #dddfe2; font-family: Helvetica, Arial, sans-serif; }
            .roci-social-image {
                width: 100%; height: 260px; background: #e4e6eb;
                display: flex; align-items: center; justify-content: center;
                color: #bcc0c4; font-size: 13px; overflow: hidden; text-align: center;
            }
            .roci-social-image img { width: 100%; height: 100%; object-fit: cover; }
            .roci-social-body { padding: 12px; background: #f0f2f5; border-top: 1px solid #dddfe2; }
            .roci-social-domain { font-size: 12px; color: #65676b; text-transform: uppercase; margin-bottom: 4px; }
            .roci-social-title { font-size: 16px; font-weight: 600; color: #1c1e21; margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .roci-social-desc { font-size: 14px; color: #65676b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        </style>

        <div class="roci-preview-wrap">
            <div class="roci-preview-tabs">
                <button type="button" class="roci-preview-tab active" data-tab="google">Google Preview</button>
                <button type="button" class="roci-preview-tab" data-tab="facebook">Facebook Preview</button>
                <button type="button" class="roci-preview-tab" data-tab="twitter">Twitter Preview</button>
                <button type="button" class="roci-preview-tab" data-tab="health">SEO Health</button>
            </div>

            <!-- Google -->
            <div class="roci-preview-panel active" id="roci-tab-google">
                <div class="roci-google-preview">
                    <div class="roci-google-row">
                        <div class="roci-google-image" id="roci-google-img-wrap"><span>No image</span></div>
                        <div class="roci-google-text">
                            <div class="roci-google-url" id="roci-preview-url"></div>
                            <div class="roci-google-title" id="roci-preview-gtitle">Page Title</div>
                            <div class="roci-char-count" id="roci-title-count"></div>
                            <div class="roci-google-desc" id="roci-preview-gdesc">Meta description will appear here...</div>
                            <div class="roci-char-count" id="roci-desc-count"></div>
                        </div>
                    </div>
                    <div class="roci-image-source" id="roci-google-img-source"></div>
                </div>
            </div>

            <!-- Facebook -->
            <div class="roci-preview-panel" id="roci-tab-facebook">
                <div class="roci-social-preview">
                    <div class="roci-social-image" id="roci-fb-image-wrap"><span>No image set</span></div>
                    <div class="roci-social-body">
                        <div class="roci-social-domain" id="roci-fb-domain"></div>
                        <div class="roci-social-title" id="roci-fb-title">Page Title</div>
                        <div class="roci-social-desc" id="roci-fb-desc">Meta description...</div>
                    </div>
                </div>
                <div class="roci-image-source" id="roci-fb-img-source"></div>
            </div>

            <!-- Twitter -->
            <div class="roci-preview-panel" id="roci-tab-twitter">
                <div class="roci-social-preview">
                    <div class="roci-social-image" id="roci-tw-image-wrap"><span>No image set</span></div>
                    <div class="roci-social-body">
                        <div class="roci-social-domain" id="roci-tw-domain"></div>
                        <div class="roci-social-title" id="roci-tw-title">Page Title</div>
                        <div class="roci-social-desc" id="roci-tw-desc">Meta description...</div>
                    </div>
                </div>
                <div class="roci-image-source" id="roci-tw-img-source"></div>
            </div>

            <!-- SEO Health placeholder — filled by dist/js/seo-panel.js -->
            <div class="roci-preview-panel" id="roci-tab-health">
                <div id="roci-health-panel"></div>
            </div>

        </div>
        ',
    );
}