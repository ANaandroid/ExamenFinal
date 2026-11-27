import './theme';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Estado del panel: cajón del menú en el celular y menú lateral contraído en
 * escritorio. La preferencia se guarda en localStorage (si está bloqueado, solo
 * dura la página). Va aquí y no en x-init porque Alpine no admite bloques try
 * dentro de un atributo.
 */
const SIDEBAR_KEY = 'vetcare-sidebar';

Alpine.data('appShell', () => ({
    drawer: false,
    collapsed: false,

    init() {
        try {
            this.collapsed = localStorage.getItem(SIDEBAR_KEY) === 'collapsed';
        } catch (e) {
            // Almacenamiento no disponible: se queda expandido.
        }

        this.$watch('collapsed', (value) => {
            try {
                localStorage.setItem(SIDEBAR_KEY, value ? 'collapsed' : 'expanded');
            } catch (e) {
                // Almacenamiento no disponible: el cambio dura solo esta página.
            }
        });
    },
}));

Alpine.start();
