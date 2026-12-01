(function () {
  'use strict';

  function init() {
    if (!window.CAMCraftsAtlasAdmin) return;
    var importButton = document.getElementById('cam-atlas-import-start');
    var resetButton = document.getElementById('cam-atlas-reset-start');
    var panel = document.getElementById('cam-atlas-job');
    var progress = document.getElementById('cam-atlas-job-progress');
    var status = document.getElementById('cam-atlas-job-status');
    var count = document.getElementById('cam-atlas-job-count');
    var errorBox = document.getElementById('cam-atlas-job-error');
    var cancelButton = document.getElementById('cam-atlas-job-cancel');
    if (!importButton || !resetButton || !panel || !progress || !status || !count) return;
    var activeJobId = '';
    var cancelRequested = false;

    function request(action, fields) {
      var body = new URLSearchParams();
      body.set('action', action);
      body.set('nonce', CAMCraftsAtlasAdmin.nonce);
      Object.keys(fields || {}).forEach(function (key) { body.set(key, String(fields[key])); });
      return fetch(CAMCraftsAtlasAdmin.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      }).then(function (response) {
        return response.json().then(function (json) {
          if (!response.ok || !json.success) {
            var message = json && json.data && json.data.message ? json.data.message : 'تعذر إكمال العملية.';
            throw new Error(message);
          }
          return json.data;
        });
      });
    }

    function updateAudit(audit) {
      if (!audit) return;
      Object.keys(audit).forEach(function (key) {
        var cell = document.getElementById('cam-atlas-audit-' + key);
        if (cell && typeof audit[key] !== 'object') cell.textContent = String(audit[key]);
      });
      var missing = document.getElementById('cam-atlas-missing-codes');
      if (missing && Array.isArray(audit.missing_codes)) missing.textContent = audit.missing_codes.join(', ') || 'لا يوجد';
      var duplicates = document.getElementById('cam-atlas-duplicate-codes');
      if (duplicates && Array.isArray(audit.duplicate_codes)) duplicates.textContent = audit.duplicate_codes.join(', ') || 'لا يوجد';
      var unknown = document.getElementById('cam-atlas-unknown-posts');
      if (unknown && Array.isArray(audit.unknown_posts)) {
        unknown.textContent = audit.unknown_posts.map(function (row) { return '#' + row.id + ' [' + row.code + '] ' + row.title; }).join(' · ') || 'لا يوجد';
      }
      var noCode = document.getElementById('cam-atlas-missing-code-posts');
      if (noCode && Array.isArray(audit.missing_code_posts)) {
        noCode.textContent = audit.missing_code_posts.map(function (row) { return '#' + row.id + ' ' + row.title; }).join(' · ') || 'لا يوجد';
      }
      if (resetButton && typeof audit.resettable_count !== 'undefined') {
        resetButton.textContent = 'إرجاع سجلات المستورد إلى سلة المهملات (' + audit.resettable_count + ')';
        resetButton.disabled = Number(audit.resettable_count) === 0;
      }
    }

    function fail(error) {
      errorBox.hidden = false;
      errorBox.querySelector('p').textContent = error.message || 'تعذر إكمال العملية.';
      status.textContent = 'توقفت العملية.';
      importButton.disabled = false;
      resetButton.disabled = false;
      if (cancelButton) cancelButton.hidden = true;
    }

    function finishCancelled(jobId) {
      request('cam_crafts_atlas_cancel_job', { job_id: jobId }).then(function (result) {
        status.textContent = 'تم إيقاف العملية بعد إكمال الدفعة الحالية. السجلات المستوردة جزئياً بقيت آمنة ويمكن إعادة الاستيراد أو إرجاعها إلى سلة المهملات.';
        updateAudit(result.audit);
        importButton.disabled = false;
        resetButton.disabled = Number((result.audit || {}).resettable_count || 0) === 0;
        if (cancelButton) cancelButton.hidden = true;
      }).catch(fail);
    }

    function processBatch(jobId, operation) {
      request('cam_crafts_atlas_process_batch', { job_id: jobId }).then(function (result) {
        var percent = result.total ? Math.floor((result.processed / result.total) * 100) : 100;
        progress.value = percent;
        count.textContent = result.processed + ' / ' + result.total;
        status.textContent = operation === 'reset' ? 'جارٍ نقل سجلات المستورد إلى سلة المهملات…' : 'جارٍ استيراد الأنشطة…';
        if (cancelRequested && !result.complete) {
          finishCancelled(jobId);
          return;
        }
        if (!result.complete) {
          processBatch(jobId, operation);
          return;
        }

        progress.value = 100;
        importButton.disabled = false;
        resetButton.disabled = false;
        if (cancelButton) cancelButton.hidden = true;
        if (operation === 'reset') {
          status.textContent = 'اكتملت إعادة الضبط. نُقلت ' + result.created + ' سجلاً إلى سلة المهملات.';
        } else {
          status.textContent = 'اكتمل الاستيراد. أُضيف ' + result.created + '؛ واستُكملت بيانات ' + (result.updated || 0) + ' سجلاً موجوداً؛ ولم يتغير ' + result.skipped + ' سجلاً مكتملاً.';
        }
        if (result.duplicates) status.textContent += ' رموز مكررة: ' + result.duplicates + '.';
        if (result.failed) status.textContent += ' تعذر إكمال ' + result.failed + ' سجلاً.';
        if (result.errors && result.errors.length) count.textContent = result.errors.join(' ');
        updateAudit(result.audit);
      }).catch(fail);
    }

    function start(operation) {
      panel.hidden = false;
      errorBox.hidden = true;
      progress.value = 0;
      count.textContent = '';
      status.textContent = 'جارٍ التحضير…';
      importButton.disabled = true;
      resetButton.disabled = true;
      cancelRequested = false;
      if (cancelButton) {
        cancelButton.hidden = false;
        cancelButton.disabled = true;
      }
      request('cam_crafts_atlas_start_job', { operation: operation }).then(function (job) {
        activeJobId = job.job_id;
        if (cancelButton) cancelButton.disabled = false;
        count.textContent = '0 / ' + job.total;
        if (job.total === 0) status.textContent = 'لا توجد سجلات لتنفيذ هذه العملية.';
        processBatch(job.job_id, operation);
      }).catch(fail);
    }

    importButton.addEventListener('click', function () {
      start('import');
    });
    resetButton.addEventListener('click', function () {
      var amount = resetButton.textContent.match(/\((\d+)\)/);
      var countToReset = amount ? amount[1] : '?';
      if (window.confirm('سيتم نقل ' + countToReset + ' سجلاً أنشأها المستورد إلى سلة المهملات. السجلات اليدوية التي لا تحمل علامة المستورد لن تتأثر. هل تريد المتابعة؟')) {
        start('reset');
      }
    });
    if (cancelButton) {
      cancelButton.addEventListener('click', function () {
        if (!activeJobId || cancelRequested) return;
        cancelRequested = true;
        cancelButton.disabled = true;
        status.textContent = 'سيتم الإيقاف بعد إكمال الدفعة الحالية…';
      });
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
}());
