function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showToast(message, type = 'success') {
  let container = document.querySelector('.admin-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'admin-toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `admin-toast ${type}`;

  const iconName =
    type === 'success' ? 'check_circle' : type === 'error' ? 'error' : 'info';

  toast.innerHTML = `
    <span class="material-symbols-outlined" style="color: #FFFFFF; font-size: 24px;">${iconName}</span>
    <span class="admin-toast-text">${escapeHtml(message)}</span>
  `;

  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 3200);
}

function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
}

function openStudentModal() {
  const modal = document.getElementById('modalStudent');
  if (modal) {
    const titleEl = document.getElementById('modalStudentTitle');
    if (titleEl) titleEl.textContent = 'Tambah Siswa Baru';
    const form = document.getElementById('studentForm');
    if (form) form.reset();
    const idInput = document.getElementById('studentFormId');
    if (idInput) idInput.value = '';
    openModal('modalStudent');
  }
}

window.openModal = openModal;
window.closeModal = closeModal;
window.openStudentModal = openStudentModal;

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('admin-modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const openModals = document.querySelectorAll('.admin-modal-overlay.open');
    openModals.forEach((m) => m.classList.remove('open'));
    document.body.style.overflow = '';
  }
});

function initAdminAuthSync() {
  const logoutBtn = document.getElementById('adminLogoutBtn');

  if (logoutBtn) {
    logoutBtn.addEventListener('click', (e) => {
      const form = logoutBtn.closest('form');
      if (form) {
        return;
      }

      e.preventDefault();
      const fallbackForm = document.createElement('form');
      fallbackForm.method = 'POST';
      fallbackForm.action = '/logout';
      const csrfToken = getCsrfToken();
      if (csrfToken) {
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = csrfToken;
        fallbackForm.appendChild(csrfInput);
      }
      document.body.appendChild(fallbackForm);
      fallbackForm.submit();
    });
  }

  const mobileToggle = document.querySelector('.mobile-nav-toggle');
  const navMenu = document.querySelector('.admin-nav-menu');
  if (mobileToggle && navMenu) {
    mobileToggle.addEventListener('click', () => {
      const isOpen = navMenu.style.display === 'flex';
      navMenu.style.display = isOpen ? 'none' : 'flex';
      if (!isOpen) {
        navMenu.style.flexDirection = 'column';
        navMenu.style.position = 'absolute';
        navMenu.style.top = '80px';
        navMenu.style.left = '20px';
        navMenu.style.right = '20px';
        navMenu.style.background = '#FFFFFF';
        navMenu.style.padding = '16px';
        navMenu.style.borderRadius = '12px';
        navMenu.style.boxShadow = '0 10px 25px rgba(0,0,0,0.1)';
        navMenu.style.zIndex = '100';
      }
    });
  }
}

function renderPagination(controlsEl, infoEl, pagination, unitLabel, state) {
  if (pagination) {
    state.currentPage = Number(pagination.current_page || 1);
    state.lastPage = Number(pagination.last_page || 1);
  }

  if (infoEl && pagination) {
    infoEl.textContent = `Menampilkan ${pagination.from || 0}–${pagination.to || 0} dari ${pagination.total || 0} ${unitLabel}`;
  }

  if (controlsEl && pagination) {
    controlsEl.dataset.currentPage = String(pagination.current_page || 1);
    controlsEl.dataset.lastPage = String(pagination.last_page || 1);

    let btns = `
      <button type="button" class="btn-page" ${pagination.current_page <= 1 ? 'disabled' : ''} id="btnPrevPage">
        <span class="material-symbols-outlined" style="font-size: 18px;">chevron_left</span>
      </button>
    `;
    for (let p = 1; p <= pagination.last_page; p++) {
      btns += `
        <button type="button" class="btn-page ${p === pagination.current_page ? 'active' : ''}" data-page="${p}">${p}</button>
      `;
    }
    btns += `
      <button type="button" class="btn-page" ${pagination.current_page >= pagination.last_page ? 'disabled' : ''} id="btnNextPage">
        <span class="material-symbols-outlined" style="font-size: 18px;">chevron_right</span>
      </button>
    `;
    controlsEl.innerHTML = btns;
  }
}

function bindPaginationControls(controlsEl, state, fetchFn) {
  if (!controlsEl) return;

  state.currentPage = Number(controlsEl.dataset.currentPage || 1);
  state.lastPage = Number(controlsEl.dataset.lastPage || 1);

  controlsEl.addEventListener('click', (e) => {
    const pageBtn = e.target.closest('[data-page]');
    if (pageBtn) {
      const page = Number(pageBtn.dataset.page);
      if (page !== state.currentPage) {
        fetchFn(page);
      }
      return;
    }
    if (e.target.closest('#btnPrevPage') && state.currentPage > 1) {
      fetchFn(state.currentPage - 1);
      return;
    }
    if (e.target.closest('#btnNextPage') && state.currentPage < state.lastPage) {
      fetchFn(state.currentPage + 1);
    }
  });
}

function syncSelectOptions(selectEl, defaultLabel, items, selectedValue) {
  if (!selectEl || !Array.isArray(items)) return;

  const currentVal = selectedValue ?? selectEl.value;
  selectEl.innerHTML =
    `<option value="">${escapeHtml(defaultLabel)}</option>` +
    items.map((item) => `<option value="${escapeHtml(item)}">${escapeHtml(item)}</option>`).join('');

  if (currentVal && items.includes(currentVal)) {
    selectEl.value = currentVal;
  }
}

function extractApiError(data, fallbackMessage) {
  if (data && data.errors) {
    return Object.values(data.errors).flat().join(', ');
  }
  return (data && data.message) || fallbackMessage;
}

