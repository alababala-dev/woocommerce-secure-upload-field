/**
 * Business – Custom Upload Form for Product 20690 Only
 * כולל: Multiple file upload (עד 10), שם מלא, טלפון, notes, reCAPTCHA,
 * הגבלת שליחות ליום (3), מניעת כפילויות, שליחת מייל מרוכז.
 * תמיכה מורחבת: כולל קבצי HEIC/HEIF (אייפון).
 */

/**
 * 0. Register UI hooks only when on product X
 */
add_action( 'template_redirect', 'ag_register_ui_hooks' );
function ag_register_ui_hooks() {
    if ( ! function_exists('is_product') || ! is_product() || get_queried_object_id() !== 20690 ) {
        return;
    }
    // הוספת תמיכה בקבצי אייפון (HEIC)
    add_filter( 'upload_mimes', 'ag_add_heic_mime_types' );

    add_action( 'wp_enqueue_scripts',                    'ag_enqueue_recaptcha' );
    add_action( 'woocommerce_before_add_to_cart_button', 'ag_add_custom_fields' );
    add_action( 'wp_footer',                             'ag_file_input_ui', 30 );
    add_action( 'wp_head',                               'ag_recaptcha_responsive_css' );
    add_action( 'wp_head',                               'ag_recaptcha_popup_fix', 999 );
    add_action( 'wp_head',                               'ag_recaptcha_bubble_fixed_center', 1000 );
}

/**
 * 0.1 Allow HEIC/HEIF files (iPhone formats)
 */
function ag_add_heic_mime_types( $mimes ) {
    $mimes['heic'] = 'image/heic';
    $mimes['heif'] = 'image/heif';
    return $mimes;
}

/**
 * 1. enqueue reCAPTCHA script
 */
function ag_enqueue_recaptcha() {
    wp_enqueue_script( 'google-recaptcha',
        'https://www.google.com/recaptcha/api.js',
        [], null, true
    );
}

/**
 * 2. inject fields + client‐side JS
 * שינוי: accept כולל במפורש heic/heif לאייפון
 */
