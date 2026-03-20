// Attendify landing page JS
const phrases = ['Smart Attendance', 'Real-Time Tracking', 'Effortless Reporting', 'Built for Schools'];
let pi = 0, ci = 0, del = false;

function type() {
    const el = document.getElementById('typing-text');
    if (!el) return;
    const cur = phrases[pi];
    el.textContent = del ? cur.slice(0,--ci) : cur.slice(0,++ci);
    if (!del && ci===cur.length) { del=true; setTimeout(type,2200); return; }
    if (del && ci===0) { del=false; pi=(pi+1)%phrases.length; }
    setTimeout(type, del ? 40 : 120);
}

document.addEventListener('DOMContentLoaded', () => {
    type();

    const toggle = document.querySelector('.theme-toggle');
    const saved  = localStorage.getItem('theme');
    if (saved==='dark') { document.body.classList.add('dark-mode'); if(toggle) toggle.textContent='☀️'; }

    if (toggle) {
        toggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const dark = document.body.classList.contains('dark-mode');
            localStorage.setItem('theme', dark?'dark':'light');
            toggle.textContent = dark ? '☀️' : '🌙';
        });
    }

    // Mobile menu
    const menuIcon = document.querySelector('.menu-icon');
    const navUl    = document.querySelector('nav ul');
    if (menuIcon && navUl) {
        menuIcon.addEventListener('click', () => navUl.classList.toggle('open'));
    }

    // Smooth nav scrolling
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
            const target = document.querySelector(a.getAttribute('href'));
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({behavior:'smooth', block:'start'});
        });
    });
});
