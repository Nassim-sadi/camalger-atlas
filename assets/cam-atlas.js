(function () {
  'use strict';

  function startAtlas() {
    var section = document.getElementById('crafts-atlas');
    if (!section || !window.CAMCraftsAtlas || !window.CAMCraftsAtlas.restUrl) return;

    var form = section.querySelector('.cam-atlas-toolbar');
    var input = section.querySelector('.cam-atlas-search');
    var submit = section.querySelector('.cam-atlas-submit');
    var list = section.querySelector('#cam-crafts-results');
    var empty = section.querySelector('#cam-crafts-empty');
    var pagination = section.querySelector('.cam-atlas-pagination');
    var pageNumbers = section.querySelector('.cam-page-numbers');
    var previous = section.querySelector('.cam-page-prev');
    var next = section.querySelector('.cam-page-next');
    var state = { page: 1, totalPages: 1, query: '' };
    var perPage = 12;
    list.setAttribute('aria-live', 'polite');

    if (!form || !input || !list || !pagination || !pageNumbers || !previous || !next) return;

    function addText(parent, tag, className, value) {
      var node = document.createElement(tag);
      if (className) node.className = className;
      node.textContent = value || '';
      parent.appendChild(node);
      return node;
    }

    function renderCard(item) {
      var article = document.createElement('article');
      article.className = 'cam-craft-card';
      addText(article, 'h3', '', item.activity_name || '');

      var metadata = [item.activity_code, item.branch_field].filter(Boolean).join(' · ');
      if (metadata) addText(article, 'p', 'cam-craft-meta', metadata);

      if (item.content_ar) {
        addText(article, 'p', 'cam-craft-desc', item.content_ar);
      } else if (item.content_fr) {
        var frenchDescription = addText(article, 'p', 'cam-craft-desc');
        addText(frenchDescription, 'strong', 'cam-craft-french-label', 'الوصف المتاح بالفرنسية: ');
        var frenchText = addText(frenchDescription, 'span', 'cam-craft-desc-fr', item.content_fr);
        frenchText.setAttribute('lang', 'fr');
        frenchText.setAttribute('dir', 'ltr');
      }

      if (item.legal_conditions) {
        var legal = document.createElement('div');
        legal.className = 'cam-craft-legal';
        addText(legal, 'strong', '', 'الشروط القانونية والتنظيمية الخاصة بالنشاط:');
        addText(legal, 'span', '', item.legal_conditions);
        article.appendChild(legal);
      }
      return article;
    }

    function renderPageNumbers() {
      pageNumbers.replaceChildren();
      var pages = [];
      if (state.totalPages <= 7) {
        for (var i = 1; i <= state.totalPages; i++) pages.push(i);
      } else {
        pages.push(1);
        var start = Math.max(2, state.page - 1);
        var end = Math.min(state.totalPages - 1, state.page + 1);
        if (start > 2) pages.push(null);
        for (var p = start; p <= end; p++) pages.push(p);
        if (end < state.totalPages - 1) pages.push(null);
        pages.push(state.totalPages);
      }

      pages.forEach(function (page) {
        if (page === null) {
          var dots = addText(pageNumbers, 'span', 'cam-page-dots', '…');
          dots.setAttribute('aria-hidden', 'true');
          return;
        }
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'cam-page-num' + (page === state.page ? ' is-active' : '');
        button.textContent = String(page);
        if (page === state.page) button.setAttribute('aria-current', 'page');
        button.addEventListener('click', function () { load(page); });
        pageNumbers.appendChild(button);
      });
      previous.disabled = state.page <= 1;
      next.disabled = state.page >= state.totalPages;
      pagination.hidden = state.totalPages <= 1;
      pagination.style.display = pagination.hidden ? 'none' : '';
    }

    function showMessage(message) {
      list.replaceChildren();
      empty.hidden = false;
      var paragraph = empty.querySelector('p');
      if (paragraph) paragraph.textContent = message;
    }

    function load(page) {
      state.page = page || 1;
      list.setAttribute('aria-busy', 'true');
      if (submit) submit.disabled = true;
      var url = new URL(window.CAMCraftsAtlas.restUrl, window.location.href);
      url.searchParams.set('page', String(state.page));
      url.searchParams.set('per_page', String(perPage));
      if (state.query) url.searchParams.set('q', state.query);

      fetch(url.toString(), { headers: { Accept: 'application/json' } })
        .then(function (response) {
          if (!response.ok) throw new Error('Request failed');
          return response.json();
        })
        .then(function (result) {
          list.replaceChildren();
          (result.items || []).forEach(function (item) { list.appendChild(renderCard(item)); });
          state.page = result.page || 1;
          state.totalPages = result.total_pages || 1;
          empty.hidden = (result.items || []).length > 0;
          var paragraph = empty.querySelector('p');
          if (paragraph) paragraph.textContent = 'لا توجد نتائج مطابقة';
          renderPageNumbers();
        })
        .catch(function () {
          showMessage('تعذر تحميل الأنشطة. يرجى المحاولة مرة أخرى.');
          pagination.hidden = true;
          pagination.style.display = 'none';
        })
        .finally(function () {
          list.removeAttribute('aria-busy');
          if (submit) submit.disabled = false;
        });
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      state.query = input.value.trim();
      load(1);
    });
    previous.addEventListener('click', function () { if (state.page > 1) load(state.page - 1); });
    next.addEventListener('click', function () { if (state.page < state.totalPages) load(state.page + 1); });
    load(1);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startAtlas);
  else startAtlas();
}());
