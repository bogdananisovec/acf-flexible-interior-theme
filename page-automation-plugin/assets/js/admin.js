(function () {
  function getTree() {
    return document.querySelector('.aapg-tree');
  }

  function getFields() {
    var tree = getTree();
    return tree ? Array.from(tree.querySelectorAll('.aapg-tree-checkbox')) : [];
  }

  function updateCount() {
    var fields = getFields();
    var selected = fields.filter(function (field) {
      return field.checked;
    }).length;
    var output = document.querySelector('.aapg-selected-count');

    if (output) {
      output.textContent = 'Выбрано: ' + selected + ' из ' + fields.length;
    }
  }

  function setAll(checked) {
    getFields().forEach(function (field) {
      field.checked = checked;
    });
    updateCount();
  }

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-aapg-select-all]')) {
      setAll(true);
    }

    if (event.target.closest('[data-aapg-clear-all]')) {
      setAll(false);
    }
  });

  document.addEventListener('change', function (event) {
    if (event.target.matches('[data-aapg-show-paths]')) {
      var tree = getTree();
      if (tree) {
        tree.classList.toggle('aapg-show-paths', event.target.checked);
      }
      return;
    }

    if (event.target.classList.contains('aapg-tree-checkbox')) {
      updateCount();
    }
  });

  document.addEventListener('DOMContentLoaded', updateCount);
})();
