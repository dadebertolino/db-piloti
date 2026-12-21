/* DB Piloti: scelta delle foto dalla libreria media. */
(function ($) {
  'use strict';
  if (!window.wp || !wp.media) return;
  $(document).on('click', '[data-dbpl-pick]', function (e) {
    e.preventDefault();
    var box = $(this).closest('[data-dbpl-photo]');
    var frame = wp.media({ title: DBPL.t.choose, button: { text: DBPL.t.use }, library: { type: 'image' }, multiple: false });
    frame.on('select', function () {
      var a = frame.state().get('selection').first().toJSON();
      var url = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
      box.find('[data-dbpl-id]').val(a.id);
      box.find('[data-dbpl-preview]').empty().append($('<img alt="">').attr('src', url));
      box.find('[data-dbpl-remove]').prop('hidden', false);
    });
    frame.open();
  });
  $(document).on('click', '[data-dbpl-remove]', function (e) {
    e.preventDefault();
    var box = $(this).closest('[data-dbpl-photo]');
    box.find('[data-dbpl-id]').val('');
    box.find('[data-dbpl-preview]').empty().append($('<span>').text('—'));
    $(this).prop('hidden', true);
  });
})(jQuery);
