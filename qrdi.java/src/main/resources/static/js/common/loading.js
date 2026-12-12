const pantallaCarga = document.getElementById('pantallaCarga');

function mostrarCarga() {
    if (!pantallaCarga) {
        return;
    }

    pantallaCarga.hidden = false;
    document.body.classList.add('is-loading');
}

if (pantallaCarga) {
    mostrarCarga();

    window.addEventListener('load', () => {
        window.setTimeout(() => {
            pantallaCarga.classList.add('loading-complete');
            document.body.classList.remove('is-loading');

            window.setTimeout(() => {
                pantallaCarga.hidden = true;
            }, 450);
        }, 350);
    });
}