function initStudentsPage() {
  const csrfToken = getCsrfToken();

  const state = {
    search: '',
    schoolFilter: '',
    menuFilter: '',
    currentPage: 1,
    lastPage: 1,
    activeEditId: null,
    deleteTargetId: null,
    searchTimeout: null,
  };

  const searchInput = document.getElementById('studentSearchInput');
  const schoolFilter = document.getElementById('studentSchoolFilter');
  const menuFilter = document.getElementById('studentMenuFilter');
  const tableBody = document.getElementById('studentsTableBody');
  const paginationControls = document.getElementById('studentPaginationControls');
  const paginationInfo = document.getElementById('studentPaginationInfo');
  const addBtn = document.getElementById('btnAddStudent');
  const modalForm = document.getElementById('studentForm');
  const deleteConfirmBtn = document.getElementById('btnConfirmDeleteStudent');

  if (searchInput) state.search = searchInput.value.trim();
  if (schoolFilter) state.schoolFilter = schoolFilter.value;
  if (menuFilter) state.menuFilter = menuFilter.value;

  function updateRecapKPI(recap) {
    if (!recap) return;
    const elTotal = document.getElementById('recapTotalSiswa');
    const elReguler = document.getElementById('recapMenuReguler');
    const elKhusus = document.getElementById('recapMenuKhusus');

    if (elTotal) elTotal.textContent = Number(recap.total).toLocaleString('id-ID');
    if (elReguler) elReguler.textContent = `${Number(recap.regular).toLocaleString('id-ID')} (${recap.regular_percent}%)`;
    if (elKhusus) elKhusus.textContent = `${Number(recap.special).toLocaleString('id-ID')} (${recap.special_percent}%)`;
  }

  function renderTable(students, pagination) {
    if (!tableBody) return;

    if (!students || students.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="9" style="text-align: center; padding: 40px; color: var(--color-muted);">
            <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">search_off</span>
            Tidak ada data siswa yang cocok dengan filter atau pencarian.
          </td>
        </tr>
      `;
    } else {
      tableBody.innerHTML = students
        .map((st, i) => {
          const schoolName = st.school ? st.school.name : 'Sekolah Tidak Ditemukan';
          const isActive = st.recipient_status === 'active' || st.recipient_status === 'aktif';
          const statusClass = isActive ? 'badge-status-active' : 'badge-status-inactive';
          const statusText = isActive ? 'Aktif' : 'Nonaktif';

          const hasAllergy = Array.isArray(st.allergies) && st.allergies.length > 0;
          const menuBadge = hasAllergy
            ? '<span class="badge badge-accent">Menu Khusus</span>'
            : '<span class="badge badge-primary">Reguler</span>';

          const allergyText = hasAllergy ? st.allergies.map((a) => a.name).join(', ') : '';
          const allergyDisplay = hasAllergy
            ? `<span class="badge-allergy"><span class="material-symbols-outlined" style="font-size: 13px;">warning</span>${escapeHtml(allergyText)}</span>`
            : '<span class="badge-allergy-safe">Tidak ada alergi</span>';

          const rowNo = (pagination.from || 1) + i;

          return `
          <tr data-student-id="${st.id}">
            <td class="col-no">${rowNo}</td>
            <td style="font-family: monospace; font-weight: 600;">${escapeHtml(st.nisn)}</td>
            <td>
              <div class="cell-title">${escapeHtml(st.name)}</div>
            </td>
            <td>
              <div class="cell-title" style="font-size: 13px;">${escapeHtml(schoolName)}</div>
            </td>
            <td><strong>${escapeHtml(st.class_name || '-')}</strong></td>
            <td>${menuBadge}</td>
            <td>${allergyDisplay}</td>
            <td><span class="badge-status ${statusClass}">${statusText}</span></td>
            <td class="col-actions">
              <div class="btn-action-group">
                <button type="button" class="btn-icon-action" data-edit-id="${st.id}" title="Edit Siswa">
                  <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                </button>
                <button type="button" class="btn-icon-action delete" data-delete-id="${st.id}" data-student-name="${escapeHtml(st.name)}" data-student-nisn="${escapeHtml(st.nisn)}" title="Hapus Siswa">
                  <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                </button>
              </div>
            </td>
          </tr>
        `;
        })
        .join('');
    }

    renderPagination(paginationControls, paginationInfo, pagination, 'siswa', state);
  }

  async function fetchStudents(page = 1) {
    state.currentPage = page;
    const params = new URLSearchParams();
    if (state.search) params.append('search', state.search);
    if (state.schoolFilter) params.append('school_id', state.schoolFilter);
    if (state.menuFilter) params.append('menu_type', state.menuFilter);
    params.append('page', page);

    try {
      const response = await fetch(`/admin/students?${params.toString()}`, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error('Gagal mengambil data siswa');
      }

      const data = await response.json();
      if (data.success) {
        updateRecapKPI(data.recap);
        renderTable(data.students, data.pagination);
      }
    } catch (err) {
      console.error(err);
      showToast('Gagal memuat data dari server', 'error');
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      clearTimeout(state.searchTimeout);
      state.searchTimeout = setTimeout(() => {
        state.search = e.target.value.trim();
        fetchStudents(1);
      }, 300);
    });
  }

  if (schoolFilter) {
    schoolFilter.addEventListener('change', (e) => {
      state.schoolFilter = e.target.value;
      fetchStudents(1);
    });
  }

  if (menuFilter) {
    menuFilter.addEventListener('change', (e) => {
      state.menuFilter = e.target.value;
      fetchStudents(1);
    });
  }

  bindPaginationControls(paginationControls, state, fetchStudents);

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      state.activeEditId = null;
      openStudentModal();
    });
  }

  if (tableBody) {
    tableBody.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-edit-id]');
      if (editBtn) {
        const id = Number(editBtn.dataset.editId);
        state.activeEditId = id;
        try {
          const res = await fetch(`/admin/students/${id}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          });
          const resData = await res.json();
          if (res.ok && resData.success && resData.data) {
            const student = resData.data;
            document.getElementById('modalStudentTitle').textContent = 'Ubah Data Siswa';
            document.getElementById('studentFormId').value = student.id;
            document.getElementById('studentFormNisn').value = student.nisn;
            document.getElementById('studentFormName').value = student.name;
            const birthDateInput = document.getElementById('studentFormBirthDate');
            if (birthDateInput) birthDateInput.value = student.birth_date || '';
            document.getElementById('studentFormSchool').value = student.school_id;
            filterStudentClassOptions(student.school_id, student.class_id);
            document.getElementById('studentFormMenuType').value = student.menu_type;
            document.getElementById('studentFormAllergies').value = student.allergies;
            document.getElementById('studentFormStatus').value = student.recipient_status;
            openModal('modalStudent');
          } else {
            showToast(extractApiError(resData, 'Gagal mengambil detail siswa'), 'error');
          }
        } catch (err) {
          console.error(err);
          showToast('Gagal mengambil data detail siswa', 'error');
        }
        return;
      }

      const deleteBtn = e.target.closest('[data-delete-id]');
      if (deleteBtn) {
        const id = Number(deleteBtn.dataset.deleteId);
        state.deleteTargetId = id;
        const studentName = deleteBtn.dataset.studentName || 'Siswa Terpilih';
        const studentNisn = deleteBtn.dataset.studentNisn || '-';
        document.getElementById('deleteStudentName').textContent = `${studentName} (NISN: ${studentNisn})`;
        openModal('modalDeleteStudent');
      }
    });
  }

  const studentSchoolSelect = document.getElementById('studentFormSchool');
  const studentClassSelect = document.getElementById('studentFormClass');
  const allClassOptions = studentClassSelect
    ? Array.from(studentClassSelect.querySelectorAll('option[data-school-id]')).map((opt) => ({
        id: opt.value,
        schoolId: opt.dataset.schoolId,
        name: opt.textContent,
      }))
    : [];

  function filterStudentClassOptions(schoolId, selectedClassId = '') {
    if (!studentClassSelect) return;

    const targetSchoolId = String(schoolId || '');
    const filtered = targetSchoolId
      ? allClassOptions.filter((item) => String(item.schoolId) === targetSchoolId)
      : [];

    studentClassSelect.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.disabled = true;
    placeholder.selected = !selectedClassId;
    placeholder.textContent = targetSchoolId
      ? (filtered.length > 0 ? 'Pilih Kelas' : 'Belum ada kelas untuk sekolah ini')
      : 'Pilih Sekolah Terlebih Dahulu';
    studentClassSelect.appendChild(placeholder);

    filtered.forEach((item) => {
      const opt = document.createElement('option');
      opt.value = item.id;
      opt.dataset.schoolId = item.schoolId;
      opt.textContent = item.name;
      if (String(selectedClassId) === String(item.id)) {
        opt.selected = true;
      }
      studentClassSelect.appendChild(opt);
    });
  }

  if (studentSchoolSelect && studentClassSelect) {
    studentSchoolSelect.addEventListener('change', () => {
      filterStudentClassOptions(studentSchoolSelect.value, '');
    });
    filterStudentClassOptions(studentSchoolSelect.value, '');
  }

  if (modalForm) {
    modalForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const nisn = document.getElementById('studentFormNisn').value.trim();
      const name = document.getElementById('studentFormName').value.trim();
      const birthDateEl = document.getElementById('studentFormBirthDate');
      const birthDate = birthDateEl ? birthDateEl.value.trim() : '';
      const schoolId = Number(document.getElementById('studentFormSchool').value);
      const classId = Number(document.getElementById('studentFormClass').value);
      const menuType = document.getElementById('studentFormMenuType').value;
      const allergies = document.getElementById('studentFormAllergies').value.trim();
      const status = document.getElementById('studentFormStatus').value;

      const isEdit = Boolean(state.activeEditId);

      if (!nisn || !name || (!isEdit && !birthDate) || !schoolId || !classId) {
        showToast('Mohon lengkapi seluruh field wajib!', 'error');
        return;
      }

      const payload = {
        nisn,
        name,
        birth_date: birthDate || null,
        school_id: schoolId,
        class_id: classId,
        menu_type: menuType,
        allergies,
        recipient_status: status,
      };

      const url = isEdit ? `/admin/students/${state.activeEditId}` : '/admin/students';
      const method = isEdit ? 'PUT' : 'POST';

      try {
        const response = await fetch(url, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Terjadi kesalahan saat menyimpan data'), 'error');
          return;
        }

        showToast(data.message, 'success');
        closeModal('modalStudent');
        state.activeEditId = null;
        fetchStudents(isEdit ? state.currentPage : 1);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan jaringan/server', 'error');
      }
    });
  }

  if (deleteConfirmBtn) {
    deleteConfirmBtn.addEventListener('click', async () => {
      if (!state.deleteTargetId) return;

      try {
        const response = await fetch(`/admin/students/${state.deleteTargetId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menghapus siswa'), 'error');
          return;
        }

        showToast(data.message, 'info');
        closeModal('modalDeleteStudent');
        state.deleteTargetId = null;
        fetchStudents(state.currentPage);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan saat menghapus data', 'error');
      }
    });
  }
}

function initSchoolsPage() {
  const csrfToken = getCsrfToken();

  const state = {
    search: '',
    regencyFilter: '',
    statusFilter: '',
    currentPage: 1,
    lastPage: 1,
    activeEditId: null,
    deleteTargetId: null,
    searchTimeout: null,
  };

  const searchInput = document.getElementById('schoolSearchInput');
  const regencyFilter = document.getElementById('schoolRegencyFilter');
  const statusFilter = document.getElementById('schoolStatusFilter');
  const tableBody = document.getElementById('schoolsTableBody');
  const paginationControls = document.getElementById('schoolPaginationControls');
  const paginationInfo = document.getElementById('schoolPaginationInfo');
  const addBtn = document.getElementById('btnAddSchool');
  const modalForm = document.getElementById('schoolForm');
  const deleteConfirmBtn = document.getElementById('btnConfirmDeleteSchool');

  if (searchInput) state.search = searchInput.value.trim();
  if (regencyFilter) state.regencyFilter = regencyFilter.value;
  if (statusFilter) state.statusFilter = statusFilter.value;

  function updateKPI(recap) {
    if (!recap) return;
    const elTotal = document.getElementById('kpiTotalSekolahPage');
    const elActive = document.getElementById('kpiSekolahAktif');
    if (elTotal) elTotal.textContent = Number(recap.total).toLocaleString('id-ID');
    if (elActive) elActive.textContent = `${Number(recap.active).toLocaleString('id-ID')} Terlayani`;
  }

  function renderTable(schools, pagination) {
    if (!tableBody) return;

    if (!schools || schools.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="7" style="text-align: center; padding: 40px; color: var(--color-muted);">
            <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">domain_disabled</span>
            Tidak ada data sekolah yang cocok.
          </td>
        </tr>
      `;
    } else {
      tableBody.innerHTML = schools
        .map((sch, i) => {
          const sppgName = sch.sppg_unit ? sch.sppg_unit.name : 'Belum Ditugaskan';
          const statusClass =
            sch.status === 'active'
              ? 'badge-status-active'
              : sch.status === 'pending'
              ? 'badge-status-process'
              : 'badge-status-inactive';
          const statusLabel =
            sch.status === 'active' ? 'Aktif' : sch.status === 'pending' ? 'Proses' : 'Nonaktif';
          const rowNo = (pagination.from || 1) + i;

          return `
          <tr data-school-id="${sch.id}">
            <td class="col-no">${rowNo}</td>
            <td>
              <div class="cell-title">${escapeHtml(sch.name)}</div>
              <div class="cell-sub">${escapeHtml(sch.education_level)} &bull; NPSN: ${escapeHtml(sch.npsn)} &bull; ${escapeHtml(sch.address || '-')}</div>
            </td>
            <td>
              <strong>${escapeHtml(sch.city)}</strong>
              <div class="cell-sub">Kec. ${escapeHtml(sch.district)}</div>
            </td>
            <td>
              <div class="school-badges-stack">
                <span class="badge badge-primary">${Number(sch.students_count || 0).toLocaleString('id-ID')} Siswa</span>
                <span class="badge badge-secondary school-classes-badge" data-school-classes-count="${sch.id}">${Number(sch.classes_count || 0).toLocaleString('id-ID')} Kelas</span>
              </div>
            </td>
            <td>
              <div class="cell-title" style="font-size: 13px;">${escapeHtml(sppgName)}</div>
            </td>
            <td><span class="badge-status ${statusClass}">${statusLabel}</span></td>
            <td class="col-actions">
              <div class="btn-action-group">
                <button type="button" class="btn-icon-action" data-classes-id="${sch.id}" data-school-name="${escapeHtml(sch.name)}" title="Kelola Kelas">
                  <span class="material-symbols-outlined" style="font-size: 18px;">meeting_room</span>
                </button>
                <button type="button" class="btn-icon-action" data-edit-id="${sch.id}" title="Edit Sekolah">
                  <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                </button>
                <button type="button" class="btn-icon-action delete" data-delete-id="${sch.id}" data-school-name="${escapeHtml(sch.name)}" data-school-npsn="${escapeHtml(sch.npsn)}" title="Hapus Sekolah">
                  <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                </button>
              </div>
            </td>
          </tr>
        `;
        })
        .join('');
    }

    renderPagination(paginationControls, paginationInfo, pagination, 'sekolah', state);
  }

  async function fetchSchools(page = 1) {
    state.currentPage = page;
    const params = new URLSearchParams();
    if (state.search) params.append('search', state.search);
    if (state.regencyFilter) params.append('regency', state.regencyFilter);
    if (state.statusFilter) params.append('status', state.statusFilter);
    params.append('page', page);

    try {
      const response = await fetch(`/admin/schools?${params.toString()}`, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error('Gagal mengambil data sekolah');
      }

      const data = await response.json();
      if (data.success) {
        updateKPI(data.recap);
        syncSelectOptions(regencyFilter, 'Semua Wilayah', data.regencies, state.regencyFilter);
        renderTable(data.schools, data.pagination);
      }
    } catch (err) {
      console.error(err);
      showToast('Gagal memuat data sekolah dari server', 'error');
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      clearTimeout(state.searchTimeout);
      state.searchTimeout = setTimeout(() => {
        state.search = e.target.value.trim();
        fetchSchools(1);
      }, 300);
    });
  }

  if (regencyFilter) {
    regencyFilter.addEventListener('change', (e) => {
      state.regencyFilter = e.target.value;
      fetchSchools(1);
    });
  }

  if (statusFilter) {
    statusFilter.addEventListener('change', (e) => {
      state.statusFilter = e.target.value;
      fetchSchools(1);
    });
  }

  bindPaginationControls(paginationControls, state, fetchSchools);

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      state.activeEditId = null;
      document.getElementById('modalSchoolTitle').textContent = 'Tambah Sekolah Mitra';
      modalForm.reset();
      document.getElementById('schoolFormId').value = '';
      openModal('modalSchool');
    });
  }

  if (tableBody) {
    tableBody.addEventListener('click', async (e) => {
      const classesBtn = e.target.closest('[data-classes-id]');
      if (classesBtn) {
        const id = Number(classesBtn.dataset.classesId);
        const schoolName = classesBtn.dataset.schoolName || 'Sekolah Mitra';
        openSchoolClassesModal(id, schoolName);
        return;
      }

      const editBtn = e.target.closest('[data-edit-id]');
      if (editBtn) {
        const id = Number(editBtn.dataset.editId);
        state.activeEditId = id;
        try {
          const res = await fetch(`/admin/schools/${id}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          });
          const resData = await res.json();
          if (res.ok && resData.success && resData.data) {
            const school = resData.data;
            document.getElementById('modalSchoolTitle').textContent = 'Ubah Data Sekolah';
            document.getElementById('schoolFormId').value = school.id;
            document.getElementById('schoolFormNpsn').value = school.npsn;
            document.getElementById('schoolFormName').value = school.name;
            document.getElementById('schoolFormLevel').value = school.education_level;
            document.getElementById('schoolFormDistrict').value = school.district;
            document.getElementById('schoolFormRegency').value = school.city;
            document.getElementById('schoolFormSppg').value = school.sppg_id;
            document.getElementById('schoolFormPic').value = school.pic_name || '';
            document.getElementById('schoolFormAddress').value = school.address || '';
            document.getElementById('schoolFormStatus').value = school.status;
            openModal('modalSchool');
          } else {
            showToast(extractApiError(resData, 'Gagal mengambil detail sekolah'), 'error');
          }
        } catch (err) {
          console.error(err);
          showToast('Gagal mengambil data detail sekolah', 'error');
        }
        return;
      }

      const deleteBtn = e.target.closest('[data-delete-id]');
      if (deleteBtn) {
        const id = Number(deleteBtn.dataset.deleteId);
        state.deleteTargetId = id;
        const schoolName = deleteBtn.dataset.schoolName || 'Sekolah Terpilih';
        const schoolNpsn = deleteBtn.dataset.schoolNpsn || '-';
        document.getElementById('deleteSchoolName').textContent = `${schoolName} (NPSN: ${schoolNpsn})`;
        openModal('modalDeleteSchool');
      }
    });
  }

  const schoolClassForm = document.getElementById('schoolClassForm');
  const schoolClassNameInput = document.getElementById('schoolClassNameInput');
  const schoolClassesList = document.getElementById('schoolClassesList');
  const schoolClassesSubtitle = document.getElementById('schoolClassesSubtitle');
  let activeClassesSchoolId = null;

  function updateSchoolClassesBadge(schoolId, count) {
    const badge = document.querySelector(`[data-school-classes-count="${schoolId}"]`);
    if (badge) {
      badge.textContent = `${Number(count || 0).toLocaleString('id-ID')} Kelas`;
    }
  }

  function renderSchoolClasses(classes) {
    if (!schoolClassesList) return;
    if (!classes || classes.length === 0) {
      schoolClassesList.innerHTML = '<li class="school-classes-empty">Belum ada kelas terdaftar untuk sekolah ini.</li>';
      return;
    }

    schoolClassesList.innerHTML = classes
      .map((cls) => {
        const count = Number(cls.students_count || 0);
        const disabledAttr = count > 0 ? 'disabled title="Tidak dapat dihapus karena masih memiliki siswa"' : 'title="Hapus Kelas"';
        return `
          <li class="school-class-item" data-class-id="${cls.id}">
            <div class="school-class-meta">
              <span class="school-class-name">${escapeHtml(cls.name)}</span>
              <span class="badge badge-primary">${count.toLocaleString('id-ID')} Siswa</span>
            </div>
            <button type="button" class="btn-icon-action delete" data-delete-class-id="${cls.id}" data-class-name="${escapeHtml(cls.name)}" ${disabledAttr}>
              <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
            </button>
          </li>
        `;
      })
      .join('');
  }

  async function loadSchoolClasses(schoolId) {
    if (!schoolClassesList) return;
    schoolClassesList.innerHTML = '<li class="school-classes-empty">Memuat daftar kelas...</li>';
    try {
      const res = await fetch(`/admin/schools/${schoolId}/classes`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();
      if (res.ok && data.success) {
        if (schoolClassesSubtitle && data.school) {
          schoolClassesSubtitle.textContent = `${data.school.name} (${data.school.education_level})`;
        }
        renderSchoolClasses(data.classes || []);
        updateSchoolClassesBadge(schoolId, (data.classes || []).length);
      } else {
        schoolClassesList.innerHTML = '<li class="school-classes-empty">Gagal memuat daftar kelas.</li>';
        showToast(extractApiError(data, 'Gagal memuat daftar kelas'), 'error');
      }
    } catch (err) {
      console.error(err);
      schoolClassesList.innerHTML = '<li class="school-classes-empty">Terjadi kesalahan jaringan.</li>';
      showToast('Gagal memuat daftar kelas', 'error');
    }
  }

  function openSchoolClassesModal(schoolId, schoolName) {
    activeClassesSchoolId = schoolId;
    if (schoolClassesSubtitle) schoolClassesSubtitle.textContent = schoolName;
    if (schoolClassNameInput) schoolClassNameInput.value = '';
    openModal('modalSchoolClasses');
    loadSchoolClasses(schoolId);
  }

  if (schoolClassForm) {
    schoolClassForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!activeClassesSchoolId) return;
      const name = schoolClassNameInput ? schoolClassNameInput.value.trim() : '';
      if (!name) {
        showToast('Nama kelas wajib diisi.', 'error');
        return;
      }

      const btn = document.getElementById('btnAddSchoolClass');
      if (btn) btn.disabled = true;

      try {
        const res = await fetch(`/admin/schools/${activeClassesSchoolId}/classes`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({ name }),
        });
        const data = await res.json();
        if (res.ok && data.success) {
          if (schoolClassNameInput) schoolClassNameInput.value = '';
          showToast(data.message || 'Kelas berhasil ditambahkan!', 'success');
          await loadSchoolClasses(activeClassesSchoolId);
        } else {
          showToast(extractApiError(data, 'Gagal menambahkan kelas'), 'error');
        }
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan jaringan saat menambah kelas', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  }

  if (schoolClassesList) {
    schoolClassesList.addEventListener('click', async (e) => {
      const delBtn = e.target.closest('[data-delete-class-id]');
      if (!delBtn || delBtn.disabled || !activeClassesSchoolId) return;

      const classId = Number(delBtn.dataset.deleteClassId);
      const className = delBtn.dataset.className || 'kelas ini';
      if (!confirm(`Apakah Anda yakin ingin menghapus kelas "${className}"?`)) return;

      delBtn.disabled = true;
      try {
        const res = await fetch(`/admin/schools/${activeClassesSchoolId}/classes/${classId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': getCsrfToken(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || 'Kelas berhasil dihapus!', 'success');
          await loadSchoolClasses(activeClassesSchoolId);
        } else {
          delBtn.disabled = false;
          showToast(extractApiError(data, 'Gagal menghapus kelas'), 'error');
        }
      } catch (err) {
        console.error(err);
        delBtn.disabled = false;
        showToast('Terjadi kesalahan jaringan saat menghapus kelas', 'error');
      }
    });
  }

  if (modalForm) {
    modalForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const npsn = document.getElementById('schoolFormNpsn').value.trim();
      const name = document.getElementById('schoolFormName').value.trim();
      const educationLevel = document.getElementById('schoolFormLevel').value;
      const district = document.getElementById('schoolFormDistrict').value.trim();
      const city = document.getElementById('schoolFormRegency').value;
      const sppgId = Number(document.getElementById('schoolFormSppg').value);
      const picName = document.getElementById('schoolFormPic').value.trim();
      const address = document.getElementById('schoolFormAddress').value.trim();
      const status = document.getElementById('schoolFormStatus').value;

      if (!npsn || !name || !educationLevel || !district || !city || !sppgId || !address) {
        showToast('Mohon lengkapi seluruh field wajib!', 'error');
        return;
      }

      const payload = {
        npsn,
        name,
        education_level: educationLevel,
        district,
        city,
        sppg_id: sppgId,
        pic_name: picName,
        address,
        status,
      };

      const isEdit = Boolean(state.activeEditId);
      const url = isEdit ? `/admin/schools/${state.activeEditId}` : '/admin/schools';
      const method = isEdit ? 'PUT' : 'POST';

      try {
        const response = await fetch(url, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menyimpan data sekolah'), 'error');
          return;
        }

        showToast(data.message, 'success');
        closeModal('modalSchool');
        state.activeEditId = null;
        fetchSchools(isEdit ? state.currentPage : 1);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan jaringan/server', 'error');
      }
    });
  }

  if (deleteConfirmBtn) {
    deleteConfirmBtn.addEventListener('click', async () => {
      if (!state.deleteTargetId) return;

      try {
        const response = await fetch(`/admin/schools/${state.deleteTargetId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menghapus data sekolah'), 'error');
          closeModal('modalDeleteSchool');
          return;
        }

        showToast(data.message, 'info');
        closeModal('modalDeleteSchool');
        state.deleteTargetId = null;
        fetchSchools(state.currentPage);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan saat menghapus sekolah', 'error');
      }
    });
  }
}

function initSppgPage() {
  const csrfToken = getCsrfToken();

  const state = {
    search: '',
    regencyFilter: '',
    statusFilter: '',
    currentPage: 1,
    lastPage: 1,
    activeEditId: null,
    deleteTargetId: null,
    searchTimeout: null,
  };

  const searchInput = document.getElementById('sppgSearchInput');
  const regencyFilter = document.getElementById('sppgRegencyFilter');
  const statusFilter = document.getElementById('sppgStatusFilter');
  const tableBody = document.getElementById('sppgTableBody');
  const paginationControls = document.getElementById('sppgPaginationControls');
  const paginationInfo = document.getElementById('sppgPaginationInfo');
  const addBtn = document.getElementById('btnAddSppg');
  const modalForm = document.getElementById('sppgForm');
  const deleteConfirmBtn = document.getElementById('btnConfirmDeleteSppg');

  if (searchInput) state.search = searchInput.value.trim();
  if (regencyFilter) state.regencyFilter = regencyFilter.value;
  if (statusFilter) state.statusFilter = statusFilter.value;

  function updateKPI(recap) {
    if (!recap) return;
    const elTotal = document.getElementById('kpiTotalSppgPage');
    const elCapacity = document.getElementById('kpiKapasitasPorsi');

    if (elTotal) elTotal.textContent = Number(recap.total).toLocaleString('id-ID');
    if (elCapacity) elCapacity.textContent = `${Number(recap.total_capacity).toLocaleString('id-ID')} Porsi/Hari`;
  }

  function renderTable(sppgUnits, pagination) {
    if (!tableBody) return;

    if (!sppgUnits || sppgUnits.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="8" style="text-align: center; padding: 40px; color: var(--color-muted);">
            <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">kitchen</span>
            Tidak ada data SPPG yang cocok.
          </td>
        </tr>
      `;
    } else {
      tableBody.innerHTML = sppgUnits
        .map((sp, i) => {
          const statusClass =
            sp.status === 'active'
              ? 'badge-status-active'
              : sp.status === 'maintenance'
              ? 'badge-status-process'
              : 'badge-status-inactive';
          const statusLabel =
            sp.status === 'active'
              ? 'Aktif'
              : sp.status === 'maintenance'
              ? 'Pemeliharaan'
              : 'Nonaktif';
          const rowNo = (pagination.from || 1) + i;

          return `
          <tr data-sppg-id="${sp.id}">
            <td class="col-no">${rowNo}</td>
            <td>
              <div class="cell-title">${escapeHtml(sp.name)}</div>
              <div class="cell-sub">Kode: ${escapeHtml(sp.code)} &bull; PJ: ${escapeHtml(sp.contact_person || '-')} (${escapeHtml(sp.phone || '-')})</div>
            </td>
            <td><strong>${escapeHtml(sp.region)}</strong></td>
            <td style="max-width: 200px; font-size: 13px;">${escapeHtml(sp.address || '-')}</td>
            <td>
              <strong>${Number(sp.capacity || 0).toLocaleString('id-ID')}</strong> <span class="cell-sub">porsi/hari</span>
            </td>
            <td>
              <span class="badge badge-primary">${Number(sp.schools_count || 0).toLocaleString('id-ID')} Sekolah</span>
            </td>
            <td><span class="badge-status ${statusClass}">${statusLabel}</span></td>
            <td class="col-actions">
              <div class="btn-action-group">
                <button type="button" class="btn-icon-action" data-edit-id="${sp.id}" title="Edit SPPG">
                  <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                </button>
                <button type="button" class="btn-icon-action delete" data-delete-id="${sp.id}" data-sppg-name="${escapeHtml(sp.name)}" data-sppg-code="${escapeHtml(sp.code)}" title="Hapus SPPG">
                  <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                </button>
              </div>
            </td>
          </tr>
        `;
        })
        .join('');
    }

    renderPagination(paginationControls, paginationInfo, pagination, 'unit SPPG', state);
  }

  async function fetchSppg(page = 1) {
    state.currentPage = page;
    const params = new URLSearchParams();
    if (state.search) params.append('search', state.search);
    if (state.regencyFilter) params.append('regency', state.regencyFilter);
    if (state.statusFilter) params.append('status', state.statusFilter);
    params.append('page', page);

    try {
      const response = await fetch(`/admin/sppg?${params.toString()}`, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error('Gagal mengambil data SPPG');
      }

      const data = await response.json();
      if (data.success) {
        updateKPI(data.recap);
        syncSelectOptions(regencyFilter, 'Semua Wilayah', data.regencies, state.regencyFilter);
        renderTable(data.sppg_units, data.pagination);
      }
    } catch (err) {
      console.error(err);
      showToast('Gagal memuat data unit SPPG dari server', 'error');
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      clearTimeout(state.searchTimeout);
      state.searchTimeout = setTimeout(() => {
        state.search = e.target.value.trim();
        fetchSppg(1);
      }, 300);
    });
  }

  if (regencyFilter) {
    regencyFilter.addEventListener('change', (e) => {
      state.regencyFilter = e.target.value;
      fetchSppg(1);
    });
  }

  if (statusFilter) {
    statusFilter.addEventListener('change', (e) => {
      state.statusFilter = e.target.value;
      fetchSppg(1);
    });
  }

  bindPaginationControls(paginationControls, state, fetchSppg);

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      state.activeEditId = null;
      document.getElementById('modalSppgTitle').textContent = 'Tambah Unit SPPG';
      modalForm.reset();
      document.getElementById('sppgFormId').value = '';
      openModal('modalSppg');
    });
  }

  if (tableBody) {
    tableBody.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-edit-id]');
      if (editBtn) {
        const id = Number(editBtn.dataset.editId);
        state.activeEditId = id;
        try {
          const res = await fetch(`/admin/sppg/${id}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          });
          const resData = await res.json();
          if (res.ok && resData.success && resData.data) {
            const sp = resData.data;
            document.getElementById('modalSppgTitle').textContent = 'Ubah Unit SPPG';
            document.getElementById('sppgFormId').value = sp.id;
            document.getElementById('sppgFormCode').value = sp.code;
            document.getElementById('sppgFormName').value = sp.name;
            document.getElementById('sppgFormRegency').value = sp.region;
            document.getElementById('sppgFormCapacity').value = sp.capacity;
            document.getElementById('sppgFormContact').value = sp.contact_person || '';
            document.getElementById('sppgFormPhone').value = sp.phone || '';
            document.getElementById('sppgFormAddress').value = sp.address || '';
            document.getElementById('sppgFormStatus').value = sp.status;
            openModal('modalSppg');
          } else {
            showToast(extractApiError(resData, 'Gagal mengambil detail SPPG'), 'error');
          }
        } catch (err) {
          console.error(err);
          showToast('Gagal mengambil data detail SPPG', 'error');
        }
        return;
      }

      const deleteBtn = e.target.closest('[data-delete-id]');
      if (deleteBtn) {
        const id = Number(deleteBtn.dataset.deleteId);
        state.deleteTargetId = id;
        const sppgName = deleteBtn.dataset.sppgName || 'Unit SPPG Terpilih';
        const sppgCode = deleteBtn.dataset.sppgCode || '-';
        document.getElementById('deleteSppgName').textContent = `${sppgName} (${sppgCode})`;
        openModal('modalDeleteSppg');
      }
    });
  }

  if (modalForm) {
    modalForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const code = document.getElementById('sppgFormCode').value.trim();
      const name = document.getElementById('sppgFormName').value.trim();
      const region = document.getElementById('sppgFormRegency').value;
      const capacity = Number(document.getElementById('sppgFormCapacity').value);
      const contactPerson = document.getElementById('sppgFormContact').value.trim();
      const phone = document.getElementById('sppgFormPhone').value.trim();
      const address = document.getElementById('sppgFormAddress').value.trim();
      const status = document.getElementById('sppgFormStatus').value;

      if (!code || !name || !region || !capacity || !address) {
        showToast('Mohon lengkapi seluruh field wajib!', 'error');
        return;
      }

      const payload = {
        code,
        name,
        region,
        capacity,
        contact_person: contactPerson,
        phone,
        address,
        status,
      };

      const isEdit = Boolean(state.activeEditId);
      const url = isEdit ? `/admin/sppg/${state.activeEditId}` : '/admin/sppg';
      const method = isEdit ? 'PUT' : 'POST';

      try {
        const response = await fetch(url, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menyimpan data SPPG'), 'error');
          return;
        }

        showToast(data.message, 'success');
        closeModal('modalSppg');
        state.activeEditId = null;
        fetchSppg(isEdit ? state.currentPage : 1);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan jaringan/server', 'error');
      }
    });
  }

  if (deleteConfirmBtn) {
    deleteConfirmBtn.addEventListener('click', async () => {
      if (!state.deleteTargetId) return;

      try {
        const response = await fetch(`/admin/sppg/${state.deleteTargetId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menghapus unit SPPG'), 'error');
          closeModal('modalDeleteSppg');
          return;
        }

        showToast(data.message, 'info');
        closeModal('modalDeleteSppg');
        state.deleteTargetId = null;
        fetchSppg(state.currentPage);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan saat menghapus unit SPPG', 'error');
      }
    });
  }
}

