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

  // COD checkout form (AJAX).
  const codForm = document.querySelector("[data-vl-checkout-form], .vl-cod__form");
  if (codForm && typeof dftData !== "undefined") {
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
      const msg = codForm.querySelector(".vl-cod__msg");
      const btn = codForm.querySelector(".vl-cod__submit");
      const errors = collectCheckoutErrors(codForm);
      const firstInvalid = showCheckoutErrors(codForm, errors);

      if (firstInvalid) {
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
})();
