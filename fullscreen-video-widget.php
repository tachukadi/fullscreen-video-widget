<?php
/**
 * Plugin Name: FullScreen Video Background Widget
 * Description: A WordPress widget that displays a full-width background video with autoplay
 * Version: 1.0.0
 * Author: Sachin Solanki
 * Author URI: https://forward.co.in
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Register the widget
add_action('widgets_init', function() {
    register_widget('FullScreen_Video_Background_Widget');
});

class FullScreen_Video_Background_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'fullscreen_video_background',
            __('FullScreen Video Background', 'text_domain'),
            array(
                'description' => __('Display a full-width background video with autoplay', 'text_domain'),
                'customize_selective_refresh' => true,
            )
        );
        
        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ('widgets.php' !== $hook) {
            return;
        }
        
        wp_enqueue_media();
        
        // Inline admin JavaScript
        wp_add_inline_script('jquery', '
            jQuery(document).ready(function($) {
                function initializeMediaUploader() {
                    $(document).on("click", ".select-video-btn", function(e) {
                        e.preventDefault();
                        var button = $(this);
                        var urlField = $("#" + button.data("url-field"));
                        var idField = $("#" + button.data("id-field"));
                        
                        var mediaFrame = wp.media({
                            title: "Select or Upload Video",
                            button: { text: "Use this video" },
                            library: { type: "video" },
                            multiple: false
                        });
                        
                        mediaFrame.on("select", function() {
                            var attachment = mediaFrame.state().get("selection").first().toJSON();
                            urlField.val(attachment.url);
                            idField.val(attachment.id);
                            urlField.trigger("change");
                        });
                        
                        mediaFrame.open();
                    });
                }
                
                initializeMediaUploader();
                $(document).on("widget-updated widget-added", function() {
                    initializeMediaUploader();
                });
            });
        ');
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_frontend_scripts() {
        // Inline CSS
        wp_add_inline_style('wp-block-library', '
            .fullscreen-video-background-widget {
                position: relative;
                width: 100vw;
                margin-left: calc(-50vw + 50%);
                overflow: hidden;
                background: #000;
            }
            
            .widget.widget_fullscreen_video_background {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            
            .fullscreen-video-background-widget .video-container {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                overflow: hidden;
            }
            
            .fullscreen-video-background-widget .background-video {
                position: absolute;
                top: 50%;
                left: 50%;
                min-width: 100%;
                min-height: 100%;
                width: auto;
                height: auto;
                transform: translateX(-50%) translateY(-50%);
                object-fit: cover;
                z-index: 1;
            }
            
            /* Mobile video fix */
            @media (max-width: 768px) {
                .fullscreen-video-background-widget .background-video {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    transform: none;
                    object-fit: cover;
                    object-position: center center;
                }
            }
            
            /* iOS specific fix */
            @supports (-webkit-touch-callout: none) {
                .fullscreen-video-background-widget .background-video {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    transform: none;
                    object-fit: cover;
                }
            }
            
            .fullscreen-video-background-widget .video-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 2;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .fullscreen-video-background-widget .overlay-content {
                padding: 20px;
                max-width: 1200px;
                margin: 0 auto;
                text-align: center;
                color: #ffffff;
            }
            
            .fullscreen-video-background-widget .overlay-content h1,
            .fullscreen-video-background-widget .overlay-content h2,
            .fullscreen-video-background-widget .overlay-content h3,
            .fullscreen-video-background-widget .overlay-content h4,
            .fullscreen-video-background-widget .overlay-content h5,
            .fullscreen-video-background-widget .overlay-content h6,
            .fullscreen-video-background-widget .overlay-content p {
                color: #ffffff;
                margin-bottom: 20px;
            }
            
            @media (max-width: 1024px) {
                .fullscreen-video-background-widget .overlay-content {
                    padding: 15px;
                }
                .fullscreen-video-background-widget .overlay-content h1 {
                    font-size: 2em;
                }
                .fullscreen-video-background-widget .overlay-content p {
                    font-size: 16px;
                }
            }
            
            @media (max-width: 768px) {
                .fullscreen-video-background-widget .overlay-content {
                    padding: 10px;
                }
                .fullscreen-video-background-widget .overlay-content h1 {
                    font-size: 1.5em;
                }
                .fullscreen-video-background-widget .overlay-content p {
                    font-size: 14px;
                }
            }
            
            .widget-area .fullscreen-video-background-widget,
            .sidebar .fullscreen-video-background-widget,
            #secondary .fullscreen-video-background-widget {
                margin-left: calc(-50vw + 50%);
                margin-right: calc(-50vw + 50%);
            }
        ');
        
        // Inline JavaScript for frontend
        wp_add_inline_script('jquery', '
            jQuery(document).ready(function($) {
                var videos = $(".fullscreen-video-background-widget .background-video");
                
                videos.each(function() {
                    var video = this;
                    
                    // Ensure video plays
                    video.addEventListener("canplay", function() {
                        video.play();
                    });
                    
                    // Retry play if it fails
                    video.addEventListener("pause", function() {
                        if (!video.seeking) {
                            video.play().catch(function(error) {
                                console.log("Autoplay prevented:", error);
                            });
                        }
                    });
                });
                
                // Responsive height adjustment
                function adjustVideoHeight() {
                    var widgets = $(".fullscreen-video-background-widget");
                    var isMobile = $(window).width() <= 768;
                    
                    widgets.each(function() {
                        if (isMobile) {
                            var mobileHeight = $(this).data("mobile-height");
                            if (mobileHeight) {
                                $(this).css("height", mobileHeight + "px");
                            }
                        }
                    });
                }
                
                adjustVideoHeight();
                $(window).resize(function() {
                    adjustVideoHeight();
                });
            });
        ');
    }
    
    /**
     * Widget frontend output
     */
    public function widget($args, $instance) {
        $video_url = !empty($instance['video_url']) ? esc_url($instance['video_url']) : '';
        $video_height = !empty($instance['video_height']) ? absint($instance['video_height']) : 500;
        $mobile_height = !empty($instance['mobile_height']) ? absint($instance['mobile_height']) : 300;
        $overlay_content = !empty($instance['overlay_content']) ? wp_kses_post($instance['overlay_content']) : '';
        $overlay_opacity = isset($instance['overlay_opacity']) ? floatval($instance['overlay_opacity']) : 0.3;
        $mute_video = isset($instance['mute_video']) ? (bool) $instance['mute_video'] : true;
        
        if (empty($video_url)) {
            return;
        }
        
        echo $args['before_widget'];
        ?>
        
        <div class="fullscreen-video-background-widget" style="height: <?php echo $video_height; ?>px;" data-mobile-height="<?php echo $mobile_height; ?>">
            <div class="video-container">
                <video class="background-video" 
                       autoplay 
                       loop 
                       <?php echo $mute_video ? 'muted' : ''; ?> 
                       playsinline
                       poster="">
                    <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                    <source src="<?php echo esc_url(str_replace('.mp4', '.webm', $video_url)); ?>" type="video/webm">
                    <source src="<?php echo esc_url(str_replace('.mp4', '.ogv', $video_url)); ?>" type="video/ogg">
                    Your browser does not support the video tag.
                </video>
            </div>
            
            <?php if (!empty($overlay_content)): ?>
            <div class="video-overlay" style="background: rgba(0, 0, 0, <?php echo $overlay_opacity; ?>);">
                <div class="overlay-content">
                    <?php echo $overlay_content; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <style>
            @media (max-width: 768px) {
                .fullscreen-video-background-widget {
                    height: <?php echo $mobile_height; ?>px !important;
                }
            }
        </style>
        
        <?php
        echo $args['after_widget'];
    }
    
    /**
     * Widget backend form
     */
    public function form($instance) {
        $video_url = !empty($instance['video_url']) ? $instance['video_url'] : '';
        $video_id = !empty($instance['video_id']) ? $instance['video_id'] : '';
        $video_height = !empty($instance['video_height']) ? $instance['video_height'] : 500;
        $mobile_height = !empty($instance['mobile_height']) ? $instance['mobile_height'] : 300;
        $overlay_content = !empty($instance['overlay_content']) ? $instance['overlay_content'] : '';
        $overlay_opacity = isset($instance['overlay_opacity']) ? $instance['overlay_opacity'] : 0.3;
        $mute_video = isset($instance['mute_video']) ? (bool) $instance['mute_video'] : true;
        ?>
        
        <p>
            <label for="<?php echo $this->get_field_id('video_url'); ?>"><?php _e('Video URL:', 'text_domain'); ?></label>
            <input class="widefat video-url-field" 
                   id="<?php echo $this->get_field_id('video_url'); ?>" 
                   name="<?php echo $this->get_field_name('video_url'); ?>" 
                   type="text" 
                   value="<?php echo esc_url($video_url); ?>" 
                   placeholder="https://example.com/video.mp4" />
            <input type="hidden" 
                   class="video-id-field"
                   id="<?php echo $this->get_field_id('video_id'); ?>" 
                   name="<?php echo $this->get_field_name('video_id'); ?>" 
                   value="<?php echo esc_attr($video_id); ?>" />
            <br>
            <button type="button" 
                    class="button button-secondary select-video-btn" 
                    style="margin-top: 5px;"
                    data-url-field="<?php echo $this->get_field_id('video_url'); ?>"
                    data-id-field="<?php echo $this->get_field_id('video_id'); ?>">
                <?php _e('Select Video from Media Library', 'text_domain'); ?>
            </button>
            <br>
            <small style="color: #666; display: block; margin-top: 5px;">
                <?php _e('Supported formats: MP4, WebM, OGG. Recommended: MP4 format, 2-5MB file size', 'text_domain'); ?>
            </small>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('video_height'); ?>"><?php _e('Desktop Video Height (px):', 'text_domain'); ?></label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('video_height'); ?>" 
                   name="<?php echo $this->get_field_name('video_height'); ?>" 
                   type="number" 
                   min="100" 
                   max="1000" 
                   value="<?php echo esc_attr($video_height); ?>" />
            <small><?php _e('Default: 500px. Recommended: 400-700px for hero sections', 'text_domain'); ?></small>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('mobile_height'); ?>"><?php _e('Mobile Video Height (px):', 'text_domain'); ?></label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('mobile_height'); ?>" 
                   name="<?php echo $this->get_field_name('mobile_height'); ?>" 
                   type="number" 
                   min="100" 
                   max="600" 
                   value="<?php echo esc_attr($mobile_height); ?>" />
            <small><?php _e('Default: 300px. Applied to devices under 768px width', 'text_domain'); ?></small>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('mute_video'); ?>">
                <input type="checkbox" 
                       id="<?php echo $this->get_field_id('mute_video'); ?>" 
                       name="<?php echo $this->get_field_name('mute_video'); ?>" 
                       <?php checked($mute_video); ?> />
                <?php _e('Mute video (required for autoplay in most browsers)', 'text_domain'); ?>
            </label>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('overlay_opacity'); ?>"><?php _e('Overlay Opacity:', 'text_domain'); ?></label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('overlay_opacity'); ?>" 
                   name="<?php echo $this->get_field_name('overlay_opacity'); ?>" 
                   type="number" 
                   min="0" 
                   max="1" 
                   step="0.1" 
                   value="<?php echo esc_attr($overlay_opacity); ?>" />
            <small><?php _e('0 = transparent, 1 = opaque. Default: 0.3', 'text_domain'); ?></small>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('overlay_content'); ?>"><?php _e('Overlay Content (optional):', 'text_domain'); ?></label>
            <textarea class="widefat" 
                      id="<?php echo $this->get_field_id('overlay_content'); ?>" 
                      name="<?php echo $this->get_field_name('overlay_content'); ?>" 
                      rows="5"
                      placeholder="<h1>Welcome to Our Site</h1><p>Your tagline here</p>"><?php echo esc_textarea($overlay_content); ?></textarea>
            <small><?php _e('HTML allowed. This content will appear over the video.', 'text_domain'); ?></small>
        </p>
        
        <hr style="margin: 20px 0;">
        
        <p style="background: #f1f1f1; padding: 10px; border-left: 4px solid #0073aa;">
            <strong><?php _e('Usage Tips:', 'text_domain'); ?></strong><br>
            • <?php _e('For best results, place this widget in a full-width widget area', 'text_domain'); ?><br>
            • <?php _e('Use 16:9 aspect ratio videos (1920x1080)', 'text_domain'); ?><br>
            • <?php _e('Always enable mute for reliable autoplay', 'text_domain'); ?><br>
            • <?php _e('Optimize video file size for faster loading', 'text_domain'); ?>
        </p>
        
        <?php
    }
    
    /**
     * Update widget settings
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['video_url'] = !empty($new_instance['video_url']) ? esc_url_raw($new_instance['video_url']) : '';
        $instance['video_id'] = !empty($new_instance['video_id']) ? absint($new_instance['video_id']) : '';
        $instance['video_height'] = !empty($new_instance['video_height']) ? absint($new_instance['video_height']) : 500;
        $instance['mobile_height'] = !empty($new_instance['mobile_height']) ? absint($new_instance['mobile_height']) : 300;
        $instance['overlay_content'] = !empty($new_instance['overlay_content']) ? wp_kses_post($new_instance['overlay_content']) : '';
        $instance['overlay_opacity'] = isset($new_instance['overlay_opacity']) ? floatval($new_instance['overlay_opacity']) : 0.3;
        $instance['mute_video'] = !empty($new_instance['mute_video']) ? true : false;
        
        return $instance;
    }
}
