<?php
/**
 * Plugin Name: نوار متحرک کارگزار
 * Plugin URI: https://kargozarr.ir/
 * Description: مدیریت مستقل پیام‌ها، ظاهر، فونت، رسانه و حرکت نوار اطلاع‌رسانی کارگزار.
 * Version: 1.5.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: مجموعه کارگزار
 * Author URI: https://kargozarr.ir/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: https://kargozarr.ir/plugins/kargozar-marquee/
 * Text Domain: kargozar-marquee
 */
if (!defined('ABSPATH')) exit;

define('KG_MARQUEE_VERSION', '1.5.2');
define('KG_MARQUEE_OPTION', 'kg_animated_marquee_pro');
/**
 * Enable WordPress core automatic updates by default on first activation.
 * The standard Plugins screen toggle remains authoritative afterwards.
 */
function kgm_enable_auto_updates_by_default() {
 $file=plugin_basename(__FILE__);
 $enabled=(array)get_site_option('auto_update_plugins',array());
 if(!in_array($file,$enabled,true)){
  $enabled[]=$file;
  update_site_option('auto_update_plugins',array_values(array_unique($enabled)));
 }
}
register_activation_hook(__FILE__,'kgm_enable_auto_updates_by_default');
add_action('admin_init',function(){
 if(!get_option('kgm_auto_update_default_initialized')){
  kgm_enable_auto_updates_by_default();
  update_option('kgm_auto_update_default_initialized',1,false);
 }
},20);


