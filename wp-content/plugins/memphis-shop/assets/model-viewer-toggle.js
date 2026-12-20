// Swaps the product photos for the 3D viewer and back.
document.addEventListener('click', (event) => {
  const button = event.target.closest('.memphis-3d__toggle');
  if (!button) return;
  const viewer = button.parentElement.querySelector('model-viewer');
  const gallery = document.querySelector('.woocommerce-product-gallery');
  const showing3d = button.getAttribute('aria-pressed') === 'true';
  viewer.hidden = showing3d;
  if (gallery) gallery.hidden = !showing3d;
  button.setAttribute('aria-pressed', String(!showing3d));
  button.textContent = showing3d ? button.dataset.label3d : button.dataset.labelPhotos;
});
