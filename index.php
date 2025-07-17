 <?php include 'includes\header\back.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RICHE MEDICAL - Prise de Rendez-vous Médicaux</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
     <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/sante.css">
      

   
</head>
<body>

   

 <?php include 'includes\section\section.php'; ?>





 <?php include 'includes\footer\footer.php'; ?>
 

   <!-- Scripts -->
   <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>


       // === INITIALISATION COMPLÈTE RICHE MEDICAL ===
       document.addEventListener('DOMContentLoaded', function() {
           console.log('🚀 Initialisation RICHE MEDICAL...');
           
           // 1. INITIALISATION AOS
           if (typeof AOS !== 'undefined') {
               AOS.init({
                   duration: 1200,
                   easing: 'ease-out-cubic',
                   once: true,
                   offset: 100,
                   delay: 0
               });
               console.log('✅ AOS initialisé');
           }
           
           // 2. FORMULAIRE
           initFormWithPHP();
           
           // 3. EFFETS
           initEffects();
       });

       // === GESTION DU FORMULAIRE ===
       const initFormWithPHP = () => {
           const form = document.getElementById('contact-form');
           const btn = document.getElementById('submit-btn');
           const btnText = document.getElementById('btn-text');
           
           if (!form || !btn || !btnText) return;

           // Validation en temps réel
           form.addEventListener('input', (e) => {
               if (e.target.hasAttribute('required')) {
                   if (e.target.value.trim()) {
                       e.target.classList.remove('error');
                       e.target.classList.add('valid');
                   } else {
                       e.target.classList.remove('valid');
                       e.target.classList.add('error');
                   }
               }
           });

           // Soumission
           form.addEventListener('submit', function(e) {
               if (!validateForm()) {
                   e.preventDefault();
                   showMessage('error', '⚠️ Veuillez remplir tous les champs obligatoires correctement.');
                   return;
               }
               
               btn.disabled = true;
               btnText.innerHTML = '<span class="loading-spinner"></span>Traitement en cours...';
               showMessage('info', '⏳ Traitement de votre demande en cours...');
           });
           
           // Masquer les messages automatiquement
           const statusMessage = document.getElementById('status-message');
           if (statusMessage) {
               setTimeout(() => {
                   statusMessage.style.animation = 'fadeOut 0.6s ease-in forwards';
                   setTimeout(() => statusMessage.remove(), 600);
               }, 15000);
           }
       };

       // === VALIDATION ===
       const validateForm = () => {
           const form = document.getElementById('contact-form');
           const requiredFields = form.querySelectorAll('[required]');
           let isValid = true;
           
           requiredFields.forEach(field => {
               if (!field.value.trim()) {
                   isValid = false;
                   field.classList.add('error');
                   field.focus();
               } else {
                   field.classList.remove('error');
                   field.classList.add('valid');
               }
           });
           
           // Validation email
           const email = document.getElementById('email');
           const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
           if (email && !emailRegex.test(email.value)) {
               isValid = false;
               email.classList.add('error');
           }
           
           // Validation téléphone
           const phone = document.getElementById('phone');
           const phoneRegex = /^[\+]?[\d\s\-\(\)\.]{10,}$/;
           if (phone && !phoneRegex.test(phone.value.replace(/\s/g, ''))) {
               isValid = false;
               phone.classList.add('error');
           }
           
           return isValid;
       };

       // === MESSAGES ===
       const showMessage = (type, message) => {
           const existingMessages = document.querySelectorAll('.temp-message');
           existingMessages.forEach(msg => msg.remove());
           
           const messageDiv = document.createElement('div');
           messageDiv.className = `alert alert-${type} temp-message fade-in`;
           messageDiv.innerHTML = `<p>${message}</p>`;
           
           const form = document.getElementById('contact-form');
           form.parentNode.insertBefore(messageDiv, form);
           
           if (type !== 'info') {
               setTimeout(() => {
                   messageDiv.classList.add('fade-out');
                   setTimeout(() => messageDiv.remove(), 600);
               }, 6000);
           }
       };

       // === EFFETS ===
       const initEffects = () => {
           // Smooth scroll
           document.querySelectorAll('a[href^="#"]').forEach(anchor => {
               anchor.addEventListener('click', function (e) {
                   e.preventDefault();
                   const target = document.querySelector(this.getAttribute('href'));
                   if (target) {
                       target.scrollIntoView({
                           behavior: 'smooth',
                           block: 'start'
                       });
                   }
               });
           });
           
           // Parallax léger
           let ticking = false;
           
           function updateParallax() {
               const scrolled = window.pageYOffset;
               const rate = scrolled * -0.3;
               
               const heroContent = document.querySelector('.hero-content');
               if (heroContent) {
                   heroContent.style.transform = `translateY(${rate}px)`;
               }
               
               ticking = false;
           }
           
           function requestTick() {
               if (!ticking) {
                   requestAnimationFrame(updateParallax);
                   ticking = true;
               }
           }
           
           window.addEventListener('scroll', requestTick);
           
           // Animation des cartes au survol
           const serviceCards = document.querySelectorAll('.service-card');
           serviceCards.forEach(card => {
               card.addEventListener('mouseenter', function() {
                   this.style.transform = 'translateY(-15px) scale(1.02)';
               });
               
               card.addEventListener('mouseleave', function() {
                   this.style.transform = 'translateY(0) scale(1)';
               });
           });
       };
   











    </script>
</body>
</html>