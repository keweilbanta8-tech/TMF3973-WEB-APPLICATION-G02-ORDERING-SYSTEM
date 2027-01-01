document.querySelectorAll('.staff-logout-button').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            const response = await fetch('csrf-token.php', {
                credentials: 'same-origin',
                cache: 'no-store'
            });
            if (response.status === 403) {
                window.location.href = '../auth.html';
                return;
            }
            const data = await response.json();
            if (!response.ok || !data.success || !data.csrf_token) {
                throw new Error('Unable to log out. Please try again.');
            }

            const form = document.createElement('form');
            form.method = 'post';
            form.action = '../auth/logout.php';
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = 'csrf';
            token.value = data.csrf_token;
            form.appendChild(token);
            document.body.appendChild(form);
            form.submit();
        } catch (error) {
            alert(error.message || 'Unable to log out. Please try again.');
            button.disabled = false;
        }
    });
});
