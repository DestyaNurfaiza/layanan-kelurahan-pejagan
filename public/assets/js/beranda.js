// =========================================================
//  Efek interaktif halaman beranda
//  (semua efek otomatis mati kalau pengguna memilih "kurangi gerakan")
// =========================================================
(() => {
  const kurangiGerak = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pakaiMouse = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  // ---------- 1. Preloader ----------
  const pre = $('#preloader');
  let sudahSiap = false;
  const siap = () => {
    if (sudahSiap) return;
    sudahSiap = true;
    pre?.classList.add('selesai');
    document.body.classList.add('siap');
    setTimeout(() => pre?.remove(), 200);
  };
  // Isi halaman dapat digunakan tanpa menunggu gambar atau iframe selesai.
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', siap, { once: true });
  else siap();
  setTimeout(siap, 1000);

  // ---------- 2. Judul dipecah per huruf ----------
  $$('[data-split]').forEach(el => {
    const teks = el.textContent.trim();
    el.textContent = '';
    [...teks].forEach((h, i) => {
      const s = document.createElement('span');
      s.className = 'huruf';
      s.style.setProperty('--i', i);
      s.setAttribute('aria-hidden', 'true');
      s.textContent = h === ' ' ? ' ' : h;
      el.appendChild(s);
    });
  });

  // ---------- 3. Efek mengetik bergantian ----------
  $$('[data-ketik]').forEach(el => {
    const kata = JSON.parse(el.dataset.ketik);
    if (kurangiGerak) return;
    let k = 0, h = kata[0].length, hapus = true;
    const langkah = () => {
      const w = kata[k];
      h += hapus ? -1 : 1;
      el.textContent = w.slice(0, h);
      let jeda = hapus ? 45 : 85;
      if (!hapus && h === w.length) { hapus = true; jeda = 1800; }
      else if (hapus && h === 0) { hapus = false; k = (k + 1) % kata.length; jeda = 300; }
      setTimeout(langkah, jeda);
    };
    setTimeout(langkah, 3500);
  });

  // ---------- 4. Navbar, bar progres, tombol ke atas, parallax, alur (satu loop gulir) ----------
  const nav = $('#nav'), progres = $('#progres'), keAtas = $('#ke-atas');
  const latar = $('[data-parallax-latar]'), isi = $('[data-parallax-isi]'), gulir = $('[data-gulir]');
  const alur = $('[data-alur]'), garisAlur = $('.alur-isi'), langkah = $$('[data-langkah]');
  let antre = false;

  const saatGulir = () => {
    antre = false;
    const y = scrollY, tinggi = document.documentElement.scrollHeight - innerHeight;
    nav.classList.toggle('nav-padat', y > 40);
    progres.style.transform = `scaleX(${tinggi > 0 ? y / tinggi : 0})`;
    keAtas.classList.toggle('muncul', y > 700);

    if (!kurangiGerak && y < innerHeight * 1.2) {
      if (isi) { isi.style.transform = `translateY(${y * 0.35}px)`; isi.style.opacity = Math.max(0, 1 - y / (innerHeight * 0.75)); }
      if (gulir) gulir.style.opacity = Math.max(0, 1 - y / 200);
      if (latar) latar.style.translate = `0 ${y * 0.25}px`;
    }

    if (alur) {
      const r = alur.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, (innerHeight * 0.75 - r.top) / (r.height * 0.9)));
      garisAlur.style.setProperty('--p', p);
      langkah.forEach((l, i) => l.classList.toggle('aktif', p >= i / (langkah.length - 1) - 0.02));
    }
  };
  addEventListener('scroll', () => { if (!antre) { antre = true; requestAnimationFrame(saatGulir); } }, { passive: true });
  saatGulir();
  keAtas.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));

  // ---------- 5. Gambar kelurahan sedikit miring mengikuti mouse ----------
  const gambar = $('[data-gambar]');
  if (pakaiMouse && !kurangiGerak && gambar) {
    const hero = $('#beranda');
    hero.addEventListener('mousemove', e => {
      const x = e.clientX / innerWidth - 0.5, y = e.clientY / innerHeight - 0.5;
      gambar.style.transform = `perspective(1000px) rotateY(${x * -8}deg) rotateX(${y * 6}deg)`;
    });
    hero.addEventListener('mouseleave', () => (gambar.style.transform = ''));
  }

  // ---------- 6. Menu HP ----------
  const burger = $('[data-burger]'), menuLayar = $('#menu-layar');
  const aturMenu = buka => {
    menuLayar.classList.toggle('buka', buka);
    burger.classList.toggle('buka', buka);
    burger.setAttribute('aria-expanded', buka);
    burger.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
    menuLayar.inert = !buka;
    menuLayar.setAttribute('aria-hidden', !buka);
    document.body.style.overflow = buka ? 'hidden' : '';
  };
  burger.addEventListener('click', () => aturMenu(!menuLayar.classList.contains('buka')));
  $$('a', menuLayar).forEach(a => a.addEventListener('click', () => aturMenu(false)));
  addEventListener('keydown', e => e.key === 'Escape' && aturMenu(false));
  matchMedia('(min-width: 1280px)').addEventListener('change', e => { if (e.matches) aturMenu(false); });

  // ---------- 7. Elemen muncul saat digulir ----------
  const pengamatMuncul = new IntersectionObserver((entri) => {
    entri.forEach(en => {
      if (!en.isIntersecting) return;
      const el = en.target;
      el.style.transitionDelay = (el.dataset.delay || 0) + 'ms';
      el.classList.add('tampil');
      // hapus jeda setelah muncul supaya efek hover tidak ikut tertunda
      setTimeout(() => (el.style.transitionDelay = ''), 1000 + +(el.dataset.delay || 0));
      pengamatMuncul.unobserve(el);
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
  $$('[data-reveal]').forEach(el => pengamatMuncul.observe(el));

  // ---------- 8. Angka berhitung ----------
  const hitung = el => {
    const target = +el.dataset.hitung, durasi = 1800, mulai = performance.now();
    const jalan = t => {
      const p = Math.min(1, (t - mulai) / durasi);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 4)));
      if (p < 1) requestAnimationFrame(jalan);
    };
    kurangiGerak ? (el.textContent = target) : requestAnimationFrame(jalan);
  };
  const pengamatAngka = new IntersectionObserver(entri => entri.forEach(en => {
    if (en.isIntersecting) { hitung(en.target); pengamatAngka.unobserve(en.target); }
  }), { threshold: 0.6 });
  $$('[data-hitung]').forEach(el => pengamatAngka.observe(el));

  // ---------- 9. Menu aktif sesuai bagian yang terlihat ----------
  const tautan = $$('[data-nav]');
  const pengamatBagian = new IntersectionObserver(entri => entri.forEach(en => {
    if (en.isIntersecting) tautan.forEach(a => a.classList.toggle('aktif', a.dataset.nav === en.target.id));
  }), { rootMargin: '-45% 0px -50% 0px' });
  tautan.forEach(a => { const s = document.getElementById(a.dataset.nav); s && pengamatBagian.observe(s); });

  // ---------- 10. Kartu miring 3D + sorotan cahaya ----------
  if (pakaiMouse && !kurangiGerak) {
    $$('[data-tilt]').forEach(k => {
      k.addEventListener('mousemove', e => {
        const r = k.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
        k.style.setProperty('--x', px * 100 + '%');
        k.style.setProperty('--y', py * 100 + '%');
        k.style.transform = `rotateX(${(0.5 - py) * 7}deg) rotateY(${(px - 0.5) * 7}deg) translateY(-6px)`;
      });
      k.addEventListener('mouseleave', () => (k.style.transform = ''));
    });

    // ---------- 11. Tombol magnet ----------
    $$('[data-magnet]').forEach(b => {
      b.addEventListener('mousemove', e => {
        const r = b.getBoundingClientRect();
        const x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2;
        b.style.transform = `translate(${x * 0.25}px, ${y * 0.35}px)`;
      });
      b.addEventListener('mouseleave', () => (b.style.transform = ''));
    });
  }

  // ---------- 12. Partikel cahaya (aktif kalau ada <canvas id="debu">) ----------
  const kanvas = $('#debu');
  if (kanvas && !kurangiGerak) {
    const ctx = kanvas.getContext('2d');
    let w, h, partikel = [], terlihat = true;
    const dpr = Math.min(devicePixelRatio || 1, 2);
    const ukur = () => {
      w = kanvas.clientWidth; h = kanvas.clientHeight;
      kanvas.width = w * dpr; kanvas.height = h * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      const jumlah = Math.round(Math.min(55, w / 22));
      partikel = Array.from({ length: jumlah }, () => buat(true));
    };
    const buat = (acak) => ({
      x: Math.random() * w, y: acak ? Math.random() * h : h + 10,
      r: Math.random() * 1.8 + 0.4, vy: Math.random() * 0.35 + 0.1,
      vx: (Math.random() - 0.5) * 0.2, a: Math.random() * 0.5 + 0.15, f: Math.random() * Math.PI * 2, biru: Math.random() < 0.5,
    });
    const gambar = () => {
      if (terlihat) {
        ctx.clearRect(0, 0, w, h);
        partikel.forEach((p, i) => {
          p.y -= p.vy; p.f += 0.02; p.x += p.vx + Math.sin(p.f) * 0.15;
          if (p.y < -10) partikel[i] = buat(false);
          const kedip = p.a * (0.6 + Math.sin(p.f * 2) * 0.4);
          ctx.beginPath();
          ctx.fillStyle = p.biru ? `rgba(147,197,253,${kedip})` : `rgba(255,255,255,${kedip})`;
          ctx.shadowColor = 'rgba(147,197,253,.9)'; ctx.shadowBlur = 8;
          ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
          ctx.fill();
        });
      }
      requestAnimationFrame(gambar);
    };
    new IntersectionObserver(([en]) => (terlihat = en.isIntersecting)).observe(kanvas);
    addEventListener('resize', ukur);
    ukur(); gambar();
  }

  // ---------- 13. Jendela pop-up berita ----------
  const dialogBerita = $('#dialog-berita');
  if (dialogBerita) {
    $$('[data-buka-berita]').forEach(tombol => tombol.addEventListener('click', () => {
      const isi = document.getElementById('berita-' + tombol.dataset.bukaBerita);
      $('[data-isi-berita]', dialogBerita).replaceChildren(isi.content.cloneNode(true));
      dialogBerita.showModal();
    }));
    // klik di luar kotak = tutup
    dialogBerita.addEventListener('click', e => { if (e.target === dialogBerita) dialogBerita.close(); });
  }

  // ---------- Cari layanan dan filter seksi (halaman /layanan) ----------
  const cariLayanan = document.querySelector('#cari-jenis-layanan');
  const infoLayanan = document.querySelector('[data-hasil-layanan]');
  const kosongLayanan = document.querySelector('[data-kosong-layanan]');
  const saring = document.querySelector('[data-saring-seksi]');
  const normalisasi = teks => String(teks || '').toLocaleLowerCase('id').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ijin/g, 'izin').trim();
  const terapkanFilter = () => {
    const seksi = saring?.querySelector('button[data-seksi][aria-pressed="true"]')?.dataset.seksi || '';
    const kata = normalisasi(cariLayanan?.value);
    const daftar = document.querySelectorAll('#daftar-jenis-layanan [data-kartu-seksi]');
    let terlihat = 0;
    daftar.forEach(k => {
      const cocok = (!seksi || k.dataset.kartuSeksi === seksi) && (!kata || normalisasi(k.textContent).includes(kata));
      k.hidden = !cocok;
      k.style.display = cocok ? '' : 'none';
      if (cocok) { terlihat++; k.classList.add('tampil'); }
    });
    if (kosongLayanan) kosongLayanan.hidden = terlihat !== 0 || daftar.length === 0;
    if (infoLayanan) infoLayanan.textContent = kata || seksi ? `${terlihat} layanan ditemukan` : '';
  };
  cariLayanan?.addEventListener('input', terapkanFilter);
  if (saring) {
    saring.addEventListener('click', e => {
      const tombol = e.target.closest('button[data-seksi]');
      if (!tombol) return;
      saring.querySelectorAll('button[data-seksi]').forEach(b => b.setAttribute('aria-pressed', b === tombol ? 'true' : 'false'));
      terapkanFilter();
    });
  }
})();
