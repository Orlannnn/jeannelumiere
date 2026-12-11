<aside class="rp" id="rp">
  <div class="rp-me">
    <div class="rp-ava"><?php if (!empty($fotoAdmin)): ?><img src="<?= e($fotoAdmin) ?>" alt=""><?php else: ?><?= e($inisial) ?><?php endif; ?></div>
    <div><b><?= e($nama) ?></b><a href="edit_profile.php">Edit Profile</a></div>
    <button class="rp-x" id="rpX" aria-label="Tutup">✕</button>
  </div>

  <div class="rp-head">
    <button id="rpBack" hidden>‹</button>
    <span id="rpTitle">Chat</span>
  </div>

  <div class="rp-list" id="rpList"></div>

  <div class="rp-thread" id="rpThread" hidden>
    <div class="rp-msgs" id="rpMsgs"></div>
    <div class="rp-send">
      <button type="button" id="rpFoto" class="rp-clip" aria-label="Lampir foto">📎</button>
      <input type="file" id="rpFile" accept="image/*" hidden>
      <input type="text" id="rpTeks" placeholder="Ketik pesan..." maxlength="500" autocomplete="off">
      <button id="rpKirim" aria-label="Kirim">➤</button>
    </div>
  </div>
</aside>
<button class="rp-fab" id="rpFab" aria-label="Chat">💬<b id="rpBadge" hidden>0</b></button>

