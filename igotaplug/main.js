const menuBtn = document.getElementById('menu-btn');
const navLinks = document.getElementById('nav-links');
const menuBtnIcon = menuBtn.querySelector('i');

menuBtn.addEventListener('click', () => {
  navLinks.classList.toggle('open');
 const isOpen = navLinks.classList.contains("open");
 menuBtnIcon.setAttribute('class', isOpen ? 'i ri-close-line' : 'i ri-menu-4-line');
});


navLinks.addEventListener('click', () => {
  navLinks.classList.remove('open');
  menuBtnIcon.setAttribute('class', 'i ri-menu-4-line');
});