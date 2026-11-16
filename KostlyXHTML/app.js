var PRICES=[1200000,950000,1800000,1500000,2100000,850000],REV=[128,96,74,58,151,83],NAMES=['Kost Melati Residence','Kost Garuda Prime','Kost Mawar Eksklusif','Kost Harmoni','Kost Anggrek Putri','Kost Nusantara'];
function $(i){return document.getElementById(i);}
function rp(n){return 'Rp '+String(n).replace(/\B(?=(\d{3})+(?!\d))/g,'.');}
function qs(k){var m=location.search.replace('?','').split('&');for(var i=0;i<m.length;i++){var p=m[i].split('=');if(p[0]==k)return decodeURIComponent((p[1]||'').replace(/\+/g,' '));}return '';}
function favs(){try{return JSON.parse(localStorage.getItem('fav')||'[0]');}catch(e){return [0];}}
function toggleFav(i){var f=favs(),x=f.indexOf(i);if(x>-1){f.splice(x,1);}else{f.push(i);}try{localStorage.setItem('fav',JSON.stringify(f));}catch(e){}markFav();}
function kid(el){var m=/\bk(\d)\b/.exec(el.className);return m?parseInt(m[1],10):-1;}
function markFav(){var f=favs(),b=document.getElementsByTagName('button'),i,m;for(i=0;i<b.length;i++){m=/\bh(\d)\b/.exec(b[i].className);if(m){b[i].className='hb h'+m[1]+(f.indexOf(parseInt(m[1],10))>-1?' on':'');}}
 if($('kosong')){var c=document.getElementsByTagName('div'),n=0;for(i=0;i<c.length;i++){if(/\bcard\b/.test(c[i].className)){var show=f.indexOf(kid(c[i]))>-1;c[i].style.display=show?'':'none';if(show){n++;}}}$('kosong').style.display=n?'none':'';}}
function checked(name){var a=document.getElementsByName(name),r=[],i;for(i=0;i<a.length;i++){if(a[i].checked){r.push(a[i].value);}}return r;}
function applyFilter(){var g=$('grid');if(!g||!$('fp')){return;}var tp=checked('tipe'),fs=checked('fas'),rd=checked('ready').length,mn=parseInt($('min').value,10)||0,mx=parseInt($('mx').value,10)||0,lk=$('fl').value,cards=[],n=0,i,j,c,k,ok;
 var all=g.getElementsByTagName('div');for(i=0;i<all.length;i++){if(/\bcard\b/.test(all[i].className)){cards.push(all[i]);}}
 for(i=0;i<cards.length;i++){c=cards[i];k=kid(c);ok=(!tp.length||tp.indexOf(/t-(\w+)/.exec(c.className)[1])>-1)&&(!mn||PRICES[k]>=mn)&&(!mx||PRICES[k]<=mx)&&(!rd||/\bav\b/.test(c.className));
  for(j=0;j<fs.length;j++){if(!new RegExp('\\bf-'+fs[j]+'\\b').test(c.className)){ok=false;}}
  if(lk&&c.getElementsByTagName('div')[3].innerHTML.indexOf(lk)<0){ok=false;}
  c.style.display=ok?'':'none';if(ok){n++;}}
 var s=$('srt').value;cards.sort(function(a,b){var x=kid(a),y=kid(b);return s=='lo'?PRICES[x]-PRICES[y]:s=='hi'?PRICES[y]-PRICES[x]:REV[y]-REV[x];});for(i=0;i<cards.length;i++){g.appendChild(cards[i]);}$('jml').innerHTML=n;}
function resetFilter(){var i,a=document.getElementsByTagName('input');for(i=0;i<a.length;i++){if(a[i].type=='checkbox'){a[i].checked=false;}else if(a[i].id=='min'||a[i].id=='mx'){a[i].value='';}}$('fl').value='';applyFilter();}
function hitung(){var d=parseInt($('dur').value,10),p=parseInt($('sw').title,10);$('lbl').innerHTML='Sewa '+d+' bulan';$('sw').innerHTML=rp(p*d);$('tot').innerHTML=rp(p*d+50000);}
function konfirmasi(i){location.href='sukses.xhtml?k='+i+'&d='+$('dur').value+'&t='+encodeURIComponent($('tgl').value)+'&n='+encodeURIComponent($('nm').value);return false;}
window.onload=function(){markFav();if($('fp')){var t=qs('tipe'),m=qs('max'),l=qs('lok'),a=document.getElementsByName('tipe'),i;for(i=0;i<a.length;i++){if(a[i].value==t){a[i].checked=true;}}if(m){$('mx').value=m;}if(l){$('fl').value=l;}applyFilter();}
 if($('kode')){var k=parseInt(qs('k'),10)||0,d=parseInt(qs('d'),10)||1;$('kode').innerHTML='KST-'+Math.floor(100000+Math.random()*899999);$('kn').innerHTML=NAMES[k];$('kt').innerHTML=qs('t')||'-';$('kp').innerHTML=rp(PRICES[k]*d+50000);}};
