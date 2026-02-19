const slides = document.querySelectorAll('.slide');
const next = document.querySelector('.next');
const prev = document.querySelector('.prev');
let index = 0;
let autoSlideInterval;

// Show selected slide
function showSlide(n) {
  slides.forEach(slide => slide.classList.remove('active'));
  slides[n].classList.add('active');
}

// Next Slide
function nextSlide() {
  index = (index + 1) % slides.length;
  showSlide(index);
}

// Previous Slide
function prevSlide() {
  index = (index - 1 + slides.length) % slides.length;
  showSlide(index);
}

// Manual Navigation
next.addEventListener('click', () => {
  nextSlide();
  resetAutoSlide();
});

prev.addEventListener('click', () => {
  prevSlide();
  resetAutoSlide();
});

// Auto Slide every 6 seconds
function startAutoSlide() {
  autoSlideInterval = setInterval(nextSlide, 6000);
}

// Restart timer when user clicks
function resetAutoSlide() {
  clearInterval(autoSlideInterval);
  startAutoSlide();
}

// Initialize
showSlide(index);
startAutoSlide();
