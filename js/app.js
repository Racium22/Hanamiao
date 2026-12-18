/* ==========================================================================
 * FILE: js/app.js
 * Tương tác phía Storefront (Khách hàng):
 * 1. Hero Banner Slider tự động trượt vòng lặp + điều hướng + chấm chỉ báo
 * 2. Dropdown chuông thông báo khách hàng
 * 3. Nút tăng/giảm số lượng sản phẩm
 * 4. Checkbox "Người nhận giống người đặt" trên trang đặt hàng
 * 5. Thêm vào giỏ hàng qua AJAX + hiệu ứng bay vào giỏ & thông báo toast
 * 6. Xác nhận trước các hành động nguy hiểm bằng SweetAlert2 local
 * 7. Bộ lọc sidebar dạng accordion & tự động lọc khi thay đổi lựa chọn
 * ========================================================================== */

(function () {
  // 1. Hero Banner Slider (trượt ngang vòng lặp vô hạn sang trái mỗi 5 giây)
  document.querySelectorAll('[data-hero-slider]').forEach(function (slider) {
    var track = slider.querySelector('[data-slider-track]');
    var origSlides = Array.prototype.slice.call(slider.querySelectorAll('[data-slide]'));
    var dots = Array.prototype.slice.call(slider.querySelectorAll('[data-slider-dot]'));
    var prevBtn = slider.querySelector('[data-slider-prev]');
    var nextBtn = slider.querySelector('[data-slider-next]');
    var total = origSlides.length;
    if (!track || total <= 1) return;

    // Nhân bản slide đầu & cuối để trượt vòng lặp mượt 1 chiều (trang cuối -> trang 1 vẫn trượt sang trái)
    var firstClone = origSlides[0].cloneNode(true);
    var lastClone = origSlides[total - 1].cloneNode(true);
    firstClone.setAttribute('aria-hidden', 'true');
    lastClone.setAttribute('aria-hidden', 'true');
    track.insertBefore(lastClone, origSlides[0]);
    track.appendChild(firstClone);

    var trackPos = 1; // 1..total là các slide thật; 0 là clone cuối; total+1 là clone đầu
    var isAnimating = false;
    var snapFallbackTimer = null;
    var timer = null;

    function setTrackPosition(pos, animate) {
      if (!animate) {
        track.style.transition = 'none';
      } else {
        track.style.transition = '';
      }
      track.style.transform = 'translateX(-' + (pos * 100) + '%)';
      if (!animate) {
        // Ép reflow để trình duyệt áp vị trí mới ngay trước khi bật lại transition
        void track.offsetWidth;
        track.style.transition = '';
      }
    }

    function updateDots(realIndex) {
      dots.forEach(function (dot, idx) {
        dot.classList.toggle('is-active', idx === realIndex);
      });
    }

    function finishSnapIfNeeded() {
      if (snapFallbackTimer !== null) {
        window.clearTimeout(snapFallbackTimer);
        snapFallbackTimer = null;
      }
      if (trackPos === total + 1) {
        trackPos = 1;
        setTrackPosition(trackPos, false);
      } else if (trackPos === 0) {
        trackPos = total;
        setTrackPosition(trackPos, false);
      }
      isAnimating = false;
    }

    track.addEventListener('transitionend', function (e) {
      if (e.target !== track || e.propertyName !== 'transform') return;
      finishSnapIfNeeded();
    });

    function moveToTrackPos(nextPos) {
      if (isAnimating) {
        finishSnapIfNeeded();
      }
      isAnimating = true;
      trackPos = nextPos;
      var realIndex = ((trackPos - 1) % total + total) % total;
      updateDots(realIndex);
      setTrackPosition(trackPos, true);
      snapFallbackTimer = window.setTimeout(finishSnapIfNeeded, 720);
    }

    function nextSlide() {
      moveToTrackPos(trackPos + 1);
    }

    function prevSlide() {
      moveToTrackPos(trackPos - 1);
    }

    function startAuto() {
      stopAuto();
      timer = window.setInterval(function () {
        if (!document.hidden) {
          nextSlide();
        }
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
        prevSlide();
        startAuto();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        nextSlide();
        startAuto();
      });
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var idx = parseInt(dot.getAttribute('data-slider-dot') || '0', 10);
        if (!Number.isNaN(idx) && idx >= 0 && idx < total) {
          var targetPos = idx + 1;
          if (targetPos !== trackPos) {
            moveToTrackPos(targetPos);
          }
          startAuto();
        }
      });
    });

    setTrackPosition(trackPos, false);
    updateDots(0);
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
      var actionUrl = form.getAttribute('action') || 'actions/cart_action.php';

      fetch(actionUrl, {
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

  // 7. Bộ lọc sidebar: đóng/mở nhóm accordion & tự động lọc khi chọn
  document.querySelectorAll('[data-filter-accordion]').forEach(function (group) {
    var trigger = group.querySelector('[data-accordion-trigger]');
    if (!trigger) return;
    trigger.addEventListener('click', function () {
      var isOpen = group.classList.toggle('is-open');
      trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });

  document.querySelectorAll('[data-auto-filter-form]').forEach(function (form) {
    form.addEventListener('change', function (event) {
      var target = event.target;
      if (!target || !target.matches('input[type="radio"], input[type="checkbox"], select')) {
        return;
      }
      form.submit();
    });
  });
})();
