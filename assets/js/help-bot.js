(()=>{
 const panel=document.getElementById('help-bot-panel'),toggle=document.getElementById('help-bot-toggle'),close=document.getElementById('help-bot-close'),form=document.getElementById('help-bot-form'),input=document.getElementById('help-bot-input'),log=document.getElementById('help-bot-log');
 if(!panel||!toggle||!form)return;
 const open=()=>{panel.hidden=false;toggle.setAttribute('aria-expanded','true');input.focus()};
 toggle.addEventListener('click',open);document.getElementById('open-help-chat')?.addEventListener('click',open);
 close?.addEventListener('click',()=>{panel.hidden=true;toggle.setAttribute('aria-expanded','false');toggle.focus()});
 const answer=q=>{
  if(/licen[cs]e|verify|aadhaar|document|kyc/.test(q))return ['Driver identity and licence verification are reviewed in your account before booking.',['verification','Submit verification']];
  if(/book|reserve|car|availability|date|city/.test(q))return ['Choose a city and trip times, then use the fleet filters. Availability checks reservation overlaps and blocked dates.',['fleet','Browse available cars']];
  if(/cancel|refund/.test(q))return ['Open My garage and cancel an eligible pending or confirmed booking. The page shows the policy estimate.',['dashboard','Open My garage']];
  if(/pay|upi|card|price|cost|coupon/.test(q))return ['The local demo records simulated UPI/card choices and shows the GST, delivery, deposit and coupon breakdown before you confirm.',['fleet','See the fleet']];
  if(/host|list|owner|earn/.test(q))return ['Host accounts can complete KYC, then submit a vehicle with documents and eight photos for admin approval.',['host','Open host garage']];
  if(/help|support|emergency|sos|contact/.test(q))return ['You can open a tracked support ticket from Help Centre. Active trips include a support request form.',['help','Open Help Centre']];
  return ['I can help with verification, bookings, cancellation, payment or hosting. For another issue, open a support ticket.',['help','Open Help Centre']];
 };
 form.addEventListener('submit',ev=>{ev.preventDefault();const question=input.value.trim();if(!question)return;const user=document.createElement('p');user.className='user-message';user.textContent=question;log.appendChild(user);const [text,[page,label]]=answer(question.toLowerCase());const reply=document.createElement('p');reply.className='bot-message';reply.textContent=text;const link=document.createElement('a');const target=new URL('index.php',window.location.href);target.searchParams.set('page',page);link.href=target.href;link.textContent=' '+label+' →';reply.appendChild(link);log.appendChild(reply);input.value='';log.scrollTop=log.scrollHeight;});
})();
