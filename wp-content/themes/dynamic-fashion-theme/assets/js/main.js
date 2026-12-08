(function () {
  const toggle = document.querySelector(".vl-nav-toggle");
  const nav = document.querySelector(".vl-nav--mobile");
  const overlay = document.querySelector(".vl-nav-overlay");
  const closeBtn = document.querySelector(".vl-nav-close");
  const i18n = (typeof dftData !== "undefined" && dftData.i18n) || {};

  function setNav(open) {
    if (!nav || !toggle) return;
    nav.classList.toggle("is-open", open);
    document.body.classList.toggle("vl-nav-open", open);
    toggle.setAttribute("aria-expanded", open ? "true" : "false");
    if (overlay) {
      overlay.hidden = !open;
    }
  }

  setNav(false);

  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      setNav(!nav.classList.contains("is-open"));
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener("click", function () {
      setNav(false);
    });
  }

  if (overlay) {
    overlay.addEventListener("click", function () {
      setNav(false);
    });
  }

  if (nav) {
    nav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        setNav(false);
      });
    });
  }

  document.addEventListener("keyup", function (e) {
    if (e.key === "Escape") {
      setNav(false);
      closeDesktopDropdowns();
    }
  });

  // Desktop "More" / submenu: click to open (hover alone was clipped / unreliable).
  const desktopNav = document.querySelector(".vl-nav--desktop");

  function closeDesktopDropdowns(except) {
    if (!desktopNav) return;
    desktopNav.querySelectorAll(".menu-item-has-children.is-open, .vl-menu-more.is-open").forEach(function (item) {
      if (except && item === except) return;
      item.classList.remove("is-open");
      const trigger = item.querySelector("a");
      if (trigger) trigger.setAttribute("aria-expanded", "false");
    });
  }

  if (desktopNav) {
    desktopNav.querySelectorAll(".menu-item-has-children, .vl-menu-more").forEach(function (item) {
      const kids = Array.prototype.slice.call(item.children);
      const trigger = kids.find(function (el) { return el.tagName === "A"; });
      const submenu = kids.find(function (el) { return el.classList && el.classList.contains("sub-menu"); });
      if (!trigger || !submenu || !submenu.children.length) return;

      trigger.setAttribute("aria-haspopup", "true");
      trigger.setAttribute("aria-expanded", "false");

      trigger.addEventListener("click", function (e) {
        e.preventDefault();
        const open = !item.classList.contains("is-open");
        closeDesktopDropdowns(item);
        item.classList.toggle("is-open", open);
        trigger.setAttribute("aria-expanded", open ? "true" : "false");
      });
    });

    document.addEventListener("click", function (e) {
      if (!desktopNav.contains(e.target)) {
        closeDesktopDropdowns();
      }
    });
  }

  const mainImage = document.querySelector("[data-vl-gallery-main]");
  const thumbs = document.querySelectorAll("[data-vl-gallery-thumb]");

  if (mainImage && thumbs.length) {
    thumbs.forEach(function (thumb) {
      thumb.addEventListener("click", function () {
        const src = thumb.getAttribute("data-full");
        if (src) mainImage.setAttribute("src", src);
      });
    });
  }

  function updateCartCount(count) {
    const badges = document.querySelectorAll("[data-vl-cart-count]");
    badges.forEach(function (badge) {
      const n = parseInt(count, 10) || 0;
      badge.textContent = String(n);
      if (n > 0) {
        badge.removeAttribute("hidden");
      } else {
        badge.setAttribute("hidden", "hidden");
      }
    });
  }

  function postCart(action, payload) {
    if (typeof dftData === "undefined") {
      return Promise.reject(new Error("no dftData"));
    }
    const data = new FormData();
    data.set("action", action);
    data.set("nonce", dftData.cartNonce || "");
    Object.keys(payload || {}).forEach(function (key) {
      data.set(key, payload[key]);
    });
    return fetch(dftData.ajaxUrl, {
      method: "POST",
      body: data,
      credentials: "same-origin",
    }).then(function (r) {
      return r.json();
    });
  }

  function showMsg(el, text, ok) {
    if (!el) return;
    el.hidden = false;
    el.textContent = text;
    el.classList.remove("is-ok", "is-err");
    el.classList.add(ok ? "is-ok" : "is-err");
  }

  function addToCart(productId, qty, opts) {
    opts = opts || {};
    return postCart("vl_cart_add", {
      product_id: productId,
      qty: qty || 1,
    }).then(function (json) {
      const ok = !!(json && json.success);
      const payload = (json && json.data) || {};
      if (ok) {
        updateCartCount(payload.count);
        if (opts.redirectCheckout && dftData.checkoutUrl) {
          window.location.href = dftData.checkoutUrl;
          return payload;
        }
        if (opts.redirectCart && dftData.cartUrl) {
          window.location.href = dftData.cartUrl;
          return payload;
        }
      }
      if (!ok) {
        throw new Error(payload.message || i18n.error || "Error");
      }
      return payload;
    });
  }

  document.addEventListener("click", function (e) {
    const addBtn = e.target.closest("[data-vl-add-cart]");
    const buyBtn = e.target.closest("[data-vl-buy-now]");
    const removeBtn = e.target.closest("[data-vl-cart-remove]");

    if (addBtn) {
      e.preventDefault();
      const id = addBtn.getAttribute("data-product-id");
      const wrap = addBtn.closest("[data-vl-atc]");
      const qtyInput = wrap
        ? wrap.querySelector("[data-vl-atc-qty]")
        : null;
      const qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;
      const msg = wrap ? wrap.querySelector(".vl-atc__msg") : null;
      const gotoCart = addBtn.getAttribute("data-vl-goto-cart") === "1";
      const original = addBtn.textContent;
      addBtn.disabled = true;
      addBtn.textContent = i18n.adding || "Adding…";
      addToCart(id, qty, { redirectCart: gotoCart })
        .then(function (payload) {
          if (gotoCart) return;
          addBtn.textContent = i18n.added || "Added to cart";
          showMsg(
            msg,
            (payload && payload.message) || i18n.added || "Added to cart",
            true
          );
          setTimeout(function () {
            addBtn.textContent = original || i18n.addToCart || "Add to cart";
            addBtn.disabled = false;
          }, 1200);
        })
        .catch(function (err) {
          showMsg(msg, err.message || i18n.error || "Error", false);
          addBtn.textContent = original || i18n.addToCart || "Add to cart";
          addBtn.disabled = false;
        });
      return;
    }

    if (buyBtn) {
      e.preventDefault();
      return;
    }

    if (removeBtn) {
      e.preventDefault();
      const id = removeBtn.getAttribute("data-product-id");
      const row = removeBtn.closest(".vl-cart__row");
      removeBtn.disabled = true;
      postCart("vl_cart_update", { product_id: id, qty: 0 })
        .then(function (json) {
          const ok = !!(json && json.success);
          const payload = (json && json.data) || {};
          if (!ok) throw new Error(payload.message || i18n.error || "Error");
          updateCartCount(payload.count);
          if (row) row.remove();
          const totalEl = document.querySelector("[data-vl-cart-total]");
          if (totalEl && payload.total_html) {
            totalEl.textContent = payload.total_html;
          }
          if (payload.empty) {
            window.location.reload();
          }
        })
        .catch(function () {
          removeBtn.disabled = false;
        });
    }
  });

  document.addEventListener("change", function (e) {
    const qtyInput = e.target.closest("[data-vl-cart-qty]");
    if (!qtyInput) return;
    const id = qtyInput.getAttribute("data-product-id");
    const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
    qtyInput.value = String(qty);
    qtyInput.disabled = true;
    postCart("vl_cart_update", { product_id: id, qty: qty })
      .then(function (json) {
        const ok = !!(json && json.success);
        const payload = (json && json.data) || {};
        if (!ok) throw new Error(payload.message || i18n.error || "Error");
        updateCartCount(payload.count);
        const totalEl = document.querySelector("[data-vl-cart-total]");
        if (totalEl && payload.total_html) {
          totalEl.textContent = payload.total_html;
        }
        // Refresh line totals simply by reload for accuracy.
        window.location.reload();
      })
      .catch(function () {
        qtyInput.disabled = false;
      });
  });

  function collapseText(value) {
    return String(value || "").replace(/\s+/g, " ").trim();
  }

  function textLength(value) {
    return Array.from(value).length;
  }

  function namePattern() {
    try {
      return new RegExp("^[\\p{L}][\\p{L}\\p{M}\\s.'-]{1,59}$", "u");
    } catch (err) {
      return /^[A-Za-z][A-Za-z\s.'-]{1,59}$/;
    }
  }

  function cityPattern() {
    try {
      return new RegExp("^[\\p{L}\\d][\\p{L}\\d\\s.'-]{1,39}$", "u");
    } catch (err) {
      return /^[A-Za-z0-9][A-Za-z0-9\s.'-]{1,39}$/;
    }
  }

  function letterCount(value) {
    try {
      const match = value.match(/\p{L}/gu);
      if (match) return match.length;
    } catch (err) {
      /* Unicode property escapes are unavailable. */
    }
    const basic = value.match(/[A-Za-z]/g);
    return basic ? basic.length : 0;
  }

  function hasLetterOrDigit(value) {
    try {
      return /[\p{L}\d]/u.test(value);
    } catch (err) {
      return /[A-Za-z0-9]/.test(value);
    }
  }

  function normalizePhone(value, keepPlus) {
    let raw = String(value || "").replace(/[\s().-]/g, "");
    let plus = false;
    if (raw.indexOf("00") === 0) {
      raw = raw.slice(2);
      plus = true;
    } else if (raw.charAt(0) === "+") {
      raw = raw.slice(1);
      plus = true;
    }
    let digits = raw.replace(/\D/g, "").slice(0, 15);
    if (plus && digits.charAt(0) === "0") digits = digits.replace(/^0+/, "");
    if (!digits) return plus && keepPlus ? "+" : "";
    return (plus ? "+" : "") + digits;
  }

  function phoneIsFake(phone) {
    const digits = String(phone || "").replace(/^\+/, "");
    return /^(\d)\1+$/.test(digits);
  }

  /**
   * Keep only the characters a normal checkout field should contain.
   * trim=false while typing so a trailing space can still be entered.
   */
  function cleanCheckoutValue(key, value, trim) {
    let next = String(value || "");
    if (key === "customer_name" || key === "customer_state") {
      next = next.replace(/[’‘`]/g, "'");
      try {
        next = next.replace(/[^\p{L}\p{M}\s.'-]/gu, "");
      } catch (err) {
        next = next.replace(/[^A-Za-z\s.'-]/g, "");
      }
      next = next.replace(/ {2,}/g, " ").slice(0, key === "customer_state" ? 40 : 60);
      return trim ? next.trim() : next;
    }
    if (key === "customer_phone") {
      return normalizePhone(next, !trim);
    }
    if (key === "customer_address") {
      try {
        next = next.replace(/[^\p{L}\d\s,./#'()\-&]/gu, "");
      } catch (err) {
        next = next.replace(/[^A-Za-z0-9\s,./#'()\-&]/g, "");
      }
      next = next.slice(0, 300);
      return trim ? next.trim() : next;
    }
    if (key === "customer_city") {
      try {
        next = next.replace(/[^\p{L}\d\s.'-]/gu, "");
      } catch (err) {
        next = next.replace(/[^A-Za-z0-9\s.'-]/g, "");
      }
      next = next.replace(/ {2,}/g, " ").slice(0, 40);
      return trim ? next.trim() : next;
    }
    if (key === "customer_pincode") {
      next = next.toUpperCase().replace(/[^A-Z0-9 -]/g, "").replace(/ {2,}/g, " ").slice(0, 10);
      return trim ? next.trim() : next;
    }
    if (key === "customer_note") {
      next = next.slice(0, 200);
      return trim ? collapseText(next) : next;
    }
    return next;
  }

  function writeCleanValue(input, cleaned) {
    if (!input || input.value === cleaned) return;
    const pos = typeof input.selectionStart === "number" ? input.selectionStart : cleaned.length;
    const before = input.value.slice(0, pos);
    const key = input.getAttribute("name");
    input.value = cleaned;
    const nextPos = cleanCheckoutValue(key, before, false).length;
    try {
      input.setSelectionRange(nextPos, nextPos);
    } catch (err) {
      /* Some fields, such as select, have no caret. */
    }
  }

  function checkoutMessage(key, fallback) {
    const bag = i18n.validation || {};
    return bag[key] || fallback;
  }

  function validateCheckoutField(key, value) {
    if (key === "customer_name") {
      const name = collapseText(value);
      if (!name) return checkoutMessage("nameRequired", "Enter your full name.");
      if (!namePattern().test(name)) {
        return checkoutMessage("nameInvalid", "Enter your name using letters. Spaces, dots and hyphens are fine.");
      }
      if (letterCount(name) < 2) {
        return checkoutMessage("nameShort", "Enter your full name.");
      }
      return "";
    }
    if (key === "customer_phone") {
      const phone = normalizePhone(value);
      if (!/^(?:\+[1-9]\d{7,14}|[0-9]\d{7,14})$/.test(phone)) {
        return checkoutMessage("phoneInvalid", "Enter a valid mobile number, 8 to 15 digits. Add a country code such as +91, +1 or +44.");
      }
      if (phoneIsFake(phone)) {
        return checkoutMessage("phoneFake", "That mobile number does not look real. Check the digits and try again.");
      }
      return "";
    }
    if (key === "customer_house") {
      if (textLength(collapseText(value)) < 2) {
        return checkoutMessage("houseRequired", "Enter the house or building name.");
      }
      return "";
    }
    if (key === "customer_road") {
      if (textLength(collapseText(value)) < 2) {
        return checkoutMessage("roadRequired", "Enter the road, area, or colony.");
      }
      return "";
    }
    if (key === "customer_address") {
      const address = collapseText(value);
      const len = textLength(address);
      if (len < 5 || !hasLetterOrDigit(address)) {
        return checkoutMessage("addressShort", "Enter the house number, street and area.");
      }
      if (len > 300) {
        return checkoutMessage("addressLong", "Address is too long. Keep it under 300 characters.");
      }
      return "";
    }
    if (key === "customer_city") {
      const city = collapseText(value);
      if (!city) return checkoutMessage("cityRequired", "Enter your city.");
      if (!cityPattern().test(city)) {
        return checkoutMessage("cityInvalid", "Enter a proper city name.");
      }
      return "";
    }
    if (key === "customer_state") {
      const state = collapseText(value);
      if (!state || !namePattern().test(state) || textLength(state) > 40) {
        return checkoutMessage("stateRequired", "Enter your state or region.");
      }
      return "";
    }
    if (key === "customer_pincode") {
      const pin = collapseText(String(value || "")).toUpperCase();
      if (!/^[A-Z0-9][A-Z0-9 -]{2,9}$/.test(pin) || !/\d/.test(pin)) {
        return checkoutMessage("pinInvalid", "Enter a valid postal code.");
      }
      return "";
    }
    if (key === "customer_note") {
      if (textLength(collapseText(value)) > 200) {
        return checkoutMessage("noteLong", "Note should be under 200 characters.");
      }
    }
    return "";
  }

  function fieldIsComplete(key, value) {
    if (key === "customer_note") return collapseText(value) !== "" && !validateCheckoutField(key, value);
    return !validateCheckoutField(key, value) && collapseText(value) !== "";
  }

  function setFieldError(wrap, message) {
    if (!wrap) return;
    const input = wrap.querySelector("input, textarea, select");
    const err = wrap.querySelector(".vl-field__error");
    const key = wrap.getAttribute("data-vl-field");
    const complete = input ? fieldIsComplete(key, input.value) : false;
    wrap.classList.toggle("is-invalid", !!message);
    wrap.classList.toggle("is-valid", !message && complete);
    if (input) {
      if (message) input.setAttribute("aria-invalid", "true");
      else input.removeAttribute("aria-invalid");
    }
    if (err) {
      err.hidden = !message;
      err.textContent = message || "";
    }
  }

  function showCheckoutErrors(form, errors) {
    let first = null;
    form.querySelectorAll("[data-vl-field]").forEach(function (wrap) {
      const key = wrap.getAttribute("data-vl-field");
      const message = errors[key] || "";
      setFieldError(wrap, message);
      if (message && !first) {
        first = wrap.querySelector("input, textarea, select");
      }
    });
    return first;
  }

  function collectCheckoutErrors(form) {
    const errors = {};
    form.querySelectorAll("[data-vl-field]").forEach(function (wrap) {
      const key = wrap.getAttribute("data-vl-field");
      const input = wrap.querySelector("input, textarea, select");
      if (!key || !input) return;
      const message = validateCheckoutField(key, input.value);
      if (message) errors[key] = message;
    });
    return errors;
  }

  // COD checkout form (AJAX), one detail page at a time.
  const codForm = document.querySelector("[data-vl-checkout-form], .vl-cod__form");
  if (codForm && typeof dftData !== "undefined") {
    const buy = codForm.closest("[data-vl-buy]");
    const stepEls = Array.prototype.slice.call(codForm.querySelectorAll("[data-vl-step]"));
    const nextBtn = codForm.querySelector("[data-vl-step-next]");
    const backBtn = codForm.querySelector("[data-vl-step-back]");
    const placeBtn = codForm.querySelector("[data-vl-step-place]");
    const barLabel = codForm.querySelector("[data-vl-bar-label]");
    const reviewBanners = document.querySelectorAll("[data-vl-review-banner]");
    const stepLabels = {
      review: "Continue",
      name: "Save & Continue",
      phone: "Next Step",
      pin: "Save & Continue",
      city: "Next Step",
      state: "Next Step",
      address: "Save Address & Continue",
      pay: "Place order"
    };
    let stepIndex = 0;

    function syncAddress() {
      const house = codForm.querySelector("[name='customer_house']");
      const road = codForm.querySelector("[name='customer_road']");
      const store = codForm.querySelector("[data-vl-address-store]");
      if (!store) return;
      const parts = [house ? collapseText(house.value) : "", road ? collapseText(road.value) : ""].filter(Boolean);
      store.value = parts.join(", ");
    }

    function invalidIn(stepEl) {
      let first = null;
      stepEl.querySelectorAll("[data-vl-field]").forEach(function (wrap) {
        const key = wrap.getAttribute("data-vl-field");
        const input = wrap.querySelector("input, textarea, select");
        if (!key || !input) return;
        const message = validateCheckoutField(key, input.value);
        setFieldError(wrap, message);
        if (message && !first) first = input;
      });
      return first;
    }

    function showStep(index, push) {
      if (!stepEls.length) return;
      stepIndex = Math.max(0, Math.min(index, stepEls.length - 1));
      stepEls.forEach(function (el, n) {
        const on = n === stepIndex;
        el.classList.toggle("is-active", on);
        el.hidden = !on;
      });
      const id = stepEls[stepIndex].getAttribute("data-vl-step");
      const last = stepIndex === stepEls.length - 1;
      if (nextBtn) {
        nextBtn.hidden = last;
        nextBtn.textContent = stepLabels[id] || "Continue";
      }
      if (placeBtn) placeBtn.hidden = !last;
      if (backBtn) backBtn.hidden = stepIndex === 0;
      if (barLabel) barLabel.textContent = last ? "Amount to pay" : "Total";
      reviewBanners.forEach(function (banner) {
        banner.hidden = stepIndex !== 0;
      });
      if (push && window.history && history.pushState) {
        const url = new URL(window.location.href);
        url.searchParams.set("step", id);
        history.pushState({ vlStep: stepIndex }, "", url);
      }
      window.scrollTo(0, 0);
    }

    function goNext() {
      const current = stepEls[stepIndex];
      if (!current) return;
      if (current.getAttribute("data-vl-step") === "address") syncAddress();
      const bad = invalidIn(current);
      if (bad) {
        bad.focus();
        return;
      }
      showStep(stepIndex + 1, true);
    }

    if (buy && stepEls.length) {
      buy.classList.add("is-ready");
      const params = new URLSearchParams(window.location.search);
      const wanted = params.get("step");
      let start = 0;
      if (wanted) {
        const found = stepEls.findIndex(function (el) { return el.getAttribute("data-vl-step") === wanted; });
        if (found > 0) start = found;
      }
      showStep(start, false);
      if (nextBtn) nextBtn.addEventListener("click", goNext);
      if (backBtn) {
        backBtn.addEventListener("click", function () {
          showStep(stepIndex - 1, true);
        });
      }
      window.addEventListener("popstate", function () {
        const id = new URLSearchParams(window.location.search).get("step") || "review";
        const found = stepEls.findIndex(function (el) { return el.getAttribute("data-vl-step") === id; });
        showStep(found >= 0 ? found : 0, false);
      });
    }
    function applyFieldMask(input, trim) {
      if (!input || !input.getAttribute) return;
      const key = input.getAttribute("name");
      if (!key) return;
      const cleaned = cleanCheckoutValue(key, input.value, !!trim);
      writeCleanValue(input, cleaned);
      return "";
    }

    codForm.addEventListener("focusout", function (e) {
      const wrap = e.target.closest("[data-vl-field]");
      if (!wrap || !codForm.contains(wrap)) return;
      wrap.dataset.touched = "1";
      const blocked = applyFieldMask(e.target, true);
      const key = wrap.getAttribute("data-vl-field");
      setFieldError(wrap, blocked || validateCheckoutField(key, e.target.value));
    });

    function refreshField(e) {
      const wrap = e.target.closest("[data-vl-field]");
      if (!wrap || !codForm.contains(wrap)) return;
      const blocked = applyFieldMask(e.target, false);
      const key = wrap.getAttribute("data-vl-field");
      const message = validateCheckoutField(key, e.target.value);
      const touched = wrap.dataset.touched === "1" || wrap.classList.contains("is-invalid");
      if (blocked) {
        setFieldError(wrap, blocked);
        return;
      }
      if (!message) {
        setFieldError(wrap, "");
        return;
      }
      if (touched) setFieldError(wrap, message);
    }
    codForm.addEventListener("input", refreshField);
    codForm.addEventListener("change", refreshField);

    codForm.addEventListener("submit", function (e) {
      e.preventDefault();
      if (buy && buy.classList.contains("is-ready") && stepIndex < stepEls.length - 1) {
        goNext();
        return;
      }
      syncAddress();
      const msg = codForm.querySelector(".vl-cod__msg");
      const btn = codForm.querySelector(".vl-cod__submit");
      const errors = collectCheckoutErrors(codForm);
      const firstInvalid = showCheckoutErrors(codForm, errors);

      if (firstInvalid) {
        const step = firstInvalid.closest("[data-vl-step]");
        if (step && stepEls.length) {
          const found = stepEls.indexOf(step);
          if (found >= 0) showStep(found, true);
        }
        if (msg) {
          msg.hidden = false;
          msg.textContent = checkoutMessage("summary", "Please correct the highlighted details.");
          msg.classList.add("is-err");
          msg.classList.remove("is-ok");
        }
        firstInvalid.focus();
        return;
      }

      const phoneInput = codForm.querySelector("[name='customer_phone']");
      const pinInput = codForm.querySelector("[name='customer_pincode']");
      if (phoneInput) phoneInput.value = normalizePhone(phoneInput.value);
      if (pinInput) pinInput.value = cleanCheckoutValue("customer_pincode", pinInput.value, true);

      const data = new FormData(codForm);
      data.set("action", "vl_cod_order");

      if (btn) {
        btn.disabled = true;
        btn.textContent = i18n.placing || "Placing order…";
      }
      if (msg) {
        msg.hidden = true;
        msg.classList.remove("is-ok", "is-err");
      }

      fetch(dftData.ajaxUrl, {
        method: "POST",
        body: data,
        credentials: "same-origin",
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (json) {
          const ok = !!(json && json.success);
          const payload = (json && json.data) || {};
          const text =
            payload.message ||
            (ok ? "Order placed." : i18n.error || "Could not place order.");
          if (msg) {
            msg.hidden = false;
            msg.textContent = text;
            msg.classList.add(ok ? "is-ok" : "is-err");
          }
          if (!ok && payload.fields) {
            const serverFirst = showCheckoutErrors(codForm, payload.fields);
            if (serverFirst) serverFirst.focus();
          }
          if (ok) {
            updateCartCount(0);
            if (payload.redirect_url) {
              window.location.href = payload.redirect_url;
              return;
            }
            codForm.reset();
          }
        })
        .catch(function () {
          if (msg) {
            msg.hidden = false;
            msg.textContent = i18n.error || "Network error. Please try again.";
            msg.classList.add("is-err");
          }
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
            btn.textContent = i18n.placeOrder || "Place COD order";
          }
        });
    });
  }

  // Collapse empty or unfilled ad units / wrappers so zero blank space remains.
  function initAdSlotCleanup() {
    var containers = document.querySelectorAll(".vl-ad__unit, .vl-ad-card");
    if (!containers.length) return;

    function isUnitVisible(unit) {
      var adsbygoogle = unit.querySelector("ins.adsbygoogle");
      if (adsbygoogle && adsbygoogle.getAttribute("data-ad-status") === "unfilled") {
        return false;
      }

      var media = unit.querySelectorAll("img, video, iframe, a, .vl-ad-banner, .vl-ad-fill");
      for (var i = 0; i < media.length; i++) {
        var el = media[i];
        if (el.tagName === "IFRAME") {
          var rect = el.getBoundingClientRect();
          if (rect.height > 2 || rect.width > 2) return true;
        } else {
          return true;
        }
      }

      // Check non-script text content or rendered non-ins children.
      var clone = unit.cloneNode(true);
      clone.querySelectorAll("script, style, noscript, ins.adsbygoogle").forEach(function (n) {
        n.remove();
      });
      if (clone.textContent && clone.textContent.trim().length > 0) {
        return true;
      }

      // If an <ins class="adsbygoogle"> has rendered children/height, keep it visible.
      if (adsbygoogle && adsbygoogle.getAttribute("data-ad-status") === "filled") {
        return true;
      }
      if (adsbygoogle && adsbygoogle.children.length > 0 && adsbygoogle.getBoundingClientRect().height > 2) {
        return true;
      }

      return false;
    }

    function hasPendingScript(unit) {
      var adsbygoogle = unit.querySelector("ins.adsbygoogle");
      if (adsbygoogle && adsbygoogle.getAttribute("data-ad-status") === "unfilled") {
        return false;
      }
      return !!(unit.querySelector("script, ins.adsbygoogle"));
    }

    function syncParentAd(unit) {
      var parentAd = unit.closest(".vl-ad");
      if (!parentAd) return;
      var units = parentAd.querySelectorAll(".vl-ad__unit");
      var anyOpen = false;
      units.forEach(function (u) {
        if (!u.classList.contains("vl-ad__unit--collapsed")) {
          anyOpen = true;
        }
      });
      parentAd.classList.toggle("vl-ad--collapsed", !anyOpen);
    }

    function evaluateUnit(unit, forceCollapsePending) {
      var isCard = unit.classList.contains("vl-ad-card");
      var collapsedClass = isCard ? "vl-ad-card--collapsed" : "vl-ad__unit--collapsed";

      if (isUnitVisible(unit)) {
        if (unit.classList.contains(collapsedClass)) {
          unit.classList.remove(collapsedClass);
          syncParentAd(unit);
        }
        return;
      }

      if (forceCollapsePending || !hasPendingScript(unit)) {
        if (!unit.classList.contains(collapsedClass)) {
          unit.classList.add(collapsedClass);
          syncParentAd(unit);
        }
      }
    }

    function evaluateAll(forceCollapsePending) {
      containers.forEach(function (unit) {
        evaluateUnit(unit, forceCollapsePending);
      });
    }

    evaluateAll(false);
    setTimeout(function () { evaluateAll(false); }, 400);
    setTimeout(function () { evaluateAll(false); }, 1500);
    setTimeout(function () { evaluateAll(true); }, 3500);

    if (typeof MutationObserver !== "undefined") {
      containers.forEach(function (unit) {
        var timer = null;
        var observer = new MutationObserver(function () {
          if (timer) return;
          timer = setTimeout(function () {
            timer = null;
            evaluateUnit(unit, false);
          }, 120);
        });
        observer.observe(unit, {
          childList: true,
          subtree: true,
          attributes: true,
          attributeFilter: ["data-ad-status", "style"],
        });
      });
    }
  }
  initAdSlotCleanup();

  // Auto Vignette, H5 Interstitial & H5 Rewarded item-click overlay ads.
  function initOverlayAds() {
    if (typeof window.vlOverlayAds === "undefined" || !window.vlOverlayAds || !Array.isArray(window.vlOverlayAds.items)) {
      return;
    }

    var cfg = window.vlOverlayAds;
    var modal = document.getElementById("vl-vignette-modal");
    var grid = document.getElementById("vl-vignette-grid");
    if (!modal || !grid) return;

    var closeBtns = modal.querySelectorAll("[data-vl-overlay-close]");
    var continueBtn = modal.querySelector("[data-vl-overlay-continue]");
    var eyebrowEl = modal.querySelector("[data-vl-overlay-eyebrow]");

    var pendingUrl = null;
    var countdownTimer = null;
    var canClose = true;

    function isMobileViewport() {
      return window.innerWidth <= 980;
    }

    function getActiveItems() {
      var mob = isMobileViewport();
      return cfg.items.filter(function (item) {
        return mob ? !!item.mobile : !!item.desktop;
      });
    }

    var activeItems = getActiveItems();
    if (!activeItems.length) return;

    if (typeof window.adConfig === "function") {
      try {
        window.adConfig({ preloadAdBreaks: "on" });
      } catch (err) {}
    }

    function pickItems() {
      activeItems = getActiveItems();
      if (!activeItems.length) return [];
      if (cfg.displayMode === "rotate") {
        var idx = 0;
        try {
          idx = parseInt(sessionStorage.getItem("vl_overlay_idx") || "0", 10) || 0;
          sessionStorage.setItem("vl_overlay_idx", String((idx + 1) % activeItems.length));
        } catch (err) {}
        return [activeItems[idx % activeItems.length]];
      }
      var maxCount = Math.min(6, Math.max(1, parseInt(cfg.maxCount, 10) || 4));
      return activeItems.slice(0, maxCount);
    }

    function inCooldown() {
      var cd = parseInt(cfg.cooldown, 10) || 0;
      if (cd <= 0) return false;
      try {
        var last = parseInt(sessionStorage.getItem("vl_overlay_last_ts") || "0", 10) || 0;
        return Date.now() - last < cd * 1000;
      } catch (err) {
        return false;
      }
    }

    function markShown() {
      try {
        sessionStorage.setItem("vl_overlay_last_ts", String(Date.now()));
      } catch (err) {}
    }

    function runItemScripts(container) {
      var scripts = container.querySelectorAll("script");
      scripts.forEach(function (oldScript) {
        var src = oldScript.getAttribute("src");
        if (src && src.indexOf("adsbygoogle.js") !== -1 && typeof window.adsbygoogle !== "undefined") {
          oldScript.remove();
          return;
        }
        var s = document.createElement("script");
        Array.prototype.slice.call(oldScript.attributes).forEach(function (attr) {
          s.setAttribute(attr.name, attr.value);
        });
        if (!src) {
          s.textContent = oldScript.textContent;
        }
        oldScript.parentNode.replaceChild(s, oldScript);
      });
      var insList = container.querySelectorAll("ins.adsbygoogle");
      if (insList.length && typeof window.adsbygoogle !== "undefined") {
        insList.forEach(function () {
          try {
            (window.adsbygoogle = window.adsbygoogle || []).push({});
          } catch (err) {}
        });
      }
    }

    function finishNavigation(url) {
      if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
      }
      modal.hidden = true;
      modal.setAttribute("aria-hidden", "true");
      document.body.classList.remove("vl-modal-open");
      grid.innerHTML = "";
      var dest = url || pendingUrl;
      pendingUrl = null;
      if (dest) {
        window.location.href = dest;
      }
    }

    function openHtmlModal(selected, targetUrl) {
      pendingUrl = targetUrl || null;
      grid.innerHTML = "";
      grid.classList.toggle("vl-vignette-modal__grid--multi", selected.length > 1);

      var hasRewarded = false;
      selected.forEach(function (item) {
        if (item.slot === "rewarded") hasRewarded = true;
        var card = document.createElement("div");
        card.className = "vl-vignette-modal__item" + (item.sized ? " vl-vignette-modal__item--sized" : "");
        if (item.style) {
          card.setAttribute("style", item.style);
        }
        card.innerHTML = item.html;
        grid.appendChild(card);
        runItemScripts(card);
      });

      if (eyebrowEl) {
        eyebrowEl.textContent = hasRewarded
          ? ((cfg.i18n && cfg.i18n.reward) || "Sponsored Reward")
          : ((cfg.i18n && cfg.i18n.ad) || "Sponsored");
      }

      modal.hidden = false;
      modal.setAttribute("aria-hidden", "false");
      document.body.classList.add("vl-modal-open");
      markShown();

      var delay = Math.min(15, Math.max(0, parseInt(cfg.closeDelay, 10) || 0));
      if (countdownTimer) clearInterval(countdownTimer);

      function setLocked(secondsLeft) {
        canClose = secondsLeft <= 0;
        closeBtns.forEach(function (b) {
          if (b.tagName === "BUTTON") b.disabled = !canClose;
        });
        if (continueBtn) {
          continueBtn.disabled = !canClose;
          if (secondsLeft > 0) {
            var tpl = (cfg.i18n && cfg.i18n.wait) || "Continue in %ds…";
            continueBtn.textContent = tpl.replace("%d", String(secondsLeft));
          } else {
            continueBtn.textContent = (cfg.i18n && cfg.i18n.continue) || "Continue";
          }
        }
      }

      if (delay > 0) {
        var remaining = delay;
        setLocked(remaining);
        countdownTimer = setInterval(function () {
          remaining -= 1;
          setLocked(remaining);
          if (remaining <= 0) {
            clearInterval(countdownTimer);
            countdownTimer = null;
          }
        }, 1000);
      } else {
        setLocked(0);
      }
    }

    function showOverlay(targetUrl) {
      if (inCooldown()) {
        if (targetUrl) window.location.href = targetUrl;
        return;
      }
      var selected = pickItems();
      if (!selected.length) {
        if (targetUrl) window.location.href = targetUrl;
        return;
      }

      var h5Item = selected.find(function (it) { return it.hasH5; });
      if (h5Item && typeof window.adBreak === "function") {
        var handled = false;
        try {
          window.adBreak({
            type: h5Item.slot === "rewarded" ? "reward" : "next",
            name: "vl-item-click",
            beforeReward: function (showAdFn) {
              if (typeof showAdFn === "function") showAdFn();
            },
            adViewed: function () {
              handled = true;
              markShown();
            },
            adDismissed: function () {
              handled = true;
              markShown();
            },
            adBreakDone: function (info) {
              var ok = info && (info.breakStatus === "viewed" || info.breakStatus === "dismissed");
              if (handled || ok) {
                markShown();
                if (targetUrl) window.location.href = targetUrl;
              } else {
                openHtmlModal(selected, targetUrl);
              }
            },
          });
          return;
        } catch (err) {}
      }

      openHtmlModal(selected, targetUrl);
    }

    closeBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        if (!canClose) return;
        finishNavigation(pendingUrl);
      });
    });

    if (continueBtn) {
      continueBtn.addEventListener("click", function () {
        if (!canClose) return;
        finishNavigation(pendingUrl);
      });
    }

    document.addEventListener("keyup", function (e) {
      if (e.key === "Escape" && !modal.hidden && canClose) {
        finishNavigation(pendingUrl);
      }
    });

    var lockedPaths = [
      "/wp-admin",
      "/privacy-policy",
      "/terms-and-conditions",
      "/cookie-policy",
      "/return-and-refund-policy",
      "/disclosure-policy",
      "/disclaimer",
      "/faqs",
      "/shipping-info",
      "/about",
      "/contact",
    ];

    function isExcludedHref(href) {
      if (!href) return true;
      var low = href.toLowerCase();
      if (low.indexOf("#") === 0 || low.indexOf("javascript:") === 0 || low.indexOf("mailto:") === 0 || low.indexOf("tel:") === 0) {
        return true;
      }
      for (var i = 0; i < lockedPaths.length; i++) {
        if (low.indexOf(lockedPaths[i]) !== -1) return true;
      }
      return false;
    }

    if (cfg.triggerMode === "click" || cfg.triggerMode === "both") {
      document.addEventListener("click", function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
          return;
        }
        if (e.target.closest(".vl-ad, .vl-ad-card, #vl-vignette-modal, [data-vl-add-cart], .vl-cart__form, .vl-cod__form")) {
          return;
        }
        var link = e.target.closest(".vl-product-card a[href], .vl-guide-card a[href], .vl-category-card[href], .vl-catstrip a[href]");
        if (!link) return;
        if (link.target === "_blank" || link.hasAttribute("download")) return;
        var href = link.getAttribute("href") || "";
        if (isExcludedHref(href)) return;

        if (!getActiveItems().length || inCooldown()) return;
        e.preventDefault();
        showOverlay(link.href);
      });
    }

    if (cfg.triggerMode === "load" || cfg.triggerMode === "both") {
      setTimeout(function () {
        showOverlay(null);
      }, 600);
    }
  }
  initOverlayAds();
})();