function ag_add_custom_fields() {
    echo '<p class="form-row form-row-wide ag-upload-row">
            <label for="ag_custom_file">העלאת תמונות (עד 10 תמונות) <span class="required">*</span></label>
            <!-- שינוי: הוספת heic, heif לתמיכה מלאה באייפון -->
            <input type="file" id="ag_custom_file" name="ag_custom_file[]" accept="image/*,.heic,.heif" multiple>
          </p>
          <p class="form-row form-row-wide">
            <label for="ag_full_name">שם מלא <span class="required">*</span></label>
            <input type="text" id="ag_full_name" name="ag_full_name" required>
          </p>
          <p class="form-row form-row-wide">
            <label for="ag_phone">טלפון <span class="required">*</span></label>
            <input type="tel" id="ag_phone" name="ag_phone" required>
          </p>
          <p class="form-row form-row-wide">
            <label for="ag_notes">הערות נוספות:</label>
            <textarea id="ag_notes" name="ag_notes" rows="3"></textarea>
          </p>
          <p class="form-row form-row-wide">
            <div class="g-recaptcha" data-sitekey="YOUR_RECAPTCHA_SITE_KEY"></div>
          </p>';

    wc_enqueue_js( "
      jQuery(function($){
        var f = $('form.cart');
        f.attr('enctype','multipart/form-data');
        f.on('submit', function(e){
          if (! $('#ag_full_name').val().trim()) {
            e.preventDefault(); alert('נא להכניס שם מלא'); return false;
          }
          if (! $('#ag_phone').val().trim()) {
            e.preventDefault(); alert('נא להכניס טלפון'); return false;
          }
          var inp = $('#ag_custom_file')[0];
          if (! inp.files.length) {
            e.preventDefault(); alert('נא לבחור תמונות קודם'); return false;
          }
          // בדיקת כמות קבצים
          if (inp.files.length > 10) {
             e.preventDefault(); alert('ניתן להעלות עד 10 תמונות בלבד בפעם אחת.'); return false;
          }

          var maxPer = 10*1024*1024, maxAll = 50*1024*1024, total = 0;
          for (var i = 0; i < inp.files.length; i++) {
            if (inp.files[i].size > maxPer) {
              e.preventDefault();
              alert('גודל קובץ ' + inp.files[i].name + ' גדול מדי — עד 10MB לקובץ');
              return false;
            }
            total += inp.files[i].size;
          }
          if (total > maxAll) {
            e.preventDefault(); alert('הסכום הכולל של הקבצים חורג מ-50MB'); return false;
          }
        });
      });
    " );
}

/**
 * 3. enhance file‐input UI
 */
function ag_file_input_ui() {
    ?>
    <style>
      :root{--ag-yellow:#d6ba54;--ag-dark:#1f1f1f;}
      .ag-upload-row input[type=file]{display:none;}
      .ag-upload-btn {
        background:var(--ag-yellow);color:#000;width:100%;padding:12px;
        border:none;border-radius:6px;font-weight:600;cursor:pointer;
        transition:.25s;margin-bottom:6px;
      }
      .ag-upload-btn:hover{background:var(--ag-dark);color:#fff;}
      .ag-upload-info{display:flex;align-items:center;gap:8px;margin-bottom:16px;}
      .ag-upload-label{font-size:14px;color:#666;direction:rtl;}
      .ag-clear-btn{
        background:none;border:none;font-size:18px;color:#999;
        cursor:pointer;padding:0;
      }
      .ag-clear-btn:hover{color:#000;}
    </style>
    <script>
    jQuery(function($){
      var $r = $('.ag-upload-row'),
          $i = $r.find('input[type=file]'),
          $b = $('<button type="button" class="ag-upload-btn">בחרו תמונות (עד 10)</button>'),
          $info = $('<div class="ag-upload-info"><span class="ag-upload-label">לא נבחרו תמונות</span><button type="button" class="ag-clear-btn">×</button></div>'),
          $lbl  = $info.find('.ag-upload-label'),
          $clr  = $info.find('.ag-clear-btn');

      $r.append($b).append($info);
      $clr.hide();
      $b.on('click', function(){ $i.trigger('click'); });
      $i.on('change', function(){
        var f = this.files;
        if (f && f.length) {
          $lbl.text(f.length===1 ? f[0].name : (f.length+' תמונות נבחרו'));
          $clr.show();
        } else {
          $lbl.text('לא נבחרו תמונות');
          $clr.hide();
        }
      });
      $clr.on('click', function(){
        $i.val('');
        $lbl.text('לא נבחרו תמונות');
        $clr.hide();
      });
    });
    </script>
    <?php
}

/**
 * 4. server‐side validation (global, but guards product_id)
 * כולל: בדיקת מגבלת שליחות יומית + בדיקת כפילות קבצים
 */
add_filter( 'woocommerce_add_to_cart_validation', 'ag_validate_custom_fields', 10, 3 );
function ag_validate_custom_fields( $passed, $product_id, $quantity ) {
    if ( $product_id !== 20690 ) {
        return $passed;
    }

    // --- 1. אבטחה: בדיקת מגבלת 3 שליחות ביום ---
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_name = 'ag_upload_limit_' . md5($ip);
    $attempts = get_transient($transient_name);

    if ( false !== $attempts && $attempts >= 3 ) {
        wc_add_notice( 'חרגת ממכסת ההעלאות היומית (3 פעמים ביום). אנא נסה שוב מחר.', 'error' );
        return false;
    }

    // --- בדיקות שדות בסיסיות ---
    if ( empty( $_POST['ag_full_name'] ) ) {
        wc_add_notice( 'אנא הזן שם מלא.', 'error' );
        return false;
    }
    if ( empty( $_POST['ag_phone'] ) ) {
        wc_add_notice( 'אנא הזן טלפון.', 'error' );
        return false;
    }

    // --- בדיקת קבצים ---
    if ( empty( $_FILES['ag_custom_file']['name'][0] ) ) {
        wc_add_notice( 'אנא העלה לפחות תמונה אחת.', 'error' );
        return false;
    }

    $files = $_FILES['ag_custom_file'];
    $file_count = count($files['name']);

    // 2. בדיקת כמות מקסימלית (10)
    if ( $file_count > 10 ) {
        wc_add_notice( 'ניתן להעלות מקסימום 10 קבצים בפעם אחת.', 'error' );
        return false;
    }

    // 3. בדיקת כפילויות (חסימה והצגת הודעה)
    // אם יש פחות שמות ייחודיים מאשר סה"כ קבצים, סימן שיש כפילות
    if ( count(array_unique($files['name'])) < $file_count ) {
         wc_add_notice( 'נמצאו קבצים כפולים בהעלאה (אותו שם קובץ פעמיים). אנא בחר כל תמונה פעם אחת בלבד.', 'error' );
         return false;
    }

    // לולאה לבדיקת גדלים לכל קובץ
    for ($i = 0; $i < $file_count; $i++) {
        if ($files['size'][$i] > 10 * 1024 * 1024) {
             wc_add_notice( 'הקובץ ' . $files['name'][$i] . ' גדול מדי (מקסימום 10MB).', 'error' );
             return false;
        }
    }

    // --- reCAPTCHA ---
    if ( empty( $_POST['g-recaptcha-response'] ) ) {
        wc_add_notice( 'אנא אשר שאינך רובוט (reCAPTCHA).', 'error' );
        return false;
    }
    $resp = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
        'body' => [
            'secret'   => 'YOUR_RECAPTCHA_SECRET_KEY',
            'response' => sanitize_text_field( $_POST['g-recaptcha-response'] ),
            'remoteip' => $_SERVER['REMOTE_ADDR'],
        ]
    ] );
    $data = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( empty( $data['success'] ) ) {
        wc_add_notice( 'אימות reCAPTCHA נכשל.', 'error' );
        return false;
    }

    return $passed;
}

/**
 * 5. save full name, phone & notes into cart item data (global)
 */
add_filter( 'woocommerce_add_cart_item_data', 'ag_save_custom_fields_to_cart_item', 10, 2 );
function ag_save_custom_fields_to_cart_item( $cart_item_data, $product_id ) {
    if ( $product_id === 20690 ) {
        if ( ! empty( $_POST['ag_full_name'] ) ) {
            $cart_item_data['ag_full_name'] = sanitize_text_field( $_POST['ag_full_name'] );
        }
        if ( ! empty( $_POST['ag_phone'] ) ) {
            $cart_item_data['ag_phone'] = sanitize_text_field( $_POST['ag_phone'] );
        }
        if ( ! empty( $_POST['ag_notes'] ) ) {
            $cart_item_data['ag_notes']  = sanitize_textarea_field( $_POST['ag_notes'] );
        }
        $cart_item_data['unique_key'] = md5( microtime() . rand() );
    }
    return $cart_item_data;
}

/**
 * 6. handle upload & send email (global)
 */
add_action( 'woocommerce_add_to_cart', 'ag_handle_file_and_email', 20, 6 );
function ag_handle_file_and_email( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
    if ( $product_id !== 20690 ) {
        return;
    }
    if ( empty( $_FILES['ag_custom_file']['name'][0] ) ) {
        return;
    }

    $uploaded_paths = [];
    $files = $_FILES['ag_custom_file'];
    $count = count($files['name']);

    for ( $i = 0; $i < $count; $i++ ) {
        if ( $files['name'][$i] ) {
            $file = array(
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i]
            );

            $upload = wp_handle_upload( $file, [ 'test_form' => false ] );
            if ( ! empty( $upload['file'] ) ) {
                $uploaded_paths[] = $upload['file'];
            }
        }
    }

    if ( empty( $uploaded_paths ) ) {
        return;
    }

    // --- עדכון מונה שליחות (Rate Limit) ---
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_name = 'ag_upload_limit_' . md5($ip);
    $current_attempts = get_transient($transient_name);
    
    if ( false === $current_attempts ) {
        set_transient($transient_name, 1, 24 * HOUR_IN_SECONDS);
    } else {
        set_transient($transient_name, $current_attempts + 1, 24 * HOUR_IN_SECONDS);
    }

    // --- שליחת המייל ---
    $to        = get_option( 'admin_email' );
    $full_name = $cart_item_data['ag_full_name'] ?? '';
    $phone     = $cart_item_data['ag_phone']      ?? '';
    $notes     = $cart_item_data['ag_notes']      ?? '';
    
    $subject   = "Upload for {$full_name} (Product 20690) - " . count($uploaded_paths) . " Files";
    
    $message   = "שם מלא: <strong>{$full_name}</strong><br>"
               . "טלפון: <strong>{$phone}</strong><br>"
               . "הערות:<br>" . nl2br( esc_html( $notes ) ) . "<br><br>"
               . "סה\"כ קבצים שצורפו: " . count($uploaded_paths);

    wp_mail(
        $to,
        $subject,
        $message,
        [ 'Content-Type: text/html; charset=UTF-8' ],
        $uploaded_paths
    );
}

/**
 * 7. responsive CSS for reCAPTCHA
 */
function ag_recaptcha_responsive_css() {
    if ( ! is_product( 20690 ) ) return;
    ?>
    <style>
      .woocommerce form.cart .g-recaptcha{display:block;margin:0 auto 16px;transform-origin:top center;}
      @media(min-width:769px){.woocommerce form.cart .g-recaptcha{transform:scale(1);}}
      @media(max-width:768px)and(min-width:481px){.woocommerce form.cart .g-recaptcha{transform:scale(0.85);}}
      @media(max-width:480px){.woocommerce form.cart .g-recaptcha{transform:scale(0.75);}}
    </style>
    <?php
}
add_action( 'wp_head', 'ag_recaptcha_responsive_css' );

/**
 * 8. popup challenge fix
 */
function ag_recaptcha_popup_fix() {
    if ( ! is_product( 20690 ) ) return;
    ?>
    <style>
      body, .woocommerce form.cart, .woocommerce form.cart *{overflow:visible!important;}
      .grecaptcha-bubble{position:absolute!important;left:50%!important;top:0!important;transform:translateX(-50%) scale(0.9)!important;transform-origin:top center!important;}
      iframe[src*="recaptcha"], .grecaptcha-bubble, .grecaptcha-bubble *{z-index:2147483647!important;}
    </style>
    <?php
}
add_action( 'wp_head', 'ag_recaptcha_popup_fix', 999 );

/**
 * 9. bubble fixed-center
 */
function ag_recaptcha_bubble_fixed_center() {
    if ( ! is_product( 20690 ) ) return;
    ?>
    <style>
      html,body,.woocommerce form.cart,.woocommerce form.cart *{overflow:visible!important;}
      .grecaptcha-bubble{position:fixed!important;top:50%!important;left:50%!important;transform:translate(-50%,-50%) scale(1)!important;transform-origin:center center!important;max-width:95vw!important;max-height:90vh!important;overflow:auto!important;z-index:2147483647!important;}
      iframe[src*="recaptcha"]{position:fixed!important;top:50%!important;left:50%!important;transform:translate(-50%,-50%)!important;z-index:2147483647!important;}
    </style>
    <?php
}
add_action( 'wp_head', 'ag_recaptcha_bubble_fixed_center', 1000 );
