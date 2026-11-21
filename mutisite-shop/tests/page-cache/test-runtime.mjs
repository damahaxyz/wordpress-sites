import test from 'node:test';
import assert from 'node:assert/strict';
import pcp from '../../plugin/page-cache-plugin/nginx/page-cache.mjs';
const route = (id=1,path='/')=>({site_id:id,host:'shop.example.com',path});
const state = ()=>({...route(),version:1,generation:'a'.repeat(32),enabled:true,private_paths:['/account/']});
test('subdirectory is resolved before root',()=>assert.equal(pcp.chooseRoute([route(),route(2,'/brand-b/')],'shop.example.com','/brand-b/item/').site_id,2));
test('unknown domain cannot read root cache',()=>assert.equal(pcp.chooseRoute([route()],'other.example.com','/'),null));
test('unsafe paths cannot become filesystem paths or code',()=>{for(const p of ['/../x','/";return 200;','/bad%xx'])assert.equal(pcp.validPath(p),false);});
test('invalid host and generation fail closed',()=>{let s=state();s.host='x.com; include /evil;';assert.equal(pcp.validateState(s,route()),false);s=state();s.generation='not-a-version';assert.equal(pcp.validateState(s,route()),false);});
test('state must match resolved site and route',()=>{assert.equal(pcp.validateState(state(),route(2)),false);assert.equal(pcp.validateState(state(),route(1,'/child/')),false);assert.equal(pcp.validateState(state(),route()),true);});
test('private paths cannot escape site prefix',()=>{const r=route(2,'/brand-b/');const s={...state(),...r};assert.equal(pcp.validateState(s,r),false);s.private_paths=['/brand-b/account/'];assert.equal(pcp.validateState(s,r),true);});

test('duplicate active routes are rejected',()=>assert.throws(()=>pcp.chooseRoute([route(),route(2)],'shop.example.com','/')));
