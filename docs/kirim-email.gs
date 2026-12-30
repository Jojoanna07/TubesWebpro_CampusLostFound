/**
 * Pengirim email Campus Lost & Found (Google Apps Script).
 * Dipasang di https://script.google.com memakai akun Gmail yang menjadi pengirim.
 * Website di Railway memanggil script ini lewat HTTPS, karena Railway paket Free memblokir SMTP.
 *
 * 1. Tempel seluruh kode ini, simpan, lalu jalankan fungsi `siapkan` satu kali dan beri izin.
 *    Kode rahasianya muncul di Execution log. Jangan dibagikan; isi langsung ke Railway.
 * 2. Deploy > New deployment > Web app, "Execute as: Me", "Who has access: Anyone".
 *    Kalau kode ini diubah lagi: Deploy > Manage deployments > Edit > New version (URL-nya tetap sama).
 * 3. Di Railway isi GMAIL_SCRIPT_URL (Web app URL) dan GMAIL_SCRIPT_SECRET (kode rahasia).
 */
function siapkan() {
  const simpanan = PropertiesService.getScriptProperties();
  let rahasia = simpanan.getProperty('RAHASIA');
  if (!rahasia) {
    rahasia = (Utilities.getUuid() + Utilities.getUuid()).replace(/-/g, '');
    simpanan.setProperty('RAHASIA', rahasia);
  }
  console.log('GMAIL_SCRIPT_SECRET = ' + rahasia);
  console.log('Sisa kuota email hari ini: ' + MailApp.getRemainingDailyQuota());
}

function doPost(e) {
  const jawab = (isi) => ContentService.createTextOutput(JSON.stringify(isi)).setMimeType(ContentService.MimeType.JSON);
  try {
    const data = JSON.parse(e.postData.contents);
    const rahasia = PropertiesService.getScriptProperties().getProperty('RAHASIA');
    if (!rahasia || data.rahasia !== rahasia) return jawab({ ok: false, pesan: 'Kode rahasia salah' });
    if (!/^[^\s@,;]+@[^\s@,;]+$/.test(data.ke)) return jawab({ ok: false, pesan: 'Alamat tujuan tidak valid' });

    MailApp.sendEmail({ to: data.ke, subject: data.judul, body: data.teks, htmlBody: data.html, name: 'Campus Lost & Found' });
    return jawab({ ok: true });
  } catch (err) {
    return jawab({ ok: false, pesan: String(err) });
  }
}
