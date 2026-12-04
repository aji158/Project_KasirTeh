---
name: feedback-ui-design
description: UI wajib mengikuti tone warna dan bentuk komponen dari docs/ui/; penyesuaian kecil dicatat di IMPLEMENTATION_PLAN.md
metadata:
  type: feedback
---

Semua view wajib mengacu desain referensi di `docs/ui/` untuk palet warna, radius sudut, shadow, ukuran font, padding, dan bentuk komponen (tombol, kartu, modal, input, badge, bottom nav).

**Why:** Desain di docs/ui/ adalah standar visual produk; penyimpangan tanpa alasan teknis menciptakan inkonsistensi UI.

**How to apply:** Sebelum menulis view, cek desain referensi di docs/ui/ untuk komponen yang bersangkutan. Jika ada penyesuaian kecil karena kebutuhan teknis (responsive, kompatibilitas framework), catat di tabel penyesuaian di `docs/IMPLEMENTATION_PLAN.md` bagian 5.
