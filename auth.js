document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    const loginBtn = document.getElementById('login-btn');
    const loginBtnText = document.getElementById('login-btn-text');
    const loginSpinner = document.getElementById('login-spinner');
    const loginError = document.getElementById('login-error');

    // Helper function to call API
    const apiCall = async (action, method = 'POST', body = null) => {
        try {
            const options = { method, headers: { 'Content-Type': 'application/json' } };
            if (body) options.body = JSON.stringify(body);
            
            const response = await fetch(`api.php?action=${action}`, options);
            const responseText = await response.text();
            
            if (!response.ok) {
                // Try to parse error message if server sent one
                try {
                    const errorJson = JSON.parse(responseText);
                    throw new Error(errorJson.message || `خطای سرور: ${response.status}`);
                } catch(e) {
                     throw new Error(responseText || `خطای سرور: ${response.status}`);
                }
            }
            
            try {
                 return JSON.parse(responseText);
            } catch(e) {
                console.error("Failed to parse JSON:", responseText);
                throw new Error("پاسخ دریافت شده از سرور معتبر نبود.");
            }
        } catch (error) {
            console.error(`API call failed for ${action}:`, error);
            return { success: false, message: error.message };
        }
    };

    // Toggle button loading state
    const setButtonLoading = (isLoading) => {
        loginBtn.disabled = isLoading;
        loginBtnText.classList.toggle('hidden', isLoading);
        loginSpinner.classList.toggle('hidden', !isLoading);
    };

    // Handle form submission
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        loginError.classList.add('hidden');
        setButtonLoading(true);

        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;

        const result = await apiCall('login', 'POST', { username, password });

        setButtonLoading(false);

        if (result.success) {
            // Redirect to the main application
            window.location.href = 'app.php';
        } else {
            loginError.textContent = result.message || 'خطا در ورود.';
            loginError.classList.remove('hidden');
        }
    });
});
