// Close the mobile nav after a link is tapped
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('nav-toggle');
  const links = document.querySelectorAll('.nav-links a');

  links.forEach(link => {
    link.addEventListener('click', () => {
      if (toggle) toggle.checked = false;
    });
  });

  // Basic client-side validation feedback for the registration form
  const form = document.getElementById('registration-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const status = document.getElementById('form-status');
      status.textContent = "Thanks! Your registration has been received. We'll be in touch soon.";
      status.style.color = 'var(--red)';
      form.reset();
    });
  }
});
