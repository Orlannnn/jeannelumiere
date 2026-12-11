<?php
$namaAdmin = 'Owner';
$qa = mysqli_query($conn, "SELECT nama FROM users WHERE role='admin' LIMIT 1");
if ($qa && ($ra = mysqli_fetch_assoc($qa))) { $namaAdmin = $ra['nama']; }
?>
<div class="rp-ov" id="rpOv"></div>
<aside class="rp" id="rp">
  <div class="rp-me">
    <img class="rp-ava" src="<?= e(avatar_url($cid)) ?>" alt="">
    <div>
      <b><?= e($_SESSION['nama'] ?? 'Customer') ?></b>
      <a href="profile.php">Edit Profile</a>
    </div>
    <button type="button" class="rp-x" id="rpX" aria-label="Tutup">✕</button>
  </div>

  <div class="ch">
    <div class="ch-top">
      <img src="../assets/img/jeanne.png" alt="">
      <div><b><?= e($namaAdmin) ?></b><small>Owner · Jeanne Lumière</small></div>
    </div>
    <div class="ch-msgs" id="chMsgs"></div>
    <div class="ch-send">
      <input type="text" id="chTeks" placeholder="Ketik pesan..." maxlength="500" autocomplete="off">
      <button type="button" id="chKirim" aria-label="Kirim">➤</button>
    </div>
  </div>
</aside>

