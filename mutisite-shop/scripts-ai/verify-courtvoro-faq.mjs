import {createRequire} from 'node:module';
import path from 'node:path';
import {homedir} from 'node:os';
import {fileURLToPath} from 'node:url';
import fs from 'node:fs/promises';
const require=createRequire(import.meta.url);
let chromium;try{({chromium}=require('playwright'));}catch{({chromium}=require(path.join(homedir(),'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright')));}
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
const out=path.join(root,'qa/faq-0.2.33');
const browser=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
const checks=[];const ok=(value,label)=>{if(!value)throw new Error(label);checks.push(label);};
try{
 for(const width of [320,390,768,1120,1440]){
  const context=await browser.newContext({viewport:{width,height:1100},reducedMotion:'reduce'});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const response=await page.goto('http://www.brandx.local/faq/');await page.waitForLoadState('networkidle');
  ok(response.status()===200,`${width}: HTTP 200`);
  ok(await page.locator('h1').count()===1,`${width}: one page heading`);
  ok(await page.locator('.cv-faq-item').count()===40,`${width}: all answers server-rendered`);
  ok(await page.locator('[data-faq-tools]').isVisible(),`${width}: enhanced search shown`);
  ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${width}: no horizontal page overflow`);
  const external=await page.locator('.cv-faq a[href^="http"]').evaluateAll(links=>links.filter(a=>new URL(a.href).hostname!=='www.brandx.local').map(a=>a.href));
  ok(external.length===0,`${width}: page links remain on current store`);
  await page.screenshot({path:path.join(out,`faq-${width}.png`),fullPage:true});
  if([390,1440].includes(width))await page.screenshot({path:path.join(out,`faq-${width}-top.png`)});
  const input=page.locator('[data-faq-query]');
  await input.fill('007');
  ok(await page.locator('.cv-faq-item:visible').count()>0,`${width}: finds personalization in answer text`);
  ok(await page.locator('.cv-faq-item:visible:not([open])').count()===0,`${width}: matching answers open`);
  await input.fill('30-day');
  ok(await page.locator('.cv-faq-item:visible').count()>0,`${width}: hyphenated policy search matches`);
  await input.fill('zzzz-no-answer-999');
  ok(await page.locator('[data-faq-empty]').isVisible(),`${width}: useful empty state`);
  await page.locator('[data-faq-empty] [data-faq-clear]').click();
  ok(await page.locator('.cv-faq-item:visible').count()===40,`${width}: clear restores all answers`);
  await input.fill('<script>alert(1)</script>');
  ok(await page.locator('[data-faq-status]').innerText()==='0 answers for “<script>alert(1)</script>”',`${width}: search query rendered as text`);
  await input.press('Escape');
  ok(await input.inputValue()==='',`${width}: Escape clears query`);
  await page.locator('[data-faq-expand]').click();ok(await page.locator('.cv-faq-item[open]').count()===40,`${width}: expand all`);
  await page.locator('[data-faq-collapse]').click();ok(await page.locator('.cv-faq-item[open]').count()===0,`${width}: collapse all`);
  const summary=page.locator('#faq-choose-size summary');await summary.focus();await page.keyboard.press('Enter');
  ok(await page.locator('#faq-choose-size').evaluate(e=>e.open),`${width}: keyboard toggles native answer`);
  await input.fill('refund');await page.locator('[data-faq-topic="sizing"]').click();
  ok(await input.inputValue()===''&&await page.locator('#faq-sizing').isVisible(),`${width}: topic navigation resets search`);
  await page.goto('http://www.brandx.local/faq/#faq-quality-guarantee');await page.waitForLoadState('networkidle');
  ok(await page.locator('#faq-quality-guarantee').evaluate(e=>e.open),`${width}: direct answer URL opens answer`);
  ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${width}: open long answer has no overflow`);
  if(width===390){await page.screenshot({path:path.join(out,'faq-mobile-answer.png')});}
  ok(errors.length===0,`${width}: no script errors`);
  await context.close();
 }
 const context=await browser.newContext({viewport:{width:390,height:1000},javaScriptEnabled:false});const page=await context.newPage();await page.goto('http://www.brandx.local/faq/');
 ok(await page.locator('.cv-faq-item').count()===40,'No JS: every answer in HTML');
 ok(!(await page.locator('[data-faq-tools]').isVisible()),'No JS: unavailable search controls hidden');
 await page.locator('#faq-choose-size summary').click();ok(await page.locator('#faq-choose-size').evaluate(e=>e.open),'No JS: accordion works natively');
 ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No JS: mobile layout fits');await context.close();
 const smoke=await browser.newContext({viewport:{width:1120,height:900}});const sp=await smoke.newPage();
 for(const url of ['http://www.brandx.local/','http://www.brandx.local/shop/','http://www.brandx.local/cart/','http://www.brandx.local/checkout/','http://www.brandx.local/my-account/','http://www.brandx.local/returns-refunds/','http://www.brandy.local/']){
  const r=await sp.goto(url);ok(r.status()<400,`Smoke ${url}`);if(!url.endsWith('/faq/'))ok(await sp.locator('link[href*="/assets/faq.css"]').count()===0,`FAQ assets scoped away from ${url}`);
 }
 await smoke.close();
 await fs.writeFile(path.join(out,'browser-verification.json'),JSON.stringify({passed:true,count:checks.length,checks},null,2));console.log(`${checks.length} browser and smoke checks passed.`);
}finally{await browser.close();}
