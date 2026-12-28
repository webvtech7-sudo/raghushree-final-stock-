<?php
// Quote-only flow (Raghushree site): the theme declares RAGHUSHREE_CHECKOUT_FLOW = quote, the
// payments plugin must never open Razorpay, and the delivery form must save a quotation request
// that the Zoho Books plugin turns into a Quote.
define('ABSPATH', __DIR__); define('HOUR_IN_SECONDS',3600); define('MINUTE_IN_SECONDS',60);
define('RAGHUSHREE_CHECKOUT_FLOW', 'quote');
$GLOBALS['options'] = array('raghushree_payment_settings'=>array('mode'=>'test', 'checkout_enabled'=>true, 'razorpay_key_id'=>'rzp_test_abc', 'razorpay_key_secret'=>'secret', 'razorpay_webhook_secret'=>'webhook', 'shiprocket_email'=>'email', 'shiprocket_password'=>'password', 'pickup_pincode'=>'208001'));
$GLOBALS['meta']=array(); $GLOBALS['transients']=array(); $GLOBALS['requests']=array(); $GLOBALS['actions']=array(); $GLOBALS['hooks']=array();
function is_ssl(){return true;} function get_current_user_id(){return 0;} function current_user_can($cap){return true;} function remove_action(...$x){} function remove_filter(...$x){} function esc_html_e($t,$d=''){echo $t;}
function add_action($hook,$cb,...$x) { $GLOBALS['hooks'][$hook][]=$cb; } function add_filter(...$x) {} function apply_filters($hook, $value, ...$x) { return $value; }
function do_action($hook,...$args){ $GLOBALS['actions'][]=$hook; foreach ($GLOBALS['hooks'][$hook]??array() as $cb) { call_user_func_array($cb,$args); } }
function get_option($k,$default=false){return $GLOBALS['options'][$k]??$default;} function add_option($k,$v,$d='',$a=null){if(isset($GLOBALS['options'][$k]))return false;$GLOBALS['options'][$k]=$v;return true;}
function set_transient($k,$v,$ttl){$GLOBALS['transients'][$k]=$v;return true;} function get_transient($k){return $GLOBALS['transients'][$k]??false;} function delete_transient($k){unset($GLOBALS['transients'][$k]);} function wp_schedule_single_event(...$x){return true;}
function check_ajax_referer(...$x){} function wp_unslash($x){return $x;} function sanitize_text_field($x){return trim(strip_tags($x));} function sanitize_email($x){return filter_var($x,FILTER_SANITIZE_EMAIL);} function is_email($x){return filter_var($x,FILTER_VALIDATE_EMAIL);}
function get_post($id){return (object)array('post_status'=>'publish','post_type'=>'products');} function raghushree_master_variations($id){return array($GLOBALS['pack_key']=>$GLOBALS['pack']);} function raghushree_fetch_shipping_quote(...$x){}
function wp_insert_post($post,$err){return 91;} function is_wp_error($x){return $x instanceof WP_Error;} class WP_Error{}
function add_post_meta($id,$key,$value,$unique=false){if($unique && isset($GLOBALS['meta'][$id][$key]))return false;$GLOBALS['meta'][$id][$key]=$value;return true;} function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;return true;} function get_post_meta($id,$key,$single=false){return $GLOBALS['meta'][$id][$key]??'';} function wp_update_post($p){}
function wp_json_encode($x){return json_encode($x);} function wp_remote_post($url,$args){$GLOBALS['requests'][]=array($url,$args);return array('code'=>200,'body'=>'{}');} function wp_remote_retrieve_response_code($r){return $r['code'];} function wp_remote_retrieve_body($r){return $r['body'];}
function rgzb_confirm_page_url(){return 'https://example.com/confirmation/';}
class Sent extends Exception { public $data; public $ok; function __construct($ok,$data){$this->ok=$ok;$this->data=$data;} } function wp_send_json_error($data,$status=0){throw new Sent(false,$data);} function wp_send_json_success($data){throw new Sent(true,$data);}
require __DIR__.'/../inc/payment-compat.php'; // Theme helpers (raghushree_*_theme_ready, flow helpers) exactly as the live theme provides them.
require __DIR__.'/../integrations/raghushree-payments/raghushree-payments.php';
function check($ok,$message){if(!$ok)throw new Exception($message);}

// A fake Zoho Books listener, like rgzb_on_quote_requested(): records the order it was told about.
add_action('rgpay_quote_requested', function ($order_id) { $GLOBALS['zoho_called'] = $order_id; update_post_meta($order_id, '_rgzb_estimate_number', 'QT-00042'); update_post_meta($order_id, '_rgzb_pdf_token', 'https://example.com/uploads/qt-42.pdf'); });

check(raghushree_quote_only_flow() && 'quote' === raghushree_checkout_flow(), 'theme reports quote-only flow');
check(rgpay_quote_only(), 'plugin reads the theme flow constant');
check(!rgpay_checkout_ready(), 'Razorpay checkout never becomes ready on a quote-only site, even with full keys saved');
check(rgpay_quote_flow_ready() && rgpay_flow_ready(), 'quote flow is ready with only the theme helpers present');