<style>
  .rp{position:fixed;top:12px;right:12px;bottom:12px;width:min(340px,92vw);z-index:60;background:#fff;border-radius:26px;
      box-shadow:0 10px 28px rgba(155,127,214,.25);display:flex;flex-direction:column;padding:14px;gap:10px;
      transform:translateX(125%);transition:transform .3s;color:#3d2a66}
  .rp.open{transform:none}
  .rp-me{display:flex;align-items:center;gap:10px;padding:10px;border-radius:18px;background:linear-gradient(135deg,#fcd5e5,#dccff6)}
  .rp-me a{display:block;color:#7a6a9c;font-size:11px;text-decoration:none}
  .rp-ava{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#bdaaf0,#9b7fd6);color:#fff;display:grid;place-items:center;font-weight:800;flex:none;overflow:hidden}
  .rp-ava img{width:100%;height:100%;object-fit:cover;display:block}
  .rp-x{margin-left:auto;border:0;background:rgba(255,255,255,.7);border-radius:10px;width:28px;height:28px;color:#9b7fd6;cursor:pointer}
  .rp-head{display:flex;align-items:center;gap:8px;font-weight:800;font-size:15px}
  .rp-head button{border:0;background:#f3effb;border-radius:10px;width:28px;height:28px;color:#9b7fd6;font-size:16px;cursor:pointer}
  .rp-head button[hidden]{display:none}

  .rp-list{flex:1;overflow:auto;display:flex;flex-direction:column;gap:2px;font-size:12px;color:#7a6a9c}
  .rp-list[hidden],.rp-thread[hidden]{display:none}
  .rp-item{display:flex;align-items:center;gap:10px;border:0;text-align:left;padding:10px 8px;border-radius:14px;
           background:transparent;color:#3d2a66;font:inherit;cursor:pointer;width:100%}
  .rp-item:hover{background:#f6f1fd}
  .rp-ic{width:42px;height:42px;border-radius:50%;flex:none;display:grid;place-items:center;color:#fff;font-weight:800;
         background:linear-gradient(135deg,#bdaaf0,#9b7fd6);overflow:hidden}
  .rp-ic img{width:100%;height:100%;object-fit:cover;display:block}
  .rp-item:nth-child(3n+2) .rp-ic{background:linear-gradient(135deg,#f5c6dd,#e58fb6)}
  .rp-item:nth-child(3n) .rp-ic{background:linear-gradient(135deg,#fdd98a,#f0b955)}
  .rp-tx{flex:1;min-width:0}
  .rp-tx b{display:block;font-size:13px}
  .rp-tx span{display:block;font-size:11px;color:#7a6a9c;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .rp-item .bd{background:#e5527f;color:#fff;border-radius:99px;font-size:10px;font-weight:800;padding:2px 7px;flex:none}

  .rp-thread{flex:1;min-height:0;display:flex;flex-direction:column;border-radius:20px;overflow:hidden;background:#f6f1fd}
  .rp-msgs{flex:1;overflow:auto;display:flex;flex-direction:column;gap:6px;padding:12px 10px}
  .bub{max-width:80%;padding:8px 11px;border-radius:16px;font-size:13px;line-height:1.35;word-break:break-word}
  .bub small{display:block;font-size:9px;opacity:.6;margin-top:2px;text-align:right}
  .bub.admin{align-self:flex-end;background:linear-gradient(135deg,#bdaaf0,#9b7fd6);color:#fff;border-bottom-right-radius:4px}
  .bub.customer{align-self:flex-start;background:#fff;border-bottom-left-radius:4px;box-shadow:0 2px 6px rgba(155,127,214,.15)}
  .bub.foto{padding:4px}
  .bub.foto img{display:block;max-width:100%;max-height:220px;border-radius:12px;object-fit:cover;cursor:pointer}
  .bub.foto small{padding:0 6px 2px}
  .rp-kosong{margin:auto;font-size:12px;color:#7a6a9c;text-align:center}
  .rp-send{display:flex;gap:6px;padding:8px;background:#fff}
  .rp-send input{flex:1;min-width:0;border:0;outline:0;background:#f6f1fd;border-radius:14px;padding:10px 12px;font:inherit;font-size:13px}
  .rp-send input[hidden]{display:none}
  .rp-send button{width:38px;height:38px;border:0;border-radius:12px;flex:none;cursor:pointer;color:#fff;
                  background:linear-gradient(135deg,#f5c6dd,#9b7fd6)}
  .rp-send button.rp-clip{background:#f6f1fd;color:#9b7fd6;font-size:16px}
  .rp-send button:disabled{opacity:.5;cursor:default}
  .rp-fab{position:fixed;right:16px;bottom:16px;z-index:55;width:52px;height:52px;border:0;border-radius:18px;font-size:22px;
          background:linear-gradient(135deg,#f5c6dd,#9b7fd6);box-shadow:0 8px 20px rgba(155,127,214,.45)}
  .rp-fab b{position:absolute;top:-5px;right:-5px;min-width:20px;height:20px;border-radius:99px;background:#e5527f;color:#fff;font-size:11px;
            display:grid;place-items:center;border:2px solid #fff}
  .rp-fab b[hidden]{display:none}
  @media(min-width:1100px){.rp{transform:none}.rp-fab,.rp-x{display:none}.main{margin-right:368px}}
</style>

<script>
(function(){
  var $ = function(id){ return document.getElementById(id); };
  var cid = 0, terakhirList = '', terakhirMsg = '';

  function el(t, c, x){ var n = document.createElement(t); if (c) n.className = c; if (x != null) n.textContent = x; return n; }

  // Foto profil customer (uploads/avatar/ID.jpg|png|webp); kalau tidak ada, tampil huruf awal
  function avatar(box, id, nama){
    var ext = ['jpg', 'png', 'webp'], i = 0;
    box.textContent = (nama || '?').charAt(0).toUpperCase();
    (function coba(){
      if (i >= ext.length) return;
      var im = new Image();
      im.alt = '';
      im.onload = function(){ box.textContent = ''; box.appendChild(im); };
      im.onerror = function(){ i++; coba(); };
      im.src = '../uploads/avatar/' + id + '.' + ext[i];
    })();
  }

  function api(data){
    var fd = new FormData();
    for (var k in data) fd.append(k, data[k]);
    return fetch('chat_admin.php', {method:'POST', body:fd}).then(function(r){
      return r.text().then(function(t){
        try { return JSON.parse(t); }
        catch(e){ return {error: 'Respon bukan JSON: ' + t.substring(0, 200)}; }
      });
    });
  }

  function muatList(paksa){
    api({aksi:'list'}).then(function(d){
      if (d.error) { $('rpList').textContent = 'Error: ' + d.error; return; }
      var total = 0;
      d.list.forEach(function(x){ total += x.baru; });
      $('rpBadge').hidden = !total; $('rpBadge').textContent = total;
      if (cid) return;
      var tanda = JSON.stringify(d.list);
      if (!paksa && tanda === terakhirList) return;
      terakhirList = tanda;
      var list = $('rpList');
      list.textContent = '';
      if (!d.list.length) { list.appendChild(el('div', 'rp-kosong', 'Belum ada customer.')); return; }
      d.list.forEach(function(x){
        var b = el('button', 'rp-item');
        var ic = el('div', 'rp-ic');
        avatar(ic, x.id, x.nama);
        b.appendChild(ic);
        var tx = el('div', 'rp-tx');
        tx.appendChild(el('b', '', x.nama));
        tx.appendChild(el('span', '', x.terakhir || 'Belum ada pesan'));
        b.appendChild(tx);
        if (x.baru) b.appendChild(el('span', 'bd', x.baru));
        b.onclick = function(){ buka(x.id, x.nama); };
        list.appendChild(b);
      });
    });
  }

  function muatPesan(paksa){
    if (!cid) return;
    api({aksi:'get', customer_id:cid}).then(function(d){
      var box = $('rpMsgs');
      if (d.error) { box.textContent = 'Error: ' + d.error; return; }
      var tanda = JSON.stringify(d.pesan);
      if (!paksa && tanda === terakhirMsg) return;
      terakhirMsg = tanda;
      box.textContent = '';
      if (!d.pesan.length) { box.appendChild(el('div', 'rp-kosong', 'Belum ada pesan. Tulis pesan pertama 💬')); return; }
      d.pesan.forEach(function(m){
        var b;
        if (m.foto) {
          b = el('div', 'bub foto ' + m.dari);
          var img = document.createElement('img');
          img.src = m.foto;
          img.alt = 'Foto';
          img.onload = function(){ box.scrollTop = box.scrollHeight; };
          img.onclick = function(){ window.open(m.foto, '_blank'); };
          b.appendChild(img);
        } else {
          b = el('div', 'bub ' + m.dari);
          b.appendChild(document.createTextNode(m.pesan));
        }
        b.appendChild(el('small', '', m.jam));
        box.appendChild(b);
      });
      box.scrollTop = box.scrollHeight;
    });
  }

  function buka(id, nama){
    cid = id; terakhirMsg = '';
    $('rpTitle').textContent = nama;
    $('rpList').hidden = true; $('rpThread').hidden = false; $('rpBack').hidden = false;
    muatPesan(true);
  }

  $('rpBack').onclick = function(){
    cid = 0;
    $('rpTitle').textContent = 'Chat';
    $('rpThread').hidden = true; $('rpList').hidden = false; $('rpBack').hidden = true;
    muatList(true);
  };

  function kirim(){
    var t = $('rpTeks').value.trim();
    if (!t || !cid) return;
    $('rpTeks').value = '';
    api({aksi:'kirim', customer_id:cid, teks:t}).then(function(d){
      if (d.error) { alert('Gagal kirim: ' + d.error); return; }
      muatPesan(true);
    });
  }
  $('rpKirim').onclick = kirim;
  $('rpTeks').onkeydown = function(e){ if (e.key === 'Enter') kirim(); };

  // Foto: dikecilkan dulu di browser (maks 1280px, JPEG) supaya ringan, lalu di-upload ke server
  function kecilkan(file, cb){
    if (file.type === 'image/gif') { cb(file); return; }
    var url = URL.createObjectURL(file), img = new Image();
    img.onload = function(){
      var maks = 1280, s = Math.min(1, maks / Math.max(img.width, img.height));
      var c = document.createElement('canvas');
      c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      c.toBlob(function(b){ cb(b || file); }, 'image/jpeg', 0.85);
    };
    img.onerror = function(){ URL.revokeObjectURL(url); cb(file); };
    img.src = url;
  }

  $('rpFoto').onclick = function(){ if (cid) $('rpFile').click(); };
  $('rpFile').onchange = function(){
    var f = this.files[0], input = this;
    if (!f || !cid) return;
    var id = cid, btn = $('rpFoto');
    btn.disabled = true;
    kecilkan(f, function(blob){
      var fd = new FormData();
      fd.append('aksi', 'kirim_foto');
      fd.append('customer_id', id);
      fd.append('foto', blob, 'foto.jpg');
      fetch('chat_admin.php', {method:'POST', body:fd}).then(function(r){ return r.text(); }).then(function(t){
        var d; try { d = JSON.parse(t); } catch(e){ d = {error: 'Respon bukan JSON: ' + t.substring(0, 200)}; }
        if (d.error) alert('Gagal kirim foto: ' + d.error);
        else if (cid === id) muatPesan(true);
      }).catch(function(){ alert('Gagal kirim foto: koneksi bermasalah'); })
        .then(function(){ btn.disabled = false; input.value = ''; });
    });
  };

  $('rpFab').onclick = function(){ $('rp').classList.add('open'); };
  $('rpX').onclick   = function(){ $('rp').classList.remove('open'); };

  muatList(true);
  setInterval(function(){ muatList(false); if (cid) muatPesan(false); }, 4000);
})();
</script>
