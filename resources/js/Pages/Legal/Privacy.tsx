import { usePage } from '@inertiajs/react';

import LegalPage from '@/Components/landing/LegalPage';
import type { SharedPropsData } from '@/types/generated';

/**
 * legal.privacy (AC-006-10). Provisional text written by engineering from what the app really
 * stores (C-PRIV-1, CR-002); product/legal replaces it (Q-006-2). Spanish only (006 out of scope: en).
 */
export default function Privacy() {
    const { appName } = usePage<SharedPropsData>().props;

    return (
        <LegalPage title="Aviso de privacidad" updated="20 de diciembre de 2026">
            <p>
                Este aviso explica qué datos trata {appName} («nosotros»), para qué y cómo puedes borrarlos. {appName}{' '}
                es una herramienta para que streamers muestren su rango de League of Legends en OBS o Streamlabs.
            </p>

            <h2>Datos que guardamos de tu cuenta de Google</h2>
            <p>Cuando entras con Google guardamos solo:</p>
            <ul>
                <li>tu nombre,</li>
                <li>tu correo electrónico,</li>
                <li>la URL de tu foto de perfil,</li>
                <li>el identificador de tu cuenta de Google.</li>
            </ul>
            <p>No recibimos ni guardamos tu contraseña de Google ni accedemos a tus correos, contactos o archivos.</p>

            <h2>Datos de League of Legends</h2>
            <p>
                Para cada widget guardas un Riot ID (nombre#tag) y un servidor. Con ellos consultamos la API pública de
                Riot Games: nivel, icono de perfil, rango, LP, victorias, derrotas y resultados de partidas
                clasificatorias recientes. Son datos públicos del juego; nunca te pedimos tu contraseña de Riot ni
                vinculamos tu cuenta de Riot. Los jugadores que ya no usa ningún widget se borran automáticamente a los
                30 días.
            </p>
            <p>
                La prueba sin cuenta de la página principal consulta los mismos datos públicos, los muestra y no guarda
                nada en nuestra base de datos (solo una caché temporal de pocos minutos).
            </p>

            <h2>Para qué los usamos</h2>
            <ul>
                <li>Identificarte y mantener tu sesión.</li>
                <li>Mostrar tus widgets y mantenerlos actualizados.</li>
                <li>Seguridad: límites de uso y prevención de abuso (dirección IP, de forma temporal).</li>
            </ul>
            <p>No vendemos tus datos ni los usamos para publicidad.</p>

            <h2>Cookies</h2>
            <p>
                Usamos solo cookies necesarias: la de sesión y la de protección contra falsificación de peticiones
                (CSRF). Las URLs de los widgets para OBS no usan cookies.
            </p>

            <h2>URL pública de tus widgets</h2>
            <p>
                Cada widget tiene una URL secreta para OBS. Quien la tenga puede ver el widget (tu Riot ID y tu rango,
                que ya son públicos). Puedes regenerarla en cualquier momento desde el editor; la anterior deja de
                funcionar.
            </p>

            <h2>Cómo borrar tu cuenta</h2>
            <p>
                En <strong>Perfil → Eliminar cuenta</strong> borras tu cuenta, tus widgets y los datos de Google que
                guardamos. El borrado es inmediato y no se puede deshacer.
            </p>

            <h2>Contacto</h2>
            <p>Para dudas sobre este aviso escríbenos a [CORREO_DE_CONTACTO].</p>
        </LegalPage>
    );
}
