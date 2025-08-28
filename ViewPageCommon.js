document.addEventListener('DOMContentLoaded', function() {

    // dropdown toggle
    const userBtn  = document.getElementById('userBtn');
    const userMenu = document.getElementById('userMenu');
    if (userBtn && userMenu) {
        userBtn.addEventListener('click', (e)=>{
            e.preventDefault();
            const open = userMenu.style.display === 'block';
            userMenu.style.display = open ? 'none' : 'block';
            userBtn.setAttribute('aria-expanded', String(!open));
        });

        // close dropdown when clicking outside
        document.addEventListener('click', (e)=>{
            if (!userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                userMenu.style.display = 'none';
                userBtn.setAttribute('aria-expanded','false');
            }
        });
    }

    // open modals
    const loginModal = document.getElementById('loginModal');
    const regModal   = document.getElementById('registerModal');

    const openLogin = document.getElementById('openLogin');
    if (openLogin && loginModal) {
        openLogin.addEventListener('click', (e)=>{
            e.preventDefault();
            if (userMenu) userMenu.style.display = 'none';
            loginModal.classList.add('open');
        });
    }

    const openRegister = document.getElementById('openRegister');
    if (openRegister && regModal) {
        openRegister.addEventListener('click', (e)=>{
            e.preventDefault();
            if (userMenu) userMenu.style.display = 'none';
            regModal.classList.add('open');
        });
    }

    // close modals (X or outside click)
    document.querySelectorAll('.close-x').forEach(btn=>{
        btn.addEventListener('click', ()=>{
            const modalId = btn.dataset.close;
            if(modalId){
                const target = document.getElementById(modalId);
                if (target) target.classList.remove('open');
            }
        });
    });
    [loginModal, regModal].forEach(m=>{
        if (m) {
            m.addEventListener('click', (e)=>{
                if (e.target === m) m.classList.remove('open');
            });
        }
    });

    // --- Pet Details Modal (for PetView pages) ---
    const petModal = document.getElementById('petDetailsModal');
    if (petModal) {
        const detailsClose = petModal.querySelector('.close-x');
        document.querySelectorAll('.view-details-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('modalTitle').innerText = btn.dataset.name;
                document.getElementById('modalImg').src = btn.dataset.img;
                document.getElementById('modalCategory').innerText = btn.dataset.category;
                document.getElementById('modalType').innerText = btn.dataset.type;
                document.getElementById('modalAge').innerText = btn.dataset.age;
                document.getElementById('modalGender').innerText = btn.dataset.gender;
                document.getElementById('modalOwner').innerText = btn.dataset.owner;
                document.getElementById('modalMobile').innerText = btn.dataset.mobile;
                document.getElementById('modalAddress').innerText = btn.dataset.address;
                petModal.classList.add('open');
            });
        });
        if (detailsClose) {
            detailsClose.addEventListener('click', () => petModal.classList.remove('open'));
        }
        petModal.addEventListener('click', (e) => {
            if (e.target === petModal) petModal.classList.remove('open');
        });
    }

    // --- Stray Details Modal (for StrayView.php) ---
    const strayModal = document.getElementById('strayDetailsModal');
    if (strayModal) {
        const detailsClose = strayModal.querySelector('.close-x');
        document.querySelectorAll('.view-details-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('modalTitle').innerText = btn.dataset.name;
                document.getElementById('modalImg').src = btn.dataset.img;
                document.getElementById('modalDescription').innerText = btn.dataset.description;
                document.getElementById('modalLocation').innerText = btn.dataset.location;
                document.getElementById('modalCondition').innerText = btn.dataset.condition;
                document.getElementById('modalReporter').innerText = btn.dataset.reporter;
                strayModal.classList.add('open');
            });
        });
        if (detailsClose) {
            detailsClose.addEventListener('click', () => strayModal.classList.remove('open'));
        }
        strayModal.addEventListener('click', (e) => {
            if (e.target === strayModal) strayModal.classList.remove('open');
        });
    }

});
