<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun — BPS Kediri Voting System</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --navy:#0B1D3A; --teal:#2bbba0; --teal-dark:#1f9880; --teal-light:#e8f8f5;
      --white:#fff; --gray-100:#f1f5f9; --gray-200:#e2e8f0; --gray-300:#cbd5e1;
      --gray-500:#64748b; --gray-700:#334155; --text:#0f172a;
      --shadow:0 20px 60px rgba(11,29,58,0.15);
    }
    body { font-family:'Outfit',sans-serif; background:var(--gray-100); min-height:100vh;
      display:flex; align-items:center; justify-content:center; padding:24px; }
    .card { display:flex; width:100%; max-width:1040px; background:var(--white);
      border-radius:24px; box-shadow:var(--shadow); overflow:hidden;
      animation:fadeUp .5s ease both; }
    @keyframes fadeUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
    .left { position:relative; flex:0.9; background:var(--navy); padding:56px 44px;
      display:flex; flex-direction:column; justify-content:center; overflow:hidden; }
    .left::before { content:''; position:absolute; width:300px; height:300px; border-radius:50%;
      border:50px solid rgba(43,187,160,0.07); top:-80px; right:-80px; }
    .left::after { content:''; position:absolute; width:200px; height:200px; border-radius:50%;
      border:35px solid rgba(43,187,160,0.05); bottom:-60px; left:-60px; }
    .back-link { display:inline-flex; align-items:center; gap:8px; color:rgba(255,255,255,.5);
      text-decoration:none; font-size:.8rem; margin-bottom:48px; transition:color .2s; position:relative; z-index:1; }
    .back-link:hover { color:var(--teal); }
    .left-content { position:relative; z-index:1; }
    .left-content .eyebrow { font-size:11px; font-weight:600; letter-spacing:.15em;
      color:var(--teal); text-transform:uppercase; margin-bottom:12px; }
    .left-content h2 { font-size:1.9rem; font-weight:700; color:white; line-height:1.3; margin-bottom:16px; }
    .left-content h2 span { color:var(--teal); }
    .left-content p { font-size:.9rem; color:rgba(255,255,255,.55); line-height:1.7; }
    .steps { margin-top:40px; display:flex; flex-direction:column; gap:16px; }
    .step { display:flex; align-items:flex-start; gap:14px; }
    .step-num { width:28px; height:28px; border-radius:50%; background:rgba(43,187,160,.15);
      border:1.5px solid rgba(43,187,160,.3); color:var(--teal); font-size:11px; font-weight:600;
      display:flex; align-items:center; justify-content:center; flex-shrink:0; margin-top:1px; }
    .step-text { font-size:.85rem; color:rgba(255,255,255,.6); line-height:1.5; }
    .step-text strong { color:white; display:block; margin-bottom:2px; font-weight:500; }
    .right { flex:1.2; padding:52px 48px; overflow-y:auto; }
    .right-header { margin-bottom:30px; }
    .right-header h3 { font-size:1.4rem; font-weight:700; color:var(--text); }
    .right-header p { font-size:.85rem; color:var(--gray-500); margin-top:4px; }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .form-grid .full { grid-column:1/-1; }
    .form-group { display:flex; flex-direction:column; }
    .form-label { font-size:11px; font-weight:600; letter-spacing:.05em;
      color:var(--gray-700); margin-bottom:6px; text-transform:uppercase; }
    .input-wrap { position:relative; }
    .input-wrap i { position:absolute; left:13px; top:50%; transform:translateY(-50%);
      color:var(--gray-300); font-size:13px; pointer-events:none; transition:color .2s; }
    .form-control { width:100%; height:46px; padding:0 14px 0 40px; font-family:'Outfit',sans-serif;
      font-size:.875rem; border:1.5px solid var(--gray-200); border-radius:10px; color:var(--text);
      outline:none; transition:all .2s; background:var(--white); }
    .form-control:focus { border-color:var(--teal); box-shadow:0 0 0 3px rgba(43,187,160,.1); }
    .form-control::placeholder { color:var(--gray-300); }
    select.form-control { padding-left:40px; cursor:pointer; }
    .file-wrap { position:relative; }
    .file-label { display:flex; align-items:center; gap:10px; padding:10px 14px;
      border:1.5px dashed var(--gray-200); border-radius:10px; cursor:pointer;
      transition:all .2s; background:var(--gray-100); }
    .file-label:hover { border-color:var(--teal); background:var(--teal-light); }
    .file-label i { color:var(--teal); font-size:16px; }
    .file-label span { font-size:.8rem; color:var(--gray-500); }
    .file-preview { display:none; width:60px; height:60px; border-radius:50%;
      object-fit:cover; border:2px solid var(--teal); margin-top:10px; }
    input[type="file"] { display:none; }
    .divider-line { grid-column:1/-1; height:1px; background:var(--gray-100); margin:4px 0; }
    .btn-primary { width:100%; height:50px; background:var(--teal); color:white; border:none;
      border-radius:10px; font-family:'Outfit',sans-serif; font-size:.95rem; font-weight:600;
      cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:8px; }
    .btn-primary:hover { background:var(--teal-dark); transform:translateY(-1px); box-shadow:0 6px 20px rgba(43,187,160,.3); }
    .form-footer { margin-top:16px; text-align:center; font-size:.8rem; color:var(--gray-500); }
    .form-footer a { color:var(--teal); text-decoration:none; font-weight:500; }
    @media(max-width:768px) {
      body{padding:16px}
      .card{flex-direction:column;border-radius:20px}
      .left{padding:40px 28px}
      .right{padding:40px 28px}
      .form-grid{grid-template-columns:1fr}
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="left">
      <a class="back-link" href="index.php"><i class="fas fa-arrow-left"></i> Kembali ke login</a>
      <div class="left-content">
        <div class="eyebrow">Registrasi Akun</div>
        <h2>Bergabung dalam <span>Sistem Voting</span></h2>
        <p>Daftarkan diri Anda untuk berpartisipasi dalam pemilihan pegawai terbaik BPS Kabupaten Kediri.</p>
        <div class="steps">
          <div class="step">
            <div class="step-num">1</div>
            <div class="step-text"><strong>Isi data diri</strong>Lengkapi form pendaftaran dengan data yang benar</div>
          </div>
          <div class="step">
            <div class="step-num">2</div>
            <div class="step-text"><strong>Tunggu verifikasi admin</strong>Akun Anda akan diaktifkan oleh admin</div>
          </div>
          <div class="step">
            <div class="step-num">3</div>
            <div class="step-text"><strong>Mulai voting</strong>Login dan pilih kandidat terbaik Anda</div>
          </div>
        </div>
      </div>
    </div>
    <div class="right">
      <div class="right-header">
        <h3>Buat Akun Baru</h3>
        <p>Semua kolom bertanda wajib diisi</p>
      </div>
      <form action="register.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="signup">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Username</label>
            <div class="input-wrap">
              <i class="fas fa-user"></i>
              <input type="text" class="form-control" name="username" placeholder="Buat username" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Jabatan</label>
            <div class="input-wrap">
              <i class="fas fa-briefcase"></i>
              <select class="form-control" name="jabatan" required>
                <option value="">Pilih Jabatan</option>
                <option value="Statistisi Terampil">Statistisi Terampil</option>
                <option value="Statistisi Mahir">Statistisi Mahir</option>
                <option value="Statistisi Penyelia">Statistisi Penyelia</option>
                <option value="Statistisi Ahli Pertama">Statistisi Ahli Pertama</option>
                <option value="Statistisi Ahli Muda">Statistisi Ahli Muda</option>
                <option value="Statistisi Ahli Madya">Statistisi Ahli Madya</option>
                <option value="Pranata Komputer Ahli Muda">Pranata Komputer Ahli Muda</option>
                <option value="Pranata Keuangan APBN Mahir">Pranata Keuangan APBN Mahir</option>
                <option value="Analis Pengelolaan Keuangan APBN Ahli Pertama">Analis Pengelolaan Keuangan APBN Ahli Pertama</option>
                <option value="Fungsional Umum/Staf Umum">Fungsional Umum/Staf Umum</option>
                <option value="Jabatan Struktural">Jabatan Struktural</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap">
              <i class="fas fa-lock"></i>
              <input type="password" class="form-control" name="password" placeholder="Buat password" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Konfirmasi Password</label>
            <div class="input-wrap">
              <i class="fas fa-lock"></i>
              <input type="password" class="form-control" name="confirm_password" placeholder="Ulangi password" required>
            </div>
          </div>
          <div class="form-group full">
            <label class="form-label">Foto Profil</label>
            <label class="file-label" for="customFile">
              <i class="fas fa-cloud-upload-alt"></i>
              <span id="fileText">Klik untuk upload foto profil (JPG, PNG)</span>
            </label>
            <input type="file" id="customFile" name="profile_picture" accept="image/*" onchange="previewImage(this)">
            <img id="imgPreview" class="file-preview" alt="Preview foto">
          </div>
          <div class="divider-line"></div>
          <div class="form-group full">
            <button type="submit" class="btn-primary">
              <i class="fas fa-user-check"></i> Daftar Sekarang
            </button>
          </div>
        </div>
      </form>
      <div class="form-footer">
        Sudah punya akun? <a href="index.php">Masuk di sini</a>
      </div>
    </div>
  </div>
  <script>
    function previewImage(input) {
      const preview = document.getElementById('imgPreview');
      const fileText = document.getElementById('fileText');
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
          preview.src = e.target.result;
          preview.style.display = 'block';
          fileText.textContent = input.files[0].name;
        };
        reader.readAsDataURL(input.files[0]);
      }
    }
  </script>
</body>
</html>
