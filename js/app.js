/* ==========================================================================
 * FILE: js/app.js
 * Tương tác nhẹ phía Storefront:
 * 1. Hero Banner Slider tự động trượt + nút điều hướng + chấm tròn
 * 2. Chuông thông báo khách hàng (dropdown)
 * 3. Nút tăng/giảm số lượng sản phẩm
 * 4. Checkbox "Người nhận giống người đặt" trên trang đặt hàng
 * 5. Xác nhận trước các hành động nguy hiểm
 * ========================================================================== */

(function () {
  // 1. Hero Banner Slider
  document.querySelectorAll('[data-hero-slider]').forEach(function (slider) {
    var slides = Array.prototype.slice.call(slider.querySelectorAll('[data-slide]'));
    var dots = Array.prototype.slice.call(slider.querySelectorAll('[data-slider-dot]'));
    var prevBtn = slider.querySelector('[data-slider-prev]');
    var nextBtn = slider.querySelector('[data-slider-next]');
    if (slides.length <= 1) return;

    var currentIndex = 0;
    var timer = null;

    function goTo(index) {
      currentIndex = (index + slides.length) % slides.length;
      slides.forEach(function (slide, idx) {
        slide.classList.toggle('is-active', idx === currentIndex);
      });
      dots.forEach(function (dot, idx) {
        dot.classList.toggle('is-active', idx === currentIndex);
      });
    }

    function startAuto() {
      stopAuto();
      timer = window.setInterval(function () {
        goTo(currentIndex + 1);
      }, 5000);
    }

    function stopAuto() {
      if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        goTo(currentIndex - 1);
        startAuto();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        goTo(currentIndex + 1);
        startAuto();
      });
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-slider-dot') || '0', 10);
        if (!Number.isNaN(idx)) {
          goTo(idx);
          startAuto();
        }
      });
    });

    slider.addEventListener('mouseenter', stopAuto);
    slider.addEventListener('mouseleave', startAuto);
    startAuto();
  });

  // 2. Dropdown chuông thông báo phía khách hàng
  document.querySelectorAll('[data-noti-wrapper]').forEach(function (wrapper) {
    var toggleBtn = wrapper.querySelector('[data-noti-toggle]');
    var menu = wrapper.querySelector('[data-noti-menu]');
    if (!toggleBtn || !menu) return;

    function closeMenu() {
      menu.hidden = true;
      toggleBtn.setAttribute('aria-expanded', 'false');
    }

    toggleBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = !menu.hidden;
      menu.hidden = isOpen;
      toggleBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    });

    document.addEventListener('click', function (e) {
      if (!wrapper.contains(e.target)) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeMenu();
      }
    });
  });

  // 3. Nút +/- số lượng trên trang chi tiết sản phẩm
  document.querySelectorAll('.qty-stepper').forEach(function (stepper) {
    var input = stepper.querySelector('input[type="number"]');
    if (!input) return;

    stepper.querySelectorAll('[data-qty-step]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.getAttribute('data-qty-step') || '0', 10);
        var min = parseInt(input.getAttribute('min') || '1', 10);
        var max = parseInt(input.getAttribute('max') || '50', 10);
        var current = parseInt(input.value || String(min), 10);
        if (Number.isNaN(current)) current = min;
        var next = Math.min(max, Math.max(min, current + step));
        input.value = String(next);
      });
    });
  });

  // 4. Checkbox "Người nhận giống người đặt" trên trang đặt hàng
  var sameCheckbox = document.getElementById('sameAsBuyer');
  if (sameCheckbox) {
    var buyerName = document.getElementById('ten_khach');
    var buyerPhone = document.getElementById('sdt_khach');
    var recvName = document.getElementById('ten_nguoi_nhan');
    var recvPhone = document.getElementById('sdt_nguoi_nhan');

    function syncRecipient() {
      if (!sameCheckbox.checked) return;
      if (buyerName && recvName) recvName.value = buyerName.value;
      if (buyerPhone && recvPhone) recvPhone.value = buyerPhone.value;
    }

    sameCheckbox.addEventListener('change', syncRecipient);
    if (buyerName) buyerName.addEventListener('input', syncRecipient);
    if (buyerPhone) buyerPhone.addEventListener('input', syncRecipient);
  }

  // 5. Thêm vào giỏ hàng bằng AJAX + hiệu ứng biểu tượng giỏ bay lên đầu trang (không reload)
  function showStoreToast(message, isError) {
    var existing = document.querySelector('.store-toast');
    if (existing) existing.remove();

    var toast = document.createElement('div');
    toast.className = 'store-toast' + (isError ? ' is-error' : '');
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    document.body.appendChild(toast);

    window.requestAnimationFrame(function () {
      toast.classList.add('is-visible');
    });

    window.setTimeout(function () {
      toast.classList.remove('is-visible');
      window.setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 250);
    }, 2600);
  }

  function animateFlyToCart(sourceEl, targetEl, onArrive) {
    if (!sourceEl || !targetEl) {
      if (typeof onArrive === 'function') onArrive();
      return;
    }

    var startRect = sourceEl.getBoundingClientRect();
    var endRect = targetEl.getBoundingClientRect();

    var startX = startRect.left + startRect.width / 2;
    var startY = startRect.top + startRect.height / 2;
    var endX = Math.max(20, Math.min(window.innerWidth - 20, endRect.left + endRect.width / 2));
    var endY = Math.max(20, endRect.top + endRect.height / 2);

    var flyer = document.createElement('div');
    flyer.className = 'fly-cart-dot';
    flyer.innerHTML =
      '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<circle cx="8" cy="21" r="1"></circle>' +
      '<circle cx="19" cy="21" r="1"></circle>' +
      '<path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>' +
      '</svg>';

    flyer.style.left = startX + 'px';
    flyer.style.top = startY + 'px';
    document.body.appendChild(flyer);

    var duration = 620;
    var startTime = null;
    // Điểm cong vòng cung nhẹ lên phía trên cho đường bay mềm mại tự nhiên
    var ctrlX = (startX + endX) / 2;
    var ctrlY = Math.min(startY, endY) - 90;

    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      var elapsed = timestamp - startTime;
      var t = Math.min(1, elapsed / duration);
      // Ease out cubic
      var e = 1 - Math.pow(1 - t, 3);

      var inv = 1 - e;
      var x = inv * inv * startX + 2 * inv * e * ctrlX + e * e * endX;
      var y = inv * inv * startY + 2 * inv * e * ctrlY + e * e * endY;
      var scale = 1 - 0.55 * e;
      var opacity = t > 0.85 ? Math.max(0, 1 - (t - 0.85) / 0.15) : 1;

      flyer.style.left = x + 'px';
      flyer.style.top = y + 'px';
      flyer.style.transform = 'translate(-50%, -50%) scale(' + scale.toFixed(3) + ')';
      flyer.style.opacity = String(opacity);

      if (t < 1) {
        window.requestAnimationFrame(step);
      } else {
        if (flyer.parentNode) flyer.parentNode.removeChild(flyer);
        if (typeof onArrive === 'function') onArrive();
      }
    }

    window.requestAnimationFrame(step);
  }

  document.querySelectorAll('form[data-ajax-cart]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn && submitBtn.disabled) return;
      if (submitBtn) submitBtn.disabled = true;

      var formData = new FormData(form);
      formData.set('ajax', '1');

      fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (data) {
          if (!data || !data.ok) {
            showStoreToast((data && data.message) || 'Không thể thêm vào giỏ hàng.', true);
            return;
          }

          var headerCart = document.querySelector('[data-header-cart]');
          var countEl = document.querySelector('[data-header-cart-count]');

          animateFlyToCart(submitBtn || form, headerCart, function () {
            if (countEl && typeof data.cart_count !== 'undefined') {
              countEl.textContent = String(data.cart_count);
            }
            if (headerCart) {
              headerCart.classList.remove('is-bump');
              void headerCart.offsetWidth;
              headerCart.classList.add('is-bump');
            }
          });

          if (data.message) {
            showStoreToast(data.message, false);
          }
        })
        .catch(function () {
          // Fallback: submit bình thường nếu fetch lỗi
          form.submit();
        })
        .finally(function () {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  });

  // 6. Xác nhận trước các hành động nguy hiểm bằng SweetAlert2 local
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
          reverseButtons: true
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
})();