function initUsersPage() {
  const csrfToken = getCsrfToken();

  const state = {
    search: '',
    roleFilter: '',
    statusFilter: '',
    currentPage: 1,
    lastPage: 1,
    activeEditId: null,
    deleteTargetId: null,
    searchTimeout: null,
  };

  const searchInput = document.getElementById('userSearchInput');
  const roleFilter = document.getElementById('userRoleFilter');
  const statusFilter = document.getElementById('userStatusFilter');
  const tableBody = document.getElementById('usersTableBody');
  const paginationControls = document.getElementById('userPaginationControls');
  const paginationInfo = document.getElementById('userPaginationInfo');
  const addBtn = document.getElementById('btnAddUser');
  const modalForm = document.getElementById('userForm');
  const deleteConfirmBtn = document.getElementById('btnConfirmDeleteUser');
  const passwordHelp = document.getElementById('userFormPasswordHelp');

  if (searchInput) state.search = searchInput.value.trim();
  if (roleFilter) state.roleFilter = roleFilter.value;
  if (statusFilter) state.statusFilter = statusFilter.value;

  function updateKPI(recap) {
    if (!recap) return;
    const elTotal = document.getElementById('kpiTotalUsersPage');
    const elAdmin = document.getElementById('kpiUserAdmin');
    const elSppg = document.getElementById('kpiUserSppg');
    const elSiswa = document.getElementById('kpiUserSiswa');

    if (elTotal) elTotal.textContent = Number(recap.total).toLocaleString('id-ID');
    if (elAdmin) elAdmin.textContent = Number(recap.admin).toLocaleString('id-ID');
    if (elSppg) elSppg.textContent = Number(recap.sppg).toLocaleString('id-ID');
    if (elSiswa) elSiswa.textContent = Number(recap.student).toLocaleString('id-ID');
  }

  function renderTable(users, pagination, currentUserId) {
    if (!tableBody) return;

    if (!users || users.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="7" style="text-align: center; padding: 40px; color: var(--color-muted);">
            <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">person_off</span>
            Tidak ada data pengguna yang cocok.
          </td>
        </tr>
      `;
    } else {
      tableBody.innerHTML = users
        .map((u, i) => {
          const isActive = u.status === 'active';
          const statusClass = isActive ? 'badge-status-active' : 'badge-status-inactive';
          const statusLabel = isActive ? 'Aktif' : 'Nonaktif';

          const roleBadgeClass =
            u.role === 'admin'
              ? 'badge-role-admin'
              : u.role === 'sppg'
              ? 'badge-role-sppg'
              : 'badge-role-siswa';
          const roleLabel =
            u.role === 'admin' ? 'Admin' : u.role === 'sppg' ? 'Petugas SPPG' : 'Siswa';

          const isSelf = Number(u.id) === Number(currentUserId);
          const rowNo = (pagination.from || 1) + i;

          return `
          <tr data-user-id="${u.id}">
            <td class="col-no">${rowNo}</td>
            <td>
              <div class="cell-title">${escapeHtml(u.full_name)}</div>
              <div class="cell-sub">${escapeHtml(u.email)}</div>
            </td>
            <td><span style="font-family: monospace; font-weight: 700;">@${escapeHtml(u.username)}</span></td>
            <td><span class="badge ${roleBadgeClass}">${roleLabel}</span></td>
            <td>${escapeHtml(u.institution || '-')}</td>
            <td><span class="badge-status ${statusClass}">${statusLabel}</span></td>
            <td class="col-actions">
              <div class="btn-action-group">
                <button type="button" class="btn-icon-action" data-edit-id="${u.id}" title="Edit Pengguna">
                  <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                </button>
                <button type="button" class="btn-icon-action delete" data-delete-id="${u.id}" data-user-name="${escapeHtml(u.full_name)}" data-username="${escapeHtml(u.username)}" title="${isSelf ? 'Akun sedang aktif digunakan' : 'Hapus Pengguna'}" ${isSelf ? 'disabled' : ''}>
                  <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                </button>
              </div>
            </td>
          </tr>
        `;
        })
        .join('');
    }

    renderPagination(paginationControls, paginationInfo, pagination, 'pengguna', state);
  }

  async function fetchUsers(page = 1) {
    state.currentPage = page;
    const params = new URLSearchParams();
    if (state.search) params.append('search', state.search);
    if (state.roleFilter) params.append('role', state.roleFilter);
    if (state.statusFilter) params.append('status', state.statusFilter);
    params.append('page', page);

    try {
      const response = await fetch(`/admin/users?${params.toString()}`, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error('Gagal mengambil data pengguna');
      }

      const data = await response.json();
      if (data.success) {
        updateKPI(data.recap);
        renderTable(data.users, data.pagination, data.current_user_id);
      }
    } catch (err) {
      console.error(err);
      showToast('Gagal memuat data pengguna dari server', 'error');
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      clearTimeout(state.searchTimeout);
      state.searchTimeout = setTimeout(() => {
        state.search = e.target.value.trim();
        fetchUsers(1);
      }, 300);
    });
  }

  if (roleFilter) {
    roleFilter.addEventListener('change', (e) => {
      state.roleFilter = e.target.value;
      fetchUsers(1);
    });
  }

  if (statusFilter) {
    statusFilter.addEventListener('change', (e) => {
      state.statusFilter = e.target.value;
      fetchUsers(1);
    });
  }

  bindPaginationControls(paginationControls, state, fetchUsers);

  if (addBtn) {
    addBtn.addEventListener('click', () => {
      state.activeEditId = null;
      document.getElementById('modalUserTitle').textContent = 'Tambah Pengguna Baru';
      modalForm.reset();
      document.getElementById('userFormId').value = '';
      if (passwordHelp) {
        passwordHelp.textContent = 'Kosongkan untuk sandi bawaan (password123) saat tambah akun.';
      }
      openModal('modalUser');
    });
  }

  if (tableBody) {
    tableBody.addEventListener('click', async (e) => {
      const editBtn = e.target.closest('[data-edit-id]');
      if (editBtn) {
        const id = Number(editBtn.dataset.editId);
        state.activeEditId = id;
        try {
          const res = await fetch(`/admin/users/${id}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          });
          const resData = await res.json();
          if (res.ok && resData.success && resData.data) {
            const user = resData.data;
            document.getElementById('modalUserTitle').textContent = 'Ubah Data Pengguna';
            document.getElementById('userFormId').value = user.id;
            document.getElementById('userFormName').value = user.full_name;
            document.getElementById('userFormUsername').value = user.username;
            document.getElementById('userFormEmail').value = user.email;
            document.getElementById('userFormRole').value = user.role;
            document.getElementById('userFormInstitution').value = user.institution || '';
            document.getElementById('userFormStatus').value = user.status;
            document.getElementById('userFormPassword').value = '';
            if (passwordHelp) {
              passwordHelp.textContent = 'Kosongkan jika tidak ingin mengubah kata sandi.';
            }
            openModal('modalUser');
          } else {
            showToast(extractApiError(resData, 'Gagal mengambil detail pengguna'), 'error');
          }
        } catch (err) {
          console.error(err);
          showToast('Gagal mengambil data detail pengguna', 'error');
        }
        return;
      }

      const deleteBtn = e.target.closest('[data-delete-id]');
      if (deleteBtn && !deleteBtn.disabled) {
        const id = Number(deleteBtn.dataset.deleteId);
        state.deleteTargetId = id;
        const userName = deleteBtn.dataset.userName || 'Pengguna Terpilih';
        const username = deleteBtn.dataset.username || '-';
        document.getElementById('deleteUserName').textContent = `${userName} (@${username})`;
        openModal('modalDeleteUser');
      }
    });
  }

  if (modalForm) {
    modalForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fullName = document.getElementById('userFormName').value.trim();
      const username = document.getElementById('userFormUsername').value.trim();
      const email = document.getElementById('userFormEmail').value.trim();
      const role = document.getElementById('userFormRole').value;
      const institution = document.getElementById('userFormInstitution').value.trim();
      const status = document.getElementById('userFormStatus').value;
      const password = document.getElementById('userFormPassword').value;

      if (!fullName || !username || !email || !role) {
        showToast('Mohon lengkapi seluruh field wajib!', 'error');
        return;
      }

      const payload = {
        full_name: fullName,
        username,
        email,
        role,
        institution,
        status,
      };
      if (password !== '') {
        payload.password = password;
      }

      const isEdit = Boolean(state.activeEditId);
      const url = isEdit ? `/admin/users/${state.activeEditId}` : '/admin/users';
      const method = isEdit ? 'PUT' : 'POST';

      try {
        const response = await fetch(url, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menyimpan data pengguna'), 'error');
          return;
        }

        showToast(data.message, 'success');
        closeModal('modalUser');
        state.activeEditId = null;
        fetchUsers(isEdit ? state.currentPage : 1);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan jaringan/server', 'error');
      }
    });
  }

  if (deleteConfirmBtn) {
    deleteConfirmBtn.addEventListener('click', async () => {
      if (!state.deleteTargetId) return;

      try {
        const response = await fetch(`/admin/users/${state.deleteTargetId}`, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });

        const data = await response.json();
        if (!response.ok) {
          showToast(extractApiError(data, 'Gagal menghapus pengguna'), 'error');
          closeModal('modalDeleteUser');
          return;
        }

        showToast(data.message, 'info');
        closeModal('modalDeleteUser');
        state.deleteTargetId = null;
        fetchUsers(state.currentPage);
      } catch (err) {
        console.error(err);
        showToast('Terjadi kesalahan saat menghapus pengguna', 'error');
      }
    });
  }
}

function runAdminApp() {
  initAdminAuthSync();

  if (document.getElementById('adminStudentsPage')) {
    initStudentsPage();
  } else if (document.getElementById('adminSchoolsPage')) {
    initSchoolsPage();
  } else if (document.getElementById('adminSppgPage')) {
    initSppgPage();
  } else if (document.getElementById('adminUsersPage')) {
    initUsersPage();
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', runAdminApp);
} else {
  runAdminApp();
}
