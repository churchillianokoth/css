// // Close the mobile nav after a link is tapped
// document.addEventListener('DOMContentLoaded', () => {
//   const toggle = document.getElementById('nav-toggle');
//   const links = document.querySelectorAll('.nav-links a');

//   links.forEach(link => {
//     link.addEventListener('click', () => {
//       if (toggle) toggle.checked = false;
//     });
//   });

//   // Basic client-side validation feedback for the registration form
//   const form = document.getElementById('registration-form');
//   if (form) {
//     form.addEventListener('submit', (e) => {
//       e.preventDefault();
//       const status = document.getElementById('form-status');
//       status.textContent = "Thanks! Your registration has been received. We'll be in touch soon.";
//       status.style.color = 'var(--red)';
//       form.reset();
//     });
//   }
// });

document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  initWelcomeMessage();
  initAchievementsToggle();
  initPlayerCardInteractions();
  initGalleryFilter();
  initRegistrationFormValidation();
  initContactFormValidation();
});

/*Mobile navigation
   Closes the slide-down menu once a link is tapped.
 */
function initMobileNav() {
  const toggle = document.getElementById('nav-toggle');
  const links = document.querySelectorAll('.nav-links a');
  if (!toggle || links.length === 0) return;

  links.forEach(link => {
    link.addEventListener('click', () => {
      toggle.checked = false;
    });
  });
}

/* 
   1. WELCOME MESSAGE
   Prompts for the visitor's name once, saves it in
   localStorage so we don't ask again on the next visit,
   and shows a personalised banner on the Home page only
   (the banner element only exists in index.html).
 */
function initWelcomeMessage() {
  const banner = document.getElementById('welcome-banner');
  const textEl = document.getElementById('welcome-text');
  if (!banner || !textEl) return; // not on this page

  let visitorName = localStorage.getItem('nyarachFanName');

  if (!visitorName) {
    const answer = window.prompt("Welcome to Nyarach FC! What's your name?");
    // Guard against Cancel (null) or an empty string
    visitorName = answer && answer.trim() !== '' ? answer.trim() : 'Fan';
    localStorage.setItem('nyarachFanName', visitorName);
  }

  textEl.textContent = `Welcome back to Nyarach FC, ${visitorName}! Glad to have you on the terraces.`;
  banner.hidden = false;
}

/* 
   3a. DYNAMIC CONTENT — show / hide
   "Show Club Achievements" button toggles a hidden list
   and swaps its own label.
 */
function initAchievementsToggle() {
  const btn = document.getElementById('achievements-toggle');
  const list = document.getElementById('achievements-list');
  if (!btn || !list) return;

  btn.addEventListener('click', () => {
    const isHidden = list.hidden;
    list.hidden = !isHidden;
    btn.textContent = isHidden ? 'Hide Club Achievements' : 'Show Club Achievements';
  });
}

/* 
   3b. DYNAMIC CONTENT — per-card interactions on the
   Players page:
     - "Like" button changes colour/text/icon (event delegation,
        since there are many cards sharing the same class)
     - "Show Stats" button expands extra info for that card
 */
function initPlayerCardInteractions() {
  const grid = document.querySelector('.grid');
  if (!grid || !grid.querySelector('.player-card')) return;

  grid.addEventListener('click', (event) => {
    const likeBtn = event.target.closest('.like-btn');
    if (likeBtn) {
      const liked = likeBtn.classList.toggle('liked');
      const icon = likeBtn.querySelector('i');
      likeBtn.lastChild.textContent = liked ? ' Liked' : ' Like';
      if (icon) icon.className = liked ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
      return;
    }

    const expandBtn = event.target.closest('.expand-btn');
    if (expandBtn) {
      const card = expandBtn.closest('.player-card');
      const info = card.querySelector('.extra-info');
      if (!info) return;
      const isHidden = info.hidden;
      info.hidden = !isHidden;
      expandBtn.textContent = isHidden ? 'Hide Stats −' : 'Show Stats +';
    }
  });
}

/*
   3c. DYNAMIC CONTENT — Gallery filter buttons.
   Clicking a category button shows only the matching flip
   cards and hides the rest; the active button is highlighted.
 */
