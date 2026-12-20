import assert from 'node:assert/strict';
import worker from '../cloudflare/worker.mjs';
const env={PREVIEW_PASSWORD:'test-pass'};
const req=(path,auth=true,method='GET')=>new Request('https://example.test'+path,{method,headers:auth?{Authorization:'Basic '+btoa('preview:'+env.PREVIEW_PASSWORD)}:{}});
assert.equal((await worker.fetch(req('/',false),env)).status,401);
assert.equal((await worker.fetch(req('/assets/hero.webp',false),env)).status,401);
assert.equal((await worker.fetch(req('/'),{})).status,503);
const page=await worker.fetch(req('/'),env);assert.equal(page.status,200);assert.match(await page.text(),/A scent/);assert.match(page.headers.get('X-Robots-Tag'),/noindex/);
for(const path of ['/assets/hero.webp','/assets/products.webp']){const r=await worker.fetch(req(path),env);assert.equal(r.status,200);assert.equal(r.headers.get('Content-Type'),'image/webp');assert.ok((await r.arrayBuffer()).byteLength>1000)}
assert.equal((await worker.fetch(req('/missing'),env)).status,404);assert.equal((await worker.fetch(req('/',true,'POST'),env)).status,405);assert.equal(await (await worker.fetch(req('/',true,'HEAD'),env)).text(),'');
console.log('PASS: fail-closed auth, protected assets, page response, noindex, image types, 404, 405, HEAD');

const target='https://example.wpcomstaging.com/?share=example';
const redirect=await worker.fetch(req('/'),{...env,WP_PREVIEW_URL:target});assert.equal(redirect.status,302);assert.equal(redirect.headers.get('Location'),target);assert.equal((await worker.fetch(req('/prototype'),{...env,WP_PREVIEW_URL:target})).status,200);console.log('PASS: protected WordPress redirect and alternate prototype');
