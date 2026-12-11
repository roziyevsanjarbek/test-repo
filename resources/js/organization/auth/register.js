function showToast(icon, title) {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: title,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
}


// ==========================================
// REGISTER
// ==========================================

const registerButton = document.getElementById('registerButton');

if (registerButton) {

    registerButton.addEventListener('click', async function () {

        const button = this;

        const name =
            document.getElementById('organizationName')?.value.trim() || '';

        const inn =
            document.getElementById('inn')?.value.trim() || '';

        const email =
            document.getElementById('email')?.value.trim() || '';

        const phoneNumber =
            document.getElementById('phoneNumber')?.value.trim() || '';

        const password =
            document.getElementById('password')?.value || '';

        const passwordConfirmation =
            document.getElementById('confirmPassword')?.value || '';

        const region =
            document.getElementById('region')?.value || '';

        const address =
            document.getElementById('address')?.value.trim() || '';


        // ==========================================
        // FRONTEND VALIDATION
        // ==========================================

        if (
            !name ||
            !inn ||
            !email ||
            !password ||
            !passwordConfirmation
        ) {

            showToast(
                'warning',
                'Please fill in all required fields.'
            );

            return;
        }


        if (password !== passwordConfirmation) {

            showToast(
                'error',
                'Passwords do not match.'
            );

            return;
        }


        if (password.length < 6) {

            showToast(
                'warning',
                'Password must be at least 6 characters.'
            );

            return;
        }


        // ==========================================
        // LOADING
        // ==========================================

        button.disabled = true;
        button.innerHTML = 'Creating account...';


        try {

            const response = await fetch(
                '/api/organization/register',
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },

                    body: JSON.stringify({

                        name: name,

                        inn: inn,

                        email: email,

                        password: password,

                        password_confirmation:
                        passwordConfirmation,

                        phone_number: phoneNumber,

                        address: address,

                        region: region,

                    }),
                }
            );


            const data = await response.json();


            // ==========================================
            // BACKEND ERROR
            // ==========================================

            if (!response.ok) {

                console.error(
                    'Register error:',
                    data
                );


                if (data.errors) {

                    const firstError =
                        Object.values(data.errors)[0]?.[0];

                    showToast(
                        'error',
                        firstError || 'Validation failed.'
                    );

                } else {

                    showToast(
                        'error',
                        data.message || 'Registration failed.'
                    );
                }


                return;
            }


            // ==========================================
            // SAVE TOKEN
            // ==========================================

            if (data.token) {

                localStorage.setItem(
                    'organization_token',
                    data.token
                );
            }


            // ==========================================
            // SAVE ORGANIZATION
            // ==========================================

            if (data.organization) {

                localStorage.setItem(
                    'organization',
                    JSON.stringify(
                        data.organization
                    )
                );
            }


            // ==========================================
            // SUCCESS
            // ==========================================

            showToast(
                'success',
                'Registration successful!'
            );


            setTimeout(() => {

                window.location.href =
                    '/organization/pending';

            }, 1000);


        } catch (error) {

            console.error(
                'Register error:',
                error
            );

            showToast(
                'error',
                'Unable to connect to the server.'
            );


        } finally {

            button.disabled = false;

            button.innerHTML = `
                Sign Up

                <i
                    data-lucide="arrow-right"
                    class="inline-block
                           w-3.5 h-3.5
                           ml-1
                           align-middle">
                </i>
            `;

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

    });

}


// ==========================================
// LUCIDE ICONS
// ==========================================

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}


// ==========================================
// PASSWORD TOGGLE
// ==========================================

function togglePassword(inputId, iconId) {

    const input =
        document.getElementById(inputId);

    const icon =
        document.getElementById(iconId);


    // Register page bo'lmasa hech narsa qilmaydi
    if (!input || !icon) {
        return;
    }


    if (input.type === 'password') {

        input.type = 'text';

        icon.setAttribute(
            'data-lucide',
            'eye'
        );

    } else {

        input.type = 'password';

        icon.setAttribute(
            'data-lucide',
            'eye-off'
        );
    }


    icon.outerHTML = `
        <i
            id="${iconId}"
            data-lucide="${
        input.type === 'password'
            ? 'eye-off'
            : 'eye'
    }"
            class="w-3.5 h-3.5">
        </i>
    `;


    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}