function initGalleryFilter() {
  const filterBar = document.getElementById('gallery-filters');
  const cards = document.querySelectorAll('.flip-card');
  if (!filterBar || cards.length === 0) return;

  filterBar.addEventListener('click', (event) => {
    const btn = event.target.closest('.filter-btn');
    if (!btn) return;

    filterBar.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const filter = btn.dataset.filter;
    cards.forEach(card => {
      const match = filter === 'all' || card.dataset.category === filter;
      card.classList.toggle('is-hidden', !match);
    });
  });
}

/*  
   2. FORM VALIDATION — Registration form
   Runs on submit, checks every required field, shows an
   inline message under each invalid field, shows a summary
   alert at the top, and only lets the form "submit" (we
   fake the send, since there's no backend) once every
   required field is valid.
   */
function initRegistrationFormValidation() {
  const form = document.getElementById('registration-form');
  if (!form) return;

  const alertBox = document.getElementById('form-alert');
  const status = document.getElementById('form-status');

  const fields = [
    {
      input: document.getElementById('fullname'),
      error: document.getElementById('fullname-error'),
      validate: (v) => v.trim().length >= 2,
      message: 'Please enter your full name.'
    },
    {
      input: document.getElementById('dob'),
      error: document.getElementById('dob-error'),
      validate: (v) => v.trim() !== '',
      message: 'Please select your date of birth.'
    },
    {
      input: document.getElementById('email'),
      error: document.getElementById('email-error'),
      validate: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()),
      message: 'Please enter a valid email address.'
    },
    {
      input: document.getElementById('phone'),
      error: document.getElementById('phone-error'),
      validate: (v) => v.trim().length >= 7,
      message: 'Please enter a valid phone number.'
    }
  ];

  const agree = document.getElementById('agree');
  const agreeError = document.getElementById('agree-error');

  // Validate one field as the user leaves it, for instant feedback
  fields.forEach(field => {
    if (!field.input) return;
    field.input.addEventListener('blur', () => validateField(field));
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    let isValid = true;

    fields.forEach(field => {
      if (!validateField(field)) isValid = false;
    });

    if (agree && !agree.checked) {
      agreeError.textContent = 'You must accept the code of conduct to register.';
      isValid = false;
    } else if (agreeError) {
      agreeError.textContent = '';
    }

    if (!isValid) {
      alertBox.textContent = 'Please fix the highlighted fields before submitting.';
      alertBox.classList.remove('success');
      alertBox.classList.add('error', 'show');
      // Scroll the first invalid field into view
      const firstInvalid = form.querySelector('.invalid');
      if (firstInvalid) firstInvalid.focus();
      return;
    }

    // All good — fake a successful submission (no backend on this static site)
    alertBox.classList.remove('error');
    alertBox.classList.add('success', 'show');
    alertBox.textContent = 'Thanks! Your registration has been received.';
    status.textContent = "We'll confirm your registration within 3 working days.";
    form.reset();
    fields.forEach(field => field.input && field.input.classList.remove('invalid'));
  });

  function validateField(field) {
    if (!field.input) return true;
    const ok = field.validate(field.input.value);
    field.input.classList.toggle('invalid', !ok);
    field.error.textContent = ok ? '' : field.message;
    return ok;
  }
}

/* 
   2b. FORM VALIDATION — Contact form
   Same pattern, kept lightweight, applied to the second
   form on the Contact page for consistency.
 */
function initContactFormValidation() {
  const nameInput = document.getElementById('c-name');
  const emailInput = document.getElementById('c-email');
  const form = nameInput ? nameInput.closest('form') : null;
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    let isValid = true;

    if (nameInput.value.trim() === '') {
      isValid = false;
      nameInput.classList.add('invalid');
    } else {
      nameInput.classList.remove('invalid');
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
      isValid = false;
      emailInput.classList.add('invalid');
    } else {
      emailInput.classList.remove('invalid');
    }

    if (!isValid) {
      alert('Please enter your name and a valid email address before sending.');
      return;
    }

    alert('Thanks — your message has been sent!');
    form.reset();
  });
}