function kgm_defaults() {
 return array(
  'enabled'=>1,'messages'=>array(
   array('text'=>'کارگزار؛ همراه مطمئن کسب‌وکار شما','media'=>'','url'=>''),
   array('text'=>'با کارگزار، از ایده تا توسعه','media'=>'','url'=>'')
  ),
  'bg'=>'#241b36','color'=>'#ffffff','accent'=>'#e30613','border'=>'#4b0082','border_enabled'=>1,'separator_logo'=>'','separator_animation'=>'static',
  'height'=>48,'font'=>'inherit','size'=>14,'weight'=>'700','radius'=>8,'padding'=>16,
  'mode'=>'marquee','direction'=>'rtl','speed'=>45,'duration'=>23,'pause'=>0,'mobile_height'=>42,'mobile_size'=>12
 );
}
function kgm_settings() {
 $old=get_option('kg_animated_marquee',array());
 $s=get_option(KG_MARQUEE_OPTION,array());
 if (!is_array($s)) $s=array();
 $d=kgm_defaults();
 if (empty($s['messages']) && !empty($old['messages'])) {
  $s['messages']=array_map(function($m){return array('text'=>$m,'media'=>'','url'=>'');},$old['messages']);
  $s['enabled']=isset($old['enabled'])?(int)$old['enabled']:1;
  $s['duration']=isset($old['duration'])?(int)$old['duration']:23;
 }
 return wp_parse_args($s,$d);
}
add_action('admin_menu',function(){
 remove_menu_page('kg-animated-marquee');
 add_menu_page('نوار متحرک کارگزار','نوار متحرک کارگزار','manage_options','kg-marquee-pro','kgm_admin','dashicons-format-status',59);
},999);
add_action('admin_enqueue_scripts',function($hook){
 if ($hook!=='toplevel_page_kg-marquee-pro') return;
 wp_enqueue_media();
 wp_enqueue_style('wp-color-picker');
 wp_enqueue_script('wp-color-picker');
 wp_enqueue_script('jquery-ui-sortable');
});
function kgm_admin() {
 if (!current_user_can('manage_options')) return;
 $s=kgm_settings();
 ?>
 <div class="wrap kgm-admin" dir="rtl">
 <h1>نوار متحرک کارگزار</h1>
 <p>مدیریت محتوا، ظاهر، شیوه حرکت و نحوه نمایش نوار در یک پنل مستقل.</p>
 <?php if(isset($_GET['saved'])): ?><div class="notice notice-success is-dismissible"><p>تنظیمات نوار ذخیره شد.</p></div><?php endif; ?>
 <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="kgm-form">
 <?php wp_nonce_field('kgm_save','kgm_nonce'); ?><input type="hidden" name="action" value="kgm_save">
 <nav class="kgm-tabs"><button type="button" data-tab="content" class="active">۱. محتوا</button><button type="button" data-tab="design">۲. ظاهر</button><button type="button" data-tab="motion">۳. متحرک‌سازی</button><button type="button" data-tab="display">۴. نمایش و پیش‌نمایش</button></nav>
 <section class="kgm-panel active" data-panel="content">
 <h2>پیام‌ها و رسانه</h2><p>هر پیام می‌تواند متن، تصویر/لوگو یا آیکون و لینک مستقل داشته باشد. برای افزودن ایموجی، آن را مستقیماً در متن وارد کنید.</p>
 <div id="kgm-messages">
 <?php foreach($s['messages'] as $i=>$m): ?>
 <div class="kgm-message"><div class="kgm-message-head"><span class="kgm-drag">↕ جابه‌جایی</span><strong>پیام</strong><button type="button" class="button-link-delete kgm-remove">حذف</button></div>
 <label>متن پیام<textarea name="messages[<?php echo (int)$i; ?>][text]" rows="2"><?php echo esc_textarea($m['text']??''); ?></textarea></label>
 <label>نشانی تصویر یا لوگو<input class="regular-text kgm-media-url" name="messages[<?php echo (int)$i; ?>][media]" value="<?php echo esc_attr($m['media']??''); ?>" placeholder="https://..."></label><button type="button" class="button kgm-pick">انتخاب از کتابخانه رسانه</button>
 <label>لینک پیام<input class="regular-text" name="messages[<?php echo (int)$i; ?>][url]" value="<?php echo esc_attr($m['url']??''); ?>" placeholder="https://..."></label></div>
 <?php endforeach; ?>
 </div><button type="button" class="button" id="kgm-add">افزودن پیام بعدی</button><p class="description" id="kgm-message-limit">حداکثر ۶ پیام قابل ثبت است.</p>
 </section>
 <section class="kgm-panel" data-panel="design">
 <h2>طراحی ظاهری نوار</h2><p class="kgm-help">رنگ پس‌زمینه و رنگ نوشته‌های پیام‌ها را مستقل انتخاب کنید. در صورت نیاز می‌توانید قاب دور نوار را نیز فعال کنید.</p><div class="kgm-grid">
 <?php kgm_color('۱. رنگ پس‌زمینه نوار','bg',$s,'رنگ سطح اصلی نوار'); kgm_color('۲. رنگ متن پیام‌ها','color',$s,'رنگ نوشته و آیکون‌های متنی'); ?>
 <label class="kgm-border-toggle"><span><input type="checkbox" name="border_enabled" value="1" <?php checked(!empty($s['border_enabled'])); ?>> نمایش قاب دور نوار</span><small>در صورت فعال‌سازی، رنگ قاب را انتخاب کنید.</small></label>
 <?php kgm_color('۳. رنگ قاب دور نوار','border',$s,'رنگ خط پیرامونی نوار'); ?>
 <label>ارتفاع دسکتاپ (px)<input type="number" name="height" min="28" max="120" value="<?php echo esc_attr($s['height']); ?>"></label>
 <label>ارتفاع موبایل (px)<input type="number" name="mobile_height" min="28" max="100" value="<?php echo esc_attr($s['mobile_height']); ?>"></label>
 <label>اندازه فونت دسکتاپ (px)<input type="number" name="size" min="9" max="32" value="<?php echo esc_attr($s['size']); ?>"></label>
 <label>اندازه فونت موبایل (px)<input type="number" name="mobile_size" min="9" max="26" value="<?php echo esc_attr($s['mobile_size']); ?>"></label>
 <label>نوع فونت<select name="font"><option value="inherit" <?php selected($s['font'],'inherit'); ?>>فونت قالب سایت</option><option value="Tahoma" <?php selected($s['font'],'Tahoma'); ?>>Tahoma</option><option value="Arial" <?php selected($s['font'],'Arial'); ?>>Arial</option><option value="Vazirmatn" <?php selected($s['font'],'Vazirmatn'); ?>>Vazirmatn (در صورت نصب)</option><option value="sans-serif" <?php selected($s['font'],'sans-serif'); ?>>Sans-serif</option></select></label>
 <label>ضخامت فونت<select name="weight"><?php foreach(array('400'=>'معمولی','500'=>'متوسط','600'=>'نیمه‌ضخیم','700'=>'ضخیم','800'=>'خیلی ضخیم','900'=>'مشکی') as $v=>$t): ?><option value="<?php echo esc_attr($v); ?>" <?php selected((string)$s['weight'],$v); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select></label>
 <label>فاصله داخلی افقی (px)<input type="number" name="padding" min="0" max="80" value="<?php echo esc_attr($s['padding']); ?>"></label>
 <label>گردی گوشه‌ها (px)<input type="number" name="radius" min="0" max="40" value="<?php echo esc_attr($s['radius']); ?>"></label>
 </div></section>
 <section class="kgm-panel" data-panel="motion">
 <h2>نوع و سرعت حرکت</h2><div class="kgm-grid">
 <div class="kgm-logo-separator"><label>لوگوی جداکننده بین پیام‌ها<input type="text" class="regular-text" id="kgm-separator-logo" name="separator_logo" value="<?php echo esc_attr($s['separator_logo']); ?>" placeholder="انتخاب لوگو از کتابخانه رسانه"></label><button type="button" class="button" id="kgm-separator-pick">انتخاب لوگو</button><button type="button" class="button" id="kgm-separator-clear">حذف لوگو</button><small>لوگو به‌صورت خودکار بین پیام‌ها، قبل از پیام بعدی نمایش داده می‌شود.</small></div>
 <label>نوع متحرک‌سازی لوگو<select name="separator_animation"><?php foreach(array('static'=>'ثابت','blink'=>'چشمک‌زن','pulse'=>'ضربان قلب','bounce'=>'بالا و پایین','zigzag'=>'حرکت زیگزاگی') as $v=>$t): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($s['separator_animation'],$v); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select><small>این افکت فقط روی لوگوی جداکننده اعمال می‌شود.</small></label>
 <label>حالت حرکت<select name="mode"><?php foreach(array('marquee'=>'حرکت پیوسته افقی','vertical'=>'حرکت عمودی','slide'=>'اسلاید پیام‌ها','fade'=>'محو و ظاهر شدن','type'=>'نمایش تایپی') as $v=>$t): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($s['mode'],$v); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select></label>
 <label>جهت حرکت<select name="direction"><option value="rtl" <?php selected($s['direction'],'rtl'); ?>>راست به چپ</option><option value="ltr" <?php selected($s['direction'],'ltr'); ?>>چپ به راست</option></select></label>
 <label class="kgm-speed-field">سرعت حرکت پیام‌ها<select name="speed"><?php foreach(array(25=>'۱ ـ خیلی آرام (۲۵ پیکسل در ثانیه)',35=>'۲ ـ آرام (۳۵ پیکسل در ثانیه)',45=>'۳ ـ استاندارد (۴۵ پیکسل در ثانیه)',60=>'۴ ـ سریع (۶۰ پیکسل در ثانیه)',75=>'۵ ـ خیلی سریع (۷۵ پیکسل در ثانیه)') as $v=>$t): ?><option value="<?php echo esc_attr($v); ?>" <?php selected((int)$s['speed'],$v); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select><small>سرعت بر اساس پیکسل در ثانیه است؛ زمان یک دور با توجه به طول واقعی پیام‌ها خودکار محاسبه می‌شود.</small></label>
 <label><input type="checkbox" name="pause" value="1" <?php checked($s['pause']); ?>> توقف حرکت هنگام قرار گرفتن نشانگر روی نوار</label>
 </div><p class="description">سطح ۳ سرعت پیش‌فرض پیشنهادی کارگزار است. در حالت‌های اسلاید، محو و تایپی زمان نمایش هر پیام با طول متن متناسب می‌شود.</p></section>
 <section class="kgm-panel" data-panel="display">
 <h2>نمایش و پیش‌نمایش</h2><label><input type="checkbox" name="enabled" value="1" <?php checked($s['enabled']); ?>> نمایش نوار در سایت فعال باشد</label>
 <div id="kgm-preview" class="kgm-preview">پیش‌نمایش نوار متحرک کارگزار</div><p>پیش‌نمایش اولیه؛ پس از ذخیره، تنظیمات روی سایت اعمال می‌شوند.</p>
 </section>
 <p class="submit"><button class="button button-primary button-large">ذخیره تنظیمات نوار</button></p>
 </form></div>
 <style>
 .kgm-admin{max-width:1180px;color:#262130}.kgm-admin>h1{font-size:25px;font-weight:800;border-right:5px solid #E30613;padding:5px 14px 5px 0}.kgm-admin>p{color:#655d6d;font-size:13px}.kgm-tabs{display:flex;gap:9px;flex-wrap:wrap;margin:24px 0 16px}.kgm-tabs button{border:1px solid #e6e0e9;background:#fff;color:#3b3442;border-radius:9px;padding:12px 20px;cursor:pointer;font-weight:700;transition:.2s}.kgm-tabs button:hover{border-color:#E30613;color:#E30613}.kgm-tabs button.active{background:#E30613;color:#fff;border-color:#E30613;box-shadow:0 4px 12px #e3061328}.kgm-panel{display:none;background:#fff;border:1px solid #e9e4ec;border-top:3px solid #4B0082;border-radius:12px;padding:24px;margin-bottom:16px;box-shadow:0 3px 14px #241b360b}.kgm-panel.active{display:block}.kgm-panel h2{font-size:18px;font-weight:800;color:#33243f;margin:0 0 16px}.kgm-help{background:#faf8fc;border-right:3px solid #4B0082;padding:12px 15px;border-radius:6px;color:#51485a}.kgm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px}.kgm-grid>label,.kgm-message label{display:grid;gap:8px;font-weight:700;color:#39313f}.kgm-grid input:not([type=checkbox]),.kgm-grid select,.kgm-message input,.kgm-message textarea{max-width:100%;width:100%;min-height:40px;border:1px solid #d9d2df;border-radius:7px;padding:7px 10px}.kgm-grid input:focus,.kgm-grid select:focus,.kgm-message input:focus,.kgm-message textarea:focus{border-color:#4B0082;box-shadow:0 0 0 1px #4B0082}.kgm-grid .wp-picker-container{display:flex;align-items:center;gap:8px}.kgm-grid .wp-picker-container .wp-color-result{margin:0 0 0 8px;min-height:34px}.kgm-grid .wp-picker-holder{position:absolute;z-index:20}.kgm-grid small{font-weight:400;color:#716879;line-height:1.8}.kgm-message{border:1px solid #e8e2ec;border-right:3px solid #4B0082;border-radius:10px;padding:16px;margin:13px 0;background:#fdfcfe}.kgm-message-head{display:flex;justify-content:space-between;margin-bottom:12px}.kgm-drag{cursor:move;color:#4B0082;font-size:12px;font-weight:700}.kgm-message label{margin:11px 0}.kgm-preview{display:flex;align-items:center;justify-content:center;min-height:48px;border:1px solid #4B0082;border-radius:8px;margin-top:16px;font-weight:700}.kgm-admin .submit .button-primary{background:#E30613;border-color:#E30613}.kgm-admin .button:not(.button-primary):hover{border-color:#4B0082;color:#4B0082}.kgm-speed-field{grid-column:1/-1}.kgm-logo-separator{grid-column:1/-1;display:flex;gap:10px;align-items:center;flex-wrap:wrap}.kgm-logo-separator label{display:grid;gap:8px;flex:1 1 320px;font-weight:700}.kgm-logo-separator small{color:#716879;width:100%}.kgm-admin .description{background:#faf8fc;padding:10px 13px;border-radius:7px;border-right:3px solid #E30613}
 </style>
 <script>
 jQuery(function($){
 $('.kgm-tabs button').on('click',function(){$('.kgm-tabs button,.kgm-panel').removeClass('active');$(this).addClass('active');$('.kgm-panel[data-panel="'+$(this).data('tab')+'"]').addClass('active');});
 function bind(card){card.find('.kgm-remove').on('click',()=>{card.remove();updateMessageLimit();});card.find('.kgm-pick').on('click',function(){let input=card.find('.kgm-media-url');let frame=wp.media({title:'انتخاب تصویر یا لوگو',button:{text:'استفاده'},multiple:false});frame.on('select',()=>input.val(frame.state().get('selection').first().toJSON().url));frame.open();});}
 $('#kgm-messages .kgm-message').each(function(){bind($(this));});
 $('#kgm-separator-pick').on('click',function(){var frame=wp.media({title:'انتخاب لوگوی جداکننده',button:{text:'استفاده از لوگو'},multiple:false});frame.on('select',function(){ $('#kgm-separator-logo').val(frame.state().get('selection').first().toJSON().url).trigger('change');});frame.open();});$('#kgm-separator-clear').on('click',function(){$('#kgm-separator-logo').val('').trigger('change');});
 function updateMessageLimit(){var n=$('#kgm-messages .kgm-message').length;$('#kgm-add').prop('disabled',n>=6);$('#kgm-message-limit').text(n>=6?'حداکثر ۶ پیام اضافه شده است.':'تعداد پیام‌ها: '+n+' از ۶');}
 updateMessageLimit();
 $('#kgm-messages').sortable({handle:'.kgm-drag',placeholder:'kgm-message-placeholder'});
 $('#kgm-form').on('submit',function(){ $('#kgm-messages .kgm-message').each(function(i){ $(this).find('textarea').attr('name','messages['+i+'][text]'); $(this).find('.kgm-media-url').attr('name','messages['+i+'][media]'); $(this).find('input[name$=\"[url]\"]').attr('name','messages['+i+'][url]'); }); });
 $('#kgm-add').on('click',function(){let i=$('#kgm-messages .kgm-message').length;let c=$('<div class="kgm-message"><div class="kgm-message-head"><span class="kgm-drag">↕ جابه‌جایی</span><strong>پیام جدید</strong><button type="button" class="button-link-delete kgm-remove">حذف</button></div><label>متن پیام<textarea rows="2" name="messages['+i+'][text]"></textarea></label><label>نشانی تصویر یا لوگو<input class="regular-text kgm-media-url" name="messages['+i+'][media]"></label><button type="button" class="button kgm-pick">انتخاب از کتابخانه رسانه</button><label>لینک پیام<input class="regular-text" name="messages['+i+'][url]"></label></div>');$('#kgm-messages').append(c);bind(c);updateMessageLimit();});
 $('#kgm-form').on('input change','input,select,textarea',function(){let f=$('#kgm-form'),p=$('#kgm-preview');p.css({background:f.find('[name=bg]').val(),color:f.find('[name=color]').val(),height:f.find('[name=height]').val()+'px',fontFamily:f.find('[name=font]').val(),fontSize:f.find('[name=size]').val()+'px',fontWeight:f.find('[name=weight]').val(),borderRadius:f.find('[name=radius]').val()+'px',border:f.find('[name=border_enabled]').is(':checked')?'1px solid '+f.find('[name=border]').val():'none'});let t=f.find('textarea[name$="[text]"]').first().val();if(t)p.text(t);});
 $('#kgm-form').trigger('change');
 });
 </script>
 <?php
}
function kgm_color($label,$key,$s,$help=''){ echo '<label class="kgm-color-field"><span>'.esc_html($label).'</span><input type="text" class="kgm-color" name="'.esc_attr($key).'" value="'.esc_attr($s[$key]).'"><small>'.esc_html($help).'</small></label>'; }
add_action('admin_footer','kgm_color_init');
function kgm_color_init(){if(empty($_GET['page'])||$_GET['page']!=='kg-marquee-pro')return;echo '<script>jQuery(function($){$(".kgm-color").wpColorPicker();});</script>';}
add_action('admin_post_kgm_save',function(){
 if(!current_user_can('manage_options'))wp_die('دسترسی غیرمجاز');check_admin_referer('kgm_save','kgm_nonce');
 $s=kgm_defaults();$s['enabled']=!empty($_POST['enabled'])?1:0;$s['border_enabled']=!empty($_POST['border_enabled'])?1:0;$s['separator_logo']=isset($_POST['separator_logo'])?esc_url_raw(wp_unslash($_POST['separator_logo'])):'';$s['separator_animation']=isset($_POST['separator_animation'])&&in_array($_POST['separator_animation'],array('static','blink','pulse','bounce','zigzag'),true)?sanitize_key($_POST['separator_animation']):'static';
 $raw=isset($_POST['messages'])?wp_unslash($_POST['messages']):array();$s['messages']=array();
 if(is_array($raw))foreach(array_slice($raw,0,6) as $m){if(!is_array($m))continue;$txt=isset($m['text'])?sanitize_text_field($m['text']):'';$media=isset($m['media'])?esc_url_raw($m['media']):'';$url=isset($m['url'])?esc_url_raw($m['url']):'';if($txt!==''||$media!=='')$s['messages'][]=array('text'=>$txt,'media'=>$media,'url'=>$url);}
 foreach(array('bg','color','border') as $k)$s[$k]=isset($_POST[$k])?sanitize_hex_color(wp_unslash($_POST[$k])):$s[$k];
 foreach(array('height'=>array(28,120),'mobile_height'=>array(28,100),'size'=>array(9,32),'mobile_size'=>array(9,26),'padding'=>array(0,80),'radius'=>array(0,40),'speed'=>array(25,75)) as $k=>$range)$s[$k]=isset($_POST[$k])?max($range[0],min($range[1],absint($_POST[$k]))):$s[$k];
 $s['font']=isset($_POST['font'])&&in_array($_POST['font'],array('inherit','Tahoma','Arial','Vazirmatn','sans-serif'),true)?sanitize_text_field($_POST['font']):'inherit';
 $s['weight']=isset($_POST['weight'])&&in_array($_POST['weight'],array('400','500','600','700','800','900'),true)?$_POST['weight']:'700';
 $s['mode']=isset($_POST['mode'])&&in_array($_POST['mode'],array('marquee','vertical','slide','fade','type'),true)?$_POST['mode']:'marquee';
 $s['direction']=isset($_POST['direction'])&&$_POST['direction']==='ltr'?'ltr':'rtl';$s['pause']=!empty($_POST['pause'])?1:0;
 $s['speed']=isset($_POST['speed'])&&in_array((int)$_POST['speed'],array(25,35,45,60,75),true)?(int)$_POST['speed']:45;
 update_option(KG_MARQUEE_OPTION,$s,false);
 wp_safe_redirect(add_query_arg(array('page'=>'kg-marquee-pro','saved'=>'1'),admin_url('admin.php')));exit;
});
// به‌روزرسانی خودکار از انتشارهای رسمی مخزن کارگزار (GitHub Releases).
function kgm_latest_release(){
 $cached=get_transient('kgm_latest_release_v1');
 if(false!==$cached)return $cached;
 $response=wp_remote_get('https://api.github.com/repos/barakbabyco-lab/kargozar-website/releases/latest',array('timeout'=>8,'headers'=>array('Accept'=>'application/vnd.github+json','User-Agent'=>'Kargozar-Marquee-Updater')));
 if(is_wp_error($response)||200!==wp_remote_retrieve_response_code($response))return false;
 $data=json_decode(wp_remote_retrieve_body($response),true);
 if(!is_array($data)||empty($data['tag_name'])||empty($data['assets'][0]['browser_download_url']))return false;
 set_transient('kgm_latest_release_v1',$data,6*HOUR_IN_SECONDS);
 return $data;
}
add_filter('pre_set_site_transient_update_plugins',function($transient){
 if(!is_object($transient)||empty($transient->checked))return $transient;
 $file=plugin_basename(__FILE__);$release=kgm_latest_release();if(!$release)return $transient;
 $version=ltrim($release['tag_name'],'v');$package=$release['assets'][0]['browser_download_url'];
 if(version_compare($version,KG_MARQUEE_VERSION,'>'))$transient->response[$file]=(object)array('slug'=>'kargozar-marquee','plugin'=>$file,'new_version'=>$version,'url'=>'https://kargozarr.ir/','package'=>$package);
 else unset($transient->response[$file]);
 return $transient;
});
add_filter('plugins_api',function($result,$action,$args){
 if('plugin_information'!==$action||empty($args->slug)||'kargozar-marquee'!==$args->slug)return $result;
 $release=kgm_latest_release();if(!$release)return $result;
 return (object)array('name'=>'نوار متحرک کارگزار','slug'=>'kargozar-marquee','version'=>ltrim($release['tag_name'],'v'),'author'=>'مجموعه کارگزار','homepage'=>'https://kargozarr.ir/','download_link'=>$release['assets'][0]['browser_download_url'],'sections'=>array('description'=>'افزونه مدیریت حرفه‌ای پیام‌ها و نوار اطلاع‌رسانی کارگزار.','changelog'=>wp_kses_post(nl2br(esc_html($release['body']??'تغییرات نسخه در صفحه انتشار ثبت می‌شود.')))),'requires'=>'6.2','requires_php'=>'7.4');
},10,3);

add_action('kg_kargozar_marquee_render','kgm_render');
function kgm_render(){
 $s=kgm_settings();if(empty($s['enabled'])||empty($s['messages']))return;
 $style='--kgm-bg:'.esc_attr($s['bg']).';--kgm-color:'.esc_attr($s['color']).';--kgm-accent:'.esc_attr($s['accent']).';--kgm-border:'.esc_attr($s['border']).';--kgm-height:'.(int)$s['height'].'px;--kgm-font:'.esc_attr($s['font']).';--kgm-size:'.(int)$s['size'].'px;--kgm-weight:'.esc_attr($s['weight']).';--kgm-speed:'.(int)$s['speed'].';--kgm-duration:23s;--kgm-radius:'.(int)$s['radius'].'px;--kgm-pad:'.(int)$s['padding'].'px;';
 echo '<div class="kgm-front kgm-'.esc_attr($s['mode']).($s['pause']?' kgm-pause':'').'" dir="rtl" role="region" aria-label="پیام‌های کارگزار" style="'.$style.'"><div class="kgm-track" data-direction="'.esc_attr($s['direction']).'">';
 $items=$s['messages'];$copies=$s['mode']==='marquee'?2:1;
 for($c=0;$c<$copies;$c++){
  if($s['mode']==='marquee')echo '<div class="kgm-sequence">';
  foreach($items as $idx=>$m){$inner='';if(!empty($m['media']))$inner.='<img src="'.esc_url($m['media']).'" alt="" loading="lazy">';$inner.='<span>'.esc_html($m['text']).'</span>';$unit='<span class="kgm-unit">'.$inner.'</span>';if(!empty($m['url']))$unit='<a class="kgm-unit" href="'.esc_url($m['url']).'">'.$inner.'</a>';echo $unit;if(!empty($s['separator_logo'])&&($idx<count($items)-1||$s['mode']==='marquee'))echo '<img class="kgm-separator-logo kgm-logo-'.esc_attr($s['separator_animation']).'" src="'.esc_url($s['separator_logo']).'" alt="" aria-hidden="true" loading="lazy">';}
  if($s['mode']==='marquee')echo '</div>';
 }
 echo '</div></div>';
 static $assets=false;if(!$assets){$assets=true;echo '<style>
 .kgm-front{box-sizing:border-box;overflow:hidden;width:100%;height:var(--kgm-height);background:var(--kgm-bg);color:var(--kgm-color);border:'.(!empty($s['border_enabled'])?'1px solid var(--kgm-border)':'none').';border-radius:var(--kgm-radius);font-family:var(--kgm-font);font-size:var(--kgm-size);font-weight:var(--kgm-weight);line-height:1.4;display:flex;align-items:center;padding-inline:var(--kgm-pad)}
 .kgm-track{display:flex;align-items:center;gap:44px;white-space:nowrap;width:max-content;min-width:0;animation:kgm-marquee var(--kgm-duration,35s) linear infinite;will-change:transform}.kgm-sequence{display:flex;align-items:center;gap:44px;white-space:nowrap;width:max-content;flex:none}.kgm-track[data-direction=ltr]{animation-direction:reverse}.kgm-unit{display:inline-flex;align-items:center;gap:10px;color:inherit;text-decoration:none;flex:none}.kgm-unit img{width:24px;height:24px;object-fit:contain}.kgm-separator-logo{width:28px;height:28px;object-fit:contain;flex:none;vertical-align:middle}.kgm-logo-blink{animation:kgm-logo-blink 1.1s steps(2,start) infinite}.kgm-logo-pulse{animation:kgm-logo-pulse 1.15s ease-in-out infinite}.kgm-logo-bounce{animation:kgm-logo-bounce 1s ease-in-out infinite}.kgm-logo-zigzag{animation:kgm-logo-zigzag 1.4s ease-in-out infinite}@keyframes kgm-logo-blink{50%{opacity:.12}}@keyframes kgm-logo-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.28)}}@keyframes kgm-logo-bounce{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}@keyframes kgm-logo-zigzag{0%,100%{transform:translate(0,0)}25%{transform:translate(5px,-5px)}50%{transform:translate(0,0)}75%{transform:translate(-5px,5px)}}
 .kgm-pause:hover .kgm-track{animation-play-state:paused}@keyframes kgm-marquee{from{transform:translateX(0)}to{transform:translateX(calc(0% - var(--kgm-distance, 50%)))}}
 .kgm-vertical .kgm-track,.kgm-slide .kgm-track,.kgm-fade .kgm-track,.kgm-type .kgm-track{animation:none;white-space:normal;justify-content:center;width:100%}
 .kgm-vertical .kgm-unit:not(.kgm-active),.kgm-slide .kgm-unit:not(.kgm-active),.kgm-fade .kgm-unit:not(.kgm-active),.kgm-type .kgm-unit:not(.kgm-active){display:none}.kgm-slide .kgm-unit,.kgm-fade .kgm-unit,.kgm-type .kgm-unit,.kgm-vertical .kgm-unit{transition:opacity .45s ease,transform .45s ease}.kgm-fade .kgm-unit{animation:kgm-fade-in .7s ease}.kgm-slide .kgm-unit{animation:kgm-slide-in .5s ease}.kgm-type .kgm-unit.kgm-active span{overflow:hidden;display:inline-block;white-space:nowrap;animation:kgm-type-in 1.8s steps(28,end)}@keyframes kgm-fade-in{from{opacity:0}to{opacity:1}}@keyframes kgm-slide-in{from{opacity:0;transform:translateX(18px)}to{opacity:1;transform:translateX(0)}}@keyframes kgm-type-in{from{max-width:0}to{max-width:100vw}}
 .kgm-vertical .kgm-track{animation:kgm-v 2s ease-in-out infinite alternate}@keyframes kgm-v{to{transform:translateY(-5px)}}
 @media(max-width:600px){.kgm-front{height:'.(int)$s['mobile_height'].'px;font-size:'.(int)$s['mobile_size'].'px}.kgm-track{gap:26px}}
 </style>'; echo "<script>(function(){document.querySelectorAll('.kgm-front:not([data-kgm-ready])').forEach(function(root){root.setAttribute('data-kgm-ready','1');var mode=['kgm-slide','kgm-fade','kgm-type','kgm-vertical'].find(function(x){return root.classList.contains(x);});if(!mode){var track=root.querySelector('.kgm-track');if(track){var sequence=track.querySelector('.kgm-sequence');var speed=parseFloat(getComputedStyle(root).getPropertyValue('--kgm-speed'))||45;if(sequence){function fitSpeed(){track.querySelectorAll('.kgm-sequence[data-kgm-clone=1]').forEach(function(el){el.remove();});var gap=parseFloat(getComputedStyle(track).columnGap)||44;var distance=sequence.getBoundingClientRect().width+gap;if(!distance)return;var copies=0;while(track.scrollWidth<root.clientWidth+distance&&copies<30){var clone=sequence.cloneNode(true);clone.setAttribute('data-kgm-clone','1');clone.setAttribute('aria-hidden','true');track.appendChild(clone);copies++;}track.style.setProperty('--kgm-distance',distance+'px');track.style.setProperty('--kgm-duration',Math.max(8,distance/speed)+'s');}fitSpeed();if('ResizeObserver'in window){new ResizeObserver(fitSpeed).observe(root);}else{window.addEventListener('resize',fitSpeed);}if(document.fonts&&document.fonts.ready){document.fonts.ready.then(fitSpeed);}}}return;}var items=Array.from(root.querySelectorAll('.kgm-unit'));if(!items.length)return;var index=0;function show(n){items.forEach(function(el,i){el.classList.toggle('kgm-active',i===n);el.style.display=i===n?'inline-flex':'none';});}show(0);if(items.length>1){var speed=parseFloat(getComputedStyle(root).getPropertyValue('--kgm-speed'))||45;var avg=items.reduce(function(sum,el){return sum+Math.max(12,(el.textContent||'').trim().length*95);},0)/items.length;var delay=Math.max(2500,Math.min(9000,avg/speed*1000));setInterval(function(){index=(index+1)%items.length;show(index);},delay);}});})();</script>";
 }
}
