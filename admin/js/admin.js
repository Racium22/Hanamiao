/* ==========================================================================
 * FILE: admin/js/admin.js
 * Tương tác phía Quản trị (Admin):
 * 1. Khởi tạo Lucide Icons local
 * 2. Bật/tắt sidebar trên màn hình nhỏ
 * 3. Thông báo Flash & xác nhận thao tác bằng SweetAlert2 local
 * 4. Quản lý dòng động phiếu nhập/hao hụt & bộ chọn hoa nguyên liệu kèm ảnh
 * 5. Panel thông báo trên thanh đầu trang
 * 6. Đóng & tự ẩn thông báo phản hồi
 * ========================================================================== */

(function () {
  // 1. Render toàn bộ icon Lucide từ thư viện local js/vendor/lucide.min.js
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // 2. Bật/tắt sidebar trên màn hình nhỏ (<= 768px)
  var toggle = document.getElementById('adminSidebarToggle');
  var sidebar = document.getElementById('adminSidebar');
  var backdrop = document.getElementById('adminSidebarBackdrop');
  if (toggle && sidebar && backdrop) {
    function closeSidebar() {
      sidebar.classList.remove('is-open');
      backdrop.classList.remove('is-open');
    }
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('is-open');
      backdrop.classList.toggle('is-open');
    });
    backdrop.addEventListener('click', closeSidebar);
  }

  // 3. Hiển thị thông báo Flash & xác nhận thao tác bằng SweetAlert2 local
  var swalFlash = document.getElementById('adminSwalFlash');
  if (swalFlash && window.Swal) {
    var fType = swalFlash.getAttribute('data-swal-type') || 'info';
    var fMsg = swalFlash.getAttribute('data-swal-msg') || '';
    var iconMap = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
    var titleMap = {
      success: 'Thành công',
      error: 'Có lỗi xảy ra',
      warning: 'Lưu ý',
      info: 'Thông báo'
    };
    var swIcon = iconMap[fType] || 'info';
    if (fMsg !== '') {
      window.Swal.fire({
        title: titleMap[swIcon] || 'Thông báo',
        text: fMsg,
        icon: swIcon,
        confirmButtonColor: '#7a2e4d',
        confirmButtonText: 'Đóng'
      });
    }
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form.getAttribute('data-confirmed') === '1') {
        return;
      }
      var msg = form.getAttribute('data-confirm');
      if (!msg) return;

      if (window.Swal) {
        event.preventDefault();
        window.Swal.fire({
          title: 'Xác nhận thao tác?',
          text: msg,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#7a2e4d',
          cancelButtonColor: '#6b7280',
          confirmButtonText: 'Đồng ý',
          cancelButtonText: 'Hủy bỏ',
          reverseButtons: false
        }).then(function (result) {
          if (result.isConfirmed) {
            form.setAttribute('data-confirmed', '1');
            form.submit();
          }
        });
      } else if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });

  // 4. Quản lý dòng động cho Phiếu nhập kho & Phiếu hao hụt + Ô tìm kiếm hoa kèm ảnh
  function normalizeVi(str) {
    return String(str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .trim();
  }

  function initFlowerPicker(root) {
    (root || document).querySelectorAll('[data-flower-picker]').forEach(function (picker) {
      if (picker.getAttribute('data-picker-init') === '1') return;
      picker.setAttribute('data-picker-init', '1');

      var hiddenId = picker.querySelector('[data-flower-id]');
      var input = picker.querySelector('[data-flower-input]');
      var clearBtn = picker.querySelector('[data-flower-clear]');
      var list = picker.querySelector('[data-flower-list]');
      var emptyEl = picker.querySelector('[data-flower-empty]');
      var options = Array.prototype.slice.call(picker.querySelectorAll('[data-flower-option]'));
      if (!hiddenId || !input || !list) return;

      function filterOptions() {
        var q = normalizeVi(input.value);
        var visibleCount = 0;
        options.forEach(function (opt) {
          var hay = normalizeVi(opt.getAttribute('data-search') || opt.textContent);
          var match = q === '' || hay.indexOf(q) !== -1;
          opt.hidden = !match;
          if (match) visibleCount++;
        });
        if (emptyEl) emptyEl.hidden = visibleCount > 0;
      }

      function openList() {
        filterOptions();
        list.hidden = false;
      }

      function closeList() {
        list.hidden = true;
      }

      input.addEventListener('focus', openList);
      input.addEventListener('input', function () {
        hiddenId.value = '';
        options.forEach(function (o) { o.classList.remove('is-selected'); });
        openList();
      });

      options.forEach(function (opt) {
        opt.addEventListener('click', function () {
          var id = opt.getAttribute('data-id') || '';
          var label = opt.getAttribute('data-label') || '';
          hiddenId.value = id;
          input.value = label;
          options.forEach(function (o) { o.classList.toggle('is-selected', o === opt); });
          closeList();
        });
      });

      if (clearBtn) {
        clearBtn.addEventListener('click', function () {
          hiddenId.value = '';
          input.value = '';
          options.forEach(function (o) { o.classList.remove('is-selected'); });
          input.focus();
          openList();
        });
      }

      document.addEventListener('click', function (e) {
        if (!picker.contains(e.target)) {
          closeList();
        }
      });

      input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeList();
      });
    });
  }

  initFlowerPicker(document);

  document.querySelectorAll('[data-dynamic-rows]').forEach(function (container) {
    var tbody = container.querySelector('[data-rows-body]');
    var template = container.querySelector('template[data-row-template]');
    var addBtn = container.querySelector('[data-add-row]');
    var totalEl = container.querySelector('[data-grand-total]');
    var formEl = container.querySelector('form');

    if (!tbody || !template || !addBtn) return;

    if (formEl) {
      formEl.addEventListener('submit', function (event) {
        var missingInput = null;
        tbody.querySelectorAll('[data-flower-picker]').forEach(function (pk) {
          var hid = pk.querySelector('[data-flower-id]');
          var inp = pk.querySelector('[data-flower-input]');
          if (hid && (!hid.value || parseInt(hid.value, 10) <= 0) && !missingInput) {
            missingInput = inp;
          }
        });
        if (missingInput) {
          event.preventDefault();
          if (window.Swal) {
            window.Swal.fire({
              title: 'Chưa chọn hoa nguyên liệu',
              text: 'Vui lòng tìm và chọn hoa trong danh sách đề xuất cho tất cả các dòng.',
              icon: 'warning',
              confirmButtonColor: '#7a2e4d',
              confirmButtonText: 'Đã hiểu'
            }).then(function () {
              missingInput.focus();
            });
          } else {
            missingInput.focus();
          }
        }
      });
    }

    function recalcTotals() {
      if (!totalEl) return;
      var grand = 0;
      tbody.querySelectorAll('tr').forEach(function (row) {
        var qtyInput = row.querySelector('[data-calc-qty]');
        var priceInput = row.querySelector('[data-calc-price]');
        var lineEl = row.querySelector('[data-line-total]');
        var qty = parseFloat(qtyInput ? qtyInput.value : '0') || 0;
        var price = parseFloat(priceInput ? priceInput.value : '0') || 0;
        var line = Math.max(0, qty) * Math.max(0, price);
        grand += line;
        if (lineEl) {
          lineEl.textContent = Math.round(line).toLocaleString('vi-VN') + ' đ';
        }
      });
      totalEl.textContent = Math.round(grand).toLocaleString('vi-VN') + ' đ';
    }

    function bindRowEvents(row) {
      row.querySelectorAll('[data-calc-qty], [data-calc-price]').forEach(function (inp) {
        inp.addEventListener('input', recalcTotals);
      });
      var removeBtn = row.querySelector('[data-remove-row]');
      if (removeBtn) {
        removeBtn.addEventListener('click', function () {
          if (tbody.querySelectorAll('tr').length <= 1) return;
          row.remove();
          recalcTotals();
        });
      }
    }

    tbody.querySelectorAll('tr').forEach(bindRowEvents);
    recalcTotals();

    addBtn.addEventListener('click', function () {
      var fragment = template.content.cloneNode(true);
      var newRow = fragment.querySelector('tr');
      tbody.appendChild(fragment);
      if (newRow) {
        bindRowEvents(newRow);
        initFlowerPicker(newRow);
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
      }
      recalcTotals();
    });
  });

  // 5. Panel thông báo trên Header Admin (mở tại chỗ, đóng bằng Esc hoặc click ra ngoài)
  var notiToggle = document.getElementById('adminNotiToggle');
  var notiPanel = document.getElementById('adminNotiPanel');
  if (notiToggle && notiPanel) {
    function setNotiOpen(isOpen) {
      notiPanel.hidden = !isOpen;
      notiToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    notiToggle.addEventListener('click', function (event) {
      event.stopPropagation();
      setNotiOpen(notiPanel.hidden);
    });

    document.addEventListener('click', function (event) {
      if (!notiPanel.hidden && !notiPanel.contains(event.target) && event.target !== notiToggle) {
        setNotiOpen(false);
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !notiPanel.hidden) {
        setNotiOpen(false);
        notiToggle.focus();
      }
    });
  }

  // 6. Đóng & tự ẩn thông báo phản hồi (Flash / Toast)
  document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = btn.closest('.admin-alert');
      if (box) box.remove();
    });
  });

  document.querySelectorAll('.admin-alert[data-toast-auto="1"]').forEach(function (box) {
    window.setTimeout(function () {
      box.classList.add('is-fading');
      window.setTimeout(function () {
        box.remove();
      }, 260);
    }, 5000);
  });
})();
