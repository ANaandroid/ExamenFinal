/**
 * Modo oscuro con la estrategia "class" de Tailwind. La preferencia se guarda
 * en localStorage; si no hay, se respeta prefers-color-scheme.
 * Avisa con el evento "vetcare:theme" para que los gráficos se repinten.
 */
const STORAGE_KEY = 'vetcare-theme';

function isDark() {
    return document.documentElement.classList.contains('dark');
}

function apply(dark) {
    document.documentElement.classList.toggle('dark', dark);
    window.dispatchEvent(new CustomEvent('vetcare:theme', { detail: { dark } }));
}

function save(dark) {
    try {
        localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');
    } catch (e) {
        // Navegación privada o almacenamiento bloqueado: el cambio dura solo esta página.
    }
}

window.vetcareTheme = {
    isDark,
    toggle() {
        const dark = !isDark();
        save(dark);
        apply(dark);
    },
};

// Si el usuario no eligió un tema, sigue al sistema operativo.
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
    let saved = null;
    try { saved = localStorage.getItem(STORAGE_KEY); } catch (e) {}
    if (!saved) apply(event.matches);
});
