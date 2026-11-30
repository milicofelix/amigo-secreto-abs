(() => {
    const form = document.getElementById('organizer-link');
    const token = new URLSearchParams(location.hash.slice(1)).get('token');
    if (token) {
        form.elements.token.value = token;
        history.replaceState(history.state, '', location.pathname + location.search);
    }
    if (!/^[a-f0-9]{64}$/.test(form.elements.token.value)) return;

    form.hidden = false;
    document.getElementById('organizer-link-guidance').hidden = true;
})();
