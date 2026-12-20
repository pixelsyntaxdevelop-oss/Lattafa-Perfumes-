(() => {
  'use strict';
  const key = 'lc-native-preview-bag-v1';
  const read = () => {
    try { const x = JSON.parse(localStorage.getItem(key) || '{}'); return x && typeof x === 'object' && !Array.isArray(x) ? x : {}; } catch { return {}; }
  };
  const valid = x => x && typeof x.name === 'string' && /^\d+$/.test(String(x.id)) && Number.isInteger(x.qty) && x.qty > 0 && x.qty <= 99;
  let bag = read();
  const items = () => Object.values(bag).filter(valid);
  const save = () => { try { localStorage.setItem(key, JSON.stringify(bag)); } catch {} };
  const el = (tag, text, cls) => { const n=document.createElement(tag); if(text !== undefined) n.textContent=text; if(cls) n.className=cls; return n; };
  const link = (label, href) => { const a=el('a',label,'lc-demo-primary'); const u=new URL(href,location.origin); if(u.origin===location.origin) a.href=u.href; return a; };
  const button=(label,fn)=>{const b=el('button',label,'lc-demo-control');b.type='button';b.addEventListener('click',fn);return b};
  function render() {
    document.querySelectorAll('[data-lc-demo-page]').forEach(root=>{
      root.replaceChildren();
      const rows=items(), checkout=root.dataset.lcDemoPage==='checkout';
      root.append(el('p','Private concept: prices and availability require client approval. No order, payment or personal information will be collected.','lc-demo-info'));
      if (!rows.length) {root.append(el('p','Your preview bag is empty.'));root.append(link(checkout?'Return to preview bag':'Explore fragrances',checkout?root.dataset.bag:root.dataset.shop));return;}
      for(const item of rows) {
        const row=el('div',undefined,'lc-demo-row'), title=el('div');
        title.append(el('strong',item.name),el('p','Price: [CLIENT TO PROVIDE]','lc-demo-muted'));row.append(title);
        const qty=el('div',undefined,'lc-demo-qty');
        if(checkout) qty.append(el('span','Quantity: '+item.qty));
        else { qty.append(button('−',()=>change(item.id,-1)),el('span',String(item.qty)),button('+',()=>change(item.id,1)),button('Remove',()=>{delete bag[item.id];save();render()})); }
        row.append(qty);root.append(row);
      }
      root.append(el('p','Total: [CLIENT TO PROVIDE]','lc-demo-total'));
      if(checkout){const disabled=el('button','Place order — disabled','lc-demo-primary');disabled.disabled=true;root.append(disabled,link('Return to preview bag',root.dataset.bag));}
      else root.append(link('Preview checkout',root.dataset.checkout));
    });
  }
  function change(id,delta){if(!valid(bag[id]))return;bag[id].qty=Math.min(99,bag[id].qty+delta);if(bag[id].qty<=0)delete bag[id];save();render();}
  document.addEventListener('click',event=>{
    const b=event.target.closest('[data-lc-id]');if(!b)return;
    const id=b.dataset.lcId,name=b.dataset.lcName;if(!/^\d+$/.test(id)||!name)return;
    bag=read();bag[id]={id,name,qty:Math.min(99,(valid(bag[id])?bag[id].qty:0)+1)};save();render();
    const old=b.textContent;b.textContent='Added to preview bag';b.setAttribute('aria-live','polite');setTimeout(()=>{b.textContent=old},1200);
  });
  render();
})();
