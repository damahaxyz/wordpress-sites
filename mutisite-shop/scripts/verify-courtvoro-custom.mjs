import {createRequire} from 'node:module';
import path from 'node:path';
import {homedir} from 'node:os';
import {fileURLToPath} from 'node:url';
import fs from 'node:fs/promises';
const require=createRequire(import.meta.url);
let chromium;try{({chromium}=require('playwright'));}catch{({chromium}=require(path.join(homedir(),'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright')));}
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
const out=path.join(root,'qa/custom-0.2.34');
const base='http://www.brandx.local';
const category=base+'/product-category/nba-hub-related/custom-jerseys/';
const checks=[];const ok=(pass,label)=>{if(!pass)throw new Error(label);checks.push(label);};
const browser=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
try{
 for(const width of [320,390,768,1120,1440]){
  const context=await browser.newContext({viewport:{width,height:1050},reducedMotion:'reduce'});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const response=await page.goto(base+'/custom-jerseys/');await page.waitForLoadState('networkidle');
  for(const img of await page.locator('.cv-custom img').all()){await img.scrollIntoViewIfNeeded();await img.evaluate(el=>el.decode());}
  await page.evaluate(()=>scrollTo(0,0));
  ok(response.status()===200,`${width}: service page HTTP 200`);
  ok(await page.locator('h1').count()===1,`${width}: one primary heading`);
  ok(await page.locator('.cv-custom-picks li.product').count()===8,`${width}: exactly eight products`);
  ok(await page.locator('.cv-custom-select').count()===8,`${width}: each product links to personalization`);
  ok(await page.locator('.cv-custom-faq details').count()===9,`${width}: nine service answers`);
  ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),`${width}: no horizontal overflow`);
  ok(await page.locator('.cv-custom img').evaluateAll(imgs=>imgs.every(img=>img.complete&&img.naturalWidth>0)),`${width}: real product photos loaded`);
  const selectHeights=await page.locator('.cv-custom-select').evaluateAll(nodes=>nodes.map(n=>n.getBoundingClientRect().y));
  const cols=width>1000?4:2;ok(selectHeights.every((y,i)=>i%cols===0||Math.abs(y-selectHeights[i-i%cols])<2),`${width}: card prices and buttons align by row`);
  const desktop=page.locator('#hv-menu-desktop a').filter({hasText:'Custom Jerseys'});const mobile=page.locator('#hv-menu-mobile a').filter({hasText:'Custom Jerseys'});
  ok(await desktop.getAttribute('href')===base+'/custom-jerseys/'&&await mobile.getAttribute('href')===base+'/custom-jerseys/',`${width}: both menu entry routes updated`);
  ok(await desktop.getAttribute('aria-current')==='page',`${width}: custom menu active on landing page`);
  ok(await page.locator('.hv-footer a').filter({hasText:/^Custom Jerseys$/}).getAttribute('href')===base+'/custom-jerseys/',`${width}: footer enters service page`);
  ok(await page.locator('.cv-custom-more a').getAttribute('href')===category,`${width}: more links to full native category`);
  await page.screenshot({path:path.join(out,`custom-${width}.png`),fullPage:true});
  if([390,1440].includes(width))await page.screenshot({path:path.join(out,`custom-${width}-top.png`)});
  await page.locator('.cv-custom-jump a[href="#cv-custom-details"]').click();
  ok(page.url().endsWith('#cv-custom-details')&&await page.locator('.cv-custom-example').isVisible(),`${width}: instructions anchor works`);
  const summary=page.locator('.cv-custom-faq summary').nth(1);await summary.focus();await page.keyboard.press('Enter');
  ok(await summary.evaluate(e=>e.parentElement.open),`${width}: keyboard opens service answer`);
  ok(await page.locator('.cv-custom-faq-more a').getAttribute('href')===base+'/faq/',`${width}: full FAQ has its own page`);
  if(width===1440){
   // A self-contained visual preview survives fixture cleanup; navigation uses the real store URLs.
   await page.evaluate(async()=>{
    document.querySelectorAll('details[open]').forEach(d=>d.open=false);
    await Promise.all([...document.querySelectorAll('link[rel="stylesheet"]')].map(async link=>{const text=await(await fetch(link.href)).text();const style=document.createElement('style');style.textContent=text;link.replaceWith(style);}));
    await Promise.all([...document.images].map(async img=>{const blob=await(await fetch(img.currentSrc||img.src)).blob();img.src=await new Promise(resolve=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.readAsDataURL(blob);});img.removeAttribute('srcset');img.removeAttribute('sizes');}));
    document.querySelectorAll('script,link[rel="preload"],link[rel="dns-prefetch"],link[rel="preconnect"]').forEach(n=>n.remove());
   });
   const html=(await page.content()).replaceAll(base,'https://www.courtvoro.com');await fs.writeFile(path.join(out,'preview.html'),html);
  }
  ok(errors.length===0,`${width}: no script errors`);await context.close();
 }
 const context=await browser.newContext({viewport:{width:390,height:950}});const page=await context.newPage();
 await page.goto(base+'/custom-jerseys/');await page.locator('.cv-custom-select').first().click();await page.waitForLoadState('networkidle');
 ok(await page.locator('.cv-custom-field-guide').isVisible(),'Product detail explains number and instructions beside native field');
 ok(await page.locator('#msp-personalization-text').getAttribute('maxlength')==='60','Product input retains native 60-character limit');
 ok(await page.locator('link[href*="custom-instructions.css"]').count()===1,'Product-only helper styles loaded');
 ok(await page.locator('link[href*="custom-jerseys.css"]').count()===0,'Landing styles scoped away from product');
 ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Product guide fits mobile viewport');
 await page.locator('.hv-product-option:not([disabled])').first().click();
  await page.locator('button.single_add_to_cart_button:not(.disabled)').waitFor();
 const input=page.locator('#msp-personalization-text');await input.fill('Number: 007; Name: TAYLOR; Notes: match this style');
 await page.locator('.cv-custom-field-guide').scrollIntoViewIfNeeded();await page.screenshot({path:path.join(out,'product-instructions-390.png')});
 await Promise.all([page.waitForResponse(r=>r.request().method()==='POST'&&r.url().includes('/product/')),page.locator('button.single_add_to_cart_button').click()]);await page.waitForLoadState('networkidle');
 await page.goto(base+'/cart/');await page.waitForLoadState('networkidle');
 await page.getByText('Number: 007; Name: TAYLOR; Notes: match this style',{exact:true}).waitFor();
 ok((await page.locator('body').innerText()).includes('Number: 007; Name: TAYLOR; Notes: match this style'),'Real browser add-to-cart carries exact instructions into block cart');
 await page.screenshot({path:path.join(out,'cart-personalization-390.png')});
 const r=await page.goto(category);ok(r.status()===200&&page.url()===category,'Full collection opens category without redirect loop');
 ok(await page.locator('.cv-custom').count()===0,'Category remains the full catalog');
 await page.goto(base+'/aboutus/');ok(await page.locator('main a[href="'+base+'/custom-jerseys/"]').count()>0,'Existing About Us custom CTA enters service page');
 await page.goto(base+'/faq/');await page.waitForLoadState('networkidle');
 ok(await page.locator('.cv-faq').count()===1&&await page.locator('.cv-faq-item').count()===40,'FAQ is a separate styled page with forty answers');
 await page.screenshot({path:path.join(out,'faq-independent-390.png'),fullPage:true});
 for(const url of [base+'/',base+'/shop/',base+'/checkout/',base+'/my-account/','http://www.brandy.local/']){
  const r=await page.goto(url);ok(r.status()<400,`Smoke ${url}`);ok(await page.locator('link[href*="custom-jerseys.css"]').count()===0,`Landing assets scoped away from ${url}`);
 }
 await context.close();
 const nojs=await browser.newContext({viewport:{width:320,height:900},javaScriptEnabled:false});const np=await nojs.newPage();await np.goto(base+'/custom-jerseys/');
 ok(await np.locator('.cv-custom-select').count()===8,'No JavaScript: all eight product links render');
 await np.locator('.cv-custom-faq summary').first().click();ok(await np.locator('.cv-custom-faq details').first().evaluate(d=>d.open),'No JavaScript: native service accordion works');
 ok(await np.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No JavaScript: small mobile layout fits');await nojs.close();
 await fs.writeFile(path.join(out,'browser-verification.json'),JSON.stringify({passed:true,count:checks.length,checks},null,2));console.log(`${checks.length} browser checks passed.`);
}finally{await browser.close();}
