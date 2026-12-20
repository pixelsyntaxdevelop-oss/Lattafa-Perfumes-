import fs from 'node:fs';
const paths={'/index.html':'text/html; charset=utf-8','/assets/hero.webp':'image/webp','/assets/products.webp':'image/webp'};
const assets={};for(const [path,type] of Object.entries(paths))assets[path]={type,base64:fs.readFileSync('preview'+path).toString('base64')};
fs.writeFileSync('cloudflare/assets.mjs','export const assets='+JSON.stringify(assets)+';\n');
