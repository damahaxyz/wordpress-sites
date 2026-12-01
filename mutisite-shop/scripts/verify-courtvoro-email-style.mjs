import {createRequire} from 'node:module';
import {homedir} from 'node:os';
import path from 'node:path';
import fs from 'node:fs/promises';
import {fileURLToPath, pathToFileURL} from 'node:url';
const require = createRequire(import.meta.url);
let chromium;
try { ({chromium} = require('playwright')); }
catch { ({chromium} = require(path.join(homedir(), '.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright'))); }
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const dir=path.join(root,'qa/email-style-1.0.0');
const browser=await chromium.launch({headless:true, executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
const results=[];
try {
    const files=(await fs.readdir(dir)).filter(x=>x.endsWith('.html')&&x!=='before.html');
    for(const width of [320,390,1120]) {
        const context=await browser.newContext({viewport:{width,height:1000},colorScheme:'light'});
        const page=await context.newPage();
        for(const file of files) {
            await page.goto(pathToFileURL(path.join(dir,file)).href);
            await page.waitForLoadState('networkidle');
            const state=await page.evaluate(()=>({
                viewport:innerWidth,width:document.documentElement.scrollWidth,
                heading:document.querySelector('h1')?.innerText,
                totalRows:document.querySelectorAll('.order-totals-last').length,
                address:document.querySelector('#addresses td')?getComputedStyle(document.querySelector('#addresses td')).display:null,
                images:[...document.images].map(x=>({url:x.src,loaded:x.complete&&x.naturalWidth>0,alt:x.alt})),
                button:document.querySelector('.cve-button')?getComputedStyle(document.querySelector('.cve-button')).backgroundColor:null,
            }));
            if(state.width>width+1) throw new Error(`${file} overflow at ${width}: ${state.width}`);
            if(state.address&&width<620&&state.address!=='block')throw new Error(`${file}: address did not stack`);
            if(!state.images.find(x=>x.url.includes('courtvoro-logo.png')&&x.loaded))throw new Error(`${file}: logo did not load`);
            if(!state.heading)throw new Error(`${file}: missing heading`);
            results.push({file,width,...state});
            if((file==='customer_processing_order.html'&&width!==320)||(width===390&&['customer_reset_password.html','customer_invoice.html','customer_new_account.html'].includes(file))) {
                await page.screenshot({path:path.join(dir,file.replace('.html',`-${width}.png`)),fullPage:true});
            }
        }
        await context.close();
    }
    const context=await browser.newContext({viewport:{width:390,height:1000},colorScheme:'dark'});
    const page=await context.newPage();
    await page.goto(pathToFileURL(path.join(dir,'customer_processing_order.html')).href);
    await page.screenshot({path:path.join(dir,'processing-dark-390.png'),fullPage:true});
    results.push({scenario:'dark',background:await page.locator('#body_content').evaluate(e=>getComputedStyle(e).backgroundColor)});
    await context.close();
    const blocked=await browser.newContext({viewport:{width:390,height:1000},colorScheme:'light'});
    const bp=await blocked.newPage();
    await bp.route('**/*',route=>route.request().resourceType()==='image'?route.abort():route.continue());
    await bp.goto(pathToFileURL(path.join(dir,'customer_processing_order.html')).href);
    await bp.screenshot({path:path.join(dir,'processing-images-blocked-390.png'),fullPage:true});
    if(await bp.locator('h1').innerText()==='')throw new Error('Heading unreadable without images');
    await blocked.close();
    await fs.writeFile(path.join(dir,'visual-verification.json'),JSON.stringify({passed:true,checks:results,scope:'Chromium desktop/mobile/dark/blocked-image previews; real Gmail/Outlook delivery not tested'},null,2));
    console.log(`${files.length} emails × 3 widths passed; dark mode and blocked-image previews saved.`);
} finally {await browser.close();}
