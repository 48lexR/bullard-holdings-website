// Property photo gallery: clicking a thumbnail shows it as the large photo.
// Without JavaScript, thumbnails still open the full-size image.
document.querySelectorAll('.gallery').forEach((gallery) => {
  const lead = gallery.querySelector('.gallery-lead');
  const leadImg = lead && lead.querySelector('img');
  if (!leadImg) return;

  gallery.querySelectorAll('.gallery-thumbs a').forEach((thumb) => {
    thumb.addEventListener('click', (event) => {
      event.preventDefault();
      const img = thumb.querySelector('img');
      lead.href = thumb.href;
      leadImg.src = img.src;
      leadImg.alt = img.alt;
      gallery.querySelectorAll('.gallery-thumbs a[aria-current]').forEach((a) => a.removeAttribute('aria-current'));
      thumb.setAttribute('aria-current', 'true');
    });
  });
});
