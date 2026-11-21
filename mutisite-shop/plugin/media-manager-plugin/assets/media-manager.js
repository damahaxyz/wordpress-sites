/* Multisite-native folders. Media IDs and image URLs are never moved physically. */
(() => {
    'use strict';
    const c = window.mmpMediaManager;
    if (!c || !window.wp?.media?.view) return;
    const make = (tag, cls, text) => { const el = document.createElement(tag); if (cls) el.className = cls; if (text !== undefined) el.textContent = text; return el; };
    const button = (text, cls = 'button') => { const el = make('button', cls, text); el.type = 'button'; return el; };
    const icon = name => { const el = make('span', `dashicons dashicons-${name}`); el.setAttribute('aria-hidden', 'true'); return el; };
    const panels = new Set();
    const folder = id => c.folders.find(f => Number(f.id) === Number(id));
    const children = id => c.folders.filter(f => Number(f.parent) === Number(id)).sort((a,b) => a.name.localeCompare(b.name));
    const ancestors = id => { const out = [], seen = new Set(); let f = folder(id); while (f && !seen.has(f.id)) { seen.add(f.id); out.unshift(f); f = folder(f.parent); } return out; };
    const path = id => ancestors(id).map(f => f.name).join(' / ');
    const total = (id, seen = new Set()) => seen.has(id) ? 0 : (Number(folder(id)?.count) || 0) + children(id).reduce((n,f) => n + total(f.id, new Set([...seen,id])), 0);
    async function api(route, method = 'GET', data) {
        const options = {method, credentials:'same-origin', headers:{'X-WP-Nonce':c.nonce}};
        if (data !== undefined) { options.headers['Content-Type'] = 'application/json'; options.body = JSON.stringify(data); }
        const response = await fetch(c.api + route, options);
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || '操作失败，请刷新后重试。');
        return result;
    }
    async function reload() { Object.assign(c, await api('folders')); panels.forEach(p => p.render()); }
    function dialog({title, value, description, action, chooseParent}) {
        return new Promise(resolve => {
            const el = make('dialog','mmp-folder-dialog'); const form = make('form'); form.method = 'dialog';
            const titleId = 'mmp-title-' + Math.random().toString(36).slice(2); const heading = make('h2',null,title); heading.id=titleId; el.setAttribute('aria-labelledby',titleId);
            form.append(heading,make('p','mmp-dialog-description',description));
            let input, select;
            if (value !== undefined) { const label=make('label',null,'文件夹名称'); input=make('input'); input.value=value; input.required=true; input.maxLength=100; label.append(input); form.append(label); }
            if (chooseParent !== undefined) { const label=make('label',null,'父文件夹'); select=make('select'); select.setAttribute('aria-label','父文件夹'); select.append(new Option('根目录', '0')); c.folders.forEach(f => select.append(new Option(path(f.id), String(f.id)))); select.value=String(chooseParent); label.append(select); form.append(label); }
            const actions=make('div','mmp-dialog-actions'); const submit=button(action,'button button-primary'); submit.type='submit'; submit.value='save'; const cancel=button('取消'); cancel.type='submit'; cancel.value='cancel'; cancel.formNoValidate=true; actions.append(submit,cancel); form.append(actions); el.append(form); document.body.append(el);
            el.addEventListener('close',()=>{ const out=el.returnValue==='save' ? {name:input?.value.trim(),parent:select?Number(select.value):undefined} : null; el.remove(); resolve(out); },{once:true});
            el.showModal(); (input || cancel).focus(); input?.select();
        });
    }
    class Panel {
        constructor(el, props, options = {}) {
            this.el=el; this.props=props; this.options=options; this.tools=options.tools||el; this.query=''; this.collapsed=new Set(); this.busy=false;
            el.setAttribute('aria-label','文件夹导航');
            const head=make('div','mmp-tree-header'); head.append(make('h2',null,'文件夹'));
            this.add=button('新建文件夹','button mmp-tree-create'); this.add.prepend(icon('plus-alt2')); this.add.onclick=()=>this.mutate('create',Math.max(0,this.current())); head.append(this.add);
            this.search=make('input','mmp-folder-search'); this.search.type='search'; this.search.placeholder='搜索文件夹…'; this.search.setAttribute('aria-label','搜索文件夹'); this.search.oninput=()=>{this.query=this.search.value.toLowerCase().trim();this.render();};
            this.all=button('全部资源','mmp-tree-all'); this.all.onclick=()=>this.select(0);
            this.unfiled=button('未分类','mmp-tree-all'); this.unfiled.onclick=()=>this.select(-1);
            this.tree=make('ul','mmp-folder-tree'); this.tree.setAttribute('role','tree');
            this.status=make('p','mmp-folder-status'); this.status.setAttribute('role','status');
            el.append(head,make('p','mmp-site-name',c.site_name),this.search,this.all,this.unfiled,this.tree,make('p','mmp-tree-help','右键文件夹可新建、重命名、调整层级或删除空目录。选中图片后可批量移动，也可拖到文件夹。'),this.status);
            if (c.can_products) this.productControls();
            this.changed=()=>{ancestors(this.current()).forEach(f=>this.collapsed.delete(f.id));this.render();this.options.upload?.(Math.max(0,this.current()));this.options.links?.querySelectorAll('a.view-list,a.view-grid').forEach(a=>{const u=new URL(a.href);u.searchParams.set('mmp_folder',this.current());u.searchParams.set('mmp_product',Number(this.props.get('mmp_product'))||0);a.href=u.href;});};
            props.on('change:mmp_folder change:mmp_product',this.changed); panels.add(this); this.changed();
        }
        current() { return Number(this.props.get('mmp_folder')) || 0; }
        select(id) { this.closeMenu(); this.props.set('mmp_folder',Number(id)); }
        productControls() {
            const block=make('div','mmp-product-filter'); const label=make('label',null,'按商品查看图片'); this.productSearch=make('input'); this.productSearch.type='search'; this.productSearch.placeholder='搜索商品标题…'; this.productSearch.setAttribute('aria-label','搜索商品');
            this.productSelect=make('select'); this.productSelect.setAttribute('aria-label','选择商品'); this.productSelect.append(new Option('全部商品图片 / 不限定商品','0'));
            let timer, revision=0;
            const load=async()=>{const ticket=++revision;try{const rows=await api('products?search='+encodeURIComponent(this.productSearch.value));if(ticket!==revision)return;const current=Number(this.props.get('mmp_product'))||0;const old=this.productSelect.selectedOptions[0];this.productSelect.replaceChildren(new Option('不限定商品','0'));rows.forEach(p=>this.productSelect.append(new Option(p.name+' (#'+p.id+')',String(p.id))));if(current&&!rows.some(p=>p.id===current))this.productSelect.append(new Option(old?.textContent||'已选择的商品 #'+current,String(current)));this.productSelect.value=String(current);}catch(e){this.message(e.message,true);}};
            this.productSearch.oninput=()=>{clearTimeout(timer);timer=setTimeout(load,250);};
            this.productSelect.onchange=()=>{this.props.set('mmp_product',Number(this.productSelect.value));};
            label.append(this.productSearch,this.productSelect); block.append(label,make('p',null,'显示所选商品的主图、相册和变体图片，包含共用图片。')); this.tools.append(block); load();
        }
        message(text,error=false) { this.status.textContent=text; this.status.classList.toggle('is-error',error); }
        render() {
            const current=this.current(); this.add.disabled=!c.can_manage||this.busy;
            this.all.replaceChildren(icon('portfolio'),make('span',null,'全部资源'),make('span','mmp-folder-count',String(c.total)));
            this.unfiled.replaceChildren(icon('category'),make('span',null,'未分类'),make('span','mmp-folder-count',String(c.unfiled)));
            [this.all,this.unfiled].forEach((b,i)=>{b.classList.toggle('is-selected',current===(i?-1:0));b.setAttribute('aria-pressed',String(current===(i?-1:0)));if(i)this.dropTarget(b,-1);});
            this.tree.replaceChildren();
            const matches=(f,seen=new Set())=>!seen.has(f.id)&&(path(f.id).toLowerCase().includes(this.query)||children(f.id).some(child=>matches(child,new Set([...seen,f.id]))));
            const draw=(f,ul,level,seen=new Set())=>{
                if(seen.has(f.id)||(this.query&&!matches(f)))return;
                const li=make('li','mmp-tree-node'),row=make('div','mmp-tree-row'); const nested=children(f.id),open=!this.collapsed.has(f.id)||!!this.query;
                const toggle=button('',`mmp-tree-toggle ${nested.length?'':'is-empty'}`);toggle.append(icon(open?'arrow-down-alt2':'arrow-right-alt2'));toggle.setAttribute('aria-label',(open?'收起 ':'展开 ')+f.name);toggle.setAttribute('aria-expanded',String(open));toggle.disabled=!nested.length;toggle.onclick=()=>{if(open)this.collapsed.add(f.id);else this.collapsed.delete(f.id);this.render();};
                const link=button('','mmp-tree-label');link.dataset.folder=String(f.id);link.setAttribute('role','treeitem');link.setAttribute('aria-level',String(level));link.setAttribute('aria-selected',String(current===f.id));link.title=path(f.id);link.append(icon(nested.length&&open?'open-folder':'category'),make('span','mmp-tree-name',f.name),make('span','mmp-folder-count',String(total(f.id))));link.onclick=()=>this.select(f.id);
                const show=e=>{e.preventDefault();this.openMenu(f,link,e.clientX,e.clientY);};row.oncontextmenu=show;link.onkeydown=e=>{if(e.key==='ContextMenu'||(e.shiftKey&&e.key==='F10')){const r=link.getBoundingClientRect();show({preventDefault:()=>e.preventDefault(),clientX:r.left+20,clientY:r.bottom});}};
                const more=button('','mmp-tree-more');more.append(icon('ellipsis'));more.setAttribute('aria-label',f.name+' 操作');more.onclick=()=>{const r=more.getBoundingClientRect();this.openMenu(f,more,r.left,r.bottom);};
                row.classList.toggle('is-selected',current===f.id);row.append(toggle,link,more);this.dropTarget(row,f.id);li.append(row);ul.append(li);
                if(nested.length&&open){const sub=make('ul');sub.setAttribute('role','group');li.append(sub);nested.forEach(child=>draw(child,sub,level+1,new Set([...seen,f.id])));}
            };
            children(0).forEach(f=>draw(f,this.tree,1));
            if(!this.tree.children.length)this.tree.append(make('li','mmp-tree-empty',this.query?'没有匹配的文件夹':'还没有文件夹'));
            if(this.options.breadcrumb){const nav=this.options.breadcrumb;nav.replaceChildren();const root=button('媒体库','mmp-crumb');root.onclick=()=>this.select(0);nav.append(root);if(current===-1)nav.append(make('span','mmp-crumb-separator','/'),make('span',null,'未分类'));else ancestors(current).forEach(f=>{const b=button(f.name,'mmp-crumb');b.onclick=()=>this.select(f.id);nav.append(make('span','mmp-crumb-separator','/'),b);});if(Number(this.props.get('mmp_product')))nav.append(make('span','mmp-crumb-separator','/'),make('span',null,'已按商品筛选'));}
            this.options.refreshMove?.();
        }
        dropTarget(el,id) {
            if(id===-1)id=0;
            el.ondragover=e=>{if(e.dataTransfer.types.includes('application/x-mmp-attachments')){e.preventDefault();el.classList.add('mmp-drop-target');e.dataTransfer.dropEffect='move';}};
            el.ondragleave=()=>el.classList.remove('mmp-drop-target');
            el.ondrop=e=>{el.classList.remove('mmp-drop-target');try{const ids=JSON.parse(e.dataTransfer.getData('application/x-mmp-attachments'));if(Array.isArray(ids)&&ids.length){e.preventDefault();this.move(ids,id);}}catch(_){/* Ignore unrelated drags. */}};
        }
        openMenu(f,source,x,y) {
            this.closeMenu();const menu=make('div','mmp-folder-menu');menu.setAttribute('role','menu');
            [['新建子文件夹','create'],['重命名 / 调整层级','edit'],['删除空文件夹','delete']].forEach(([text,task])=>{const b=button(text,'mmp-folder-menu-item');b.disabled=!c.can_manage||(task==='delete'&&(total(f.id)>0||children(f.id).length>0));b.onclick=()=>{this.closeMenu();this.mutate(task,f.id);};menu.append(b);});
            document.body.append(menu);menu.style.left=Math.max(8,Math.min(x,innerWidth-menu.offsetWidth-8))+'px';menu.style.top=Math.max(8,Math.min(y,innerHeight-menu.offsetHeight-8))+'px';this.menu=menu;
            this.outside=e=>{if(!menu.contains(e.target)){this.closeMenu();source.focus();}};this.escape=e=>{if(e.key==='Escape'){this.closeMenu();source.focus();}};setTimeout(()=>{document.addEventListener('pointerdown',this.outside);document.addEventListener('keydown',this.escape);},0);menu.querySelector('button:not(:disabled)')?.focus();
        }
        closeMenu(){this.menu?.remove();this.menu=null;if(this.outside)document.removeEventListener('pointerdown',this.outside);if(this.escape)document.removeEventListener('keydown',this.escape);}
        async mutate(task,id) {
            if(this.busy||!c.can_manage)return;const f=folder(id);this.busy=true;
            try{const creating=task==='create';const result=await dialog({title:creating?'新建文件夹':task==='edit'?'编辑文件夹':'删除空文件夹',description:creating?'父目录：'+(path(id)||'根目录'):task==='edit'?'修改名称或选择新的父文件夹。':'只删除空目录，不删除图片文件。',value:task==='delete'?undefined:creating?'':f.name,chooseParent:task==='edit'?f.parent:undefined,action:creating?'创建':task==='edit'?'保存':'删除'});if(!result)return;
                if(creating){const added=await api('folders','POST',{name:result.name,parent:id});await reload();this.select(added.id);}
                else if(task==='edit'){await api('folders/'+id,'PATCH',{name:result.name,parent:result.parent});await reload();}
                else{await api('folders/'+id,'DELETE');if(this.current()===id)this.select(f.parent);await reload();}
                this.message('文件夹已更新。');
            }catch(e){this.message(e.message,true);}finally{this.busy=false;this.render();}
        }
        async move(ids,id) {
            if(this.busy)return;this.busy=true;this.message('正在移动…');
            try{const r=await api('media/move','POST',{attachment_ids:[...new Set(ids.map(Number))],folder_id:Number(id)});await reload();this.options.refresh?.();this.message(`已将 ${r.moved} 张图片归入 ${path(id)||'未分类'}。`);}catch(e){this.message(e.message,true);}finally{this.busy=false;this.render();}
        }
        destroy(){this.options.dispose?.();this.closeMenu();this.props.off('change:mmp_folder change:mmp_product',this.changed);panels.delete(this);}
    }
    function moveControls(panel, selected) {
        const el=make('div','mmp-move-controls');const select=make('select');select.setAttribute('aria-label','移动到文件夹');const move=button('移动所选图片');
        const render=()=>{const value=select.value;select.replaceChildren(new Option('未分类','0'));c.folders.forEach(f=>select.append(new Option(path(f.id),String(f.id))));if([...select.options].some(o=>o.value===value))select.value=value;move.disabled=!selected().length;};
        move.onclick=()=>panel.move(selected(),Number(select.value));el.append(select,move);panel.options.refreshMove=render;render();return {el,render};
    }
    const Sidebar=wp.media.View.extend({className:'mmp-folder-sidebar',initialize(){this.panel=new Panel(this.el,this.options.props,this.options.panelOptions);},remove(){this.panel.destroy();return wp.media.View.prototype.remove.call(this);}});
    const proto=wp.media.view.AttachmentsBrowser.prototype,createToolbar=proto.createToolbar,createSidebar=proto.createSidebar;
    proto.createSidebar=function(){createSidebar.apply(this,arguments);if(this.mmpTools&&this.options.sidebar!=='errors')this.sidebar.set('mmp-tools',this.mmpTools);};
    proto.createToolbar=function(){
        createToolbar.apply(this,arguments);if(this.el.classList.contains('mmp-has-folders'))return;this.el.classList.add('mmp-has-folders');const browser=this,props=this.collection.props;
        if(props.get('mmp_folder')==null)props.set('mmp_folder',Number(c.current)||0);if(props.get('mmp_product')==null)props.set('mmp_product',Number(c.product)||0);
        const selected=()=>browser.controller.state()?.get('selection')?.pluck('id')||[];
        const upload=id=>{const params={mmp_folder:id,mmp_nonce:c.upload_nonce};if(wp.Uploader?.defaults?.multipart_params)Object.assign(wp.Uploader.defaults.multipart_params,params);const u=browser.controller?.uploader;[u?.uploader,u?.uploader?.uploader,window.uploader].forEach(v=>{for(const [k,value] of Object.entries(params)){if(typeof v?.param==='function')v.param(k,value);if(v?.settings?.multipart_params)v.settings.multipart_params[k]=value;}});};
        const refresh=()=>{const q=browser.collection.mirroring||browser.collection;q._hasMore=true;q.reset();browser.collection.more();};
        const crumb=new wp.media.View({className:'mmp-folder-breadcrumb',tagName:'nav'});crumb.el.setAttribute('aria-label','当前文件夹');this.views.add(crumb);
        const tools=this.mmpTools=new wp.media.View({className:'mmp-media-tools',tagName:'aside',priority:-100});tools.el.setAttribute('aria-label','商品筛选和图片移动');
        const nativeSidebar=this.options.sidebar&&this.options.sidebar!=='errors';this.el.classList.add(nativeSidebar?'mmp-native-tools':'mmp-standalone-tools');if(!nativeSidebar)this.views.add(tools);
        const sidebar=new Sidebar({controller:this.controller,props,panelOptions:{tools:tools.el,breadcrumb:crumb.el,upload,refresh,links:this.el}});this.views.add(sidebar);
        const controls=moveControls(sidebar.panel,selected);tools.el.append(controls.el,sidebar.panel.status);
        const selection=this.controller.state()?.get('selection');selection?.on('add remove reset',controls.render);
        const observer=new MutationObserver(()=>this.el.querySelectorAll('li.attachment[data-id]').forEach(n=>n.draggable=true));observer.observe(this.el,{childList:true,subtree:true});sidebar.panel.options.dispose=()=>{observer.disconnect();selection?.off('add remove reset',controls.render);};
        this.el.addEventListener('dragstart',e=>{const node=e.target.closest('li.attachment[data-id]');if(!node)return;const id=Number(node.dataset.id),ids=selected();e.dataTransfer.setData('application/x-mmp-attachments',JSON.stringify(ids.includes(id)?ids:[id]));e.dataTransfer.effectAllowed='move';});
        upload(Math.max(0,Number(props.get('mmp_folder'))||0));
    };
    let uploadedTimer;
    wp.Uploader?.queue?.on('reset',()=>{clearTimeout(uploadedTimer);uploadedTimer=setTimeout(async()=>{try{await reload();panels.forEach(p=>p.options.refresh?.());}catch(e){panels.forEach(p=>p.message(e.message,true));}},200);});
    jQuery(()=>{
        const form=document.querySelector('body.upload-php #posts-filter');if(!form)return;
        const layout=make('div','mmp-media-list-layout'),aside=make('aside','mmp-folder-sidebar'),tools=make('aside','mmp-media-tools');tools.setAttribute('aria-label','商品筛选和图片移动');form.before(layout);layout.append(aside,form,tools);
        const props=new Backbone.Model({mmp_folder:Number(c.current)||0,mmp_product:Number(c.product)||0});const panel=new Panel(aside,props,{tools,links:form,refresh:()=>location.reload()});
        const selected=()=>[...form.querySelectorAll('input[name="media[]"]:checked')].map(n=>Number(n.value));const controls=moveControls(panel,selected);tools.append(controls.el,panel.status);form.addEventListener('change',controls.render);
        props.on('change',()=>{const u=new URL(location.href);u.searchParams.set('mmp_folder',props.get('mmp_folder'));u.searchParams.set('mmp_product',props.get('mmp_product'));u.searchParams.delete('paged');location.assign(u.href);});
    });
})();
