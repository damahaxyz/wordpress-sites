/* Native media layout; all mutations remain authorized by the server. */
(() => {
    if (!window.gsmMediaManager || !window.wp?.media?.view) return;
    const c = window.gsmMediaManager;
    const normalize = folders => folders.map(f => ({...f, id:Number(f.id), parent:Number(f.parent), owner:Number(f.owner), count:Number(f.count)||0}));
    c.folders = normalize(c.folders);
    c.current = Number(c.current)||0;
    c.scope = Number(c.scope)||0;
    c.defaultFolder = Number(c.defaultFolder)||0;
    const panels = new Set();
    const folder = id => c.folders.find(f => f.id === Number(id));
    const roots = () => c.folders.filter(f => f.root).sort((a,b) => a.owner-b.owner);
    const children = id => c.folders.filter(f => f.parent === id).sort((a,b) => a.name.localeCompare(b.name));
    const ancestors = id => {
        const result=[], seen=new Set(); let node=folder(id);
        while(node && !seen.has(node.id)){seen.add(node.id);result.unshift(node);node=folder(node.parent);}
        return result;
    };
    const label = f => ancestors(f.id).map(n => n.root ? (n.owner ? `${n.scope} (#${n.owner})` : n.scope) : n.name).join(' / ');
    const count = (id, seen=new Set()) => seen.has(id) ? 0 : (folder(id)?.count||0) + children(id).reduce((n,f) => n+count(f.id,new Set([...seen,id])),0);
    const make = (tag, className, text) => {const el=document.createElement(tag);if(className)el.className=className;if(text!==undefined)el.textContent=text;return el;};
    const button = (text, className='button') => {const el=make('button',className,text);el.type='button';return el;};
    const icon = name => {const el=make('span',`dashicons dashicons-${name}`);el.setAttribute('aria-hidden','true');return el;};
    const call = async (task,data) => {
        const body=new URLSearchParams({action:'gsm_media_folder',_ajax_nonce:c.nonce,task,...data});
        const res=await fetch(c.url,{method:'POST',credentials:'same-origin',body});
        const result=await res.json();
        if(!result.success)throw new Error(result.data?.message||'操作失败，请刷新后重试。');
        return result.data;
    };
    const setFolders = folders => {c.folders=normalize(folders);panels.forEach(p=>p.render());};
    const dialog = ({title, description, value, action, danger=false}) => new Promise(resolve => {
        const el=make('dialog','gsm-folder-dialog');el.setAttribute('aria-labelledby','gsm-folder-dialog-title');
        const form=make('form');form.method='dialog';
        const heading=make('h2',null,title);heading.id='gsm-folder-dialog-title';
        form.append(heading,make('p','gsm-dialog-description',description));
        let input;
        if(value!==undefined){
            const name=make('label',null,'文件夹名称');name.htmlFor='gsm-folder-dialog-name';
            input=make('input');input.id='gsm-folder-dialog-name';input.type='text';input.value=value;input.required=true;input.maxLength=200;input.autofocus=true;
            form.append(name,input);
        }
        const actions=make('div','gsm-dialog-actions');
        const submit=button(action,`button ${danger?'gsm-danger':'button-primary'}`);submit.type='submit';submit.value='save';
        const cancel=button('取消');cancel.type='submit';cancel.value='cancel';cancel.formNoValidate=true;
        actions.append(submit,cancel);form.append(actions);el.append(form);document.body.append(el);
        el.addEventListener('close',()=>{const result=el.returnValue==='save'?(input?input.value.trim():true):null;el.remove();resolve(result);},{once:true});
        el.showModal();if(input){input.focus();input.select();}else cancel.focus();
    });
    class FolderPanel {
        constructor(el,props,options={}){
            this.el=el;this.props=props;this.options=options;this.collapsed=new Set();this.query='';this.busy=false;
            el.setAttribute('aria-label','文件夹导航');
            const head=make('div','gsm-tree-header');head.append(make('h2',null,'文件夹'));
            this.add=button('新建文件夹','button gsm-tree-create');this.add.prepend(icon('plus-alt2'));this.add.onclick=()=>this.mutate('add_folder',this.parent());head.append(this.add);
            this.search=make('input','gsm-folder-search');this.search.type='search';this.search.placeholder='搜索文件夹…';this.search.setAttribute('aria-label','搜索文件夹');
            this.search.oninput=()=>{this.query=this.search.value.trim().toLocaleLowerCase();this.render();};
            this.all=button('全部资源','gsm-tree-all');this.all.prepend(icon('portfolio'));this.all.onclick=()=>this.select(0);
            this.tree=make('ul','gsm-folder-tree');this.tree.setAttribute('role','tree');this.tree.setAttribute('aria-label','资源文件夹');
            this.status=make('p','gsm-folder-status');this.status.setAttribute('role','status');
            el.append(head,this.search,this.all,this.tree,make('p','gsm-tree-help','右键文件夹可新建、重命名或删除空目录。'),this.status);
            this.changed=()=>{
                const scope=this.scope();if(this.lastScope!==scope){this.query='';this.search.value='';this.lastScope=scope;}
                ancestors(this.current()).slice(0,-1).forEach(f=>this.collapsed.delete(f.id));
                this.render();this.updateLinks();this.options.upload?.(this.parent());
            };
            props.on('change:gsm_folder change:gsm_media_scope',this.changed);
            panels.add(this);this.changed();
            queueMicrotask(()=>this.updateLinks());
        }
        current(){return Number(this.props.get('gsm_folder'))||0;}
        scope(){return Number(this.props.get('gsm_media_scope'))||0;}
        parent(){return this.current()||this.scope()||c.defaultFolder;}
        updateLinks(){this.options.links?.querySelectorAll('a.view-list,a.view-grid').forEach(link=>{const url=new URL(link.href);url.searchParams.set('gsm_folder',this.current());url.searchParams.set('gsm_media_scope',this.scope());link.href=url.href;});}
        select(id){this.closeMenu();this.props.set('gsm_folder',Number(id));this.options.upload?.(this.parent());}
        render(){
            const active=this.current(),scope=this.scope(),selectedRoot=folder(scope),visibleRoots=roots().filter(f=>!scope||f.id===scope);
            const selected=this.el.contains(document.activeElement)?document.activeElement?.dataset?.folder:undefined;
            this.tree.replaceChildren();
            this.all.classList.toggle('is-selected',!active);this.all.setAttribute('aria-pressed',String(!active));
            this.all.textContent=scope?'本资源库全部资源':'全部资源';this.all.prepend(icon('portfolio'));
            const matches = f => label(f).toLocaleLowerCase().includes(this.query) || children(f.id).some(matches);
            const draw=(f,ul,level,seen=new Set())=>{
                if(seen.has(f.id)||(this.query&&!matches(f)))return;
                const li=make('li','gsm-tree-node'), row=make('div','gsm-tree-row');
                const nested=children(f.id),open=!this.collapsed.has(f.id)||!!this.query;
                const toggle=button('',`gsm-tree-toggle ${nested.length?'':'is-empty'}`);toggle.append(icon(open?'arrow-down-alt2':'arrow-right-alt2'));
                toggle.setAttribute('aria-label',`${open?'收起':'展开'} ${f.name}`);toggle.disabled=!nested.length;toggle.setAttribute('aria-expanded',String(open));
                toggle.onclick=()=>{if(open)this.collapsed.add(f.id);else this.collapsed.delete(f.id);this.render();};
                const link=button('','gsm-tree-label');link.dataset.folder=String(f.id);link.setAttribute('role','treeitem');link.setAttribute('aria-level',String(level));link.setAttribute('aria-selected',String(active===f.id));
                link.title=label(f)+(f.editable?'':'（只读）');if(nested.length)link.setAttribute('aria-expanded',String(open));
                link.append(icon(open&&nested.length?'open-folder':'category'),make('span','gsm-tree-name',f.root?f.scope:f.name),make('span','gsm-folder-count',String(count(f.id))));
                row.classList.toggle('is-selected',active===f.id);link.onclick=()=>this.select(f.id);
                const menu=event=>{event.preventDefault();this.openMenu(f,link,event.clientX,event.clientY);};
                row.oncontextmenu=menu;
                link.onkeydown=event=>{
                    if(event.key==='ContextMenu'||(event.shiftKey&&event.key==='F10')){event.preventDefault();const r=link.getBoundingClientRect();this.openMenu(f,link,r.left+24,r.bottom);}
                    if(event.key==='ArrowRight'&&nested.length){event.preventDefault();this.collapsed.delete(f.id);this.render();}
                    if(event.key==='ArrowLeft'&&nested.length){event.preventDefault();this.collapsed.add(f.id);this.render();}
                };
                const more=button('','gsm-tree-more');more.append(icon('ellipsis'));more.setAttribute('aria-label',`操作 ${label(f)}`);more.setAttribute('aria-haspopup','menu');
                more.onclick=()=>{const r=more.getBoundingClientRect();this.openMenu(f,more,r.left,r.bottom);};
                row.append(toggle,link,more);li.append(row);ul.append(li);
                if(nested.length&&open){const sub=make('ul');sub.setAttribute('role','group');li.append(sub);nested.forEach(child=>draw(child,sub,level+1,new Set([...seen,f.id])));}
            };
            visibleRoots.forEach(f=>draw(f,this.tree,1));
            if(!this.tree.children.length)this.tree.append(make('li','gsm-tree-empty','没有匹配的文件夹'));
            this.add.disabled=this.busy||!folder(this.parent())?.editable;
            this.add.title=folder(this.parent())?`在 ${label(folder(this.parent()))} 下创建`:'请选择资源库';
            this.all.setAttribute('aria-label',scope?`${selectedRoot?.scope||'所选资源库'}的全部资源`:'全部可查看资源');
            if(this.options.breadcrumb){
                const nav=this.options.breadcrumb;nav.replaceChildren();const all=button('媒体库','gsm-crumb');all.onclick=()=>this.select(0);nav.append(all);
                const path=ancestors(active||scope);path.forEach(f=>{const crumb=button(f.root?f.scope:f.name,'gsm-crumb');crumb.onclick=()=>this.select(f.id);nav.append(make('span','gsm-crumb-separator','/'),crumb);});
                if(!path.length)nav.append(make('span','gsm-crumb-separator','/'),make('span',null,'全部资源'));
            }
            if(selected&&this.el.contains(document.activeElement)===false){this.tree.querySelector(`[data-folder="${Number(selected)}"]`)?.focus();}
        }
        openMenu(f,source,x,y){
            this.closeMenu();const menu=make('div','gsm-folder-menu');menu.setAttribute('role','menu');menu.setAttribute('aria-label',`${f.name}的操作`);
            const items=[['plus-alt2','新建子文件夹','add_folder',!f.editable],['edit','重命名','edit_folder',!f.editable||f.root],['trash','删除空文件夹','delete_folder',!f.editable||f.root||count(f.id)>0||children(f.id).length>0]];
            for(const [glyph,text,task,disabled] of items){const item=button('','gsm-folder-menu-item');item.setAttribute('role','menuitem');item.append(icon(glyph),make('span',null,text));item.disabled=!!disabled;
                if(disabled)item.title=!f.editable?'当前资源库只读':f.root?'资源库根目录由品牌设置管理':'只能删除没有子文件夹和附件的目录';
                item.onclick=()=>{this.closeMenu();this.mutate(task,f.id);};menu.append(item);}
            if(!f.editable)menu.append(make('p','gsm-menu-note','只读资源库，请联系总管理员或品牌管理员。'));
            document.body.append(menu);const r=menu.getBoundingClientRect();menu.style.left=`${Math.max(8,Math.min(x,window.innerWidth-r.width-8))}px`;menu.style.top=`${Math.max(8,Math.min(y,window.innerHeight-r.height-8))}px`;
            this.menu=menu;const outside=e=>{if(!menu.contains(e.target))this.closeMenu();};
            const key=e=>{if(e.key==='Escape'){this.closeMenu();source.focus();}if(['ArrowUp','ArrowDown'].includes(e.key)){e.preventDefault();const options=[...menu.querySelectorAll('button:not(:disabled)')],i=options.indexOf(document.activeElement);options[(i+(e.key==='ArrowDown'?1:-1)+options.length)%options.length]?.focus();}};
            document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);window.addEventListener('scroll',outside,true);
            this.menuCleanup=()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key);window.removeEventListener('scroll',outside,true);};menu.querySelector('button:not(:disabled)')?.focus();
        }
        closeMenu(){this.menuCleanup?.();this.menuCleanup=null;this.menu?.remove();this.menu=null;}
        async mutate(task,id){
            if(this.busy)return;const target=folder(id);if(!target?.editable)return;
            this.busy=true;this.status.textContent='';this.status.classList.remove('is-error');this.render();
            try{
                const creating=task==='add_folder',renaming=task==='edit_folder';
                const name=await dialog({title:creating?'新建文件夹':renaming?'重命名文件夹':'删除空文件夹',description:creating?`父文件夹：${label(target)}`:renaming?`当前路径：${label(target)}`:`删除“${label(target)}”？只允许删除空文件夹，附件不会被删除。`,value:creating?'':renaming?target.name:undefined,action:creating?'创建文件夹':renaming?'保存名称':'删除空文件夹',danger:!creating&&!renaming});
                if(!name)return;
                const before=new Set(c.folders.map(f=>f.id)),response=await call(task,creating?{parent:id,name}:{id,...(renaming?{name}:{})});
                setFolders(response);
                if(creating){this.collapsed.delete(id);const added=c.folders.filter(f=>f.parent===id&&!before.has(f.id));this.select(added.length===1?added[0].id:id);}
                if(task==='delete_folder')this.select(target.parent);
                this.status.textContent=creating?'文件夹已创建':renaming?'名称已保存':'空文件夹已删除';
            }catch(error){this.status.textContent=error.message;this.status.classList.add('is-error');}
            finally{this.busy=false;this.render();}
        }
        destroy(){this.closeMenu();this.props.off('change:gsm_folder change:gsm_media_scope',this.changed);panels.delete(this);}
    }
    const ScopeFilter=wp.media.view.AttachmentFilters.extend({
        id:'gsm-media-brand-filter',attributes:{'aria-label':'品牌范围'},
        createFilters(){this.filters={all:{text:'全部品牌与公共资源',props:{gsm_media_scope:0,gsm_folder:0},priority:-1}};roots().forEach((f,i)=>{this.filters['r'+f.id]={text:f.scope,props:{gsm_media_scope:f.id,gsm_folder:f.id},priority:i+1};});},
        select(){this.el.value=Number(this.model.get('gsm_media_scope'))?'r'+Number(this.model.get('gsm_media_scope')):'all';}
    });
    const Sidebar=wp.media.View.extend({
        className:'gsm-folder-sidebar',
        initialize(){this.panel=new FolderPanel(this.el,this.options.props,this.options.panelOptions);},
        remove(){this.panel.destroy();return wp.media.View.prototype.remove.call(this);}
    });
    const proto=wp.media.view.AttachmentsBrowser.prototype,createToolbar=proto.createToolbar;
    proto.createToolbar=function(){
        createToolbar.apply(this,arguments);this.el.classList.add('gsm-has-folders');
        const props=this.collection.props;
        if(props.get('gsm_media_scope')==null)props.set('gsm_media_scope',c.scope);
        if(props.get('gsm_folder')==null)props.set('gsm_folder',c.current);
        const upload=id=>{
            if(wp.Uploader?.defaults?.multipart_params)wp.Uploader.defaults.multipart_params.gsm_media_folder=id;
            const u=this.controller?.uploader;[u?.uploader,u?.uploader?.uploader].forEach(v=>{if(typeof v?.param==='function')v.param('gsm_media_folder',id);if(v?.settings?.multipart_params)v.settings.multipart_params.gsm_media_folder=id;});
        };
        const crumb=new wp.media.View({className:'gsm-folder-breadcrumb',tagName:'nav'});crumb.el.setAttribute('aria-label','当前文件夹');
        this.views.add(crumb);
        this.views.add(new Sidebar({controller:this.controller,props,panelOptions:{breadcrumb:crumb.el,upload,links:this.el}}));
        this.toolbar.set('gsm-media-brand',new ScopeFilter({controller:this.controller,model:props,priority:-70}).render());
    };
    if(wp.Uploader?.defaults?.multipart_params)wp.Uploader.defaults.multipart_params.gsm_media_folder=c.current||c.scope||c.defaultFolder;
    // Native list view uses the same tree and permission-aware context menu.
    jQuery(()=>{
        const form=document.querySelector('body.upload-php #posts-filter');if(!form)return;
        const layout=make('div','gsm-media-list-layout'),aside=make('aside','gsm-folder-sidebar');form.before(layout);layout.append(aside,form);
        const props=new Backbone.Model({gsm_folder:c.current,gsm_media_scope:c.scope});
        new FolderPanel(aside,props,{links:form});
        props.on('change',()=>{const url=new URL(location.href);url.searchParams.set('gsm_folder',Number(props.get('gsm_folder'))||0);url.searchParams.set('gsm_media_scope',Number(props.get('gsm_media_scope'))||0);url.searchParams.delete('paged');location.assign(url.href);});
        document.querySelector('#gsm-media-scope')?.addEventListener('change',()=>{form.querySelector('[name="gsm_folder"]').value='0';});
    });
})();
