const loginButton = document.getElementById('loginButton');

if (loginButton) {

    loginButton.addEventListener('click', async function () {

        const button = this;

        const emailInput = document.querySelector('input[type="email"]');
        const passwordInput = document.getElementById('password');

        const email = emailInput?.value.trim() || '';
        const password = passwordInput?.value || '';

        if (!email || !password) {

            Swal.fire({
                icon: 'warning',
                title: 'Required fields',
                text: 'Please enter your email and password.',
                confirmButtonColor: '#250a91',
            });

            return;
        }

        button.disabled = true;
        button.textContent = 'Signing in...';

        try {

            const response = await fetch('/api/organization/login', {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },

                body: JSON.stringify({
                    email: email,
                    password: password,
                }),
            });

            const data = await response.json();

            if (!response.ok) {

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Email or password is incorrect.',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });

                return;
            }

            // Tokenni saqlash
            if (data.token) {
                localStorage.setItem(
                    'organization_token',
                    data.token
                );
            }

            // Organizationni saqlash
            if (data.organization) {
                localStorage.setItem(
                    'organization',
                    JSON.stringify(data.organization)
                );
            }

            // Dashboard
            window.location.href = '/cargo';

        } catch (error) {

            console.error('Login error:', error);

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Something went wrong',
                text: 'Unable to connect to the server.',
                confirmButtonColor: '#250a91',
            });

        } finally {

            button.disabled = false;
            button.textContent = 'Sign in';
        }
    });
}


// ==========================================
// PASSWORD TOGGLE
// ==========================================

function togglePassword() {

    const password = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');

    // Login page bo'lmasa hech narsa qilmaydi
    if (!password || !icon) {
        return;
    }

    if (password.type === 'password') {

        password.type = 'text';

        icon.setAttribute(
            'data-lucide',
            'eye'
        );

    } else {

        password.type = 'password';

        icon.setAttribute(
            'data-lucide',
            'eye-off'
        );
    }

    icon.outerHTML = `
        <i
            id="eyeIcon"
            data-lucide="${password.type === 'password' ? 'eye-off' : 'eye'}"
            class="w-[18px] h-[18px]"
        ></i>
    `;

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}


// ==========================================
// LUCIDE
// ==========================================

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}
