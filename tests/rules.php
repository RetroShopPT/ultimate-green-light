<?php
// Offline contract tests; no store or customer data.
define('ABSPATH', __DIR__);
function add_action(...$a) {} function add_filter(...$a) {}
function get_post_meta($id,$key,$single){return $GLOBALS['chosen'][$id]??'';}
function get_option($key,$default){return $GLOBALS['mode']??$default;}
function home_url(){return 'https://example.test';} function wp_parse_url($u,$c){return parse_url($u,$c);}
function wc_get_product($id){return $GLOBALS['products'][$id]??false;}
function wc_get_held_stock_quantity($p){return $p->held;}
function esc_attr($v){return htmlspecialchars((string)$v);} function esc_html__($v,$d){return htmlspecialchars($v);}
function get_queried_object_id(){return 11;} function is_product(){return true;}
class WC_Product {
    public $id=11,$pool=11,$type='simple',$qty=2,$held=0,$tracked=true,$virtual=false,$back=false,$status='instock';
    function get_id(){return $this->id;} function get_stock_managed_by_id(){return $this->pool;}
    function get_stock_quantity(){return $this->qty;} function managing_stock(){return $this->tracked;}
    function is_type($t){return in_array($this->type,(array)$t,true);}
    function is_virtual(){return $this->virtual;} function is_purchasable(){return true;}
    function get_stock_status(){return $this->status;} function is_on_backorder($q){return $this->back;}
}
require __DIR__.'/../ultimate-green-light.php';
use function UltimateMiSTer\GreenLight\{in_scope,available,render,variation_data};
function expect($v,$s){if(!$v){throw new RuntimeException($s);} echo "PASS $s\n";}
$product=new WC_Product(); $products=[11=>$product];
expect(!in_scope(11),'new stores opt in'); $chosen=[11=>'yes'];
ob_start();render();$html=ob_get_clean();expect(strpos($html,'ready to ship')!==false && strpos($html,'border-radius:50%')!==false && strpos($html,'🟢')===false,'static dot with stock');
$product->held=2;expect(!available($product),'held stock excluded');
$v=clone $product;$v->id=22;$v->type='variation';
$data=['variation_is_visible'=>true,'variation_is_active'=>true];
expect(!variation_data($data,$product,$v)['ugl_ready'],'held stock in parent pool');
$product->held=0;expect(variation_data($data,$product,$v)['ugl_ready'],'available parent pool');
$product->tracked=false;expect(available($product),'manual stock');
$product->virtual=true;expect(!available($product),'virtual excluded');$product->virtual=false;
$product->back=true;expect(!available($product),'backorder excluded');
$mode='off';expect(!in_scope(11),'global pause');$mode='selected';$chosen[11]='no';expect(!in_scope(11),'explicit opt out');
