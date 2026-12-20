/* GameStore front-end behaviour (jQuery). */
(function ($) {
  'use strict';
  var GS = window.GS || { base: '', csrf: '', loggedIn: false, maxQty: 5, placeholder: '' };

  /* ---------- helpers ---------- */
  function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

  function toast(msg, type) {
    var $t = $('<div class="toast">').addClass(type || 'info').text(msg).appendTo('#toasts');
    setTimeout(function () { $t.fadeOut(250, function () { $t.remove(); }); }, 3200);
  }

  function api(endpoint, data, method) {
    return $.ajax({
      url: GS.base + '/ajax/' + endpoint, method: method || 'POST', data: data, dataType: 'json',
      headers: { 'X-CSRF-Token': GS.csrf, 'X-Requested-With': 'XMLHttpRequest' }
    });
  }

  function handleError(xhr) {
    var res = xhr.responseJSON || {};
    if (xhr.status === 401 && res.login) {
      window.location.href = res.login + '?next=' + encodeURIComponent(window.location.pathname.replace(GS.base + '/', '') + window.location.search);
      return;
    }
    toast(res.message || 'Something went wrong. Please try again.', 'error');
  }

  function setCartCount(n) {
    var $b = $('#cartBadge');
    $b.text(n).prop('hidden', !n);
  }

  /* Custom confirmation dialog -> returns a jQuery promise. */
  function confirmDialog(message, okLabel) {
    var d = $.Deferred();
    var $o = $('<div class="overlay" role="dialog" aria-modal="true"><div class="modal"><h3>Are you sure?</h3><p class="muted"></p>' +
      '<div class="btn-row"><button type="button" class="btn btn-ghost js-no">Cancel</button><button type="button" class="btn btn-primary js-yes"></button></div></div></div>');
    $o.find('p').text(message);
    $o.find('.js-yes').text(okLabel || 'Confirm');
    function close(result) { $(document).off('keydown.confirm'); $o.remove(); result ? d.resolve() : d.reject(); }
    $o.on('click', '.js-yes', function () { close(true); }).on('click', '.js-no', function () { close(false); })
      .on('click', function (e) { if (e.target === this) close(false); });
    $(document).on('keydown.confirm', function (e) { if (e.key === 'Escape') close(false); });
    $('body').append($o); $o.find('.js-no').trigger('focus');
    return d.promise();
  }

  /* ---------- image fallback (broken cover art) ---------- */
  document.addEventListener('error', function (e) {
    var el = e.target;
    if (el && el.tagName === 'IMG' && !el.dataset.fallback && GS.placeholder) {
      el.dataset.fallback = '1'; el.src = GS.placeholder;
    }
  }, true);

  /* ---------- navigation ---------- */
  $(document).on('click', '.nav-toggle:not(.admin-toggle)', function () {
    var open = $('#navLinks').toggleClass('open').hasClass('open');
    $(this).attr('aria-expanded', open);
  });
  $(document).on('click', '.admin-toggle', function () { $('#adminSide').toggleClass('open'); });
  $(document).on('click', '.dropdown-toggle', function (e) {
    e.stopPropagation();
    var $d = $(this).closest('.dropdown'); $('.dropdown').not($d).removeClass('open'); $d.toggleClass('open');
  });
  $(document).on('click', function (e) {
    $('.dropdown').removeClass('open');
    if (!$(e.target).closest('.nav-search').length) $('#searchResults').prop('hidden', true);
  });
  $(document).on('click', '.alert-close', function () { $(this).closest('.alert').remove(); });

  /* ---------- live search dropdown ---------- */
  (function () {
    var timer, last = '';
    var $in = $('#navSearch'), $box = $('#searchResults');
    if (!$in.length) return;
    $in.on('input', function () {
      var q = $.trim($in.val());
      clearTimeout(timer);
      if (q.length < 2) { $box.prop('hidden', true).empty(); return; }
      timer = setTimeout(function () {
        last = q;
        $.getJSON(GS.base + '/ajax/search.php', { q: q }).done(function (res) {
          if (q !== last) return;
          var html = '';
          $.each(res.results, function (_, g) {
            html += '<a class="search-item" href="' + esc(g.url) + '"><img src="' + esc(g.image) + '" alt=""><div><strong>' + esc(g.title) + '</strong><small>' + esc(g.category) + '</small></div><span class="sp">' + esc(g.price) + '</span></a>';
          });
          if (!html) html = '<span class="search-empty">No games match “' + esc(q) + '”.</span>';
          else html += '<a class="search-all" href="' + GS.base + '/games.php?q=' + encodeURIComponent(q) + '">See all results for “' + esc(q) + '”</a>';
          $box.html(html).prop('hidden', false);
        }).fail(function () { $box.html('<span class="search-empty">Search is unavailable right now.</span>').prop('hidden', false); });
      }, 250);
    }).on('focus', function () { if ($box.children().length) $box.prop('hidden', false); })
      .on('keydown', function (e) { if (e.key === 'Escape') $box.prop('hidden', true); });
  })();

  /* ---------- add to cart ---------- */
  function markInCart(id) {
    $('.js-add-cart[data-id="' + id + '"]').each(function () {
      var $b = $(this);
      $b.addClass('in-cart').removeClass('btn-primary').addClass('btn-ghost').text($b.closest('.detail-info').length ? 'In cart — view cart' : 'In cart');
    });
  }
  $(document).on('click', '.js-add-cart', function (e) {
    var $b = $(this), id = $b.data('id');
    if ($b.hasClass('in-cart')) { if ($b.is('a')) return; window.location.href = GS.base + '/cart.php'; return; }
    e.preventDefault();
    if (!GS.loggedIn) { window.location.href = GS.base + '/login.php?next=' + encodeURIComponent('game.php?id=' + id); return; }
    var label = $b.text(); $b.prop('disabled', true).text('Adding…');
    api('cart.php', { action: 'add', game_id: id }).done(function (res) {
      setCartCount(res.cart_count); markInCart(id); toast(res.message, 'success');
    }).fail(function (xhr) { $b.text(label); handleError(xhr); }).always(function () { $b.prop('disabled', false); });
  });

  /* ---------- wishlist ---------- */
  function wishToggle($btn, onDone) {
    if (!GS.loggedIn) { window.location.href = GS.base + '/login.php'; return; }
    api('wishlist.php', { game_id: $btn.data('id') }).done(function (res) {
      toast(res.message, 'success'); onDone(res);
    }).fail(handleError);
  }
  $(document).on('click', '.js-wish', function () {
    var $b = $(this);
    wishToggle($b, function (res) {
      $b.toggleClass('on', res.wished).attr('aria-pressed', res.wished);
      if ($('#wishGrid').length && !res.wished) {
        $b.closest('.game-card').fadeOut(250, function () {
          $(this).remove(); $('#wishCount').text(res.count);
          if (!$('#wishGrid .game-card').length) { $('#wishGrid').remove(); $('#wishEmpty').prop('hidden', false); }
        });
      }
    });
  });
  $(document).on('click', '.js-wish-text', function () {
    var $b = $(this);
    wishToggle($b, function (res) { $b.toggleClass('on', res.wished).text(res.wished ? '♥ In wishlist' : '♡ Add to wishlist'); });
  });

  /* ---------- cart page ---------- */
  function applyCartTotals(res) {
    $('#sumSub, #sumTotal').text(res.total); setCartCount(res.cart_count); $('#sumItems').text(res.cart_count);
  }
  $(document).on('click', '.js-qty', function () {
    var $row = $(this).closest('.cart-row'), $val = $row.find('.qty-val');
    var q = parseInt($val.text(), 10) + parseInt($(this).data('delta'), 10);
    if (q < 1 || q > GS.maxQty) { if (q > GS.maxQty) toast('Maximum ' + GS.maxQty + ' copies per game.', 'error'); return; }
    $row.find('.js-qty').prop('disabled', true);
    api('cart.php', { action: 'update', game_id: $row.data('id'), quantity: q }).done(function (res) {
      $val.text(res.quantity); $row.find('.line-total').text(res.line_total); applyCartTotals(res);
    }).fail(handleError).always(function () { $row.find('.js-qty').prop('disabled', false); });
  });
  $(document).on('click', '.js-remove', function () {
    var $row = $(this).closest('.cart-row'), title = $(this).data('title');
    confirmDialog('Remove “' + title + '” from your cart?', 'Remove').done(function () {
      api('cart.php', { action: 'remove', game_id: $row.data('id') }).done(function (res) {
        $row.addClass('removing'); applyCartTotals(res);
        setTimeout(function () {
          $row.remove();
          if (res.empty) { $('#cartLayout').remove(); $('#cartEmpty').prop('hidden', false); }
        }, 300);
        toast(res.message, 'success');
      }).fail(handleError);
    });
  });

  /* ---------- generic confirmation on forms / links ---------- */
  $(document).on('submit', 'form[data-confirm]', function (e) {
    var form = this;
    if ($(form).data('confirmed')) return;
    e.preventDefault();
    confirmDialog($(form).data('confirm'), 'Yes, continue').done(function () { $(form).data('confirmed', true); form.submit(); });
  });
  $(document).on('click', 'a[data-confirm]', function (e) {
    e.preventDefault(); var href = this.href;
    confirmDialog($(this).data('confirm'), 'Yes, continue').done(function () { window.location.href = href; });
  });

  /* ---------- browse page: live filtering ---------- */
  (function () {
    var $form = $('#filterForm'); if (!$form.length) return;
    var timer, req;
    function params(page) {
      var p = { q: $.trim($('#filterQ').val()), category: $('#filterCat').val(), sort: $('#filterSort').val() };
      if (page > 1) p.page = page; return p;
    }
    function load(page) {
      var p = params(page);
      $('#gameGridWrap').addClass('loading').find('.grid-loading').prop('hidden', false);
      if (req) req.abort();
      req = $.getJSON(GS.base + '/ajax/games.php', p).done(function (res) {
        $('#gameGrid').html(res.html); $('#pagination').html(res.pagination);
        $('#resultCount').text(res.count);
        var qs = $.param($.grep($.map(p, function (v, k) { return { name: k, value: v }; }), function (o) { return o.value && o.value !== '0' && !(o.name === 'sort' && o.value === 'newest'); }));
        history.replaceState(null, '', GS.base + '/games.php' + (qs ? '?' + qs : ''));
      }).fail(function (xhr, st) { if (st !== 'abort') toast('Could not load games. Please try again.', 'error'); })
        .always(function () { $('#gameGridWrap').removeClass('loading').find('.grid-loading').prop('hidden', true); });
    }
    $form.on('submit', function (e) { e.preventDefault(); load(1); });
    $('#filterQ').on('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(1); }, 300); });
    $('#filterSort').on('change', function () { load(1); });
    $('#catChips').on('click', '.chip', function (e) {
      e.preventDefault(); $('#catChips .chip').removeClass('active'); $(this).addClass('active');
      $('#filterCat').val($(this).data('cat')); load(1);
    });
    $('#pagination').on('click', '.page-link', function (e) {
      e.preventDefault(); load(parseInt($(this).data('page'), 10)); $('html, body').animate({ scrollTop: $form.offset().top - 90 }, 250);
    });
  })();

  /* ---------- hero slider ---------- */
  (function () {
    var $h = $('#hero'), $s = $h.find('.hero-slide'); if ($s.length < 2) return;
    var i = 0, t;
    function go(n) {
      i = (n + $s.length) % $s.length;
      $s.removeClass('active').eq(i).addClass('active'); $h.find('.hero-dot').removeClass('active').eq(i).addClass('active');
    }
    function start() { t = setInterval(function () { go(i + 1); }, 6500); }
    $h.on('click', '.hero-dot', function () { clearInterval(t); go($(this).data('slide')); start(); });
    $h.on('mouseenter focusin', function () { clearInterval(t); }).on('mouseleave focusout', function () { start(); });
    start();
  })();

  /* ---------- form validation ---------- */
  function fieldError($f, msg) {
    var $w = $f.closest('.field');
    $w.find('.field-error').remove(); $w.removeClass('has-error');
    if (msg) { $w.addClass('has-error'); $('<span class="field-error">').text(msg).appendTo($w); }
  }
  function validateField(el) {
    var $f = $(el), v = $.trim($f.val()), rule = $f.data('rule'), msg = '';
    if ($f.is(':file') || $f.is('[type=hidden]') || $f.is('[type=checkbox]')) return true;
    if ($f.is('[type=radio]')) {
      var name = $f.attr('name');
      if ($f.prop('required') && !$('input[name="' + name + '"]:checked').length) msg = 'Please choose a rating.';
      return !msg;
    }
    if ($f.prop('required') && !v) msg = 'This field is required.';
    else if (v && $f.attr('type') === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Enter a valid email address.';
    else if (v && $f.attr('minlength') && v.length < +$f.attr('minlength') && rule !== 'password') msg = 'Use at least ' + $f.attr('minlength') + ' characters.';
    else if (rule === 'password' && v && !(v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v))) msg = 'Use at least 8 characters with a letter and a number.';
    else if ($f.data('match') && v !== $($f.data('match')).val()) msg = 'Passwords do not match.';
    else if (rule === 'card' && v) { var d = v.replace(/\D/g, ''); if (d.length < 13 || !luhn(d)) msg = 'Enter a valid card number.'; }
    else if (rule === 'expiry' && v) {
      var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(v), n = new Date();
      if (!m) msg = 'Use the format MM/YY.';
      else if (+('20' + m[2]) < n.getFullYear() || (+('20' + m[2]) === n.getFullYear() && +m[1] < n.getMonth() + 1)) msg = 'This card has expired.';
    }
    else if (rule === 'cvv' && v && !/^\d{3,4}$/.test(v)) msg = 'Enter the 3 or 4 digit code.';
    else if (rule === undefined && $f.attr('type') === 'number' && v && (+v < +$f.attr('min') || +v > +$f.attr('max'))) msg = 'Enter a value between ' + $f.attr('min') + ' and ' + $f.attr('max') + '.';
    fieldError($f, msg); return !msg;
  }
  function luhn(d) {
    var s = 0, alt = false;
    for (var i = d.length - 1; i >= 0; i--) { var n = +d[i]; if (alt) { n *= 2; if (n > 9) n -= 9; } s += n; alt = !alt; }
    return s % 10 === 0;
  }
  $(document).on('blur', 'form[data-validate] input:not([type=hidden]), form[data-validate] textarea, form[data-validate] select', function () { validateField(this); });
  $(document).on('submit', 'form[data-validate]', function (e) {
    var ok = true, $first = null;
    $(this).find('input, textarea, select').each(function () {
      if (!validateField(this)) { ok = false; if (!$first) $first = $(this); }
    });
    if (!ok) { e.preventDefault(); e.stopImmediatePropagation(); if ($first) $first.trigger('focus'); }
  });

  /* ---------- password helpers ---------- */
  $(document).on('click', '.pw-toggle', function () {
    var $i = $(this).siblings('input'), show = $i.attr('type') === 'password';
    $i.attr('type', show ? 'text' : 'password'); $(this).text(show ? 'Hide' : 'Show');
  });
  $(document).on('input', 'input[data-rule=password]', function () {
    var v = $(this).val(), s = 0;
    if (v.length >= 8) s++; if (v.length >= 12) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    var colors = ['#ff5d7a', '#ff5d7a', '#ffb84d', '#ffb84d', '#35d49a', '#35d49a'];
    $(this).closest('.field').find('.pw-meter span').css({ width: (v ? Math.max(s, 1) * 20 : 0) + '%', background: colors[s] });
  });

  /* ---------- checkout ---------- */
  (function () {
    var $f = $('#checkoutForm'); if (!$f.length) return;
    $('#card_number').on('input', function () {
      var d = this.value.replace(/\D/g, '').slice(0, 19); this.value = d.replace(/(.{4})/g, '$1 ').trim();
    });
    $('#expiry').on('input', function (e) {
      var d = this.value.replace(/\D/g, '').slice(0, 4);
      if (d.length >= 3) d = d.slice(0, 2) + '/' + d.slice(2);
      else if (d.length === 2 && e.originalEvent && e.originalEvent.inputType !== 'deleteContentBackward') d += '/';
      this.value = d;
    });
    $('#cvv').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 4); });
    // Validate first, then show the simulated payment spinner before really submitting.
    $f.on('submit', function (e) {
      e.preventDefault();
      var ok = true, $first = null;
      $f.find('input').each(function () { if (!validateField(this)) { ok = false; if (!$first) $first = $(this); } });
      if (!ok) { if ($first) $first.trigger('focus'); return; }
      $('#payBtn').prop('disabled', true).text('Processing…'); $('#payOverlay').prop('hidden', false);
      var form = this; setTimeout(function () { form.submit(); }, 1100); // simulated gateway delay
    });
  })();

  /* ---------- admin helpers ---------- */
  $(document).on('input', '[data-live-filter]', function () {
    var q = $.trim($(this).val()).toLowerCase(), $rows = $($(this).data('live-filter')).find('tbody tr');
    $rows.each(function () { $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1); });
  });
  $(document).on('change', 'input[data-preview]', function () {
    var f = this.files && this.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { toast('That image is larger than 2 MB.', 'error'); this.value = ''; return; }
    $($(this).data('preview')).attr('src', URL.createObjectURL(f));
  });
})(jQuery);