<style>
  .rp-ov{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:59}
  .rp-ov.show{display:block}
  .rp{position:fixed;top:12px;right:12px;bottom:12px;width:min(340px,92vw);z-index:60;background:#fff;border-radius:26px;
      box-shadow:0 10px 28px rgba(155,127,214,.25);display:flex;flex-direction:column;padding:14px;gap:10px;
      transform:translateX(125%);transition:transform .3s;color:#2e2150}
  .rp.open{transform:none}
  .rp-me{display:flex;align-items:center;gap:10px;padding:10px;border-radius:18px;background:linear-gradient(135deg,#fcd5e5,#ddd0f5)}
  .rp-me a{display:block;color:#7d7399;font-size:11px}
  .rp-ava{width:40px;height:40px;border-radius:50%;object-fit:cover;background:#a78bdb}
  .rp-x{margin-left:auto;border:0;background:rgba(255,255,255,.7);border-radius:10px;width:28px;height:28px;color:#8466c4;cursor:pointer}

  .ch{flex:1;min-height:0;display:flex;flex-direction:column;border-radius:20px;overflow:hidden;background:#f6f1fd}
  .ch-top{display:flex;align-items:center;gap:10px;padding:10px 12px;background:linear-gradient(135deg,#b9a2ea,#9a7fd6);color:#fff}
  .ch-top img{width:36px;height:36px;border-radius:50%;object-fit:cover;background:#fff}
  .ch-top b{display:block;font-size:14px;line-height:1.2}
  .ch-top small{font-size:10px;opacity:.85}
  .ch-msgs{flex:1;overflow:auto;display:flex;flex-direction:column;gap:6px;padding:12px 10px}
  .ch-b{max-width:80%;padding:8px 11px;border-radius:16px;font-size:13px;line-height:1.35;word-break:break-word}
  .ch-b small{display:block;font-size:9px;opacity:.6;margin-top:2px;text-align:right}
  .ch-b.customer{align-self:flex-end;background:linear-gradient(135deg,#bdaaf0,#9b7fd6);color:#fff;border-bottom-right-radius:4px}
  .ch-b.admin{align-self:flex-start;background:#fff;border-bottom-left-radius:4px;box-shadow:0 2px 6px rgba(155,127,214,.15)}
  .ch-b.foto{padding:4px}
  .ch-b.foto img{display:block;max-width:100%;max-height:220px;border-radius:12px;object-fit:cover;cursor:pointer}
  .ch-b.foto small{padding:0 6px 2px}
  .ch-kosong{margin:auto;font-size:12px;color:#7d7399;text-align:center}
  .ch-send{display:flex;gap:6px;padding:8px;background:#fff}
  .ch-send input{flex:1;min-width:0;border:0;outline:0;background:#f6f1fd;border-radius:14px;padding:10px 12px;font:inherit;font-size:13px}
  .ch-send button{width:38px;height:38px;border:0;border-radius:12px;flex:none;cursor:pointer;color:#fff;
                  background:linear-gradient(135deg,#f5c6dd,#9b7fd6)}
  .avatar{border:0;padding:0;cursor:pointer}

  /* Menu sidebar sekarang banyak: boleh di-scroll */
  .sidebar{overflow-y:auto}

  /* ===== LAYAR LEBAR: panel kanan selalu tampil (seperti admin) ===== */
  @media (min-width:1100px){
    .sidebar{order:1}
    .main{order:2}
    .rp{
      order:3; position:sticky; top:12px; right:auto; bottom:auto;
      align-self:flex-start; height:calc(100vh - 24px);
      width:320px; flex:none; z-index:1;
      transform:none; transition:none;
    }
    .rp-x{display:none}
    .rp-ov{display:none !important}
    #rpOpen{display:none}
  }

  /* Ruang main jadi lebih sempit karena ada panel kanan: kotak beranda 3 kolom */
  @media (min-width:1100px) and (max-width:1380px){
    .grid.kotak-grid{grid-template-columns:repeat(3,1fr)}
  }
</style>

<script>
(function(){
  var p = document.getElementById('rp'), o = document.getElementById('rpOv');
  var box = document.getElementById('chMsgs'), inp = document.getElementById('chTeks');
  var timer = null, terakhir = '';
  var mq = window.matchMedia('(min-width:1100px)'); // layar lebar = panel selalu tampil

  function api(data){
    var fd = new FormData();
    for (var k in data) fd.append(k, data[k]);
    return fetch('chat_pesan.php', {method:'POST', body:fd}).then(function(r){
      return r.text().then(function(t){
        try { return JSON.parse(t); }
        catch(e){ return {error: 'Respon bukan JSON: ' + t.substring(0, 300)}; }
      });
    });
  }

  function gambar(list){
    box.textContent = '';
    if (!list.length) {
      var k = document.createElement('div');
      k.className = 'ch-kosong';
      k.textContent = 'Belum ada pesan. Mulai chat dengan owner ya 💬';
      box.appendChild(k);
      return;
    }
    list.forEach(function(m){
      var b = document.createElement('div');
      if (m.foto) {
        b.className = 'ch-b foto ' + m.dari;
        var img = document.createElement('img');
        img.src = m.foto;
        img.alt = 'Foto';
        img.onload = function(){ box.scrollTop = box.scrollHeight; };
        img.onclick = function(){ window.open(m.foto, '_blank'); };
        b.appendChild(img);
      } else {
        b.className = 'ch-b ' + m.dari;
        b.appendChild(document.createTextNode(m.pesan));
      }
      var s = document.createElement('small');
      s.textContent = m.jam;
      b.appendChild(s);
      box.appendChild(b);
    });
    box.scrollTop = box.scrollHeight;
  }

  function muat(paksa){
    api({aksi:'get'}).then(function(d){
      if (d.error) { box.textContent = 'Error: ' + d.error; return; }
      var tanda = JSON.stringify(d.pesan);
      if (!paksa && tanda === terakhir) return;
      terakhir = tanda;
      gambar(d.pesan);
    }).catch(function(e){ box.textContent = 'Error: ' + e; });
  }

  function kirim(){
    var t = inp.value.trim();
    if (!t) return;
    inp.value = '';
    api({aksi:'kirim', teks:t}).then(function(d){
      if (d.error) { alert('Gagal kirim: ' + d.error); return; }
      muat(true);
    }).catch(function(e){ alert('Gagal kirim: ' + e); });
  }

  function mulaiPolling(){
    clearInterval(timer);
    muat(true);
    timer = setInterval(function(){ muat(false); }, 4000);
  }

  // Layar kecil: panel dibuka lewat avatar
  function buka(){
    p.classList.add('open'); o.classList.add('show');
    mulaiPolling();
  }
  function tutup(){
    p.classList.remove('open'); o.classList.remove('show');
    if (!mq.matches) clearInterval(timer);
  }

  // Layar lebar: panel selalu tampil, chat langsung jalan
  function atur(){
    if (mq.matches) {
      o.classList.remove('show');
      mulaiPolling();
    } else if (!p.classList.contains('open')) {
      clearInterval(timer);
    }
  }

  document.addEventListener('click', function(e){
    if (e.target.closest('#rpOpen')) buka();
    else if (e.target.closest('#rpX') || e.target === o) tutup();
    else if (e.target.closest('#chKirim')) kirim();
  });
  inp.addEventListener('keydown', function(e){ if (e.key === 'Enter') kirim(); });

  if (mq.addEventListener) mq.addEventListener('change', atur); else mq.addListener(atur);
  atur();
})();
</script>