$GLOBALS['pack_key']='10kg'; $GLOBALS['pack']=array('label'=>'10 kg','enabled'=>true,'price_paise'=>10000,'weight_kg'=>'10','length_cm'=>'30','width_cm'=>'20','height_cm'=>'10');
$quote=rgpay_quote_snapshot(array('product_paise'=>10000,'rate_paise'=>4450,'product_gst_paise'=>1800,'shipping_gst_paise'=>801,'total_paise'=>17051,'product_name'=>'PP','option_name'=>'10 kg','courier_id'=>'7','courier_name'=>'Example'),42,'10kg','226001');
check(!empty($quote['checkout_token']) && isset($GLOBALS['transients']['rgpay_q_'.hash('sha256',$quote['checkout_token'])]), 'quote-only mode still issues the server-side quote token so the delivery form can appear');

// Razorpay checkout handler refuses outright.
$token=str_repeat('a',64);$hash=hash('sha256',$token);
$snapshot=array('product_id'=>42,'option'=>'10kg','pin'=>'226001','mode'=>'test','pickup_pincode'=>'208001','pack'=>$GLOBALS['pack'],'quote'=>array('product_paise'=>10000,'rate_paise'=>4450,'product_gst_paise'=>1800,'shipping_gst_paise'=>801,'total_paise'=>17051,'product_name'=>'PP','option_name'=>'10 kg','courier_name'=>'Example'));
$GLOBALS['transients']['rgpay_q_'.$hash]=$snapshot;
$_POST=array('quote_token'=>$token,'first_name'=>'A','last_name'=>'B','email'=>'a@example.com','phone'=>'9876543210','address'=>'Street','city'=>'Lucknow','state'=>'UP');
try { rgpay_start_checkout(); throw new Exception('No response'); } catch(Sent $result){check(!$result->ok && empty($GLOBALS['requests']), 'start_checkout is refused and Razorpay is never called');}
check(isset($GLOBALS['transients']['rgpay_q_'.$hash]), 'a refused payment attempt does not consume the quote token');

// Quotation request: saves the order, fires the hook, returns the quote details.
try { rgpay_request_quote(); throw new Exception('No response'); } catch(Sent $result){
	check($result->ok, 'quote request accepted: '.json_encode($result->data));
	check('quote_requested'===$result->data['status'] && 91===$result->data['internal_order_id'], 'response carries the status and reference');
	check('QT-00042'===$result->data['quote_number'] && 'https://example.com/uploads/qt-42.pdf'===$result->data['pdf_url'], 'response includes the Zoho quote number and PDF written by the listener');
	check('https://example.com/confirmation/'===$result->data['confirm_url'], 'response includes the confirmation page URL');
}
check('quote_requested'===$GLOBALS['meta'][91]['_rgpay_status'], 'order saved as quote_requested, never pending/paid');
check('quote'===$GLOBALS['meta'][91]['_rgpay_record']['flow'] && 17051===$GLOBALS['meta'][91]['_rgpay_record']['total_paise'] && '226001'===$GLOBALS['meta'][91]['_rgpay_record']['customer']['pincode'], 'record keeps the server quote, total and delivery PIN');
check(in_array('rgpay_quote_requested',$GLOBALS['actions'],true) && 91===($GLOBALS['zoho_called']??0) && !in_array('rgpay_order_paid',$GLOBALS['actions'],true), 'rgpay_quote_requested fired (and rgpay_order_paid did not)');
check(empty($GLOBALS['requests']), 'no Razorpay order was created for a quotation');
check(empty($GLOBALS['meta'][91]['_rgpay_razorpay_order']), 'no Razorpay reference stored');
try { rgpay_request_quote(); throw new Exception('No response'); } catch(Sent $result){check(!$result->ok, 'replayed token rejected');}

// Fixed pack changed after quoting -> rejected.
$token=str_repeat('b',64); $hash=hash('sha256',$token); $GLOBALS['transients']['rgpay_q_'.$hash]=$snapshot; $_POST['quote_token']=$token; $GLOBALS['pack']['price_paise']=12000;
try { rgpay_request_quote(); throw new Exception('No response'); } catch(Sent $result){check(!$result->ok, 'changed product price invalidates the quotation token');}
$GLOBALS['pack']['price_paise']=10000;

// Missing customer details -> rejected before anything is saved.
$token=str_repeat('c',64); $hash=hash('sha256',$token); $GLOBALS['transients']['rgpay_q_'.$hash]=$snapshot; $_POST['quote_token']=$token; $_POST['phone']='12345';
$before=count($GLOBALS['actions']);
try { rgpay_request_quote(); throw new Exception('No response'); } catch(Sent $result){check(!$result->ok && count($GLOBALS['actions'])===$before, 'invalid phone rejected, nothing fired');}

echo "Quote-only flow smoke tests passed.\n";
