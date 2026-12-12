/* Shared navbar + login-state handling, loaded on every page.
 *  - logged in : hides "login", shows "profile" + "logout"
 *  - logged out: hides "profile"
 *  - login / register pages redirect to wander.html when already logged in
 */
(function () {
    document.addEventListener('DOMContentLoaded', async () => {
        let user;
        try {
            const res = await fetch('../php/auth_check.php');
            user = await res.json();
        } catch (err) {
            console.error('Klaida tikrinant prisijungimą:', err);
            return;
        }

        const path = location.pathname.toLowerCase();
        const isJoinPage = path.endsWith('/login.html') || path.endsWith('/register.html');
        if (user.prisijunges && isJoinPage) {
            location.replace('wander.html');
            return;
        }

        const ul = document.querySelector('.navbar-nav');
        if (ul) {
            const loginLink = ul.querySelector('a[href="login.html"]');
            const loginLi = loginLink ? loginLink.closest('li') : null;
            const profileLink = ul.querySelector('a[href="profile.html"]');
            let profileLi = profileLink ? profileLink.closest('li') : null;

            if (user.prisijunges) {
                if (loginLi) loginLi.style.display = 'none';

                if (!profileLi) {
                    profileLi = document.createElement('li');
                    profileLi.className = 'nav-item';
                    profileLi.innerHTML = '<a class="nav-link" href="profile.html">profile</a>';
                    ul.appendChild(profileLi);
                }
                profileLi.style.display = '';

                if (!ul.querySelector('.navLogout')) {
                    const li = document.createElement('li');
                    li.className = 'nav-item navLogout';
                    li.innerHTML = '<a class="nav-link" href="#">logout</a>';
                    li.querySelector('a').addEventListener('click', (e) => {
                        e.preventDefault();
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '../php/logout.php';
                        document.body.appendChild(form);
                        form.submit();
                    });
                    ul.appendChild(li);
                }
            } else {
                if (profileLi) profileLi.style.display = 'none';
            }
        }

        // index.html "JOIN US" button
        const join = document.querySelector('.mainSection a');
        if (join) join.href = user.prisijunges ? 'wander.html' : 'Register.html';
    });
})();
