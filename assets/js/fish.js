const buttons = document.querySelectorAll('.read-more');

buttons.forEach(btn => {
  btn.addEventListener('click', () => {
    const moreText = btn.previousElementSibling;
    if (moreText.style.display === "block") {
      moreText.style.display = "none";
      btn.textContent = "Read More";
    } else {
      moreText.style.display = "block";
      btn.textContent = "Read Less";
    }
  });
});



