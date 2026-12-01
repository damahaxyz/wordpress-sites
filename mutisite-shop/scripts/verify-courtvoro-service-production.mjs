// Public read-only acceptance. No add-to-cart, checkout submission, accounts or test mail.
import {createRequire} from 'node:module';
import fs from 'node:fs/promises';
import path from 'node:path';
import {homedir} from 'node:os';
const require=createRequire(import.meta.url);
const {chromium}=require(path.join(homedir(),'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright'));
const base='https://www.courtvoro.com';
const out=path.resolve('qa/custom-0.2.34/production');await fs.mkdir(out,{recursive:true});
const checks=[];const ok=(v,label)=>{if(!v)throw new Error(label);checks.push(label);};
const browser=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
try{
 for(const width of [390,1440]){
  const context=await browser.newContext({viewport:{width,height:1050},reducedMotion:'reduce'});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const r=await page.goto(base+'/custom-jerseys/');await page.waitForLoadState('networkidle');
  ok(r.status()===200,`${width}: custom service HTTP 200`);
  ok(await page.locator('h1').count()===1,`${width}: custom single primary heading`);
  ok(await page.locator('.cv-custom-select').count()===8,`${width}: eight custom product cards`);
  ok(await page.locator('.cv-custom-faq details').count()===9,`${width}: nine custom service questions`);
  for(const img of await page.locator('.cv-custom img').all()){await img.scrollIntoViewIfNeeded();await img.evaluate(i=>i.decode());}
  ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${width}: custom page has no horizontal overflow`);
  const cols=width===1440?4:2;const y=await page.locator('.cv-custom-select').evaluateAll(ns=>ns.map(n=>n.getBoundingClientRect().top));ok(y.every((t,i)=>i%cols===0||Math.abs(t-y[i-i%cols])<2),`${width}: product card actions aligned`);
  for(const menu of ['#hv-menu-desktop','#hv-menu-mobile','.hv-footer']){const a=page.locator(menu+' a').filter({hasText:/^Custom Jerseys$/});ok(await a.getAttribute('href')===base+'/custom-jerseys/',`${width}: ${menu} enters service page`);}
  const category=base+'/product-category/nba-hub-related/custom-jerseys/';ok(await page.locator('.cv-custom-more a').getAttribute('href')===category,`${width}: more retains full category URL`);
  await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(out,`custom-${width}.png`),fullPage:true});await page.screenshot({path:path.join(out,`custom-${width}-top.png`)});
  await page.locator('.cv-custom-jump a[href="#cv-custom-details"]').click();ok(page.url().endsWith('#cv-custom-details'),`${width}: custom details anchor works`);
  await page.locator('.cv-custom-select').first().click();await page.waitForLoadState('networkidle');
  ok(await page.locator('.cv-custom-field-guide').isVisible(),`${width}: native product has custom entry guidance`);
  ok(await page.locator('#msp-personalization-text').getAttribute('maxlength')==='60',`${width}: native required input preserved`);
  ok(await page.locator('.cv-custom-field-guide a').getAttribute('href')===base+'/custom-jerseys/#cv-custom-details',`${width}: product links back to service instructions`);
  ok(await page.locator('form.variations_form').count()===1,`${width}: native variable product form preserved`);
  const cr=await page.goto(category);ok(cr.status()===200&&page.url()===category,`${width}: full category route remains accessible without redirect`);
  await page.goto(base+'/aboutus/');ok(await page.locator('main a[href="'+base+'/custom-jerseys/"]').count()>0,`${width}: About Us custom CTA updated`);
  const fr=await page.goto(base+'/faq/');await page.waitForLoadState('networkidle');
  ok(fr.status()===200&&await page.locator('.cv-faq').count()===1,`${width}: independent styled FAQ page HTTP 200`);
  ok(await page.locator('.cv-faq-item').count()===40&&await page.locator('[data-faq-group]').count()===8,`${width}: forty questions across eight groups`);
  ok(await page.locator('[data-faq-tools]').isVisible(),`${width}: FAQ search enhancement ready`);
  ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${width}: FAQ has no horizontal overflow`);
  await page.screenshot({path:path.join(out,`faq-${width}.png`),fullPage:true});await page.screenshot({path:path.join(out,`faq-${width}-top.png`)});
  const input=page.locator('[data-faq-query]');await input.fill('007');ok(await page.locator('.cv-faq-item:visible').count()>0,`${width}: search includes personalization answers`);
  await input.fill('zzzz-no-answer');ok(await page.locator('[data-faq-empty]').isVisible(),`${width}: search empty state works`);
  await input.press('Escape');ok(await page.locator('.cv-faq-item:visible').count()===40,`${width}: Escape restores questions`);
  await page.locator('[data-faq-expand]').click();ok(await page.locator('.cv-faq-item[open]').count()===40,`${width}: expand all works`);
  await page.locator('[data-faq-collapse]').click();ok(await page.locator('.cv-faq-item[open]').count()===0,`${width}: collapse all works`);
  const summary=page.locator('#faq-choose-size summary');await summary.focus();await page.keyboard.press('Enter');ok(await summary.evaluate(s=>s.parentElement.open),`${width}: keyboard opens answer`);
  ok(errors.length===0,`${width}: no uncaught JavaScript errors`);await context.close();
 }
 const context=await browser.newContext({viewport:{width:390,height:950},javaScriptEnabled:false});const page=await context.newPage();await page.goto(base+'/faq/');
 ok(await page.locator('.cv-faq-item').count()===40,'No JavaScript: FAQ answers server-rendered');
 await page.locator('#faq-choose-size summary').click();ok(await page.locator('#faq-choose-size').evaluate(d=>d.open),'No JavaScript: native FAQ accordion works');
 await page.goto(base+'/custom-jerseys/');ok(await page.locator('.cv-custom-select').count()===8,'No JavaScript: all custom product links available');await context.close();
 await fs.writeFile(path.join(out,'browser-verification.json'),JSON.stringify({passed:true,count:checks.length,checks},null,2));console.log(`${checks.length} public browser checks passed.`);
}finally{await browser.close();}
