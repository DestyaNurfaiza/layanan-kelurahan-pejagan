// =====================================================
//  JavaScript kecil untuk interaksi halaman
// =====================================================
document.addEventListener('DOMContentLoaded', () => {

  // MP4 dikirim langsung ke penyimpanan menggunakan izin sementara milik sesi ini.
  const videoTicket = document.querySelector('[data-video-upload]');
  if (videoTicket) {
    const form = videoTicket.form;
    const input = form.querySelector('#video_file');
    const status = form.querySelector('[data-nama-file="video_file"]');
    let busy = false;
    form.addEventListener('submit', async e => {
      if (!input.files.length) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      if (busy || !form.reportValidity()) return;
      const file = input.files[0];
      if (file.type !== 'video/mp4' || file.size > 20 * 1024 * 1024 || file.size < 12) {
        status.textContent = 'Pilih video MP4 yang valid, maksimal 20 MB.';
        return;
      }
      busy = true;
      const btn = form.querySelector('[data-submit]');
      const label = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Mengunggah video...';
      try {
        const response = await fetch(videoTicket.dataset.videoUpload, {
          method: 'POST', credentials: 'same-origin',
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
          body: JSON.stringify({size: file.size, type: file.type}),
        });
        const ticket = await response.json();
        if (!response.ok) throw new Error(ticket.message || 'Unggahan belum dapat disiapkan.');
        const body = new FormData();
        body.append('cacheControl', '3600');
        body.append('', file);
        const upload = await fetch(ticket.url, {method: 'PUT', body, headers: {'x-upsert': 'false'}});
        if (!upload.ok) throw new Error('Video gagal diunggah. Periksa koneksi lalu coba lagi.');
        videoTicket.value = ticket.id;
        input.value = '';
        status.textContent = 'Video selesai diunggah. Menyimpan berita...';
        btn.disabled = false;
        form.requestSubmit();
      } catch (error) {
        status.textContent = error.message;
        btn.disabled = false;
        btn.textContent = label;
      } finally { busy = false; }
    }, true);
  }

  // ---------- Menu HP ----------
  const tombolMenu = document.querySelector('[data-menu-toggle]');
  const menu = document.querySelector('[data-menu]');
  if (tombolMenu && menu) {
    tombolMenu.addEventListener('click', () => {
      const buka = menu.classList.toggle('hidden') === false;
      tombolMenu.setAttribute('aria-expanded', buka);
    });
    menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => menu.classList.add('hidden')));
  }

  // ---------- Tutup pesan ----------
  document.querySelectorAll('[data-tutup-alert]').forEach(btn =>
    btn.addEventListener('click', () => btn.closest('[data-alert]').remove())
  );

  // ---------- Tab Warga / Pegawai di halaman login ----------
  const tabs = document.querySelectorAll('[data-tab]');
  const inputPeran = document.querySelector('[data-input-peran]');
  tabs.forEach(tab => tab.addEventListener('click', () => {
    const peran = tab.dataset.tab;
    if (inputPeran) inputPeran.value = peran;
    // Tampilan tab aktif diatur kelas Tailwind "aria-selected:..." di login.php
    tabs.forEach(t => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
    document.querySelectorAll('[data-hanya]').forEach(el =>
      el.classList.toggle('hidden', el.dataset.hanya !== peran)
    );
    history.replaceState(null, '', '?peran=' + peran);
  }));

  // ---------- Tampil / sembunyikan kata sandi ----------
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      const lihat = input.type === 'password';
      input.type = lihat ? 'text' : 'password';
      btn.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      btn.classList.toggle('text-biru-700', lihat);
    });
  });

  // ---------- Indikator kekuatan kata sandi ----------
  const inputKuat = document.querySelector('[data-strength]');
  if (inputKuat) {
    const batang = document.querySelectorAll('[data-strength-bar] span');
    const teks = document.querySelector('[data-strength-text]');
    const level = [
      { warna: 'bg-red-400',   label: 'Lemah' },
      { warna: 'bg-amber-400', label: 'Cukup' },
      { warna: 'bg-biru-400', label: 'Kuat' },
      { warna: 'bg-biru-600', label: 'Sangat kuat' },
    ];
    inputKuat.addEventListener('input', () => {
      const v = inputKuat.value;
      let skor = 0;
      if (v.length >= 8) skor++;
      if (/[a-z]/i.test(v) && /\d/.test(v)) skor++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) skor++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) skor++;
      batang.forEach((b, i) => {
        b.className = 'h-1.5 rounded-full ' + (i < skor ? level[skor - 1].warna : 'bg-slate-200');
      });
      teks.textContent = v === '' ? 'Minimal 8 karakter, berisi huruf dan angka.'
        : (v.length < 8 ? 'Terlalu pendek (minimal 8 karakter)' : level[Math.max(skor - 1, 0)].label);
    });
  }

  // ---------- Cek konfirmasi kata sandi ----------
  document.querySelectorAll('[data-confirm]').forEach(input => {
    const asli = document.getElementById(input.dataset.confirm);
    const info = input.closest('div').parentElement.querySelector('[data-confirm-text]');
    const cek = () => {
      if (!info || input.value === '') { info?.classList.add('hidden'); return; }
      const sama = input.value === asli.value;
      info.classList.remove('hidden');
      info.textContent = sama ? '✓ Kata sandi sama' : 'Kata sandi belum sama';
      info.className = 'mt-1 text-xs ' + (sama ? 'text-biru-700' : 'text-red-600');
    };
    input.addEventListener('input', cek);
    asli.addEventListener('input', cek);
  });

  // ---------- NIK hanya angka, 16 digit ----------
  document.querySelectorAll('[data-nik]').forEach(input => {
    const info = document.querySelector('[data-nik-info]');
    const perbarui = () => {
      input.value = input.value.replace(/\D/g, '').slice(0, 16);
      if (info) {
        info.textContent = input.value.length + '/16 digit';
        info.className = 'mt-1 text-xs ' + (input.value.length === 16 ? 'text-biru-700' : 'text-slate-500');
      }
    };
    input.addEventListener('input', perbarui);
    perbarui();
  });

  // ---------- Cegah klik ganda saat kirim formulir ----------
  document.querySelectorAll('[data-form]').forEach(form => {
    form.addEventListener('submit', e => {
      const kosong = [...form.querySelectorAll('[required]')].find(i => !i.value.trim());
      if (kosong) { e.preventDefault(); kosong.focus(); kosong.classList.add('border-red-400'); return; }
      const btn = form.querySelector('[data-submit]');
      if (btn) { btn.disabled = true; btn.textContent = 'Memproses...'; }
    });
  });

  // ---------- Toggle rentang tanggal khusus pada filter pengajuan ----------
  const selectPeriode = document.querySelector('[data-periode-filter]');
  if (selectPeriode) {
    const wadahKustom = document.querySelector('[data-rentang-kustom]');
    const perbaruiKustom = () => {
      wadahKustom?.classList.toggle('hidden', selectPeriode.value !== 'kustom');
    };
    selectPeriode.addEventListener('change', perbaruiKustom);
    perbaruiKustom();
  }

  // ---------- Toggle wilayah RT pada form akun RT/RW ----------
  const pilihRoleRtRw = document.querySelector('[data-role-rtrw]');
  if (pilihRoleRtRw) {
    const wadahRt = document.querySelector('[data-wadah-rt]');
    const inputRt = wadahRt?.querySelector('input[name="rt"]');
    const perbaruiRt = () => {
      const isRt = pilihRoleRtRw.value === 'rt';
      wadahRt?.classList.toggle('hidden', !isRt);
      if (inputRt) inputRt.required = isRt;
    };
    pilihRoleRtRw.addEventListener('change', perbaruiRt);
    perbaruiRt();
  }

  // ---------- Auto-save draft formulir pengajuan ----------
  const draftForm = document.querySelector('form[data-draft-save-url]');
  if (draftForm) {
    const statusEl = document.getElementById('draft-status');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const draftSaveUrl = draftForm.dataset.draftSaveUrl;
    const draftUploadBase = draftForm.dataset.draftUploadUrl;
    const draftDeleteUrl = draftForm.dataset.draftDeleteUrl;
    const draftPreviewUrl = draftForm.dataset.draftPreviewUrl;
    const pemohonId = draftForm.dataset.pemohonId || '';

    let saveTimer = null;
    let pendingRequests = 0;
    let isSubmitting = false;

    draftForm.addEventListener('submit', e => {
      if (pendingRequests > 0) {
        e.preventDefault();
        e.stopImmediatePropagation();
        setStatus('Tunggu hingga semua berkas selesai diunggah sebelum mengirim.', true);
      }
    }, true);

    window.addEventListener('beforeunload', e => {
      if (pendingRequests > 0 && !isSubmitting) {
        e.preventDefault();
        e.returnValue = '';
      }
    });

    const setStatus = (msg, error = false) => {
      if (!statusEl) return;
      statusEl.textContent = msg;
      statusEl.className = 'text-xs font-medium ' + (error ? 'text-red-600' : 'text-slate-500');
    };

    const collectFormData = () => {
      const layananInput = draftForm.querySelector('input[name="layanan"]');
      const editInput = draftForm.querySelector('input[name="edit"]');
      const keperluanEl = draftForm.querySelector('#keperluan');
      const isian = {};

      draftForm.querySelectorAll('[name^="isian["]').forEach(el => {
        if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
        const mWaris = el.name.match(/^isian\[([^\]]+)\]\[([^\]]+)\]\[([^\]]+)\]$/);
        if (mWaris) {
          const [, kode, idx, field] = mWaris;
          if (!isian[kode] || typeof isian[kode] !== 'object') isian[kode] = {};
          if (!isian[kode][idx]) isian[kode][idx] = {};
          isian[kode][idx][field] = el.value;
          return;
        }
        const mSimple = el.name.match(/^isian\[([^\]]+)\]$/);
        if (mSimple) {
          isian[mSimple[1]] = el.value;
        }
      });

      return {
        layanan_id: layananInput ? layananInput.value : null,
        pengajuan_id: editInput ? editInput.value : null,
        pemohon_id: pemohonId || null,
        keperluan: keperluanEl ? keperluanEl.value : '',
        isian,
      };
    };

    const runSaveDraft = () => {
      if (isSubmitting) return;
      const payload = collectFormData();
      if (!payload.layanan_id && !payload.pengajuan_id) return;

      pendingRequests++;
      setStatus('Menyimpan draft...');
      fetch(draftSaveUrl, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
      })
        .then(r => r.json())
        .then(json => {
          if (json.success) {
            const draftIdInput = document.getElementById('draft-id');
            if (draftIdInput && json.draft_id) draftIdInput.value = json.draft_id;
            setStatus('Draft tersimpan otomatis');
          } else {
            setStatus(json.error || 'Gagal menyimpan draft', true);
          }
        })
        .catch(() => setStatus('Gagal menyimpan draft', true))
        .finally(() => { pendingRequests = Math.max(0, pendingRequests - 1); });
    };

    const scheduleSave = () => {
      clearTimeout(saveTimer);
      saveTimer = setTimeout(runSaveDraft, 850);
    };

    draftForm.addEventListener('input', e => {
      const t = e.target;
      if (t.type === 'file' || t.name === 'setuju') return;
      scheduleSave();
    });
    draftForm.addEventListener('change', e => {
      const t = e.target;
      if (t.type === 'file' || t.name === 'setuju') return;
      scheduleSave();
    });
    draftForm.addEventListener('submit', () => {
      isSubmitting = true;
      clearTimeout(saveTimer);
    });

    const attachDeleteHandler = (btn, labelEl, inputEl, syaratLabel) => {
      btn.addEventListener('click', () => {
        const draftId = document.getElementById('draft-id')?.value;
        if (!draftId) return;
        pendingRequests++;
        setStatus('Menghapus berkas draft...');
        fetch(draftDeleteUrl, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ draft_id: draftId, syarat: syaratLabel }),
        })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              if (labelEl) {
                labelEl.textContent = 'Belum ada file';
                labelEl.className = 'block text-xs text-slate-400';
              }
              if (inputEl) inputEl.value = '';
              btn.remove();
              setStatus('Berkas draft dihapus');
            } else {
              setStatus(res.error || 'Gagal menghapus berkas draft', true);
            }
          })
          .catch(() => setStatus('Gagal menghapus berkas draft', true))
          .finally(() => { pendingRequests = Math.max(0, pendingRequests - 1); });
      });
    };

    draftForm.querySelectorAll('button[data-draft-delete]').forEach(btn => {
      const syaratLabel = btn.dataset.syaratHapus || '';
      const inputId = btn.dataset.inputId || '';
      const labelEl = document.querySelector(`[data-nama-file="${inputId}"]`);
      const inputEl = document.getElementById(inputId);
      if (syaratLabel) attachDeleteHandler(btn, labelEl, inputEl, syaratLabel);
    });

    draftForm.querySelectorAll('input[type="file"][data-maks-mb]').forEach(input => {
      const label = document.querySelector(`[data-nama-file="${input.id}"]`);
      const row = input.closest('[data-syarat]');
      const syaratLabel = row?.dataset?.syarat || '';
      if (!syaratLabel) return;

      input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;

        const maxBytes = parseFloat(input.dataset.maksMb) * 1024 * 1024;
        if (file.size > maxBytes) {
          input.value = '';
          if (label) {
            label.textContent = `Terlalu besar (maks ${input.dataset.maksMb} MB)`;
            label.className = 'block text-xs font-semibold text-red-600';
          }
          setStatus('Ukuran berkas melebihi batas', true);
          return;
        }

        if (label) {
          label.textContent = `${file.name} (mengunggah...)`;
          label.className = 'block text-xs font-semibold text-biru-700';
        }

        const layananInput = draftForm.querySelector('input[name="layanan"]');
        const editInput = draftForm.querySelector('input[name="edit"]');
        const formData = new FormData();
        formData.append('file', file);
        if (layananInput) formData.append('layanan_id', layananInput.value);
        if (editInput) formData.append('pengajuan_id', editInput.value);
        if (pemohonId) formData.append('pemohon_id', pemohonId);

        const uploadUrl = draftUploadBase.replace('__SYARAT__', encodeURIComponent(syaratLabel));
        pendingRequests++;
        setStatus('Mengunggah berkas...');

        fetch(uploadUrl, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
          body: formData,
        })
          .then(r => r.json())
          .then(json => {
            if (json.success) {
              // Berkas sudah tersimpan di draft. Jangan kirim ulang seluruh berkas
              // pada POST pengajuan karena gabungannya dapat melampaui batas Vercel.
              input.value = '';
              const draftIdInput = document.getElementById('draft-id');
              if (draftIdInput && json.draft_id) draftIdInput.value = json.draft_id;
              if (label) {
                label.textContent = '✓ ' + json.meta.nama_asli + ' ';
                label.className = 'block text-xs font-semibold text-emerald-700';
                if (draftPreviewUrl && json.draft_id) {
                  const previewLink = document.createElement('a');
                  previewLink.href = `${draftPreviewUrl}?draft_id=${encodeURIComponent(json.draft_id)}&syarat=${encodeURIComponent(syaratLabel)}`;
                  previewLink.target = '_blank';
                  previewLink.rel = 'noopener';
                  previewLink.textContent = '· Lihat';
                  previewLink.className = 'text-biru-700 underline';
                  label.appendChild(previewLink);
                }
              }
              const existingBtn = row.querySelector('button[data-draft-delete]');
              if (existingBtn) existingBtn.remove();
              const deleteBtn = document.createElement('button');
              deleteBtn.type = 'button';
              deleteBtn.textContent = 'Hapus berkas draft';
              deleteBtn.className = 'mt-1 text-xs font-semibold text-red-600 underline';
              deleteBtn.setAttribute('data-draft-delete', '1');
              attachDeleteHandler(deleteBtn, label, input, syaratLabel);
              label?.parentElement?.appendChild(deleteBtn);
              setStatus('Draft tersimpan otomatis');
            } else {
              if (label) {
                label.textContent = json.error || 'Gagal mengunggah berkas';
                label.className = 'block text-xs font-semibold text-red-600';
              }
              setStatus(json.error || 'Gagal mengunggah berkas', true);
            }
          })
          .catch(() => {
            if (label) {
              label.textContent = 'Gagal mengunggah berkas';
              label.className = 'block text-xs font-semibold text-red-600';
            }
            setStatus('Gagal mengunggah berkas', true);
          })
          .finally(() => { pendingRequests = Math.max(0, pendingRequests - 1); });
      });
    });
  }

  // ---------- Sidebar pegawai (HP) ----------

  const sidebar = document.querySelector('[data-sidebar]');
  const tirai = document.querySelector('[data-tutup-sidebar]');
  const aturSidebar = buka => {
    sidebar?.classList.toggle('-translate-x-full', !buka);
    tirai?.classList.toggle('hidden', !buka);
  };
  document.querySelector('[data-buka-sidebar]')?.addEventListener('click', () => aturSidebar(true));
  tirai?.addEventListener('click', () => aturSidebar(false));

  // ---------- Daftar ahli waris: tambah / hapus baris ----------
  document.querySelectorAll('[data-ahli-waris]').forEach(wadah => {
    const daftar = wadah.querySelector('[data-baris-wadah]');
    const contoh = wadah.querySelector('template');
    const nomori = () => daftar.querySelectorAll('[data-nomor]').forEach((n, i) => (n.textContent = i + 1));
    const tambah = () => {
      const indeks = Date.now() + Math.floor(Math.random() * 1000);
      daftar.insertAdjacentHTML('beforeend', contoh.innerHTML.replaceAll('__i__', indeks));
      nomori();
    };
    wadah.querySelector('[data-tambah-baris]').addEventListener('click', tambah);
    daftar.addEventListener('click', e => {
      const tombol = e.target.closest('[data-hapus-baris]');
      if (!tombol) return;
      if (daftar.querySelectorAll('[data-baris]').length <= 1) return; // minimal satu baris
      tombol.closest('[data-baris]').remove();
      nomori();
    });
    if (!daftar.querySelector('[data-baris]')) tambah();
  });

  // ---------- Nama file yang dipilih + cek ukuran ----------
  document.querySelectorAll('input[type=file][data-maks-mb]').forEach(input => {
    const label = document.querySelector(`[data-nama-file="${input.id}"]`);
    input.addEventListener('change', () => {
      const f = input.files[0];
      if (!f) return;
      const maks = parseFloat(input.dataset.maksMb) * 1024 * 1024;
      if (f.size > maks) {
        input.value = '';
        if (label) { label.textContent = `Terlalu besar (maks ${input.dataset.maksMb} MB)`; label.className = 'text-xs font-semibold text-red-600'; }
        return;
      }
      if (label) { label.textContent = '✓ ' + f.name; label.className = 'text-xs font-semibold text-emerald-700'; }
      // pratinjau gambar (kalau ada wadahnya)
      const prev = document.querySelector(`[data-pratinjau="${input.id}"]`);
      if (prev && f.type.startsWith('image/')) { prev.src = URL.createObjectURL(f); prev.classList.remove('hidden'); }
    });
  });

  // ---------- Konfirmasi sebelum aksi penting ----------
  document.querySelectorAll('[data-konfirmasi]').forEach(el => {
    el.addEventListener('submit', e => { if (!confirm(el.dataset.konfirmasi)) e.preventDefault(); });
  });

  // ---------- Tombol aksi pegawai: tampilkan kolom catatan ----------
  document.querySelectorAll('[data-pilih-aksi]').forEach(tombol => {
    tombol.addEventListener('click', () => {
      document.querySelectorAll('[data-panel-aksi]').forEach(p => p.classList.toggle('hidden', p.dataset.panelAksi !== tombol.dataset.pilihAksi));
      document.querySelector(`[data-panel-aksi="${tombol.dataset.pilihAksi}"] textarea`)?.focus();
    });
  });

  // =====================================================================
  //  LONCENG NOTIFIKASI: diperbarui otomatis tiap 20 detik
  // =====================================================================
  const lonceng = document.querySelector('[data-lonceng]');
  if (lonceng) {
    const tombol    = lonceng.querySelector('[data-lonceng-tombol]');
    const ikon      = lonceng.querySelector('[data-lonceng-ikon]');
    const angka     = lonceng.querySelector('[data-lonceng-jumlah]');
    const panel     = lonceng.querySelector('[data-lonceng-panel]');
    const daftar    = lonceng.querySelector('[data-lonceng-daftar]');
    const tombolIzin = lonceng.querySelector('[data-lonceng-izin]');
    const wadahToast = document.querySelector('[data-toast-wadah]');
    const judulAsli = document.title;
    let terakhir = parseInt(lonceng.dataset.terakhir || '0', 10);
    const warna = { info: 'bg-biru-100 text-biru-700', sukses: 'bg-emerald-100 text-emerald-700', peringatan: 'bg-orange-100 text-orange-700', bahaya: 'bg-red-100 text-red-700' };
    const bisaNotifBrowser = 'Notification' in window;

    // Buat elemen dengan aman (teks tidak pernah dianggap HTML)
    const el = (tag, kelas, teks) => { const e = document.createElement(tag); if (kelas) e.className = kelas; if (teks != null) e.textContent = teks; return e; };

    const tampilkanAngka = n => {
      angka.textContent = n > 9 ? '9+' : n;
      angka.classList.toggle('hidden', n === 0);
      document.title = n ? `(${n}) ${judulAsli}` : judulAsli;
    };

    const isiDaftar = items => {
      daftar.replaceChildren();
      if (!items.length) { daftar.append(el('p', 'p-6 text-center text-sm text-slate-400', 'Belum ada notifikasi.')); return; }
      items.forEach(n => {
        const a = el('a', 'flex gap-3 border-b border-slate-100 px-4 py-3 last:border-0 hover:bg-slate-50' + (n.dibaca ? '' : ' bg-biru-50/60'));
        a.href = n.tautan;
        a.append(el('span', 'mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ' + (n.dibaca ? 'bg-transparent' : 'bg-biru-600')));
        const isi = el('span', 'min-w-0 flex-1');
        const baris = el('span', 'flex items-center gap-2');
        baris.append(el('span', 'rounded-full px-2 py-0.5 text-[10px] font-bold ' + (warna[n.jenis] || warna.info), n.judul));
        baris.append(el('span', 'ml-auto shrink-0 text-[11px] text-slate-400', n.waktu));
        isi.append(baris, el('span', 'mt-1 block text-sm leading-snug text-slate-700', n.pesan));
        a.append(isi);
        daftar.append(a);
      });
    };

    const toast = n => {
      const kotak = el('a', 'pointer-events-auto flex gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl transition duration-300 translate-y-4 opacity-0');
      kotak.href = n.tautan;
      const bulat = el('span', 'grid h-9 w-9 shrink-0 place-items-center rounded-full ' + (warna[n.jenis] || warna.info));
      bulat.innerHTML = ikon.outerHTML; bulat.firstChild.setAttribute('class', 'h-4 w-4');
      const isi = el('span', 'min-w-0');
      isi.append(el('span', 'block text-sm font-bold text-slate-800', n.judul), el('span', 'mt-0.5 block text-sm text-slate-600', n.pesan));
      kotak.append(bulat, isi);
      wadahToast.append(kotak);
      requestAnimationFrame(() => kotak.classList.remove('translate-y-4', 'opacity-0'));
      setTimeout(() => { kotak.classList.add('opacity-0'); setTimeout(() => kotak.remove(), 300); }, 8000);

      // Notifikasi browser kalau tab sedang tidak dilihat
      if (bisaNotifBrowser && Notification.permission === 'granted' && document.hidden) {
        const nb = new Notification(n.judul, { body: n.pesan, tag: 'notif-' + n.id });
        nb.onclick = () => { window.focus(); location.href = n.tautan; };
      }
      // goyangkan lonceng
      ikon.animate([{ transform: 'rotate(0)' }, { transform: 'rotate(18deg)' }, { transform: 'rotate(-14deg)' }, { transform: 'rotate(8deg)' }, { transform: 'rotate(0)' }], { duration: 700 });
    };

    // Perbarui isi halaman (dasbor, daftar, detail) tanpa memuat ulang, supaya status terbaru langsung tampil
    const segarkanIsi = async () => {
      const utama = document.querySelector('main[data-segarkan]');
      if (!utama) return;
      try {
        const r = await fetch(location.href, { credentials: 'same-origin' });
        const baru = new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('main[data-segarkan]');
        if (baru) utama.innerHTML = baru.innerHTML;
      } catch (e) { /* abaikan */ }
    };

    let sedangAmbil = false;
    const ambil = async (pertama = false) => {
      if (sedangAmbil) return;
      sedangAmbil = true;
      try {
        const r = await fetch(lonceng.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) return;
        const data = await r.json();
        tampilkanAngka(data.belum);
        isiDaftar(data.daftar);
        const baru = data.daftar.filter(n => n.id > terakhir && !n.dibaca).reverse();
        if (!pertama) baru.forEach(toast);
        if (!pertama && baru.length) segarkanIsi();
        terakhir = Math.max(terakhir, ...data.daftar.map(n => n.id));
      } catch (e) { /* jaringan putus: coba lagi di putaran berikutnya */ }
      finally { sedangAmbil = false; }
    };

    ambil(true);
    setInterval(() => { if (!document.hidden || (bisaNotifBrowser && Notification.permission === 'granted')) ambil(); }, 20000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) ambil(); });

    // Pertahankan panel di dalam layar, termasuk ketika lonceng berada jauh dari tepi kanan.
    const aturPosisiPanel = () => {
      panel.style.transform = '';
      daftar.style.maxHeight = '';
      const batas = panel.getBoundingClientRect();
      const geser = Math.min(Math.max(16 - batas.left, 0), innerWidth - 16 - batas.right);
      panel.style.transform = `translateX(${geser}px)`;
      const tinggiLain = panel.offsetHeight - daftar.offsetHeight;
      const batasDaftar = parseFloat(getComputedStyle(daftar).maxHeight);
      daftar.style.maxHeight = Math.min(batasDaftar, Math.max(0, innerHeight - batas.top - 16 - tinggiLain)) + 'px';
    };
    window.addEventListener('resize', () => { if (!panel.classList.contains('hidden')) aturPosisiPanel(); });

    // Buka / tutup panel
    tombol.addEventListener('click', e => {
      e.stopPropagation();
      panel.classList.toggle('hidden');
      if (!panel.classList.contains('hidden')) {
        ambil();
        tombolIzin.classList.toggle('hidden', !(bisaNotifBrowser && Notification.permission === 'default'));
        aturPosisiPanel();
      }
    });
    document.addEventListener('click', e => { if (!lonceng.contains(e.target)) panel.classList.add('hidden'); });

    tombolIzin.addEventListener('click', async () => {
      const izin = await Notification.requestPermission();
      tombolIzin.classList.add('hidden');
      if (izin === 'granted') new Notification('Notifikasi aktif', { body: 'Kabar status surat akan muncul di sini.' });
    });

    lonceng.querySelector('[data-lonceng-baca-semua]').addEventListener('click', async () => {
      const data = new FormData();
      data.append('_token', lonceng.dataset.csrf); data.append('aksi', 'baca_semua'); data.append('ajax', '1');
      await fetch(lonceng.dataset.aksi, { method: 'POST', body: data, credentials: 'same-origin' });
      ambil();
    });
  }
});
