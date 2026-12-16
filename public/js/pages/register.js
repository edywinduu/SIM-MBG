/**
 * SIM-MBG — Register Module (register.js)
 * Menangani alur klaim akun berjenjang (multi-step) siswa:
 * Langkah 1: Verifikasi NISN & Tanggal Lahir ke server (/register/verify)
 * Langkah 2: Lengkapi Akun Pengguna & Kata Sandi (/register)
 */

document.addEventListener('DOMContentLoaded', () => {
  initRegisterModule();
});

function initRegisterModule() {
  const registerForm = document.querySelector('#multiStepRegisterForm');
  const step1Container = document.querySelector('#step1Container');
  const step2Container = document.querySelector('#step2Container');
  const btnNextStep = document.querySelector('#btnNextStep');
  const btnPrevStep = document.querySelector('#btnPrevStep');
  const btnRegisterSubmit = document.querySelector('#btnRegisterSubmit');
  const stepPill1 = document.querySelector('#stepPill1');
  const stepPill2 = document.querySelector('#stepPill2');
  const registerSubtitle = document.querySelector('#registerSubtitle');
  const registerAlert = document.querySelector('#registerAlert');
  const regAlertText = document.querySelector('#regAlertText');
  const regAlertIcon = document.querySelector('#regAlertIcon');

  // Input Verifikasi Identitas (Langkah 1)
  const regNisn = document.querySelector('#regNisn');
  const regBirthDate = document.querySelector('#regBirthDate');

  // Input Data Akun (Langkah 2)
  const regUsername = document.querySelector('#regUsername');
  const regEmail = document.querySelector('#regEmail');
  const regPassword = document.querySelector('#regPassword');
  const regConfirmPassword = document.querySelector('#regConfirmPassword');
  const toggleRegPasswordBtn = document.querySelector('#toggleRegPasswordBtn');
  const toggleRegConfirmBtn = document.querySelector('#toggleRegConfirmBtn');
  const regEyeIcon1 = document.querySelector('#regEyeIcon1');
  const regEyeIcon2 = document.querySelector('#regEyeIcon2');
  const showRegPasswordCheck = document.querySelector('#showRegPasswordCheck');

  const STORAGE_KEY_REMEMBER = 'sim_mbg_remembered_user';
  const STEP_1_FIELDS = ['nisn', 'birth_date'];

  if (btnNextStep) {
    btnNextStep.addEventListener('click', handleGoToStep2);
  }

  if (btnPrevStep) {
    btnPrevStep.addEventListener('click', handleGoBackToStep1);
  }

  initPasswordToggles();

  if (registerForm) {
    registerForm.addEventListener('submit', handleRegisterSubmit);
  }

  /**
   * Verifikasi NISN & Tanggal Lahir ke server sebelum lanjut ke Langkah 2
   */
  async function handleGoToStep2() {
    hideAlert();

    if (!validateStep1()) {
      return;
    }

    const nisnVal = regNisn ? regNisn.value.trim() : '';
    const birthDateVal = regBirthDate ? regBirthDate.value.trim() : '';
    const verifyEndpoint = registerForm?.dataset.verifyUrl || '/register/verify';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    setVerifyLoadingState(true);

    try {
      const response = await fetch(verifyEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
        },
        body: JSON.stringify({
          nisn: nisnVal,
          birth_date: birthDateVal
        })
      });

      const data = await response.json();

      if (response.ok && data.status === 'success') {
        showStep(2);
        if (data.message) {
          showAlert('success', data.message);
        }
        if (regUsername) {
          regUsername.focus();
        }
      } else {
        const errorMessage = extractErrorMessage(data, 'NISN atau tanggal lahir tidak cocok dengan data siswa.');
        showAlert('error', errorMessage);
      }
    } catch (networkError) {
      console.error('Verify fetch error:', networkError);
      showAlert('error', 'Gagal terhubung ke server. Periksa koneksi Anda.');
    } finally {
      setVerifyLoadingState(false);
    }
  }

  /**
   * Kembali ke Langkah 1 dari Langkah 2
   */
  function handleGoBackToStep1() {
    hideAlert();
    showStep(1);
  }

  /**
   * Menampilkan kontainer langkah 1 atau 2 beserta status stepper pill
   */
  function showStep(stepNumber) {
    if (!step1Container || !step2Container) return;

    if (stepNumber === 2) {
      step1Container.style.display = 'none';
      step2Container.style.display = 'block';

      if (stepPill1) {
        stepPill1.classList.remove('active');
        stepPill1.classList.add('done');
      }
      if (stepPill2) {
        stepPill2.classList.add('active');
      }
      if (registerSubtitle) {
        registerSubtitle.textContent = 'Langkah 2 dari 2: Lengkapi Akun Pengguna & Kata Sandi';
      }
    } else {
      step2Container.style.display = 'none';
      step1Container.style.display = 'block';

      if (stepPill1) {
        stepPill1.classList.add('active');
        stepPill1.classList.remove('done');
      }
      if (stepPill2) {
        stepPill2.classList.remove('active');
      }
      if (registerSubtitle) {
        registerSubtitle.textContent = 'Langkah 1 dari 2: Verifikasi Identitas Sekolah Siswa';
      }
    }
  }

  /**
   * Validasi input pada Langkah 1 (NISN & Tanggal Lahir)
   */
  function validateStep1() {
    const nisnVal = regNisn ? regNisn.value.trim() : '';
    const birthDateVal = regBirthDate ? regBirthDate.value.trim() : '';

    if (!nisnVal) {
      showStep(1);
      showAlert('error', 'Silakan isi Nomor Induk Siswa Nasional (NISN).');
      if (regNisn) regNisn.focus();
      return false;
    }

    if (!/^[0-9]{1,12}$/.test(nisnVal)) {
      showStep(1);
      showAlert('error', 'NISN harus berupa angka dan maksimal 12 digit.');
      if (regNisn) regNisn.focus();
      return false;
    }

    if (!birthDateVal) {
      showStep(1);
      showAlert('error', 'Silakan isi Tanggal Lahir untuk verifikasi identitas.');
      if (regBirthDate) regBirthDate.focus();
      return false;
    }

    return true;
  }

  /**
   * Menangani toggle visibilitas kata sandi dan konfirmasi
   */
  function initPasswordToggles() {
    function setVisibility(inputEl, iconEl, isVisible) {
      if (!inputEl) return;
      inputEl.type = isVisible ? 'text' : 'password';
      if (iconEl) {
        iconEl.textContent = isVisible ? 'visibility_off' : 'visibility';
      }
    }

    if (toggleRegPasswordBtn && regPassword) {
      toggleRegPasswordBtn.addEventListener('click', () => {
        const isCurrentlyText = regPassword.type === 'text';
        setVisibility(regPassword, regEyeIcon1, !isCurrentlyText);
      });
    }

    if (toggleRegConfirmBtn && regConfirmPassword) {
      toggleRegConfirmBtn.addEventListener('click', () => {
        const isCurrentlyText = regConfirmPassword.type === 'text';
        setVisibility(regConfirmPassword, regEyeIcon2, !isCurrentlyText);
      });
    }

    if (showRegPasswordCheck) {
      showRegPasswordCheck.addEventListener('change', () => {
        const checked = showRegPasswordCheck.checked;
        setVisibility(regPassword, regEyeIcon1, checked);
        setVisibility(regConfirmPassword, regEyeIcon2, checked);
      });
    }
  }

  /**
   * Mengirimkan data klaim akun ke backend Laravel via Fetch API (POST)
   */
  async function handleRegisterSubmit(e) {
    e.preventDefault();
    hideAlert();

    if (!validateStep1()) {
      return;
    }

    const nisnVal = regNisn ? regNisn.value.trim() : '';
    const birthDateVal = regBirthDate ? regBirthDate.value.trim() : '';
    const usernameVal = regUsername ? regUsername.value.trim() : '';
    const emailVal = regEmail ? regEmail.value.trim() : '';
    const passVal = regPassword ? regPassword.value : '';
    const confirmVal = regConfirmPassword ? regConfirmPassword.value : '';

    if (!usernameVal) {
      showAlert('error', 'Nama Pengguna (username) wajib diisi.');
      if (regUsername) regUsername.focus();
      return;
    }

    if (usernameVal.length < 3) {
      showAlert('error', 'Nama Pengguna minimal 3 karakter.');
      if (regUsername) regUsername.focus();
      return;
    }

    if (!emailVal) {
      showAlert('error', 'Alamat email wajib diisi.');
      if (regEmail) regEmail.focus();
      return;
    }

    if (!passVal) {
      showAlert('error', 'Kata sandi wajib diisi.');
      if (regPassword) regPassword.focus();
      return;
    }

    if (passVal.length < 8) {
      showAlert('error', 'Kata sandi minimal 8 karakter.');
      if (regPassword) regPassword.focus();
      return;
    }

    if (passVal !== confirmVal) {
      showAlert('error', 'Konfirmasi kata sandi tidak cocok. Harap periksa kembali.');
      if (regConfirmPassword) regConfirmPassword.focus();
      return;
    }

    setLoadingState(true);

    const endpoint = registerForm.getAttribute('action') || registerForm.action || '/register';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const payload = {
      nisn: nisnVal,
      birth_date: birthDateVal,
      username: usernameVal,
      email: emailVal,
      password: passVal,
      password_confirmation: confirmVal
    };

    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
        },
        body: JSON.stringify(payload)
      });

      const data = await response.json();

      if (response.ok && data.status === 'success') {
        try {
          localStorage.setItem(STORAGE_KEY_REMEMBER, usernameVal);
        } catch (err) {
          console.warn('Gagal menyimpan username di localStorage:', err);
        }

        const displayName = data.data?.full_name || usernameVal;
        showAlert('success', data.message || `Klaim akun berhasil! Selamat datang, ${displayName}. Mengalihkan...`);

        const redirectUrl = data.redirect_url || data.redirect || '/student/dashboard';
        setTimeout(() => {
          window.location.href = redirectUrl;
        }, 500);
      } else {
        const errorMessage = extractErrorMessage(data, 'Pendaftaran gagal. Silakan periksa kembali data Anda.');
        if (data.errors) {
          const firstErrorKey = Object.keys(data.errors)[0];
          if (firstErrorKey && STEP_1_FIELDS.includes(firstErrorKey)) {
            showStep(1);
          }
        }
        showAlert('error', errorMessage);
        setLoadingState(false);
      }
    } catch (networkError) {
      console.error('Register fetch error:', networkError);
      showAlert('error', 'Gagal terhubung ke server. Periksa koneksi Anda.');
      setLoadingState(false);
    }
  }

  /**
   * Mengekstrak pesan error pertama dari respons JSON Laravel
   */
  function extractErrorMessage(data, fallbackMessage) {
    if (data && data.errors) {
      const firstErrorKey = Object.keys(data.errors)[0];
      if (firstErrorKey && data.errors[firstErrorKey].length > 0) {
        return data.errors[firstErrorKey][0];
      }
    }

    return (data && data.message) ? data.message : fallbackMessage;
  }

  /**
   * Mengatur indikator loading pada tombol verifikasi Langkah 1
   */
  function setVerifyLoadingState(isLoading) {
    if (!btnNextStep) return;

    if (isLoading) {
      btnNextStep.disabled = true;
      btnNextStep.dataset.originalHtml = btnNextStep.innerHTML;
      btnNextStep.innerHTML = `
        <span class="material-symbols-outlined" style="animation: spin 1s linear infinite; font-size: 20px;">sync</span>
        <span>Memverifikasi...</span>
      `;
    } else {
      btnNextStep.disabled = false;
      if (btnNextStep.dataset.originalHtml) {
        btnNextStep.innerHTML = btnNextStep.dataset.originalHtml;
      }
    }
  }

  /**
   * Mengatur indikator loading pada tombol submit registrasi
   */
  function setLoadingState(isLoading) {
    if (!btnRegisterSubmit) return;

    if (isLoading) {
      btnRegisterSubmit.disabled = true;
      btnRegisterSubmit.dataset.originalHtml = btnRegisterSubmit.innerHTML;
      btnRegisterSubmit.innerHTML = `
        <span class="material-symbols-outlined" style="animation: spin 1s linear infinite; font-size: 20px;">sync</span>
        <span>Menyimpan & Mendaftarkan...</span>
      `;
    } else {
      btnRegisterSubmit.disabled = false;
      if (btnRegisterSubmit.dataset.originalHtml) {
        btnRegisterSubmit.innerHTML = btnRegisterSubmit.dataset.originalHtml;
      } else {
        btnRegisterSubmit.innerHTML = `
          <span class="btn-text">Daftar & Masuk</span>
          <span class="material-symbols-outlined">check_circle</span>
        `;
      }
    }
  }

  /**
   * Menampilkan pesan notifikasi alert
   */
  function showAlert(type, message) {
    if (!registerAlert || !regAlertText) return;

    registerAlert.className = `auth-alert ${type}`;
    regAlertText.textContent = message;

    if (regAlertIcon) {
      regAlertIcon.textContent = type === 'success' ? 'check_circle' : 'info';
    }

    registerAlert.style.display = 'flex';
  }

  /**
   * Menyembunyikan notifikasi alert
   */
  function hideAlert() {
    if (registerAlert) {
      registerAlert.style.display = 'none';
    }
  }
}
