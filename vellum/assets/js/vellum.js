/* ==================================================================
   VELLUM — client-side behaviour (jQuery 3.7)
   ------------------------------------------------------------------
   1. Repeating rows (education / projects / skills)
   2. Field validation before submit
   3. Photograph preview + size guard
   4. Live completeness meter
   5. Live style preview (AJAX-free: iframe query refresh)
   6. CGPA / percentage helper
   ================================================================== */
(function ($) {
  'use strict';

  /* ---------------------------------------------------------------- *
   |  1. Repeating rows                                               |
   * ---------------------------------------------------------------- */
  function reindex($group, key) {
    $group.find('.rrow').each(function (i) {
      var $row = $(this);
      $row.find('.idx').text('#' + (i + 1));
      $row.find('[name]').each(function () {
        var name = $(this).attr('name') || '';
        var next = name.replace(new RegExp('^' + key + '\\[\\d+\\]'), key + '[' + i + ']');
        $(this).attr('name', next);
      });
    });
    var n = $group.find('.rrow').length;
    $('[data-empty="' + key + '"]').toggle(n === 0);
    $('[data-count="' + key + '"]').text(n + (n === 1 ? ' entry' : ' entries'));
  }

  function addRow(key) {
    var $tpl = $('#tpl-' + key);
    if (!$tpl.length) { return; }
    var $group = $('[data-repeat="' + key + '"]');
    var index = $group.find('.rrow').length;
    var html = $tpl.html().replace(/__i__/g, index);
    $group.append(html);
    reindex($group, key);
    $group.find('.rrow').last().find('input,select,textarea').first().trigger('focus');
  }

  $(document).on('click', '[data-add]', function (e) {
    e.preventDefault();
    addRow($(this).data('add'));
  });

  $(document).on('click', '[data-remove]', function (e) {
    e.preventDefault();
    var $row = $(this).closest('.rrow');
    var $group = $row.parent();
    var key = $group.data('repeat');
    if ($group.find('.rrow').length === 1) {
      // keep one blank row instead of an empty section
      $row.find('input, select, textarea').val('');
      return;
    }
    $row.remove();
    reindex($group, key);
  });

  $(function () {
    $('[data-repeat]').each(function () {
      reindex($(this), $(this).data('repeat'));
    });
  });

  /* ---------------------------------------------------------------- *
   |  2. Validation                                                   |
   * ---------------------------------------------------------------- */
  var rules = {
    email: { re: /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i, msg: 'Enter a valid email address.' },
    phone: { re: /^[0-9+\-\s()]{10,15}$/, msg: 'Enter a 10–15 digit phone number.' },
    name:  { re: /^[A-Za-z][A-Za-z.\s'-]{1,60}$/, msg: 'Use letters, spaces and . \' - only.' },
    pin:   { re: /^[1-9][0-9]{5}$/, msg: 'Enter a valid 6-digit PIN code.' },
    url:   { re: /^(https?:\/\/)?([\w-]+\.)+[a-z]{2,}(\/\S*)?$/i, msg: 'Enter a valid link.' }
  };

  function fieldLabel($f) {
    var id = $f.attr('id');
    if (id) {
      var $l = $('label[for="' + id + '"]');
      if ($l.length) { return $.trim($l.first().text()); }
    }
    return $f.closest('.field').find('label').first().text() || 'This field';
  }

  function validateField($f) {
    var val = $.trim($f.val() || '');
    var type = $f.data('rule') || '';
    var msg = '';

    if ($f.is('[required]') && val === '') {
      msg = fieldLabel($f) + ' is required.';
    } else if (val !== '' && type && rules[type] && !rules[type].re.test(val)) {
      msg = rules[type].msg;
    } else if (val !== '' && $f.attr('type') === 'date') {
      if (new Date(val) > new Date()) { msg = 'Date cannot be in the future.'; }
    } else if (val !== '' && typeof $f.data('minlength') !== 'undefined' && val.length < $f.data('minlength')) {
      msg = 'Use at least ' + $f.data('minlength') + ' characters.';
    }

    var $err = $f.closest('.field').find('.err-msg').first();
    if (msg) {
      $f.addClass('err').attr('aria-invalid', 'true');
      if (!$err.length) {
        $err = $('<div class="err-msg"></div>').appendTo($f.closest('.field'));
      }
      $err.text(msg).addClass('show');
      return false;
    }
    $f.removeClass('err').removeAttr('aria-invalid');
    $err.text('').removeClass('show');
    return true;
  }

  $(document).on('blur', 'form[data-validate] input, form[data-validate] textarea, form[data-validate] select', function () {
    if ($(this).data('rule') || $(this).is('[required]')) { validateField($(this)); }
  });

  $(document).on('input', 'form[data-validate] input, form[data-validate] textarea', function () {
    if ($(this).hasClass('err')) { validateField($(this)); }
  });

  $(document).on('submit', 'form[data-validate]', function (e) {
    var $form = $(this);
    var ok = true;
    var $first = null;

    $form.find('input, textarea, select').each(function () {
      var $f = $(this);
      if ($f.is(':disabled') || $f.attr('type') === 'file' || $f.attr('type') === 'hidden') { return; }
      if (!$f.data('rule') && !$f.is('[required]')) { return; }
      if (!validateField($f)) {
        ok = false;
        if (!$first) { $first = $f; }
      }
    });

    // photograph guard
    var $photo = $form.find('input[type=file][data-photo]');
    if ($photo.length && $photo[0].files.length) {
      var file = $photo[0].files[0];
      var allowed = /\.(jpe?g|png|webp)$/i.test(file.name);
      if (!allowed || file.size > 2 * 1024 * 1024) {
        ok = false;
        $photo.closest('.field').find('.err-msg').text(
          allowed ? 'Photograph must be smaller than 2 MB.' : 'Use a JPG, PNG or WEBP image.'
        ).addClass('show');
      }
    }

    if (!ok) {
      e.preventDefault();
      $form.find('.flash.client-side').remove();
      var $box = $('<div class="flash error client-side"><span class="ico">!!</span>'
        + '<span>Please correct the highlighted fields before saving.</span></div>');
      $form.prepend($box);
      if ($first) {
        $('html, body').animate({ scrollTop: Math.max(0, $first.offset().top - 140) }, 200);
        $first.trigger('focus');
      }
      return false;
    }
    $form.find('button[type=submit]').prop('disabled', true).text('Working…');
    return true;
  });

  /* ---------------------------------------------------------------- *
   |  3. Photograph preview                                           |
   * ---------------------------------------------------------------- */
  $(document).on('change', 'input[type=file][data-photo]', function () {
    var file = this.files && this.files[0];
    var $field = $(this).closest('.field');
    var $prev = $field.find('[data-photo-preview]');
    $field.find('.err-msg').text('').removeClass('show');
    if (!file) { return; }

    if (!/\.(jpe?g|png|webp)$/i.test(file.name)) {
      $field.find('.err-msg').text('Use a JPG, PNG or WEBP image.').addClass('show');
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      $field.find('.err-msg').text('That file is ' + (file.size / 1048576).toFixed(1) + ' MB — the limit is 2 MB.').addClass('show');
      return;
    }
    var reader = new FileReader();
    reader.onload = function (ev) {
      $prev.attr('src', ev.target.result).show();
      $field.find('[data-photo-name]').text(file.name);
    };
    reader.readAsDataURL(file);
  });

  /* ---------------------------------------------------------------- *
   |  4. Completeness meter                                           |
   * ---------------------------------------------------------------- */
  function refreshMeter() {
    var $meter = $('[data-completeness]');
    if (!$meter.length) { return; }

    var total = 0, done = 0;
    $('[data-weight]').each(function () {
      var w = parseFloat($(this).data('weight')) || 0;
      total += w;
      var v = $(this).val();
      if (typeof v === 'string') { v = $.trim(v); }
      if (v) { done += w; }
    });
    $('[data-weight-row]').each(function () {
      var w = parseFloat($(this).data('weight-row')) || 0;
      total += w;
      if ($(this).find('.rrow').length && $(this).find('.rrow input').filter(function () { return $.trim($(this).val()) !== ''; }).length) {
        done += w;
      }
    });

    if (total === 0) { return; }   // server already rendered this page's value
    var pct = Math.round(done / total * 100);
    var ticks = Math.max(1, Math.round(pct / 10));
    $meter.find('.meter-ticks i').each(function (i) {
      $(this).toggleClass('on', i < ticks).toggleClass('warn', pct < 60);
    });
    $meter.find('[data-pct]').text(pct + '%');
    $meter.find('[data-verdict]').text(pct >= 90 ? 'Interview ready' : pct >= 60 ? 'Getting there' : 'Needs work');
  }

  $(document).on('input change', '[data-weight], [data-repeat] input, [data-repeat] textarea', refreshMeter);
  $(function () { refreshMeter(); });

  /* ---------------------------------------------------------------- *
   |  5. Live style preview                                           |
   * ---------------------------------------------------------------- */
  var styleTimer = null;

  function refreshStylePreview() {
    var $frame = $('#style-preview');
    if (!$frame.length) { return; }
    var qs = $('[data-style]').map(function () {
      return encodeURIComponent($(this).attr('name')) + '=' + encodeURIComponent($(this).val());
    }).get().join('&');
    clearTimeout(styleTimer);
    styleTimer = setTimeout(function () {
      $frame.attr('src', $frame.data('src') + '?' + qs + '&ts=' + Date.now());
    }, 220);
  }

  $(document).on('input change', '[data-style]', function () {
    if ($(this).attr('type') === 'color') {
      $('#hex-' + $(this).attr('name')).text($(this).val().toUpperCase());
    }
    refreshStylePreview();
  });

  $(document).on('click', '[data-preset]', function (e) {
    e.preventDefault();
    var p = $(this).data('preset');
    $('[data-style]').each(function () {
      var $f = $(this);
      if (p[$f.attr('name')] !== undefined) {
        $f.val(p[$f.attr('name')]);
        if ($f.attr('type') === 'color') { $('#hex-' + $f.attr('name')).text(String(p[$f.attr('name')]).toUpperCase()); }
      }
    });
    refreshStylePreview();
  });

  /* ---------------------------------------------------------------- *
   |  6. CGPA helper                                                  |
   * ---------------------------------------------------------------- */
  $(document).on('input', '[data-cgpa]', function () {
    var vals = $('[data-cgpa]').map(function () { return parseFloat($(this).val()) || 0; }).get();
    var sum = 0, n = 0;
    $.each(vals, function (_, v) { if (v > 0) { sum += v; n++; } });
    var cgpa = n ? sum / n : 0;
    $('#cgpa-out').text(n ? cgpa.toFixed(2) + ' CGPA  ·  ' + (cgpa * 9.5).toFixed(1) + '%' : '—');
  });

  /* ---------------------------------------------------------------- *
   |  7. Confirm dialogs                                              |
   * ---------------------------------------------------------------- */
  $(document).on('click', '[data-confirm]', function (e) {
    if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); }
  });

  $(function () {
    // first paint of the style preview
    if ($('#style-preview').length) { refreshStylePreview(); }
  });

})(jQuery);
