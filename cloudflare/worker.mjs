import { assets } from './assets.mjs';
const common={'Cache-Control':'private, no-store','X-Robots-Tag':'noindex, nofollow, noarchive','X-Content-Type-Options':'nosniff','Referrer-Policy':'no-referrer','X-Frame-Options':'DENY','Content-Security-Policy':"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src 'self'; connect-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'"};
export default {async fetch(request,env){
 if(!env.PREVIEW_PASSWORD)return new Response('Preview unavailable',{status:503,headers:common});
 const auth=request.headers.get('Authorization')||'';
 const expected='Basic '+btoa('preview:'+env.PREVIEW_PASSWORD);
 if(auth!==expected)return new Response('Private concept. Enter preview credentials.',{status:401,headers:{...common,'WWW-Authenticate':'Basic realm="Pixel Syntax client preview", charset="UTF-8"'}});
 if(!['GET','HEAD'].includes(request.method))return new Response('Method not allowed',{status:405,headers:{...common,Allow:'GET, HEAD'}});
 const path=new URL(request.url).pathname;
 if(path==='/' && env.WP_PREVIEW_URL){
  const target=new URL(env.WP_PREVIEW_URL);
  if(target.protocol!=='https:' || !target.hostname.endsWith('.wpcomstaging.com'))return new Response('Preview unavailable',{status:503,headers:common});
  return new Response(null,{status:302,headers:{...common,Location:target.href}});
 }
 const entry=assets[path==='/'||path==='/prototype'?'/index.html':path];
 if(!entry)return new Response('Not found',{status:404,headers:common});
 const bytes=Uint8Array.from(atob(entry.base64),c=>c.charCodeAt(0));
 return new Response(request.method==='HEAD'?null:bytes,{headers:{...common,'Content-Type':entry.type}});
}};
