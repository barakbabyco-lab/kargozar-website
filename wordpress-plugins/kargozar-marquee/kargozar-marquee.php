<?php
/**
 * Plugin Name: نوار متحرک کارگزار
 * Plugin URI: https://kargozarr.ir/
 * Description: مدیریت مستقل پیام‌ها، ظاهر، فونت، رسانه و حرکت نوار اطلاع‌رسانی کارگزار.
 * Version: 1.0.0
 * Author: مجموعه کارگزار
 * Text Domain: kargozar-marquee
 */
if (!defined('ABSPATH')) exit;

define('KG_MARQUEE_VERSION', '1.0.0');
define('KG_MARQUEE_OPTION', 'kg_animated_marquee_pro');

function kgm_defaults() {
 return array(
  'enabled'=>1,'messages'=>array(
   array('text'=>'کارگزار؛ همراه مطمئن کسب‌وکار شما','media'=>'','url'=>''),
   array('text'=>'با کارگزار، از ایده تا توسعه','media'=>'','url'=>'')
  ),
  'bg'=>'#241b36','color'=>'#ffffff','accent'=>'#e30613','border'=>'#4b0082',
  'height'=>48,'font'=>'inherit','size'=>14,'weight'=>'700','radius'=>0,'padding'=>16,
  'mode'=>'marquee','direction'=>'rtl','duration'=>23,'pause'=>0,'mobile_height'=>42,'mobile_size'=>12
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
 </div><button type="button" class="button" id="kgm-add">افزودن پیام</button>
 </section>
 <section class="kgm-panel" data-panel="design">
 <h2>رنگ، ابعاد و فونت</h2><div class="kgm-grid">
 <?php kgm_color('رنگ پس‌زمینه','bg',$s); kgm_color('رنگ متن','color',$s); kgm_color('رنگ تأکیدی / جداکننده','accent',$s); kgm_color('رنگ حاشیه','border',$s); ?>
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
 <label>حالت حرکت<select name="mode"><?php foreach(array('marquee'=>'حرکت پیوسته افقی','vertical'=>'حرکت عمودی','slide'=>'اسلاید پیام‌ها','fade'=>'محو و ظاهر شدن','type'=>'نمایش تایپی') as $v=>$t): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($s['mode'],$v); ?>><?php echo esc_html($t); ?></option><?php endforeach; ?></select></label>
 <label>جهت حرکت<select name="direction"><option value="rtl" <?php selected($s['direction'],'rtl'); ?>>راست به چپ</option><option value="ltr" <?php selected($s['direction'],'ltr'); ?>>چپ به راست</option></select></label>
 <label>مدت یک دور حرکت (ثانیه)<input type="number" name="duration" min="5" max="90" value="<?php echo esc_attr($s['duration']); ?>"></label>
 <label><input type="checkbox" name="pause" value="1" <?php checked($s['pause']); ?>> توقف حرکت هنگام قرار گرفتن نشانگر روی نوار</label>
 </div><p class="description">مدت کمتر یعنی حرکت سریع‌تر. حالت‌های اسلاید، محو و تایپی بین پیام‌ها جابه‌جا می‌شوند.</p></section>
 <section class="kgm-panel" data-panel="display">
 <h2>نمایش و پیش‌نمایش</h2><label><input type="checkbox" name="enabled" value="1" <?php checked($s['enabled']); ?>> نمایش نوار در سایت فعال باشد</label>
 <div id="kgm-preview" class="kgm-preview">پیش‌نمایش نوار متحرک کارگزار</div><p>پیش‌نمایش اولیه؛ پس از ذخیره، تنظیمات روی سایت اعمال می‌شوند.</p>
 </section>
 <p class="submit"><button class="button button-primary button-large">ذخیره تنظیمات نوار</button></p>
 </form></div>
 <style>
 .kgm-admin{max-width:1050px}.kgm-tabs{display:flex;gap:7px;flex-wrap:wrap;margin:22px 0}.kgm-tabs button{border:1px solid #d0c8da;background:#fff;border-radius:8px;padding:11px 17px;cursor:pointer}.kgm-tabs button.active{background:#4b0082;color:#fff;border-color:#4b0082}.kgm-panel{display:none;background:#fff;border:1px solid #ddd;border-radius:12px;padding:20px;margin-bottom:15px}.kgm-panel.active{display:block}.kgm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}.kgm-grid label,.kgm-message label{display:grid;gap:6px;font-weight:600}.kgm-grid input,.kgm-grid select,.kgm-message input,.kgm-message textarea{max-width:100%;width:100%}.kgm-message{border:1px solid #ddd;border-radius:10px;padding:14px;margin:12px 0}.kgm-message-head{display:flex;justify-content:space-between;margin-bottom:10px}.kgm-drag{cursor:move;color:#6b5b7c;font-size:12px}.kgm-message label{margin:10px 0}.kgm-preview{display:flex;align-items:center;justify-content:center;min-height:48px;border-radius:8px;margin-top:16px;font-weight:700}.kgm-panel h2{margin-top:0}
 </style>
 <script>
 jQuery(function($){
 $('.kgm-tabs button').on('click',function(){$('.kgm-tabs button,.kgm-panel').removeClass('active');$(this).addClass('active');$('.kgm-panel[data-panel="'+$(this).data('tab')+'"]').addClass('active');});
 function bind(card){card.find('.kgm-remove').on('click',()=>card.remove());card.find('.kgm-pick').on('click',function(){let input=card.find('.kgm-media-url');let frame=wp.media({title:'انتخاب تصویر یا لوگو',button:{text:'استفاده'},multiple:false});frame.on('select',()=>input.val(frame.state().get('selection').first().toJSON().url));frame.open();});}
 $('#kgm-messages .kgm-message').each(function(){bind($(this));});
 $('#kgm-messages').sortable({handle:'.kgm-drag',placeholder:'kgm-message-placeholder'});
 $('#kgm-form').on('submit',function(){ $('#kgm-messages .kgm-message').each(function(i){ $(this).find('textarea').attr('name','messages['+i+'][text]'); $(this).find('.kgm-media-url').attr('name','messages['+i+'][media]'); $(this).find('input[name$=\"[url]\"]').attr('name','messages['+i+'][url]'); }); });
 $('#kgm-add').on('click',function(){let i=$('#kgm-messages .kgm-message').length;let c=$('<div class="kgm-message"><div class="kgm-message-head"><span class="kgm-drag">↕ جابه‌جایی</span><strong>پیام جدید</strong><button type="button" class="button-link-delete kgm-remove">حذف</button></div><label>متن پیام<textarea rows="2" name="messages['+i+'][text]"></textarea></label><label>نشانی تصویر یا لوگو<input class="regular-text kgm-media-url" name="messages['+i+'][media]"></label><button type="button" class="button kgm-pick">انتخاب از کتابخانه رسانه</button><label>لینک پیام<input class="regular-text" name="messages['+i+'][url]"></label></div>');$('#kgm-messages').append(c);bind(c);});
 $('#kgm-form').on('input change','input,select,textarea',function(){let f=$('#kgm-form'),p=$('#kgm-preview');p.css({background:f.find('[name=bg]').val(),color:f.find('[name=color]').val(),height:f.find('[name=height]').val()+'px',fontFamily:f.find('[name=font]').val(),fontSize:f.find('[name=size]').val()+'px',fontWeight:f.find('[name=weight]').val(),borderRadius:f.find('[name=radius]').val()+'px'});let t=f.find('textarea[name$="[text]"]').first().val();if(t)p.text(t);});
 $('#kgm-form').trigger('change');
 });
 </script>
 <?php
}
function kgm_color($label,$key,$s){ echo '<label>'.esc_html($label).'<input type="text" class="kgm-color" name="'.esc_attr($key).'" value="'.esc_attr($s[$key]).'"></label>'; }
add_action('admin_footer','kgm_color_init');
function kgm_color_init(){if(empty($_GET['page'])||$_GET['page']!=='kg-marquee-pro')return;echo '<script>jQuery(function($){$(".kgm-color").wpColorPicker();});</script>';}
add_action('admin_post_kgm_save',function(){
 if(!current_user_can('manage_options'))wp_die('دسترسی غیرمجاز');check_admin_referer('kgm_save','kgm_nonce');
 $s=kgm_defaults();$s['enabled']=!empty($_POST['enabled'])?1:0;
 $raw=isset($_POST['messages'])?wp_unslash($_POST['messages']):array();$s['messages']=array();
 if(is_array($raw))foreach(array_slice($raw,0,20) as $m){if(!is_array($m))continue;$txt=isset($m['text'])?sanitize_text_field($m['text']):'';$media=isset($m['media'])?esc_url_raw($m['media']):'';$url=isset($m['url'])?esc_url_raw($m['url']):'';if($txt!==''||$media!=='')$s['messages'][]=array('text'=>$txt,'media'=>$media,'url'=>$url);}
 foreach(array('bg','color','accent','border') as $k)$s[$k]=isset($_POST[$k])?sanitize_hex_color(wp_unslash($_POST[$k])):$s[$k];
 foreach(array('height'=>array(28,120),'mobile_height'=>array(28,100),'size'=>array(9,32),'mobile_size'=>array(9,26),'padding'=>array(0,80),'radius'=>array(0,40),'duration'=>array(5,90)) as $k=>$range)$s[$k]=isset($_POST[$k])?max($range[0],min($range[1],absint($_POST[$k]))):$s[$k];
 $s['font']=isset($_POST['font'])&&in_array($_POST['font'],array('inherit','Tahoma','Arial','Vazirmatn','sans-serif'),true)?sanitize_text_field($_POST['font']):'inherit';
 $s['weight']=isset($_POST['weight'])&&in_array($_POST['weight'],array('400','500','600','700','800','900'),true)?$_POST['weight']:'700';
 $s['mode']=isset($_POST['mode'])&&in_array($_POST['mode'],array('marquee','vertical','slide','fade','type'),true)?$_POST['mode']:'marquee';
 $s['direction']=isset($_POST['direction'])&&$_POST['direction']==='ltr'?'ltr':'rtl';$s['pause']=!empty($_POST['pause'])?1:0;
 update_option(KG_MARQUEE_OPTION,$s,false);
 wp_safe_redirect(add_query_arg(array('page'=>'kg-marquee-pro','saved'=>'1'),admin_url('admin.php')));exit;
});
add_action('kg_kargozar_marquee_render','kgm_render');
function kgm_render(){
 $s=kgm_settings();if(empty($s['enabled'])||empty($s['messages']))return;
 $style='--kgm-bg:'.esc_attr($s['bg']).';--kgm-color:'.esc_attr($s['color']).';--kgm-accent:'.esc_attr($s['accent']).';--kgm-border:'.esc_attr($s['border']).';--kgm-height:'.(int)$s['height'].'px;--kgm-font:'.esc_attr($s['font']).';--kgm-size:'.(int)$s['size'].'px;--kgm-weight:'.esc_attr($s['weight']).';--kgm-duration:'.(int)$s['duration'].'s;--kgm-radius:'.(int)$s['radius'].'px;--kgm-pad:'.(int)$s['padding'].'px;';
 echo '<div class="kgm-front kgm-'.esc_attr($s['mode']).($s['pause']?' kgm-pause':'').'" dir="rtl" role="region" aria-label="پیام‌های کارگزار" style="'.$style.'"><div class="kgm-track" data-direction="'.esc_attr($s['direction']).'">';
 $items=$s['messages'];$copies=$s['mode']==='marquee'?2:1;
 for($c=0;$c<$copies;$c++)foreach($items as $m){$inner='';if(!empty($m['media']))$inner.='<img src="'.esc_url($m['media']).'" alt="" loading="lazy">';$inner.='<span>'.esc_html($m['text']).'</span>';$unit='<span class="kgm-unit">'.$inner.'</span>';if(!empty($m['url']))$unit='<a class="kgm-unit" href="'.esc_url($m['url']).'">'.$inner.'</a>';echo $unit;}
 echo '</div></div>';
 static $assets=false;if(!$assets){$assets=true;echo '<style>
 .kgm-front{box-sizing:border-box;overflow:hidden;width:100%;height:var(--kgm-height);background:var(--kgm-bg);color:var(--kgm-color);border:1px solid var(--kgm-border);border-radius:var(--kgm-radius);font-family:var(--kgm-font);font-size:var(--kgm-size);font-weight:var(--kgm-weight);line-height:1.4;display:flex;align-items:center;padding-inline:var(--kgm-pad)}
 .kgm-track{display:flex;align-items:center;gap:44px;white-space:nowrap;width:max-content;min-width:100%;animation:kgm-marquee var(--kgm-duration) linear infinite}.kgm-track[data-direction=ltr]{animation-direction:reverse}.kgm-unit{display:inline-flex;align-items:center;gap:10px;color:inherit;text-decoration:none;flex:none}.kgm-unit img{width:24px;height:24px;object-fit:contain}.kgm-unit:after{content:"";width:6px;height:6px;background:var(--kgm-accent);border-radius:50%;margin-inline-start:20px}
 .kgm-pause:hover .kgm-track{animation-play-state:paused}@keyframes kgm-marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
 .kgm-vertical .kgm-track,.kgm-slide .kgm-track,.kgm-fade .kgm-track,.kgm-type .kgm-track{animation:none;white-space:normal;justify-content:center;width:100%}
 .kgm-vertical .kgm-unit:not(.kgm-active),.kgm-slide .kgm-unit:not(.kgm-active),.kgm-fade .kgm-unit:not(.kgm-active),.kgm-type .kgm-unit:not(.kgm-active){display:none}.kgm-slide .kgm-unit,.kgm-fade .kgm-unit,.kgm-type .kgm-unit,.kgm-vertical .kgm-unit{transition:opacity .45s ease,transform .45s ease}.kgm-fade .kgm-unit{animation:kgm-fade-in .7s ease}.kgm-slide .kgm-unit{animation:kgm-slide-in .5s ease}.kgm-type .kgm-unit.kgm-active span{overflow:hidden;display:inline-block;white-space:nowrap;animation:kgm-type-in 1.8s steps(28,end)}@keyframes kgm-fade-in{from{opacity:0}to{opacity:1}}@keyframes kgm-slide-in{from{opacity:0;transform:translateX(18px)}to{opacity:1;transform:translateX(0)}}@keyframes kgm-type-in{from{max-width:0}to{max-width:100vw}}
 .kgm-vertical .kgm-track{animation:kgm-v 2s ease-in-out infinite alternate}@keyframes kgm-v{to{transform:translateY(-5px)}}
 @media(max-width:600px){.kgm-front{height:'.(int)$s['mobile_height'].'px;font-size:'.(int)$s['mobile_size'].'px}.kgm-track{gap:26px}}
 </style>'; echo "<script>(function(){document.querySelectorAll('.kgm-front:not([data-kgm-ready])').forEach(function(root){root.setAttribute('data-kgm-ready','1');var mode=['kgm-slide','kgm-fade','kgm-type','kgm-vertical'].find(function(x){return root.classList.contains(x);});if(!mode)return;var items=Array.from(root.querySelectorAll('.kgm-unit'));if(!items.length)return;var index=0;function show(n){items.forEach(function(el,i){el.classList.toggle('kgm-active',i===n);el.style.display=i===n?'inline-flex':'none';});}show(0);if(items.length>1){var d=parseFloat(root.style.getPropertyValue('--kgm-duration'))||23;var delay=Math.max(2200,Math.min(9000,d*1000/items.length));setInterval(function(){index=(index+1)%items.length;show(index);},delay);}});})();</script>";
 }
}
