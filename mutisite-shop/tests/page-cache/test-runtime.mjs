import test from 'node:test';
import assert from 'node:assert/strict';
import pcp from '../../plugin/page-cache-plugin/nginx/page-cache.mjs';
import fs from 'node:fs';
import {execFileSync} from 'node:child_process';
const cookieRules = JSON.parse(execFileSync('php', [new URL('./test-cookie-policy.php', import.meta.url).pathname, 'rules'], {env:{...process.env,XDEBUG_MODE:'off'}}));
const cookieCases = JSON.parse(fs.readFileSync(new URL('./cookie-vectors.json', import.meta.url)));
for (const row of cookieCases) {
    test('Cookie policy: ' + row.name, () => {
        assert.equal(pcp.publicCookies(row.header, cookieRules), row.public);
    });
}
test('Missing Cookie is public; unexpected header types fail closed', () => {
    assert.equal(pcp.publicCookies(undefined, cookieRules), true);
    for (const value of [null, [], {}, 1]) assert.equal(pcp.publicCookies(value, cookieRules), false);
});
const route = (id=1,path='/')=>({site_id:id,host:'shop.example.com',path});
const state = ()=>({...route(),version:2,generation:'a'.repeat(32),enabled:true,private_paths:['/account/'],cookie_rules:cookieRules});
test('subdirectory is resolved before root',()=>assert.equal(pcp.chooseRoute([route(),route(2,'/brand-b/')],'shop.example.com','/brand-b/item/').site_id,2));
test('unknown domain cannot read root cache',()=>assert.equal(pcp.chooseRoute([route()],'other.example.com','/'),null));
test('unsafe paths cannot become filesystem paths or code',()=>{for(const p of ['/../x','/";return 200;','/bad%xx'])assert.equal(pcp.validPath(p),false);});
test('invalid host and generation fail closed',()=>{let s=state();s.host='x.com; include /evil;';assert.equal(pcp.validateState(s,route()),false);s=state();s.generation='not-a-version';assert.equal(pcp.validateState(s,route()),false);});
test('state must match resolved site and route',()=>{assert.equal(pcp.validateState(state(),route(2)),false);assert.equal(pcp.validateState(state(),route(1,'/child/')),false);assert.equal(pcp.validateState(state(),route()),true);});
test('private paths cannot escape site prefix',()=>{const r=route(2,'/brand-b/');const s={...state(),...r};assert.equal(pcp.validateState(s,r),false);s.private_paths=['/brand-b/account/'];assert.equal(pcp.validateState(s,r),true);});

test('duplicate active routes are rejected',()=>assert.throws(()=>pcp.chooseRoute([route(),route(2)],'shop.example.com','/')));
test('Legacy states and missing/invalid cookie policy fail closed',()=>{
    for (const value of [{...state(),version:1},{...state(),cookie_rules:null},{...state(),cookie_rules:{exact:[],prefix:['']}}]) assert.equal(pcp.validateState(value,route()),false);
});
test('Unknown cookies are allowed until a site-specific name or prefix is added',()=>{
    const rules={exact:[...cookieRules.exact,'member_tier'],prefix:[...cookieRules.prefix,'private_session_']};
    assert.equal(pcp.publicCookies('member_tier=gold',cookieRules),true);
    for(const header of ['member_tier=gold','private_session_1=secret','private.session_1=secret'])assert.equal(pcp.publicCookies(header,rules),false);
    assert.equal(pcp.publicCookies('_ga=one; _ga_OTHER=two',rules),true);
});
