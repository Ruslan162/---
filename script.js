// ============ АНИМИРОВАННЫЙ ЗВЁЗДНЫЙ ФОН ============
(function() {
    const canvas = document.createElement('canvas');
    canvas.id = 'stars-canvas';
    document.body.prepend(canvas);
    
    const ctx = canvas.getContext('2d');
    let stars = [];
    let shootingStars = [];
    
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    
    resizeCanvas();
    window.addEventListener('resize', () => {
        resizeCanvas();
        createStars();
    });
    
    function createStars() {
        stars = [];
        const count = Math.floor((canvas.width * canvas.height) / 1500);
        
        for (let i = 0; i < count; i++) {
            stars.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                radius: Math.random() * 2 + 0.5,
                opacity: Math.random(),
                speed: Math.random() * 0.02 + 0.005,
                growing: Math.random() > 0.5
            });
        }
    }
    
    function createShootingStar() {
        if (Math.random() < 0.02) {
            shootingStars.push({
                x: Math.random() * canvas.width,
                y: Math.random() * (canvas.height / 2),
                length: Math.random() * 80 + 40,
                speed: Math.random() * 10 + 8,
                opacity: 1,
                angle: Math.PI / 4 + (Math.random() * 0.3)
            });
        }
    }
    
    function updateShootingStars() {
        for (let i = shootingStars.length - 1; i >= 0; i--) {
            const s = shootingStars[i];
            s.x += Math.cos(s.angle) * s.speed;
            s.y += Math.sin(s.angle) * s.speed;
            s.opacity -= 0.025;
            
            if (s.opacity <= 0 || s.x > canvas.width + 100 || s.y > canvas.height + 100) {
                shootingStars.splice(i, 1);
            }
        }
    }
    
    function drawStars() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Обычные звёзды
        stars.forEach(star => {
            if (star.growing) {
                star.opacity += star.speed;
                if (star.opacity >= 1) star.growing = false;
            } else {
                star.opacity -= star.speed;
                if (star.opacity <= 0.1) star.growing = true;
            }
            
            ctx.beginPath();
            ctx.arc(star.x, star.y, star.radius, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(255, 255, 255, ${star.opacity})`;
            ctx.fill();
            
            // Свечение для крупных звёзд
            if (star.radius > 1.2) {
                ctx.beginPath();
                ctx.arc(star.x, star.y, star.radius * 3, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(200, 220, 255, ${star.opacity * 0.15})`;
                ctx.fill();
            }
        });
        
        // Падающие звёзды
        shootingStars.forEach(s => {
            const gradient = ctx.createLinearGradient(
                s.x, s.y,
                s.x - Math.cos(s.angle) * s.length,
                s.y - Math.sin(s.angle) * s.length
            );
            gradient.addColorStop(0, `rgba(255, 255, 255, ${s.opacity})`);
            gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
            
            ctx.beginPath();
            ctx.moveTo(s.x, s.y);
            ctx.lineTo(
                s.x - Math.cos(s.angle) * s.length,
                s.y - Math.sin(s.angle) * s.length
            );
            ctx.strokeStyle = gradient;
            ctx.lineWidth = 1.5;
            ctx.stroke();
        });
    }
    
    function animate() {
        createShootingStar();
        updateShootingStars();
        drawStars();
        requestAnimationFrame(animate);
    }
    
    createStars();
    animate();
})();

// ============ СОЛНЕЧНАЯ СИСТЕМА (CSS 3D) ============
(function() {
    const container = document.createElement('div');
    container.className = 'solar-system-container';
    container.innerHTML = `
        <div class="sun"></div>
        <div class="orbit orbit-1"><div class="planet planet-1"></div></div>
        <div class="orbit orbit-2"><div class="planet planet-2"></div></div>
        <div class="orbit orbit-3"><div class="planet planet-3"></div></div>
    `;
    document.body.appendChild(container);
})();

// ============ ОСНОВНЫЕ ФУНКЦИИ (КОГДА СТРАНИЦА ЗАГРУЗИЛАСЬ) ============
document.addEventListener('DOMContentLoaded', function() {
    
    // Плавная прокрутка
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
    
    // Анимация появления карточек
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    
    document.querySelectorAll('.glass-card, .event-card, .gallery-card, .about-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275), transform 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
        observer.observe(card);
    });
    
    // Изменение навигации при скролле
    const nav = document.querySelector('.glass-nav');
    if (nav) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });
    }
    
    // Мобильное меню
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const navCenter = document.querySelector('.nav-center');
    
    if (mobileMenuBtn && navCenter) {
        mobileMenuBtn.addEventListener('click', () => {
            navCenter.classList.toggle('show');
        });
    }
    
    // Плавное появление страницы
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.5s ease';
    
    window.addEventListener('load', () => {
        document.body.style.opacity = '1';
    });
});

// Мобильное меню стили
const style = document.createElement('style');
style.textContent = `
    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        color: #fff;
        font-size: 24px;
        cursor: pointer;
    }
    
    @media (max-width: 768px) {
        .mobile-menu-btn { display: block; }
        
        .nav-center {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(15, 15, 40, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 20px;
            margin-top: 10px;
            flex-direction: column;
            gap: 5px;
        }
        
        .nav-center.show { display: flex; }
        
        .nav-link {
            display: block;
            padding: 12px 16px;
        }
    }
`;
document.head.appendChild(style);