<?php
declare(strict_types=1);
namespace GroupShop\MediaManager;
use GroupShop\Manager\{Brands,Stores,Identities,BrandScope};
if (!defined('ABSPATH')) { exit; }

/** Folder ownership is authoritative; the file index is derived, exact, and deny-by-default. */
final class MediaLibrary {
    public const META='_gsm_media_owner';
    public const TAX='gsm_media_folder';
    private static bool $writing=false;
    private static ?int $upload_folder=null;
    public static function table(): string { global $wpdb;return $wpdb->prefix.'gsm_media_files'; }
    public static function owner(int $id): int { return metadata_exists('post',$id,self::META)?(int)get_post_meta($id,self::META,true):-1; }
    public static function folder_owner(int $id): int {
        if (!$id) { return -1; }
        $term=get_term($id,self::TAX);if (!$term instanceof \WP_Term) { return -1; }
        return metadata_exists('term',$id,self::META)?(int)get_term_meta($id,self::META,true):-1;
    }
    public static function admin_all(): bool {
        $id=get_current_user_id();if (Brands::root($id)) { return true; }
        return (Identities::get($id)['kind']??'')==='staff'&&in_array('administrator',(array)get_user_meta($id,'_gsm_brand_roles',true),true);
    }
    public static function can_edit(int $owner): bool {
        if ($owner<0) { return false; }if (Brands::root()) { return true; }
        return $owner>0&&Identities::accessible(get_current_user_id(),$owner)&&current_user_can('upload_files');
    }
    public static function usable(int $id,int $brand): bool { $owner=self::owner($id);return !$id||($owner>=0&&($owner===0||$owner===$brand)); }
    public static function boot(): void {
        add_filter('map_meta_cap',static function($caps,$cap,$user,$args){if(in_array($cap,['edit_post','delete_post'],true)&&!empty($args[0])&&get_post_type((int)$args[0])==='attachment'&&!Brands::root((int)$user)){ $owner=self::owner((int)$args[0]);if($owner<=0||!Identities::accessible((int)$user,$owner)){return ['do_not_allow'];}}return $caps;},100,4);
        add_action('admin_init',static function(){if(in_array($GLOBALS['pagenow']??'',['term.php','edit-tags.php'],true)&&($_REQUEST['taxonomy']??'')===self::TAX){wp_die('请在媒体库左侧文件夹树中管理。','文件夹管理',['response'=>403]);}});
        add_action('admin_init',static function(){if(($GLOBALS['pagenow']??'')!=='post.php'||($_POST['action']??'')!=='editpost'){return;}$id=absint($_POST['post_ID']??0);if(!$id||!current_user_can('edit_post',$id)||!wp_verify_nonce((string)($_POST['_wpnonce']??''),'update-post_'.$id)){return;}$owner=(int)get_post_meta($id,'_gsm_brand_id',true);$images=array_merge([absint($_POST['_thumbnail_id']??0)],wp_parse_id_list($_POST['product_image_gallery']??[]));foreach($images as $image){if(get_option('gsm_media_ready')&&!self::usable((int)$image,$owner)){wp_die('图片只能来自公共或当前品牌资源库。','资源归属不匹配',['response'=>403]);}}},2);
        add_action('init',[self::class,'auth'], -100);
        add_action('wp_ajax_gsm_media_folder',[self::class,'folder_ajax']);
        add_action('init',static function(){if(!is_admin()||($_REQUEST['page']??'')!=='gsm-media-folders'){return;}if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){wp_die('独立资源目录页面已移除，请使用媒体库左侧文件夹树。','页面已移除',['response'=>410]);}wp_safe_redirect(add_query_arg(['gsm_folder'=>absint($_GET['gsm_folder']??0),'gsm_media_scope'=>absint($_GET['gsm_media_scope']??0)],admin_url('upload.php')));exit;},30);
        add_action('admin_enqueue_scripts',[self::class,'assets']);
        add_action('wp_enqueue_media',[self::class,'assets']);
        add_action('restrict_manage_posts',[self::class,'filter_ui']);
        add_filter('manage_media_columns',static fn($cols)=>$cols+['gsm_media_folder'=>'文件夹']);
        add_action('manage_media_custom_column',static function($key,$id){if($key==='gsm_media_folder'){ $terms=wp_get_object_terms($id,self::TAX);echo esc_html(!is_wp_error($terms)&&$terms?$terms[0]->name:'待整理');}},10,2);
        add_action('pre_get_posts',static function($q){
            if(!get_option('gsm_media_ready')||Brands::unrestricted()||!in_array('attachment',(array)$q->get('post_type'),true)){return;}
            $query=is_array($_REQUEST['query']??null)?$_REQUEST['query']:[];$folder=absint($q->get('gsm_folder')?:($_REQUEST['gsm_folder']??$query['gsm_folder']??0));
            $scope=absint($q->get('gsm_media_scope')?:($_REQUEST['gsm_media_scope']??$query['gsm_media_scope']??0));$rules=[];
            if($folder){$rules[]=['taxonomy'=>self::TAX,'terms'=>[$folder],'include_children'=>true];}
            if($scope){$roots=array_map('intval',(array)get_option('gsm_media_roots',[]));$rules[]=['taxonomy'=>self::TAX,'terms'=>in_array($scope,$roots,true)?[$scope]:[],'include_children'=>true];}
            if($rules){$tax=(array)$q->get('tax_query');$q->set('tax_query',array_merge(['relation'=>'AND'],$tax?[$tax]:[],$rules));}
            if(self::admin_all()){return;}$meta=(array)$q->get('meta_query');$rule=['key'=>self::META,'value'=>[0,Brands::id()],'compare'=>'IN','type'=>'NUMERIC'];$q->set('meta_query',$meta?['relation'=>'AND',$meta,$rule]:[$rule]);
        },100);
        add_filter('get_terms_args',static function($args,$tax){if(in_array(self::TAX,$tax,true)&&!self::admin_all()&&!Brands::unrestricted()){$meta=is_array($args['meta_query']??null)?$args['meta_query']:[];$rule=['key'=>self::META,'value'=>[0,Brands::id()],'compare'=>'IN','type'=>'NUMERIC'];$args['meta_query']=$meta?['relation'=>'AND',$meta,$rule]:[$rule];}return $args;},100,2);
        add_filter('wp_handle_upload_prefilter',[self::class,'upload']);
        add_filter('wp_handle_sideload_prefilter',[self::class,'upload']);
        add_action('add_attachment',[self::class,'added'],100);
        add_filter('wp_update_attachment_metadata',static function($data,$id){if(get_option('gsm_media_ready')&&self::owner((int)$id)>=0){self::index((int)$id,(array)$data);}return $data;},100,2);
        foreach(['added_post_meta','updated_post_meta'] as $hook){add_action($hook,static function($meta_id,$id,$key){if(get_option('gsm_media_ready')&&in_array($key,['_wp_attached_file','_wp_attachment_backup_sizes'],true)&&self::owner((int)$id)>=0){self::index((int)$id,(array)wp_get_attachment_metadata($id));}},100,3);}
        add_action('delete_attachment',static function($id){global $wpdb;$wpdb->delete(self::table(),['attachment_id'=>$id]);});
        add_filter('pre_delete_attachment',static function($delete,$post){if(!get_option('gsm_media_ready')||Brands::unrestricted()){return $delete;}global $wpdb;$id=(int)$post->ID;$refs=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE (meta_key='_thumbnail_id' AND meta_value=%d) OR (meta_key='_product_image_gallery' AND FIND_IN_SET(%d,meta_value)>0)",$id,$id));$refs+=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->termmeta} WHERE meta_key='thumbnail_id' AND meta_value=%d",$id));$file=(string)get_post_meta($id,'_wp_attached_file',true);if($file){$refs+=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type<>'attachment' AND post_content LIKE %s",'%'.$wpdb->esc_like($file).'%'));}return $refs||!self::can_edit(self::owner($id))?false:$delete;},100,2);
        foreach (['add_post_metadata','update_post_metadata','delete_post_metadata'] as $hook) {
            add_filter($hook,static function($check,$id,$key,$value){
                if($key===self::META&&get_post_type($id)==='attachment'&&!self::$writing){return false;}
                if(get_option('gsm_media_ready')&&$key==='_thumbnail_id'&&$value&&!self::usable((int)$value,(int)get_post_meta($id,'_gsm_brand_id',true))){return false;}
                return $check;
            },100,4);
        }
        foreach(['add_term_metadata','update_term_metadata'] as $hook){add_filter($hook,static function($check,$id,$key,$value){if(get_option('gsm_media_ready')&&$key==='thumbnail_id'&&$value){$term=get_term($id,'product_cat');if($term instanceof \WP_Term){$owner=get_term_meta($id,'_gsm_collection',true)?(int)get_term_meta($id,'_gsm_brand_id',true):0;if(!self::usable((int)$value,$owner)){return false;}}}return $check;},100,4);}
        add_action('update_option_gsm_brands',static function($old,$new){if(!get_option('gsm_media_ready')){return;}$roots=(array)get_option('gsm_media_roots',[]);foreach($new as $id=>$brand){$name=$brand['name'].' (#'.$id.')';if(isset($roots[$id])){if(($old[$id]['name']??'')!==$brand['name']){wp_update_term((int)$roots[$id],self::TAX,['name'=>$name]);}continue;}$term=wp_insert_term($name,self::TAX,['slug'=>'gsm-media-root-'.$id]);if(!is_wp_error($term)){update_term_meta($term['term_id'],self::META,(int)$id);$roots[$id]=(int)$term['term_id'];}}update_option('gsm_media_roots',$roots,false);},100,2);
        add_action('created_'.self::TAX,static function($id,$tt,$args){$owner=self::folder_owner((int)($args['parent']??0));if($owner>=0){update_term_meta($id,self::META,$owner);}},100,3);
        add_filter('rest_request_before_callbacks',static function($result,$handler,$request){if(preg_match('#^/wp/v2/media/(\d+)(?:/|$)#',$request->get_route(),$m)&&!self::admin_all()&&!self::usable((int)$m[1],Brands::id())){return new \WP_Error('gsm_media_scope','资源不属于当前品牌。',['status'=>404]);}if($request->get_route()==='/wp/v2/media'&&$request->get_method()==='POST'&&$request->has_param('gsm_media_folder')){$folder=absint($request->get_param('gsm_media_folder'));$owner=self::folder_owner($folder);if(!self::can_edit($owner)){return new \WP_Error('gsm_media_scope','不能上传到其他品牌或公共资源库。',['status'=>403]);}}return $result;},0,3);
        add_filter('wp_get_attachment_url',[self::class,'url'],200,2);
        add_filter('wp_calculate_image_srcset',static function($sources,$size,$src,$meta,$id){if(is_array($sources)){foreach($sources as &$source){$source['url']=self::url($source['url'],(int)$id);}unset($source);}return $sources;},200,5);
        add_filter('wp_prepare_attachment_for_js',static function($data,$post){if(!is_array($data)){return $data;}$data['gsm_media_owner']=self::owner($post->ID);foreach(['url','icon'] as $key){if(!empty($data[$key])){$data[$key]=self::url($data[$key],$post->ID);}}if(isset($data['sizes'])){foreach($data['sizes'] as &$size){$size['url']=self::url($size['url'],$post->ID);}unset($size);}return $data;},200,2);
        add_action('woocommerce_before_product_object_save',static function($p){if(!get_option('gsm_media_ready')){return;}$brand=(int)$p->get_meta('_gsm_brand_id');if($p->is_type('variation')){$brand=BrandScope::product_brand($p->get_parent_id());}foreach(array_merge([$p->get_image_id('edit')],$p->get_gallery_image_ids('edit')) as $id){if(!self::usable((int)$id,$brand)){throw new \WC_Data_Exception('gsm_media_scope','商品图片只能使用公共或本品牌资源。');}}},10);
        add_filter('attachment_fields_to_edit',static function($fields,$post){$owner=self::owner($post->ID);if(!self::can_edit($owner)){return $fields;}$current=wp_get_object_terms($post->ID,self::TAX,['fields'=>'ids']);$html='<select name="attachments['.$post->ID.'][gsm_media_folder]">';foreach(self::folders() as $f){if($f['owner']===$owner){$html.='<option value="'.$f['id'].'" '.selected((int)($current[0]??0),$f['id'],false).'>'.esc_html($f['name']).'</option>';}}$html.='</select>';$fields['gsm_media_folder']=['label'=>'文件夹','input'=>'html','html'=>$html];return $fields;},100,2);
        add_filter('attachment_fields_to_save',static function($post,$attachment){if(isset($attachment['gsm_media_folder'])){$id=(int)$post['ID'];$folder=absint($attachment['gsm_media_folder']);if(self::can_edit(self::owner($id))&&self::owner($id)===self::folder_owner($folder)){wp_set_object_terms($id,[$folder],self::TAX,false);}}return $post;},100,2);
        add_filter('wp_insert_post_empty_content',static function($empty,$input){if(in_array($input['post_type']??'', ['page','post'],true)){ $brand=(int)get_post_meta((int)($input['ID']??0),'_gsm_brand_id',true);if(!$brand){$brand=absint($_REQUEST['gsm_brand']??Brands::id());}if(self::content((string)($input['post_content']??''),$brand)!==(string)($input['post_content']??'')){return true;}}return $empty;},100,2);
        foreach(['page','post'] as $type){add_filter('rest_pre_insert_'.$type,static function($post,$request){if(is_wp_error($post)){return $post;}$id=absint($request->get_param('id'));$brand=$id?(int)get_post_meta($id,'_gsm_brand_id',true):Brands::id();$image=absint($request->get_param('featured_media'));if(($image&&!self::usable($image,$brand))||(isset($post->post_content)&&self::content($post->post_content,$brand)!==$post->post_content)){return new \WP_Error('gsm_media_scope','页面只能使用公共或本品牌资源。',['status'=>403]);}return $post;},100,2);}
        foreach(['the_content','the_excerpt','woocommerce_short_description'] as $hook){add_filter($hook,static fn($html)=>is_admin()?$html:self::content((string)$html,Brands::id()),200);}
    }
    public static function url(string $url,int $id): string {
        $owner=self::owner($id);if($owner<=0){return $url;}$parts=wp_parse_url($url);if(!str_contains((string)($parts['path']??''),'/wp-content/uploads/')){return $url;}
        return rtrim(Brands::url($owner),'/').$parts['path'].(isset($parts['query'])?'?'.$parts['query']:'');
    }
    public static function relative(string $uri): ?string {
        $host=wp_parse_url($uri,PHP_URL_HOST);if($host&&!in_array(strtolower((string)$host),array_column(Brands::registry(),'domain'),true)){return null;}
        $path=rawurldecode((string)wp_parse_url($uri,PHP_URL_PATH));
        if(!str_starts_with($path,'/wp-content/uploads/')||str_contains($path,"\0")||str_contains($path,'\\')||preg_match('~(?:^|/)\.\.(?:/|$)~',$path)){return null;}
        return substr($path,strlen('/wp-content/uploads/'));
    }
    public static function path_owner(string $uri): int {
        $path=self::relative($uri);if($path===null){return -1;}global $wpdb;
        $id=(int)$wpdb->get_var($wpdb->prepare('SELECT attachment_id FROM '.self::table().' WHERE path_hash=%s AND path=%s',hash('sha256',$path),$path));
        return $id?self::owner($id):-1;
    }
    public static function auth(): void {
        if(($_SERVER['GSM_MEDIA_AUTH']??'')!=='1'){return;}
        $host=strtolower(preg_replace('/:\d+$/','',(string)($_SERVER['HTTP_HOST']??'')));$brand=-1;
        foreach(Brands::registry() as $id=>$row){if($row['domain']===$host){$brand=(int)$id;break;}}
        $owner=get_option('gsm_media_ready')?self::path_owner((string)($_SERVER['GSM_MEDIA_ORIGINAL_URI']??'')):-1;
        // Never trust X-GSM-Brand here: init signature validation has not run.
        http_response_code($brand>0&&$owner>=0&&($owner===0||$owner===$brand)?204:403);exit;
    }
    public static function content(string $html,int $brand): string {
        if(!get_option('gsm_media_ready')){return $html;}$p=new \WP_HTML_Tag_Processor($html);
        while($p->next_tag()){
            foreach(['src','poster','href'] as $key){$url=$p->get_attribute($key);if(is_string($url)&&self::relative($url)!==null){$owner=self::path_owner($url);if($owner<0||($owner!==0&&$owner!==$brand)){$p->remove_attribute($key);}}}
            $set=$p->get_attribute('srcset');if(is_string($set)){foreach(explode(',',$set) as $item){$url=preg_split('/\s+/',trim($item))[0];if(self::relative($url)!==null){$owner=self::path_owner($url);if($owner<0||($owner!==0&&$owner!==$brand)){$p->remove_attribute('srcset');break;}}}}
            $style=$p->get_attribute('style');if(is_string($style)&&preg_match_all('/url\(\s*[\'"]?([^\)\'"\s]+)[\'"]?\s*\)/i',$style,$urls)){foreach($urls[1] as $url){if(self::relative($url)!==null){$owner=self::path_owner($url);if($owner<0||($owner!==0&&$owner!==$brand)){$p->remove_attribute('style');break;}}}}
        }return $p->get_updated_html();
    }
    public static function upload(array $file): array {
        if(!get_option('gsm_media_ready')){return $file;}
        try{
            $folder=absint($_REQUEST['gsm_media_folder']??0);$post=absint($_REQUEST['post_id']??$_REQUEST['post']??$_POST['comment_post_ID']??0);$brand=$post?(int)get_post_meta($post,'_gsm_brand_id',true):(Brands::root()?0:Brands::id());
            if(!$folder){$folder=(int)(get_option('gsm_media_roots',[])[$brand]??0);}
            $owner=self::folder_owner($folder);$review=($_POST['action']??'')==='trovesia_submit_review'&&$post&&$brand===Brands::id()&&wp_verify_nonce((string)($_POST['trovesia_review_nonce']??''),'trovesia_submit_review_'.$post);
            if($owner<0||(!self::can_edit($owner)&&!($review&&$owner===$brand))||($post&&$owner!==0&&$owner!==$brand)){throw new \RuntimeException('上传目录必须属于当前编辑对象；不能上传到其他品牌。');}
            self::$upload_folder=$folder;
        }catch(\Throwable $e){$file['error']=$e->getMessage();}return $file;
    }
    public static function added(int $id): void {
        if(!get_option('gsm_media_ready')){return;}$folder=self::$upload_folder;
        if(!$folder){$parent=wp_get_post_parent_id($id);$brand=$parent?(int)get_post_meta($parent,'_gsm_brand_id',true):(Brands::root()?0:Brands::id());$folder=(int)(get_option('gsm_media_roots',[])[$brand]??0);}
        $owner=self::folder_owner((int)$folder);if($owner<0){return;}self::assign($id,$owner,(int)$folder);self::index($id,(array)wp_get_attachment_metadata($id));
    }
    public static function assign(int $id,int $owner,int $folder): void {
        self::$writing=true;try{update_post_meta($id,self::META,$owner);wp_set_object_terms($id,[$folder],self::TAX,false);}finally{self::$writing=false;}
    }
    public static function index(int $id,array $meta): void {
        $file=(string)get_post_meta($id,'_wp_attached_file',true);if(!$file){return;}$paths=[$file];$dir=dirname($file);$dir=$dir==='.'?'':$dir.'/';
        if(!empty($meta['file'])){$paths[]=$meta['file'];}
        foreach($meta['sizes']??[] as $size){if(!empty($size['file'])){$paths[]=$dir.basename($size['file']);}}
        if(!empty($meta['original_image'])){$paths[]=$dir.basename($meta['original_image']);}
        foreach((array)get_post_meta($id,'_wp_attachment_backup_sizes',true) as $size){if(!empty($size['file'])){$paths[]=$dir.basename($size['file']);}}
        global $wpdb;$table=self::table();
        foreach(array_unique($paths) as $path){$other=(int)$wpdb->get_var($wpdb->prepare("SELECT attachment_id FROM $table WHERE path_hash=%s",hash('sha256',$path)));if($other&&$other!==$id){throw new \RuntimeException('附件文件路径冲突，拒绝覆盖其他附件索引。');}}
        $wpdb->delete($table,['attachment_id'=>$id]);
        foreach(array_unique($paths) as $path){$wpdb->insert($table,['path_hash'=>hash('sha256',$path),'path'=>$path,'attachment_id'=>$id]);}
    }
    public static function folder_ajax(): void {
        if(!get_option('gsm_media_ready')){wp_send_json_error(['message'=>'资源目录尚未完成受控初始化。'],503);}
        $task=sanitize_key($_REQUEST['task']??'');$read=['get_terms'];$write=['add_folder','edit_folder','move_file','move_folder','delete_folder'];
        if(!wp_verify_nonce((string)($_REQUEST['_ajax_nonce']??''),'gsm_media_folder')||!current_user_can('upload_files')||!in_array($task,array_merge($read,$write),true)){wp_send_json_error(['message'=>'目录操作未授权或本地未启用此功能。'],403);}
        if(in_array($task,$read,true)){wp_send_json_success(self::folders());}
        $target=absint($_POST[$task==='add_folder'?'parent':($task==='move_file'||$task==='move_folder'?'id_category':'id')]??0);$owner=self::folder_owner($target);
        if(!self::can_edit($owner)){wp_send_json_error(['message'=>'请选择有管理权限的品牌目录。'],403);}
        $roots=array_map('intval',(array)get_option('gsm_media_roots',[]));
        if($task==='edit_folder'&&in_array($target,$roots,true)){wp_send_json_error(['message'=>'品牌根目录名称随品牌设置管理。'],403);}
        if($task==='move_file'){
            $ids=array_unique(array_map('absint',(array)($_POST['ids']??[])));if(!$ids||count($ids)>200){wp_send_json_error(['message'=>'请选择最多200个附件。'],400);}
            foreach($ids as $id){$folders=wp_get_object_terms($id,self::TAX,['fields'=>'ids']);if(self::owner($id)!==$owner||is_wp_error($folders)||!in_array(absint($_POST['current_category']??0),array_map('intval',$folders),true)){wp_send_json_error(['message'=>'不能跨公共／品牌根目录移动附件；原引用与归属保持。'],403);}}
            foreach($ids as $id){wp_set_object_terms($id,[$target],self::TAX,false);}wp_send_json_success(['moved'=>count($ids)]);
        }
        if($task==='move_folder'){$id=absint($_POST['id']??0);if(in_array($id,$roots,true)||self::folder_owner($id)!==$owner||$id===$target||in_array($id,get_ancestors($target,self::TAX,'taxonomy'),true)){wp_send_json_error(['message'=>'只能在同一资源库内调整非根目录，不能成环。'],403);}}
        $name=sanitize_text_field(wp_unslash($_POST['name']??''));
        if($task==='add_folder'){$result=wp_insert_term($name,self::TAX,['parent'=>$target]);}
        elseif($task==='edit_folder'){$result=wp_update_term($target,self::TAX,['name'=>$name]);}
        elseif($task==='move_folder'){$result=wp_update_term(absint($_POST['id']),self::TAX,['parent'=>$target]);}
        else {
            if(in_array($target,$roots,true)||get_terms(['taxonomy'=>self::TAX,'parent'=>$target,'hide_empty'=>false])||get_objects_in_term($target,self::TAX)){wp_send_json_error(['message'=>'只能删除没有子目录和附件的非根目录。'],403);}
            $result=wp_delete_term($target,self::TAX);
        }
        if(is_wp_error($result)){wp_send_json_error(['message'=>$result->get_error_message()],400);}wp_send_json_success(self::folders());
    }
    public static function folders(): array {
        $terms=get_terms(['taxonomy'=>self::TAX,'hide_empty'=>false]);$out=[];if(is_wp_error($terms)){return [];}
        foreach($terms as $term){$owner=self::folder_owner($term->term_id);$out[]=['id'=>$term->term_id,'parent'=>$term->parent,'name'=>$term->name,'owner'=>$owner,'scope'=>$owner===0?'公共资源':Brands::name($owner),'count'=>(int)$term->count,'editable'=>self::can_edit($owner),'root'=>in_array($term->term_id,array_map('intval',(array)get_option('gsm_media_roots',[])),true)];}return $out;
    }
    public static function assets(): void {
        if(!current_user_can('upload_files')){return;}
        $screen=function_exists('get_current_screen')?get_current_screen():null;
        if(!did_action('wp_enqueue_media')&&!in_array($screen?->base,['upload','media','post'],true)){return;}
        wp_enqueue_script('gsm-media-manager',plugins_url('assets/media-manager.js',GSM_MEDIA_FILE),['jquery','media-views'],GSM_MEDIA_VERSION.'.'.filemtime(dirname(GSM_MEDIA_FILE).'/assets/media-manager.js'),true);
        wp_enqueue_style('gsm-media-manager',plugins_url('assets/media-manager.css',GSM_MEDIA_FILE),['media-views'],GSM_MEDIA_VERSION.'.'.filemtime(dirname(GSM_MEDIA_FILE).'/assets/media-manager.css'));
        $post=absint($_GET['post']??$_POST['post_ID']??0);$owner=$post?(int)get_post_meta($post,'_gsm_brand_id',true):(Brands::root()?0:Brands::id());
        wp_localize_script('gsm-media-manager','gsmMediaManager',['url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('gsm_media_folder'),'folders'=>self::folders(),'current'=>absint($_GET['gsm_folder']??0),'scope'=>absint($_GET['gsm_media_scope']??0),'defaultFolder'=>(int)(get_option('gsm_media_roots',[])[$owner]??0)]);
    }
    public static function filter_ui(): void {
        if(($GLOBALS['pagenow']??'')!=='upload.php'){return;}
        echo '<label for="gsm-media-scope" class="screen-reader-text">品牌范围</label><select id="gsm-media-scope" name="gsm_media_scope"><option value="0">全部品牌与公共资源</option>';
        foreach(self::folders() as $f){if($f['root']){echo '<option value="'.$f['id'].'" '.selected(absint($_GET['gsm_media_scope']??0),$f['id'],false).'>'.esc_html($f['scope']).'</option>';}}
        echo '</select><input type="hidden" name="gsm_folder" value="'.absint($_GET['gsm_folder']??0).'">';
    }
    /** Explicit local initialization only; no activation/visit migration. */
    public static function setup(): array {
        if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||get_option('gsm_media_ready')){throw new \RuntimeException('仅允许受控本地首次初始化。');}
        global $wpdb;$ids=$wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment'");$public=[];
        foreach($ids as $id){$used=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->postmeta} b ON b.post_id=m.post_id AND b.meta_key='_gsm_kind' AND b.meta_value='base' WHERE m.meta_key='_thumbnail_id' AND m.meta_value=%d",$id));if(!$used){throw new \RuntimeException('发现归属不明的历史附件，初始化停止，需先人工确认。');}$public[]=(int)$id;}
        require_once ABSPATH.'wp-admin/includes/upgrade.php';$table=self::table();$collate=$wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (path_hash char(64) NOT NULL, path text NOT NULL, attachment_id bigint(20) unsigned NOT NULL, PRIMARY KEY  (path_hash), KEY attachment_id (attachment_id)) $collate;");
        $roots=[];$created=[];
        foreach([0=>'公共资源']+Stores::all() as $owner=>$name){$term=wp_insert_term($owner?$name.' (#'.$owner.')':$name,self::TAX,['slug'=>'gsm-media-root-'.$owner]);if(is_wp_error($term)){throw new \RuntimeException($term->get_error_message());}$id=(int)$term['term_id'];update_term_meta($id,self::META,(int)$owner);$roots[$owner]=$id;$created[]=$id;}
        
        update_option('gsm_media_roots',$roots,false);
        foreach($public as $id){self::assign($id,0,$roots[0]);self::index($id,(array)wp_get_attachment_metadata($id));}
        update_option('gsm_media_ready',1,false);
        return ['roots'=>$roots,'created_terms'=>$created,'public_attachments'=>$public,'indexed_files'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $table")];
    }
}
