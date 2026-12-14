// assets/js/cctv-manager.js — Mesin Pengelola Multi-Kamera CCTV & Deteksi APD AI SIGAP PROTECT

window.SIGAPCctv = (function() {
  const DEFAULT_CAMERAS = [
    {
      id: 'CAM-01',
      nomor: 1,
      defaultNamaTempat: 'Area Konstruksi Barat',
      lokasiDetail: 'Proyek Gedung A (Area Bekisting & Pengecoran Lantai 3)',
      pekerjaId: 'WRK-001',
      aiEngine: 'YOLOv8 APD Classifier (Stream 01)',
      areaCode: 'Sektor B2',
      subtext: 'Pemantauan bekisting, struktur scaffolding & pengecoran',
      accentColor: '#F97316',
      boxPositions: {
        helm: { top: '16%', left: '42%', width: '16%', height: '22%' },
        rompi: { top: '39%', left: '38%', width: '24%', height: '32%' },
        sepatu: { top: '72%', left: '40%', width: '20%', height: '18%' }
    
  ,
    {
      id: 'CAM-02',
      nomor: 2,
      defaultNamaTempat: 'Area Fabrikasi & Pengelasan',
      lokasiDetail: 'Workshop Logam & Perakitan Rangka Baja',
      pekerjaId: 'WRK-002', // Udin Wahyudi
      aiEngine: 'YOLOv8 APD Classifier (Stream 02)',
      areaCode: 'Sektor C1',
      subtext: 'Pengawasan APD welder, pelindung mata & rompi tahan api',
      accentColor: '#EA580C',
      boxPositions: {
        helm: { top: '18%', left: '38%', width: '15%', height: '20%' },
        rompi: { top: '40%', left: '34%', width: '26%', height: '30%' },
        sepatu: { top: '72%', left: '36%', width: '22%', height: '18%' }
    
  ,
    {
      id: 'CAM-03',
      nomor: 3,
      defaultNamaTempat: 'Area Struktur Tinggi & Perancah',
      lokasiDetail: 'Tower Crane & Scaffolding Zona Luar',
      pekerjaId: 'WRK-003',
      aiEngine: 'YOLOv8 APD Classifier (Stream 03)',
      areaCode: 'Sektor A3',
      subtext: 'Deteksi ketinggian, body harness & APD jatuh perancah',
      accentColor: '#D97706',
      boxPositions: {
        helm: { top: '15%', left: '44%', width: '15%', height: '21%' },
        rompi: { top: '38%', left: '40%', width: '23%', height: '31%' },
        sepatu: { top: '71%', left: '42%', width: '19%', height: '19%' }
    
  ,
    {
      id: 'CAM-04',
      nomor: 4,
      defaultNamaTempat: 'Gerbang Masuk & Pos APD',
      lokasiDetail: 'Checkpoint Pos K3 & Pintu Masuk Utama Proyek',
      pekerjaId: 'WRK-005',
      aiEngine: 'YOLOv8 APD Classifier (Stream 04)',
      areaCode: 'Sektor Gate 1',
      subtext: 'Screening awal kepatuhan APD pekerja sebelum memasuki area konstruksi',
      accentColor: '#16A34A',
      boxPositions: {
        helm: { top: '18%', left: '39%', width: '16%', height: '22%' },
        rompi: { top: '41%', left: '35%', width: '25%', height: '31%' },
        sepatu: { top: '74%', left: '37%', width: '21%', height: '18%' }
    
  
  ];

  // Helper Custom Locations Persistence
  function getCustomLocations() {
    try {
      const saved = localStorage.getItem('sigap_custom_cam_locations');
      return saved ? JSON.parse(saved) : {};
   catch(e) {
      return {};
  


  function saveCustomLocations(locations) {
    try {
      localStorage.setItem('sigap_custom_cam_locations', JSON.stringify(locations));
   catch(e) {}


  // Build active CAMERAS array
  const CAMERAS = DEFAULT_CAMERAS.map((c, idx) => {
    const customLocs = getCustomLocations();
    const namaTempat = customLocs[idx] || c.defaultNamaTempat;
    return {
      ...c,
      namaTempat: namaTempat,
      nama: `Kamera 0${c.nomor} — ${namaTempat}`,
      lokasi: `${c.areaCode} — ${namaTempat} (${c.lokasiDetail})`
  ;
);

  /** Terapkan nama tempat kamera pada objek CAMERAS. */
  function applyNamaTempat(idx, namaTempat) {
    const cam = CAMERAS[idx];
    if (!cam || !namaTempat) return;
    cam.namaTempat = namaTempat;
    cam.nama = `Kamera 0${cam.nomor} — ${namaTempat}`;
    cam.lokasi = `${cam.areaCode} — ${namaTempat} (${cam.lokasiDetail})`;


  let _latestDetection = null;

  /**
   * Muat state kamera & nama lokasi dari database (api/kamera.php).
   * Bila gagal, state lokal (localStorage) tetap dipakai sebagai cadangan.
   */
  async function loadFromServer() {
    try {
      const res = await fetch('/sigap-protect/api/kamera.php');
      const data = await res.json().catch(function() { return null; });
      if (!res.ok || !data || data.success === false) {
        throw new Error((data && data.error) || ('HTTP ' + res.status));
    

      const states = (data.data && data.data.states) || {};
      Object.keys(states).forEach(function(key) {
        const st = states[key] || {};
        _cameraStates[key] = {
          missing: Array.isArray(st.missing) ? st.missing : [],
          verified: st.verified || 'pasti',
          pekerjaId: (st.pekerjaId !== undefined && st.pekerjaId !== '') ? st.pekerjaId : null,
          updatedBy: st.updatedBy || 'simulasi',
          latestDetection: st.latestDetection || null,
          confidence: (st.confidence !== undefined && st.confidence !== null) ? st.confidence : null,
          label: st.label || null,
          diterimaPada: st.diterimaPada || null
      ;
    );

      const lokasi = (data.data && data.data.lokasi) || {};
      Object.keys(lokasi).forEach(function(key) {
        applyNamaTempat(parseInt(key, 10), lokasi[key]);
    );

      const latestDet = (data.data && data.data.latestDetection) || null;
      const prevLatestId = _latestDetection ? _latestDetection.id : null;
      _latestDetection = latestDet;

      // Jika ada data deteksi AI YOLO terbaru dan user tidak mengunci ?cam=X di URL,
      // otomatis alihkan tampilan ke kamera yang mendeteksi data AI tersebut
      const params = new URLSearchParams(window.location.search);
      if (!params.has('cam') && latestDet && latestDet.cameraId) {
        const aiIdx = CAMERAS.findIndex(c => c.id === latestDet.cameraId);
        if (aiIdx >= 0 && (prevLatestId === null || prevLatestId !== latestDet.id)) {
          _activeCameraIndex = aiIdx;
      
    

      _serverLoaded = true;
      renderView();
   catch (err) {
      console.warn('[SIGAP] Gagal memuat state kamera dari database:', err);
      if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
        SIGAPSimulator.showToast('Gagal memuat state kamera dari database', 'error');
    
  


  // Helper State Kamera Persistence
  function getStoredCameraStates() {
    try {
      const saved = localStorage.getItem('sigap_camera_states');
      if (saved) {
        const parsed = JSON.parse(saved);
        if (typeof parsed === 'object' && parsed !== null) return parsed;
    
   catch(e) {}
    // Default 1 kesatuan K3:
    // Kamera 01: APD Lengkap (Aditya Pratama)
    // Kamera 02: 1 Kesalahan (Rompi tidak terpasang -> Udin Wahyudi)
    // Kamera 03: APD Lengkap (Rizky Mahendra)
    // Kamera 04: APD Lengkap (Fajar Ramadhan)
    return {
      0: { missing: [], verified: 'pasti', pekerjaId: 'WRK-001' },
      1: { missing: ['rompi'], verified: 'pasti', pekerjaId: 'WRK-002' },
      2: { missing: [], verified: 'pasti', pekerjaId: 'WRK-003' },
      3: { missing: [], verified: 'pasti', pekerjaId: 'WRK-005' }
  ;


  let _cameraStates = getStoredCameraStates();
  let _serverLoaded = false;

  /** Simpan state APD seluruh kamera ke database (api/kamera.php). */
  function saveCameraStates(updatedBy) {
    try {
      localStorage.setItem('sigap_camera_states', JSON.stringify(_cameraStates));
   catch(e) {}

    const body = { states: {}, updatedBy: updatedBy || 'simulasi' };
    CAMERAS.forEach(function(c, idx) {
      const st = _cameraStates[idx] || { missing: [], verified: 'pasti', pekerjaId: c.pekerjaId };
      body.states[idx] = {
        missing: Array.isArray(st.missing) ? st.missing : [],
        verified: st.verified || 'pasti',
        pekerjaId: st.pekerjaId || c.pekerjaId
    ;
  );

    fetch('/sigap-protect/api/kamera.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
  ).catch(function(err) {
      console.warn('[SIGAP] Gagal menyimpan state kamera:', err);
      if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
        SIGAPSimulator.showToast('Gagal menyimpan state kamera ke database', 'error');
    
  );


  /** Simpan nama tempat/lokasi kamera saja ke database. */
  function saveCameraLocations() {
    try {
      const locs = getCustomLocations();
      CAMERAS.forEach(function(c, idx) { locs[idx] = c.namaTempat; });
      saveCustomLocations(locs);
   catch(e) {}

    const lokasi = {};
    CAMERAS.forEach(function(c, idx) { lokasi[idx] = c.namaTempat; });

    fetch('/sigap-protect/api/kamera.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ lokasi: lokasi, updatedBy: 'manual' })
  ).catch(function(err) {
      console.warn('[SIGAP] Gagal menyimpan lokasi kamera:', err);
      if (window.SIGAPSimulator && SIGAPSimulator.showToast) {
        SIGAPSimulator.showToast('Gagal menyimpan lokasi kamera ke database', 'error');
    
  );


  let _activeCameraIndex = 0;
  let _clockInterval = null;

  async function init() {
  await loadFromServer();

  const params = new URLSearchParams(window.location.search);
  const camParam = params.get('cam');
  if (camParam !== null) {
    const parsed = parseInt(camParam);
    if (!isNaN(parsed)) {
      const targetIdx = (parsed >= 1 && parsed <= CAMERAS.length) ? parsed - 1 : parsed;
      if (targetIdx >= 0 && targetIdx < CAMERAS.length) {
        _activeCameraIndex = targetIdx;
    
  
 else if (_latestDetection && _latestDetection.cameraId) {
    const aiIdx = CAMERAS.findIndex(c => c.id === _latestDetection.cameraId);
    if (aiIdx >= 0) {
      _activeCameraIndex = aiIdx;
  
 else {
    const aiIdx = CAMERAS.findIndex((c, idx) => _cameraStates[idx] && _cameraStates[idx].updatedBy === 'ai_cctv');
    if (aiIdx >= 0) {
      _activeCameraIndex = aiIdx;
   else {
      const violatingIdx = CAMERAS.findIndex((c, idx) => _cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0);
      if (violatingIdx >= 0) {
        _activeCameraIndex = violatingIdx;
    
  


  startClock();
  renderView();


}



  function startClock() {
    if (_clockInterval) clearInterval(_clockInterval);
    updateClock();
    _clockInterval = setInterval(updateClock, 1000);


  function updateClock() {
    const els = document.querySelectorAll('.cctv-live-timestamp');
    const now = new Date();
    const str = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
    els.forEach(el => { el.textContent = str; });


  function getActiveCamera() {
    return CAMERAS[_activeCameraIndex];


  function getActiveCameraState() {
    return _cameraStates[_activeCameraIndex];


  function switchCamera(targetIndex, silent) {
    if (targetIndex < 0 || targetIndex >= CAMERAS.length) return;
    if (_activeCameraIndex === targetIndex && !silent) return;

    _activeCameraIndex = targetIndex;
    const cam = CAMERAS[_activeCameraIndex];

    // Trigger visual switching flash
    const previewBox = document.querySelector('.cctv-preview');
    if (previewBox) {
      previewBox.classList.add('cctv-switching');
      setTimeout(() => previewBox.classList.remove('cctv-switching'), 260);
  

    renderView();

    if (!silent && typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.showToast) {
      SIGAPSimulator.showToast(`📹 Menampilkan ${cam.nama}`, 'info', 2200);
  


  function nextCamera() {
    const nextIdx = (_activeCameraIndex + 1) % CAMERAS.length;
    switchCamera(nextIdx);


  function prevCamera() {
    const prevIdx = (_activeCameraIndex - 1 + CAMERAS.length) % CAMERAS.length;
    switchCamera(prevIdx);


  // Modal Ubah Nama Tempat Kamera
  function promptEditLokasi() {
    const cam = CAMERAS[_activeCameraIndex];
    const headerEl = document.getElementById('modal-edit-lokasi-header');
    const nomorEl = document.getElementById('modal-edit-nomor-badge');
    const inputEl = document.getElementById('input-edit-nama-tempat');

    if (headerEl) headerEl.textContent = `Ubah Nama Tempat Kamera 0${cam.nomor}`;
    if (nomorEl) nomorEl.textContent = `0${cam.nomor}`;
    if (inputEl) {
      inputEl.value = cam.namaTempat || '';
  

    if (typeof openModal === 'function') {
      openModal('modal-edit-lokasi');
      setTimeout(() => { if (inputEl) inputEl.focus(); }, 150);
   else {
      const baru = window.prompt(`Ubah nama tempat untuk Kamera 0${cam.nomor}:`, cam.namaTempat || '');
      if (baru !== null && baru.trim() !== '') {
        applyNewLocation(baru.trim());
    
  


  function simpanEditLokasi() {
    const inputEl = document.getElementById('input-edit-nama-tempat');
    if (!inputEl) return;
    const baru = inputEl.value.trim();
    if (!baru) {
      alert('Nama tempat kamera tidak boleh kosong.');
      return;
  
    applyNewLocation(baru);
    tutupModalEditLokasi();


  function tutupModalEditLokasi() {
    if (typeof closeModal === 'function') {
      closeModal('modal-edit-lokasi');
  


  function applyNewLocation(namaTempatBaru) {
    const cam = CAMERAS[_activeCameraIndex];
    applyNamaTempat(_activeCameraIndex, namaTempatBaru);

    saveCameraLocations();

    renderView();

    if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.showToast) {
      SIGAPSimulator.showToast(`✅ Nama tempat Kamera 0${cam.nomor} berhasil diubah: "${namaTempatBaru}"`, 'sukses');
      SIGAPSimulator.tambahRiwayat(
        'Pengaturan CCTV',
        `Nama tempat Kamera 0${cam.nomor} diperbarui`,
        `Lokasi baru: ${namaTempatBaru}`,
        'Pengawas K3'
      );
  


  // Agregasi Status APD Terpadu dari Semua Kamera
  function getUnifiedAPDStatus() {
    const missingByItem = {
      helm: [],
      rompi: [],
      sepatu: []
  ;

    CAMERAS.forEach((cam, idx) => {
      const state = _cameraStates[idx];
      if (state && Array.isArray(state.missing)) {
        state.missing.forEach(item => {
          if (missingByItem[item]) {
            missingByItem[item].push({
              camIdx: idx,
              camNomor: cam.nomor,
              camLabel: `Kamera 0${cam.nomor}`,
              pekerjaId: state.pekerjaId,
              camState: state
          );
        
      );
    
  );

    return missingByItem;


  function renderView() {
    const cam = CAMERAS[_activeCameraIndex];
    const cState = _cameraStates[_activeCameraIndex] || { missing: [], verified: 'pasti', pekerjaId: null };
    const isRealAI = (cState && cState.updatedBy === 'ai_cctv');
    // 1. Text elements
    const camLabel = `Kamera 0${cam.nomor}`;
    // Temukan pekerja yang sedang bertugas di area kamera ini (tanpa mengarang identitas jika NULL)
    const pekerjaList = (typeof SIGAPState !== 'undefined') ? SIGAPState.getPekerja() : [];
    let pekerja = null;
    if (cState.pekerjaId) {
      pekerja = pekerjaList.find(p => p.id === cState.pekerjaId);
      if (!pekerja) {
        pekerja = {
          id: cState.pekerjaId,
          nama: (cState.pekerjaId === 'WRK-002') ? 'Udin Wahyudi' : cState.pekerjaId,
          gelang: '-'
      ;
    
   else {
      pekerja = { id: null, nama: 'Belum Teridentifikasi', gelang: '-' };
  
    updateText('.cctv-active-cam-title', cam.nama);
    updateText('.cctv-active-cam-sub', cam.subtext);
    updateText('.cctv-active-cam-loc', `${cam.areaCode} — ${cam.namaTempat}`);
    updateText('.cctv-active-cam-tag', cam.id);
    updateText('.cctv-cam-counter', `Kamera ${cam.nomor} dari ${CAMERAS.length}`);
    updateText('.cctv-cur-cam-num', cam.nomor);
    updateText('.cctv-total-cam-num', CAMERAS.length);
    const aiEngineLabel = (isRealAI && cState.confidence !== null)
      ? `${cam.aiEngine} (Conf: ${Math.round(cState.confidence * 100)}%)`
      : cam.aiEngine;
    updateText('.cctv-ai-engine-text', aiEngineLabel);
    if (isRealAI && cState.diterimaPada) {
      updateText('.cctv-live-timestamp', `Deteksi AI: ${cState.diterimaPada}`);
  
    // 2. Camera Selector Dots
    document.querySelectorAll('.cctv-dot').forEach(dot => {
      const idx = parseInt(dot.getAttribute('data-cam-idx'));
      const hasViolation = _cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0;
      if (hasViolation) {
        dot.classList.add('danger');
        dot.title = `Kamera 0${idx+1}: Ada Pelanggaran APD`;
     else {
        dot.classList.remove('danger');
        dot.title = `Kamera 0${idx+1}`;
    
      if (idx === _activeCameraIndex) dot.classList.add('active'); else dot.classList.remove('active');
  );
    // 3. Update Bounding Boxes pada Layar Video Kamera Aktif
    const boxHelm = document.getElementById('deteksi-helm');
    const boxRompi = document.getElementById('deteksi-rompi');
    const boxSepatu = document.getElementById('deteksi-sepatu');
    if (boxHelm && cam.boxPositions.helm) Object.assign(boxHelm.style, cam.boxPositions.helm);
    if (boxRompi && cam.boxPositions.rompi) Object.assign(boxRompi.style, cam.boxPositions.rompi);
    if (boxSepatu && cam.boxPositions.sepatu) Object.assign(boxSepatu.style, cam.boxPositions.sepatu);
    if (boxHelm) { if (cState.missing.includes('helm')) boxHelm.classList.add('show'); else boxHelm.classList.remove('show'); }
    if (boxRompi) { if (cState.missing.includes('rompi')) boxRompi.classList.add('show'); else boxRompi.classList.remove('show'); }
    if (boxSepatu) { if (cState.missing.includes('sepatu')) boxSepatu.classList.add('show'); else boxSepatu.classList.remove('show'); }
    // 4. Status Kelengkapan APD pada Kamera Aktif
    const unifiedAPD = getUnifiedAPDStatus();
    updateUnifiedAPDUi(unifiedAPD);
    // 5. Worker Identification UI & Sinyal Getar
    const idStatusEl = document.getElementById('identitas-status');
    const idKameraEl = document.getElementById('identitas-kamera');
    const idKameraBadge = document.getElementById('identitas-kamera-badge');
    const idNamaEl = document.getElementById('identitas-nama');
    const idGelangEl = document.getElementById('identitas-gelang');
    const btnGetar = document.getElementById('btn-kirim-getar-personal');
    const ketGetar = document.getElementById('keterangan-getar-personal');
    if (idKameraBadge) idKameraBadge.textContent = camLabel;
    if (idKameraEl) idKameraEl.textContent = `${camLabel} — ${cam.namaTempat}`;
    if (idNamaEl) {
      if (pekerja.id) idNamaEl.textContent = `${pekerja.nama} (${pekerja.id}) — ${camLabel}`;
      else idNamaEl.textContent = `Pekerja: Belum Teridentifikasi — ${camLabel}`;
  
    if (idGelangEl) idGelangEl.textContent = pekerja.gelang || '-';
    const hasViolationOnThisCam = cState.missing.length > 0;
    const hasAnyViolationAnywhere = Object.values(unifiedAPD).some(arr => arr.length > 0);
    if (hasViolationOnThisCam) {
      if (idStatusEl) {
        idStatusEl.className = 'badge badge-red';
        const simSuffix = isRealAI ? ' (AI)' : ' [SIMULASI]';
        idStatusEl.innerHTML = `<span style="width:6px;height:6px;border-radius:50%;background:#EF4444;display:inline-block;margin-right:4px;animation:pulse 1.2s infinite"></span>⚠️ Pelanggaran APD${simSuffix} (${camLabel})`;
    
      if (btnGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          btnGetar.disabled = true;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '0.6';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap-off"></i> Tanpa Gelang Terhubung (${camLabel})`;
       else {
          btnGetar.disabled = false;
          btnGetar.className = 'btn btn-primary btn-sm';
          btnGetar.style.opacity = '1';
          btnGetar.style.boxShadow = '0 0 12px rgba(249,115,22,0.45)';
          btnGetar.innerHTML = `<i data-lucide="zap"></i> Kirim Peringatan Getar ke Gelang ${pekerja.gelang} (${camLabel})`;
      
    
      if (ketGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          ketGetar.innerHTML = `Pekerja di <b>${camLabel}</b> belum memiliki ID gelang terhubung. Sinyal getar personal tidak dapat dikirimkan.`;
       else {
          const itemNames = cState.missing.map(k => k === 'helm' ? 'Helm Keselamatan' : k === 'rompi' ? 'Rompi Reflektif' : 'Sepatu Keselamatan').join(', ');
          ketGetar.innerHTML = `<span style="color:var(--red);font-weight:600">Pelanggaran K3 (${itemNames}):</span> Terdeteksi langsung di <b>${camLabel}</b>. Tekan tombol untuk mengirim getaran peringatan ke gelang <b>${pekerja.gelang}</b> milik ${pekerja.nama}.`;
      
    
   else {
      if (idStatusEl) {
        if (!isRealAI) {
          idStatusEl.className = 'badge badge-gray';
          idStatusEl.textContent = `Belum Diverifikasi [SIMULASI] (${camLabel})`;
       else if (hasAnyViolationAnywhere) {
          idStatusEl.className = 'badge badge-green';
          idStatusEl.textContent = `Aman di ${camLabel} (AI Terverifikasi)`;
       else {
          idStatusEl.className = 'badge badge-green';
          idStatusEl.textContent = `Terverifikasi Lengkap (AI — ${camLabel})`;
      
    
      if (btnGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          btnGetar.disabled = true;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '0.6';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap-off"></i> Tanpa Gelang Terhubung (${camLabel})`;
       else {
          btnGetar.disabled = false;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '1';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap"></i> Uji Getar Gelang ${pekerja.gelang} (${camLabel})`;
      
    
      if (ketGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          ketGetar.innerHTML = `Status APD di <b>${camLabel}</b> lengkap. Belum ada gelang terhubung.`;
       else {
          ketGetar.innerHTML = `Status APD di <b>${camLabel}</b> lengkap. Getaran motor V919 dapat diuji coba langsung ke gelang <b>${pekerja.gelang}</b>.`;
      
    
  
    // Warning Banner jika ada pelanggaran di kamera lain saat sedang melihat kamera aman
    const warnOtherCamEl = document.getElementById('identitas-warning-other-cam');
    const warnOtherTextEl = document.getElementById('warning-other-cam-text');
    if (warnOtherCamEl && warnOtherTextEl) {
      if (!hasViolationOnThisCam && hasAnyViolationAnywhere) {
        let firstViolatingCam = null;
        let firstViolatingItem = '';
        for (let idx = 0; idx < CAMERAS.length; idx++) {
          if (_cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0) {
            firstViolatingCam = CAMERAS[idx];
            firstViolatingItem = _cameraStates[idx].missing[0];
            break;
        
      
        if (firstViolatingCam) {
          const p = pekerjaList.find(x => x.id === firstViolatingCam.pekerjaId) || { nama: (firstViolatingCam.pekerjaId === 'WRK-002' ? 'Udin Wahyudi' : (firstViolatingCam.pekerjaId || 'Pekerja')) };
          const itemLabel = firstViolatingItem === 'helm' ? 'Tanpa Helm' : firstViolatingItem === 'rompi' ? 'Tanpa Rompi' : 'Tanpa Sepatu';
          warnOtherTextEl.textContent = `${p.nama} — Kamera 0${firstViolatingCam.nomor} (${itemLabel})`;
          warnOtherCamEl.style.display = 'flex';
       else {
          warnOtherCamEl.style.display = 'none';
      
     else {
        warnOtherCamEl.style.display = 'none';
    
  
    // 6. Status Deteksi Banner (AI Engine Bar)
    const lblStatus = document.getElementById('label-status-deteksi');
    if (lblStatus) {
      if (cState.missing.length > 0) {
        lblStatus.className = 'badge badge-red';
        const labelMap = { helm: 'Helm Keselamatan', rompi: 'Rompi Reflektif', sepatu: 'Sepatu Keselamatan' };
        const missingLabels = cState.missing.map(m => labelMap[m] || m).join(', ');
        const simSuffix = isRealAI ? ' (AI)' : ' [SIMULASI]';
        const descText = cState.label ? cState.label : `Tanpa ${missingLabels}`;
        lblStatus.textContent = `⚠️ Pelanggaran${simSuffix} (${camLabel}): ${descText}`;
     else if (cState.label) {
        lblStatus.className = isRealAI ? 'badge badge-green' : 'badge badge-gray';
        lblStatus.textContent = `Deteksi AI (${camLabel}): ${cState.label}`;
     else {
        if (!isRealAI) {
          lblStatus.className = 'badge badge-gray';
          lblStatus.textContent = `Status: Belum Ada Data Live [SIMULASI] (${camLabel})`;
       else {
          lblStatus.className = 'badge badge-green';
          lblStatus.textContent = `Status: Normal / APD Lengkap (Terdeteksi AI — ${camLabel})`;
      
    
  
    // 7. Dynamic Stream & Live Badges (Pemisahan status metadata AI vs video stream fisik)
    const isRealAI2 = (cState && cState.updatedBy === 'ai_cctv');
    document.querySelectorAll('.cctv-stream-status-badge').forEach(badge => {
      if (isRealAI2) {
        badge.className = 'badge badge-green cctv-stream-status-badge';
        badge.textContent = 'AI DETEKSI AKTIF (STREAM OFFLINE)';
     else {
        badge.className = 'badge badge-gray cctv-stream-status-badge';
        badge.textContent = 'OFFLINE (MODE SIMULASI)';
    
  );
    document.querySelectorAll('.cctv-live-badge').forEach(badge => {
      if (isRealAI2) {
        badge.className = 'badge badge-green cctv-live-badge';
        badge.textContent = 'AI DATA LIVE';
     else if (cState && cState.updatedBy === 'simulasi') {
        badge.className = 'badge badge-orange cctv-live-badge';
        badge.textContent = 'SIMULASI';
     else {
        badge.className = 'badge badge-gray cctv-live-badge';
        badge.textContent = 'OFFLINE';
    
  );
    document.querySelectorAll('.cctv-rec-badge').forEach(rec => {
      rec.innerHTML = `<span class="cctv-rec-dot" style="${isRealAI2 ? 'background:var(--green)' : ''}"></span> ${isRealAI2 ? 'AI INGEST' : 'MOCK FEED'}`;
  );
    // Refresh icons
    if (typeof lucide !== 'undefined') lucide.createIcons();

    const cam = CAMERAS[_activeCameraIndex];
    const cState = _cameraStates[_activeCameraIndex] || { missing: [], verified: 'pasti', pekerjaId: null };
    const isRealAI = (cState && cState.updatedBy === 'ai_cctv');
    // Existing UI updates (text, boxes, badges) ...
    // [The original body will follow; this replacement will be inserted as a new definition, but we need to replace the entire function content, not just the start.]
    const cam = CAMERAS[_activeCameraIndex];
    const cState = _cameraStates[_activeCameraIndex] || { missing: [], verified: 'pasti', pekerjaId: null };
    const isThisCamRealAI = (cState && cState.updatedBy === 'ai_cctv');
    const camLabel = `Kamera 0${cam.nomor}`;

    // Temukan pekerja yang sedang bertugas di area kamera ini (tanpa mengarang identitas jika NULL)
    const pekerjaList = (typeof SIGAPState !== 'undefined') ? SIGAPState.getPekerja() : [];
    let pekerja = null;
    if (cState.pekerjaId) {
      pekerja = pekerjaList.find(p => p.id === cState.pekerjaId);
      if (!pekerja) {
        pekerja = {
          id: cState.pekerjaId,
          nama: (cState.pekerjaId === 'WRK-002') ? 'Udin Wahyudi' : cState.pekerjaId,
          gelang: '-'
      ;
    
   else {
      pekerja = {
        id: null,
        nama: 'Belum Teridentifikasi',
        gelang: '-'
    ;
  

    // 1. Text elements
    updateText('.cctv-active-cam-title', cam.nama);
    updateText('.cctv-active-cam-sub', cam.subtext);
    updateText('.cctv-active-cam-loc', `${cam.areaCode} — ${cam.namaTempat}`);
    updateText('.cctv-active-cam-tag', cam.id);
    updateText('.cctv-cam-counter', `Kamera ${cam.nomor} dari ${CAMERAS.length}`);
    updateText('.cctv-cur-cam-num', cam.nomor);
    updateText('.cctv-total-cam-num', CAMERAS.length);

    const aiEngineLabel = (isThisCamRealAI && cState.confidence !== null)
      ? `${cam.aiEngine} (Conf: ${Math.round(cState.confidence * 100)}%)`
      : cam.aiEngine;
    updateText('.cctv-ai-engine-text', aiEngineLabel);

    if (isThisCamRealAI && cState.diterimaPada) {
      updateText('.cctv-live-timestamp', `Deteksi AI: ${cState.diterimaPada}`);
  

    // 2. Camera Selector Dots
    document.querySelectorAll('.cctv-dot').forEach(dot => {
      const idx = parseInt(dot.getAttribute('data-cam-idx'));
      const hasViolation = _cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0;
      if (hasViolation) {
        dot.classList.add('danger');
        dot.title = `Kamera 0${idx+1}: Ada Pelanggaran APD`;
     else {
        dot.classList.remove('danger');
        dot.title = `Kamera 0${idx+1}`;
    
      if (idx === _activeCameraIndex) {
        dot.classList.add('active');
     else {
        dot.classList.remove('active');
    
  );

    // 3. Update Bounding Boxes pada Layar Video Kamera Aktif
    const boxHelm = document.getElementById('deteksi-helm');
    const boxRompi = document.getElementById('deteksi-rompi');
    const boxSepatu = document.getElementById('deteksi-sepatu');

    if (boxHelm && cam.boxPositions.helm) {
      Object.assign(boxHelm.style, cam.boxPositions.helm);
  
    if (boxRompi && cam.boxPositions.rompi) {
      Object.assign(boxRompi.style, cam.boxPositions.rompi);
  
    if (boxSepatu && cam.boxPositions.sepatu) {
      Object.assign(boxSepatu.style, cam.boxPositions.sepatu);
  

    if (boxHelm) {
      if (cState.missing.includes('helm')) boxHelm.classList.add('show');
      else boxHelm.classList.remove('show');
  
    if (boxRompi) {
      if (cState.missing.includes('rompi')) boxRompi.classList.add('show');
      else boxRompi.classList.remove('show');
  
    if (boxSepatu) {
      if (cState.missing.includes('sepatu')) boxSepatu.classList.add('show');
      else boxSepatu.classList.remove('show');
  

    // 4. Status Kelengkapan APD pada Kamera Aktif (berdasarkan apd_helm, apd_rompi, apd_sepatu di DB)
    const unifiedAPD = getUnifiedAPDStatus();
    updateUnifiedAPDUi(unifiedAPD);

    // 5. Worker Identification UI & Sinyal Getar (Aman terhadap NULL)
    const idStatusEl = document.getElementById('identitas-status');
    const idKameraEl = document.getElementById('identitas-kamera');
    const idKameraBadge = document.getElementById('identitas-kamera-badge');
    const idNamaEl = document.getElementById('identitas-nama');
    const idGelangEl = document.getElementById('identitas-gelang');
    const btnGetar = document.getElementById('btn-kirim-getar-personal');
    const ketGetar = document.getElementById('keterangan-getar-personal');

    if (idKameraBadge) {
      idKameraBadge.textContent = camLabel;
  
    if (idKameraEl) {
      idKameraEl.textContent = `${camLabel} — ${cam.namaTempat}`;
  
    if (idNamaEl) {
      if (pekerja.id) {
        idNamaEl.textContent = `${pekerja.nama} (${pekerja.id}) — ${camLabel}`;
     else {
        idNamaEl.textContent = `Pekerja: Belum Teridentifikasi — ${camLabel}`;
    
  
    if (idGelangEl) {
      idGelangEl.textContent = pekerja.gelang || '-';
  

    const hasViolationOnThisCam = cState.missing.length > 0;
    const hasAnyViolationAnywhere = Object.values(unifiedAPD).some(arr => arr.length > 0);

    if (hasViolationOnThisCam) {
      if (idStatusEl) {
        idStatusEl.className = 'badge badge-red';
        const simSuffix = isThisCamRealAI ? ' (AI)' : ' [SIMULASI]';
        idStatusEl.innerHTML = `<span style="width:6px;height:6px;border-radius:50%;background:#EF4444;display:inline-block;margin-right:4px;animation:pulse 1.2s infinite"></span>⚠️ Pelanggaran APD${simSuffix} (${camLabel})`;
    
      if (btnGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          btnGetar.disabled = true;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '0.6';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap-off"></i> Tanpa Gelang Terhubung (${camLabel})`;
       else {
          btnGetar.disabled = false;
          btnGetar.className = 'btn btn-primary btn-sm';
          btnGetar.style.opacity = '1';
          btnGetar.style.boxShadow = '0 0 12px rgba(249,115,22,0.45)';
          btnGetar.innerHTML = `<i data-lucide="zap"></i> Kirim Peringatan Getar ke Gelang ${pekerja.gelang} (${camLabel})`;
      
    
      if (ketGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          ketGetar.innerHTML = `Pekerja di <b>${camLabel}</b> belum memiliki ID gelang terhubung. Sinyal getar personal tidak dapat dikirimkan.`;
       else {
          const itemNames = cState.missing.map(k => k === 'helm' ? 'Helm Keselamatan' : k === 'rompi' ? 'Rompi Reflektif' : 'Sepatu Keselamatan').join(', ');
          ketGetar.innerHTML = `<span style="color:var(--red);font-weight:600">Pelanggaran K3 (${itemNames}):</span> Terdeteksi langsung di <b>${camLabel}</b>. Tekan tombol untuk mengirim getaran peringatan ke gelang <b>${pekerja.gelang}</b> milik ${pekerja.nama}.`;
      
    
   else {
      if (idStatusEl) {
        if (!isThisCamRealAI) {
          idStatusEl.className = 'badge badge-gray';
          idStatusEl.textContent = `Belum Diverifikasi [SIMULASI] (${camLabel})`;
       else if (hasAnyViolationAnywhere) {
          idStatusEl.className = 'badge badge-green';
          idStatusEl.textContent = `Aman di ${camLabel} (AI Terverifikasi)`;
       else {
          idStatusEl.className = 'badge badge-green';
          idStatusEl.textContent = `Terverifikasi Lengkap (AI — ${camLabel})`;
      
    
      if (btnGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          btnGetar.disabled = true;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '0.6';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap-off"></i> Tanpa Gelang Terhubung (${camLabel})`;
       else {
          btnGetar.disabled = false;
          btnGetar.className = 'btn btn-secondary btn-sm';
          btnGetar.style.opacity = '1';
          btnGetar.style.boxShadow = 'none';
          btnGetar.innerHTML = `<i data-lucide="zap"></i> Uji Getar Gelang ${pekerja.gelang} (${camLabel})`;
      
    
      if (ketGetar) {
        if (!pekerja.id || pekerja.gelang === '-') {
          ketGetar.innerHTML = `Status APD di <b>${camLabel}</b> lengkap. Belum ada gelang terhubung.`;
       else {
          ketGetar.innerHTML = `Status APD di <b>${camLabel}</b> lengkap. Getaran motor V919 dapat diuji coba langsung ke gelang <b>${pekerja.gelang}</b>.`;
      
    
  

    // Warning Banner jika ada pelanggaran di kamera lain saat sedang melihat kamera aman
    const warnOtherCamEl = document.getElementById('identitas-warning-other-cam');
    const warnOtherTextEl = document.getElementById('warning-other-cam-text');
    if (warnOtherCamEl && warnOtherTextEl) {
      if (!hasViolationOnThisCam && hasAnyViolationAnywhere) {
        let firstViolatingCam = null;
        let firstViolatingItem = '';
        for (let idx = 0; idx < CAMERAS.length; idx++) {
          if (_cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0) {
            firstViolatingCam = CAMERAS[idx];
            firstViolatingItem = _cameraStates[idx].missing[0];
            break;
        
      
        if (firstViolatingCam) {
          const p = pekerjaList.find(x => x.id === firstViolatingCam.pekerjaId) || { nama: (firstViolatingCam.pekerjaId === 'WRK-002' ? 'Udin Wahyudi' : (firstViolatingCam.pekerjaId || 'Pekerja')) };
          const itemLabel = firstViolatingItem === 'helm' ? 'Tanpa Helm' : firstViolatingItem === 'rompi' ? 'Tanpa Rompi' : 'Tanpa Sepatu';
          warnOtherTextEl.textContent = `${p.nama} — Kamera 0${firstViolatingCam.nomor} (${itemLabel})`;
          warnOtherCamEl.style.display = 'flex';
       else {
          warnOtherCamEl.style.display = 'none';
      
     else {
        warnOtherCamEl.style.display = 'none';
    
  

    // 6. Status Deteksi Banner (AI Engine Bar)
    const lblStatus = document.getElementById('label-status-deteksi');
    if (lblStatus) {
      if (cState.missing.length > 0) {
        lblStatus.className = 'badge badge-red';
        const labelMap = { helm: 'Helm Keselamatan', rompi: 'Rompi Reflektif', sepatu: 'Sepatu Keselamatan' };
        const missingLabels = cState.missing.map(m => labelMap[m] || m).join(', ');
        const simSuffix = isThisCamRealAI ? ' (AI)' : ' [SIMULASI]';
        const descText = cState.label ? cState.label : `Tanpa ${missingLabels}`;
        lblStatus.textContent = `⚠️ Pelanggaran${simSuffix} (${camLabel}): ${descText}`;
     else if (cState.label) {
        lblStatus.className = isThisCamRealAI ? 'badge badge-green' : 'badge badge-gray';
        lblStatus.textContent = `Deteksi AI (${camLabel}): ${cState.label}`;
     else {
        if (!isThisCamRealAI) {
          lblStatus.className = 'badge badge-gray';
          lblStatus.textContent = `Status: Belum Ada Data Live [SIMULASI] (${camLabel})`;
       else {
          lblStatus.className = 'badge badge-green';
          lblStatus.textContent = `Status: Normal / APD Lengkap (Terdeteksi AI — ${camLabel})`;
      
    
  

    // 7. Dynamic Stream & Live Badges (Pemisahan status metadata AI vs video stream fisik)
    const isRealAI = (cState && cState.updatedBy === 'ai_cctv');
    document.querySelectorAll('.cctv-stream-status-badge').forEach(badge => {
      if (isRealAI) {
        badge.className = 'badge badge-green cctv-stream-status-badge';
        badge.textContent = 'AI DETEKSI AKTIF (STREAM OFFLINE)';
     else {
        badge.className = 'badge badge-gray cctv-stream-status-badge';
        badge.textContent = 'OFFLINE (MODE SIMULASI)';
    
  );

    document.querySelectorAll('.cctv-live-badge').forEach(badge => {
      if (isRealAI) {
        badge.className = 'badge badge-green cctv-live-badge';
        badge.textContent = 'AI DATA LIVE';
     else if (cState && cState.updatedBy === 'simulasi') {
        badge.className = 'badge badge-orange cctv-live-badge';
        badge.textContent = 'SIMULASI';
     else {
        badge.className = 'badge badge-gray cctv-live-badge';
        badge.textContent = 'OFFLINE';
    
  );

    document.querySelectorAll('.cctv-rec-badge').forEach(rec => {
      rec.innerHTML = `<span class="cctv-rec-dot" style="${isRealAI ? 'background:var(--green)' : ''}"></span> ${isRealAI ? 'AI INGEST' : 'MOCK FEED'}`;
  );

    // Refresh icons
    if (typeof lucide !== 'undefined') lucide.createIcons();


  function updateText(selector, text) {
    document.querySelectorAll(selector).forEach(el => {
      el.textContent = text;
  );


  // Update Status Kelengkapan APD: Menampilkan status kamera aktif berdasarkan apd_helm, apd_rompi, apd_sepatu
  function updateUnifiedAPDUi(unifiedAPD) {
    const items = [
      { key: 'helm', elId: 'apd-item-helm', statusId: 'apd-status-helm', label: 'Helm Keselamatan' },
      { key: 'rompi', elId: 'apd-item-rompi', statusId: 'apd-status-rompi', label: 'Rompi Reflektif' },
      { key: 'sepatu', elId: 'apd-item-sepatu', statusId: 'apd-status-sepatu', label: 'Sepatu Keselamatan' },
    ];

    const cState = _cameraStates[_activeCameraIndex] || { missing: [], verified: 'pasti', pekerjaId: null };
    const isThisCamRealAI = (cState && cState.updatedBy === 'ai_cctv');

    // Ambil nilai spesifik apd_helm, apd_rompi, apd_sepatu dari deteksi_cctv untuk kamera aktif
    const apdValues = {};
    if (cState.latestDetection && cState.latestDetection.apd) {
      apdValues.helm = cState.latestDetection.apd.helm;
      apdValues.rompi = cState.latestDetection.apd.rompi;
      apdValues.sepatu = cState.latestDetection.apd.sepatu;
   else {
      apdValues.helm = cState.missing.includes('helm') ? 0 : 1;
      apdValues.rompi = cState.missing.includes('rompi') ? 0 : 1;
      apdValues.sepatu = cState.missing.includes('sepatu') ? 0 : 1;
  

    items.forEach(item => {
      const el = document.getElementById(item.elId);
      const st = document.getElementById(item.statusId);
      if (!el || !st) return;

      const isEquipped = (apdValues[item.key] === 1);

      if (isThisCamRealAI) {
        if (isEquipped) {
          el.className = 'apd-item aman';
          st.textContent = 'Terpasang Lengkap (AI)';
       else {
          el.className = 'apd-item tidak-aman';
          st.textContent = '⚠️ Tidak Terpasang (AI)';
      
     else if (cState.updatedBy === 'simulasi') {
        if (isEquipped) {
          el.className = 'apd-item';
          st.textContent = 'Belum Diverifikasi [SIMULASI]';
       else {
          el.className = 'apd-item tidak-aman';
          st.textContent = '⚠️ Tidak Terpasang [SIMULASI]';
      
     else {
        if (isEquipped) {
          el.className = 'apd-item';
          st.textContent = 'Belum Ada Data';
       else {
          el.className = 'apd-item tidak-aman';
          st.textContent = '⚠️ Tidak Terpasang';
      
    
  );


  // Toggle APD item secara interaktif untuk kamera aktif
  function toggleAPD(itemKey) {
    const cState = _cameraStates[_activeCameraIndex];
    if (!cState) return;

    const idx = cState.missing.indexOf(itemKey);
    const labelMap = { helm: 'Helm Keselamatan', rompi: 'Rompi Reflektif', sepatu: 'Sepatu Keselamatan' };
    const label = labelMap[itemKey] || itemKey;
    const cam = CAMERAS[_activeCameraIndex];

    if (idx >= 0) {
      cState.missing.splice(idx, 1);
      saveCameraStates('simulasi');
      renderView();
      if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.showToast) {
        SIGAPSimulator.showToast(`✅ ${label} terpasang kembali pada ${cam.id}.`, 'sukses');
    
   else {
      cState.missing.push(itemKey);
      saveCameraStates('simulasi');
      renderView();
      if (typeof SIGAPSimulator !== 'undefined') {
        if (SIGAPSimulator.showToast) {
          SIGAPSimulator.showToast(`⚠️ Deteksi: ${label} TIDAK TERPASANG di ${cam.nama}!`, 'bahaya');
      
        if (SIGAPSimulator.simulasiPelanggaranAPD) {
          SIGAPSimulator.simulasiPelanggaranAPD(cState.pekerjaId, [itemKey]);
      
    
  

    if (typeof loadStats === 'function') loadStats();
    if (typeof renderInsidenAktif === 'function') renderInsidenAktif();


  function terapkanSimulasi(camIndex, pekerjaId, missing, verified) {
    const idx = (typeof camIndex === 'number') ? camIndex : _activeCameraIndex;
    _cameraStates[idx] = {
      missing: missing || [],
      verified: verified || 'pasti',
      pekerjaId: pekerjaId || CAMERAS[idx].pekerjaId
  ;
    saveCameraStates('simulasi');

    if (_activeCameraIndex === idx) {
      renderView();
  

    const cam = CAMERAS[idx];
    if (missing && missing.length > 0) {
      if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.simulasiPelanggaranAPD) {
        SIGAPSimulator.simulasiPelanggaranAPD(pekerjaId, missing);
    
   else {
      if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.showToast) {
        SIGAPSimulator.showToast(`✅ APD Terpantau Lengkap di ${cam.nama}`, 'sukses');
    
  


  // Reset Seluruh Kamera ke Status APD Lengkap (Aman)
  function resetAllCameras() {
    CAMERAS.forEach((c, idx) => {
      _cameraStates[idx] = {
        missing: [],
        verified: 'pasti',
        pekerjaId: c.pekerjaId
    ;
  );
    saveCameraStates('simulasi');
    renderView();
    if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.showToast) {
      SIGAPSimulator.showToast(`✅ Seluruh kamera direset: Status APD Lengkap di semua sektor (Aman)`, 'sukses');
  


  function resetActiveCamera() {
    resetAllCameras();


  function kirimPeringatanGetarKameraAktif() {
    const cam = CAMERAS[_activeCameraIndex];
    const cState = _cameraStates[_activeCameraIndex];
    const pekerjaList = (typeof SIGAPState !== 'undefined') ? SIGAPState.getPekerja() : [];
    const pekerja = pekerjaList.find(x => x.id === cState.pekerjaId) || {
      id: cState.pekerjaId,
      nama: (cState.pekerjaId === 'WRK-002') ? 'Udin Wahyudi' : 'Pekerja Lapangan',
      gelang: 'PROTECT-00' + cam.nomor
  ;

    if (typeof SIGAPSimulator !== 'undefined' && SIGAPSimulator.simulasiTesGetar) {
      const keterangan = cState.missing.length > 0
        ? `Peringatan K3: Pelanggaran APD (${cState.missing.join(', ')}) di Kamera 0${cam.nomor}`
        : `Uji Getar Sinyal Gelang dari Kamera 0${cam.nomor}`;
      SIGAPSimulator.simulasiTesGetar(p.gelang, keterangan);
      SIGAPSimulator.tambahRiwayat(
        'CCTV & Gelang',
        `Peringatan getar K3 dikirim ke ${p.gelang} (${pekerja.nama} — Kamera 0${cam.nomor})`,
        `Pemicu deteksi visual ${cam.nama} (${cam.lokasi})`,
        'Pengawas K3',
        true
      );
  


  function jumpToViolatingCamera() {
    for (let idx = 0; idx < CAMERAS.length; idx++) {
      if (_cameraStates[idx] && _cameraStates[idx].missing && _cameraStates[idx].missing.length > 0) {
        switchCamera(idx);
        return;
    
  


  function clickAPDUi(itemKey) {
    const unified = getUnifiedAPDStatus();
    const violations = unified[itemKey] || [];
    const cState = _cameraStates[_activeCameraIndex];
    if (cState && !cState.missing.includes(itemKey) && violations.length > 0) {
      switchCamera(violations[0].camIdx);
      return;
  
    toggleAPD(itemKey);


  return {
    init,
    getCameras: () => CAMERAS,
    getActiveCameraIndex: () => _activeCameraIndex,
    getActiveCamera,
    getActiveCameraState,
    switchCamera,
    nextCamera,
    prevCamera,
    promptEditLokasi,
    simpanEditLokasi,
    tutupModalEditLokasi,
    applyNewLocation,
    toggleAPD,
    clickAPDUi,
    jumpToViolatingCamera,
    terapkanSimulasi,
    resetAllCameras,
    resetActiveCamera,
    kirimPeringatanGetarKameraAktif,
    loadFromServer,
    renderView
;
})();
