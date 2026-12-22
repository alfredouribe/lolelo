import { usePage } from '@inertiajs/react';

import LegalPage, { CONTACT_EMAIL } from '@/Components/landing/LegalPage';
import type { SharedPropsData } from '@/types/generated';

/**
 * legal.privacy (AC-006-10, C-PRIV-1, CR-011). Written by engineering from what the app really
 * stores, following the structure of Mexico's LFPDPPP; not reviewed by a lawyer. Spanish only for
 * guests (BR-001-2).
 */
export default function Privacy() {
    const { appName } = usePage<SharedPropsData>().props;
    const mail = <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a>;

    return (
        <LegalPage title="Aviso de privacidad" updated="21 de diciembre de 2026">
            <p>
                Este aviso explica qué datos personales trata {appName} («nosotros»), para qué, con quién los
                compartimos y cómo puedes ejercer tus derechos. {appName} es una herramienta para que streamers muestren
                su rango de League of Legends en OBS o Streamlabs.
            </p>

            <h2>1. Responsable</h2>
            <p>
                El responsable del tratamiento de tus datos es {appName}, con sitio en showmelo.site. Para cualquier
                asunto de privacidad escríbenos a {mail}.
            </p>

            <h2>2. Datos que tratamos</h2>
            <p>
                <strong>De tu cuenta de Google</strong>, cuando entras: nombre, correo electrónico, URL de tu foto de
                perfil e identificador de tu cuenta de Google. No recibimos tu contraseña de Google ni accedemos a tus
                correos, contactos o archivos.
            </p>
            <p>
                <strong>De League of Legends:</strong> el Riot ID (nombre#tag) y el servidor que escribes en cada
                widget, y lo que la API pública de Riot Games devuelve para ese jugador: nivel, ícono de perfil, rango,
                LP, victorias, derrotas y resultados de partidas clasificatorias recientes. Son datos públicos del
                juego. Nunca te pedimos tu contraseña de Riot ni vinculamos tu cuenta.
            </p>
            <p>
                <strong>De tus widgets:</strong> su configuración (diseño, colores, campos), el HTML y CSS que escribas
                en el modo código con sus últimas 20 versiones, y la fecha en que OBS abrió el widget por última vez.
            </p>
            <p>
                <strong>Técnicos:</strong> tu dirección IP y el tipo de navegador, de forma temporal, para límites de
                uso, seguridad y registros de errores.
            </p>
            <p>No tratamos datos personales sensibles ni datos financieros.</p>

            <h2>3. Para qué los usamos</h2>
            <p>Finalidades necesarias para darte el servicio:</p>
            <ul>
                <li>crear tu cuenta, identificarte y mantener tu sesión;</li>
                <li>mostrar tus widgets y mantenerlos actualizados con los datos de Riot Games;</li>
                <li>prevenir abuso, proteger el servicio y resolver errores;</li>
                <li>responder tus mensajes y avisarte de cambios importantes en el servicio o en este aviso.</li>
            </ul>
            <p>
                No vendemos tus datos, no los usamos para publicidad y no hacemos perfiles. Si algún día quisiéramos
                usarlos para algo distinto, te pediremos permiso antes.
            </p>

            <h2>4. Con quién los compartimos</h2>
            <ul>
                <li>
                    <strong>Google</strong>, para el inicio de sesión. Google sabe que entraste a {appName}.
                </li>
                <li>
                    <strong>Riot Games</strong>: enviamos el Riot ID y el servidor de cada widget a su API para obtener
                    las estadísticas.
                </li>
                <li>
                    <strong>Proveedores de infraestructura</strong> (servidores, correo, respaldo) que guardan los datos
                    por cuenta nuestra y no pueden usarlos para otra cosa. Pueden estar fuera de México.
                </li>
                <li>Autoridades, solo cuando una ley o una orden lo exijan.</li>
            </ul>
            <p>
                Tu navegador y OBS cargan los íconos y emblemas del juego directamente desde los servidores de Riot
                Games y de CommunityDragon, que reciben tu dirección IP como en cualquier página web.
            </p>
            <p>
                La URL de cada widget es secreta: quien la tenga puede ver ese widget (tu Riot ID y tu rango, que ya son
                públicos). Puedes regenerarla desde el editor.
            </p>

            <h2>5. Cuánto tiempo los guardamos</h2>
            <ul>
                <li>Cuenta y widgets: mientras tengas tu cuenta. Al borrarla se eliminan de inmediato.</li>
                <li>Jugadores que ningún widget sigue: se borran automáticamente a los 30 días.</li>
                <li>Historial de rango: 90 días.</li>
                <li>
                    Prueba sin cuenta de la página principal: no se guarda en nuestra base de datos, solo en una caché
                    temporal de pocos minutos.
                </li>
                <li>Registros técnicos con IP: hasta 30 días.</li>
                <li>Copias de seguridad: se reemplazan en un ciclo de hasta 30 días.</li>
            </ul>

            <h2>6. Cookies</h2>
            <p>Usamos solo cookies necesarias. No usamos cookies de publicidad ni de analítica de terceros.</p>
            <ul>
                <li>Sesión y «recordarme», para que no tengas que entrar cada vez.</li>
                <li>Protección contra falsificación de peticiones (CSRF).</li>
                <li>
                    <code>locale</code>, el idioma que eliges en la página principal (dura un año).
                </li>
            </ul>
            <p>Las URLs de los widgets para OBS no usan cookies.</p>

            <h2>7. Tus derechos (ARCO)</h2>
            <p>
                Puedes <strong>acceder</strong> a tus datos, pedir que los <strong>rectifiquemos</strong>,{' '}
                <strong>cancelarlos</strong> u <strong>oponerte</strong> a su tratamiento, y también revocar tu
                consentimiento.
            </p>
            <ul>
                <li>
                    Para borrar todo al instante: Perfil → <strong>Eliminar cuenta</strong>. Elimina tu cuenta, tus
                    widgets y los datos de Google que guardamos, y no se puede deshacer.
                </li>
                <li>
                    Para cualquier otra solicitud escríbenos a {mail} desde el correo de tu cuenta. Dinos qué derecho
                    quieres ejercer y sobre qué datos. Te respondemos en un máximo de 20 días hábiles y, si procede, lo
                    aplicamos en los 15 días hábiles siguientes.
                </li>
            </ul>
            <p>
                Si crees que no atendimos bien tu solicitud, puedes acudir a la autoridad de protección de datos
                personales de México.
            </p>

            <h2>8. Seguridad</h2>
            <p>
                Usamos conexiones cifradas (HTTPS), acceso restringido a los servidores y URLs de widget imposibles de
                adivinar. El código de los widgets se limpia y se ejecuta aislado. Ningún sistema es infalible: si
                ocurre una vulneración que afecte tus datos de forma importante, te avisaremos.
            </p>

            <h2>9. Menores de edad</h2>
            <p>
                {appName} es para personas de 13 años o más. Si eres madre, padre o tutor y crees que un menor nos dio
                datos sin tu permiso, escríbenos y los borramos.
            </p>

            <h2>10. Cambios a este aviso</h2>
            <p>
                Si cambiamos este aviso, actualizaremos la fecha de arriba. Si el cambio es importante (por ejemplo, una
                finalidad nueva), te avisaremos en el sitio o por correo antes de aplicarlo.
            </p>
        </LegalPage>
    );
}
