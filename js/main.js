// Main JavaScript file for CyberOrient

document.addEventListener('DOMContentLoaded', function() {
  // Header scroll effect
  const header = document.getElementById('header');
  
  if (header) {
      window.addEventListener('scroll', function() {
          if (window.scrollY > 20) {
              header.classList.add('scrolled');
          } else {
              header.classList.remove('scrolled');
          }
      });
  }
  
  // Mobile menu toggle
  const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
  const mobileMenu = document.getElementById('mobile-menu');
  
  if (mobileMenuToggle && mobileMenu) {
      mobileMenuToggle.addEventListener('click', function() {
          mobileMenu.classList.toggle('active');
          
          // Toggle icon
          const icon = mobileMenuToggle.querySelector('i');
          if (mobileMenu.classList.contains('active')) {
              icon.classList.remove('fa-bars');
              icon.classList.add('fa-times');
          } else {
              icon.classList.remove('fa-times');
              icon.classList.add('fa-bars');
          }
      });
  }
  
  // Close mobile menu when clicking outside
  document.addEventListener('click', function(event) {
      if (mobileMenu && mobileMenuToggle) {
          const isClickInside = mobileMenu.contains(event.target) || mobileMenuToggle.contains(event.target);
          
          if (!isClickInside && mobileMenu.classList.contains('active')) {
              mobileMenu.classList.remove('active');
              
              // Reset icon
              const icon = mobileMenuToggle.querySelector('i');
              icon.classList.remove('fa-times');
              icon.classList.add('fa-bars');
          }
      }
  });
  
  // Home page animations
  const heroSection = document.querySelector('.hero');
  if (heroSection) {
      // Animate hero elements on page load
      const heroContent = heroSection.querySelector('.hero-content');
      const heroImage = heroSection.querySelector('.hero-image');
      
      if (heroContent) {
          heroContent.classList.add('fade-in');
      }
      
      if (heroImage) {
          heroImage.classList.add('fade-in');
          heroImage.style.animationDelay = '0.3s';
      }
      
      // Animate features on scroll
      const featureCards = document.querySelectorAll('.feature-card');
      const testCards = document.querySelectorAll('.test-card');
      const gameCards = document.querySelectorAll('.game-card');
      
      const animateOnScroll = function() {
          const triggerBottom = window.innerHeight * 0.8;
          
          featureCards.forEach((card, index) => {
              const cardTop = card.getBoundingClientRect().top;
              if (cardTop < triggerBottom) {
                  card.style.opacity = '1';
                  card.style.transform = 'translateY(0)';
                  card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                  card.style.transitionDelay = `${index * 0.1}s`;
              }
          });
          
          testCards.forEach((card, index) => {
              const cardTop = card.getBoundingClientRect().top;
              if (cardTop < triggerBottom) {
                  card.style.opacity = '1';
                  card.style.transform = 'translateY(0)';
                  card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                  card.style.transitionDelay = `${index * 0.1}s`;
              }
          });
          
          gameCards.forEach((card, index) => {
              const cardTop = card.getBoundingClientRect().top;
              if (cardTop < triggerBottom) {
                  card.style.opacity = '1';
                  card.style.transform = 'translateY(0)';
                  card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                  card.style.transitionDelay = `${index * 0.1}s`;
              }
          });
      };
      
      // Set initial state for animation
      featureCards.forEach(card => {
          card.style.opacity = '0';
          card.style.transform = 'translateY(30px)';
      });
      
      testCards.forEach(card => {
          card.style.opacity = '0';
          card.style.transform = 'translateY(30px)';
      });
      
      gameCards.forEach(card => {
          card.style.opacity = '0';
          card.style.transform = 'translateY(30px)';
      });
      
      // Run on scroll
      window.addEventListener('scroll', animateOnScroll);
      
      // Run once on page load
      animateOnScroll();
  }
});
